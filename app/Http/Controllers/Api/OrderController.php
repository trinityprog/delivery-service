<?php

namespace App\Http\Controllers\Api;

use App\DTOs\AssignCourierDTO;
use App\DTOs\ChangeStatusDTO;
use App\DTOs\CreateOrderDTO;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignCourierRequest;
use App\Http\Requests\ChangeOrderStatusRequest;
use App\Http\Requests\CreateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function store(CreateOrderRequest $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');

        $dto = new CreateOrderDTO(
            customerName:    $request->input('customer_name'),
            phone:           $request->input('phone'),
            pickupAddress:   $request->input('pickup_address'),
            deliveryAddress: $request->input('delivery_address'),
            deliveryDate:    $request->input('delivery_date'),
            externalId:      $request->input('external_id'),
        );

        $order = $this->orderService->create($dto, $tenant);

        return response()->json(['data' => new OrderResource($order)], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        $filters = $request->only(['status', 'delivery_date']);

        $paginator = $this->orderService->list($tenant, $filters);

        return response()->json([
            'data' => OrderResource::collection($paginator),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        $order = $this->orderService->get($id, $tenant);

        return response()->json(['data' => new OrderResource($order)]);
    }

    public function assign(AssignCourierRequest $request, int $id): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');

        $dto = new AssignCourierDTO(
            courierId: (int) $request->input('courier_id'),
        );

        $order = $this->orderService->assignCourier($id, $dto, $tenant);

        return response()->json(['data' => new OrderResource($order)]);
    }

    public function changeStatus(ChangeOrderStatusRequest $request, int $id): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');

        $dto = new ChangeStatusDTO(
            status: OrderStatus::from($request->input('status')),
            meta:   $request->input('meta'),
        );

        $order = $this->orderService->changeStatus($id, $dto, $tenant);

        return response()->json(['data' => new OrderResource($order)]);
    }
}
