<?php

namespace App\Repositories;

use App\DTOs\CreateOrderDTO;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderRepository
{
    public function findForTenant(int $orderId, int $tenantId): ?Order
    {
        return Order::where('id', $orderId)
            ->where('tenant_id', $tenantId)
            ->first();
    }

    public function findByExternalId(string $externalId, int $tenantId): ?Order
    {
        return Order::where('external_id', $externalId)
            ->where('tenant_id', $tenantId)
            ->first();
    }

    public function create(CreateOrderDTO $dto, int $tenantId): Order
    {
        return Order::create([
            'tenant_id'        => $tenantId,
            'external_id'      => $dto->externalId,
            'customer_name'    => $dto->customerName,
            'phone'            => $dto->phone,
            'pickup_address'   => $dto->pickupAddress,
            'delivery_address' => $dto->deliveryAddress,
            'delivery_date'    => $dto->deliveryDate,
            'status'           => OrderStatus::New,
        ]);
    }

    public function updateStatus(Order $order, OrderStatus $status): void
    {
        $order->update(['status' => $status]);
    }

    public function findLockedById(int $orderId): ?Order
    {
        return Order::lockForUpdate()->find($orderId);
    }

    public function chunkStaleNew(int $olderThanMinutes, int $chunkSize, callable $callback): void
    {
        Order::where('status', OrderStatus::New->value)
            ->where('created_at', '<', now()->subMinutes($olderThanMinutes))
            ->chunkById($chunkSize, $callback);
    }

    public function paginate(int $tenantId, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Order::where('tenant_id', $tenantId);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['delivery_date'])) {
            $query->whereDate('delivery_date', $filters['delivery_date']);
        }

        return $query->orderByDesc('created_at')->paginate($perPage);
    }
}
