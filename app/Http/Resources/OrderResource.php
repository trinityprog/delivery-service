<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function __construct(Order $resource)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'external_id'      => $this->external_id,
            'customer_name'    => $this->customer_name,
            'phone'            => $this->phone,
            'pickup_address'   => $this->pickup_address,
            'delivery_address' => $this->delivery_address,
            'delivery_date'    => $this->delivery_date->toDateString(),
            'status'           => $this->status->value,
            'created_at'       => $this->created_at->toIso8601String(),
            'courier'          => $this->whenLoaded('assignment', function () {
                return $this->assignment
                    ? new CourierResource($this->assignment->courier)
                    : null;
            }),
            'status_history'   => $this->whenLoaded('statusHistories', function () {
                return OrderStatusHistoryResource::collection($this->statusHistories);
            }),
        ];
    }
}
