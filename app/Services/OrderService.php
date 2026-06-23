<?php

namespace App\Services;

use App\DTOs\AssignCourierDTO;
use App\DTOs\ChangeStatusDTO;
use App\DTOs\CreateOrderDTO;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Tenant;
use App\Policies\CourierPolicy;
use App\Policies\OrderPolicy;
use App\Repositories\AssignmentRepository;
use App\Repositories\CourierRepository;
use App\Repositories\OrderRepository;
use App\Repositories\OrderStatusHistoryRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly CourierRepository $courierRepository,
        private readonly AssignmentRepository $assignmentRepository,
        private readonly OrderStatusHistoryRepository $historyRepository,
        private readonly OrderPolicy $orderPolicy,
        private readonly CourierPolicy $courierPolicy,
    ) {}

    public function create(CreateOrderDTO $dto, Tenant $tenant): Order
    {
        if ($dto->externalId !== null) {
            $existing = $this->orderRepository->findByExternalId($dto->externalId, $tenant->id);
            if ($existing !== null) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($dto, $tenant): Order {
            $order = $this->orderRepository->create($dto, $tenant->id);
            $this->historyRepository->record($tenant->id, $order->id, OrderStatus::New);
            return $order;
        });
    }

    public function list(Tenant $tenant, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->orderRepository->paginate($tenant->id, $filters, $perPage);
    }

    public function get(int $orderId, Tenant $tenant): Order
    {
        $order = $this->orderRepository->findForTenant($orderId, $tenant->id);

        abort_if($order === null, 404, 'Order not found');
        abort_unless($this->orderPolicy->belongsToTenant($tenant, $order), 404, 'Order not found');

        $order->load(['assignment.courier', 'statusHistories']);

        return $order;
    }

    public function assignCourier(int $orderId, AssignCourierDTO $dto, Tenant $tenant): Order
    {
        return DB::transaction(function () use ($orderId, $dto, $tenant): Order {
            $order = $this->orderRepository->findForTenant($orderId, $tenant->id);

            abort_if($order === null, 404, 'Order not found');
            abort_unless($this->orderPolicy->belongsToTenant($tenant, $order), 404, 'Order not found');

            $courier = $this->courierRepository->findActiveForTenant($dto->courierId, $tenant->id);

            abort_if($courier === null, 422, 'Courier not found or not active');
            abort_unless($this->courierPolicy->isAssignable($tenant, $courier), 422, 'Courier not found or not active');

            $this->assignmentRepository->create($tenant->id, $order->id, $courier->id);
            $this->orderRepository->updateStatus($order, OrderStatus::Assigned);
            $this->historyRepository->record($tenant->id, $order->id, OrderStatus::Assigned, [
                'courier_id' => $courier->id,
            ]);

            return $order->refresh()->load(['assignment.courier', 'statusHistories']);
        });
    }

    public function changeStatus(int $orderId, ChangeStatusDTO $dto, Tenant $tenant): Order
    {
        return DB::transaction(function () use ($orderId, $dto, $tenant): Order {
            $order = $this->orderRepository->findForTenant($orderId, $tenant->id);

            abort_if($order === null, 404, 'Order not found');
            abort_unless($this->orderPolicy->belongsToTenant($tenant, $order), 404, 'Order not found');

            abort_unless(
                $order->status->canTransitionTo($dto->status),
                422,
                "Cannot transition from [{$order->status->value}] to [{$dto->status->value}]"
            );

            $this->orderRepository->updateStatus($order, $dto->status);
            $this->historyRepository->record($tenant->id, $order->id, $dto->status, $dto->meta);

            return $order->refresh()->load(['assignment.courier', 'statusHistories']);
        });
    }
}
