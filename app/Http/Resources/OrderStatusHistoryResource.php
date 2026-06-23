<?php

namespace App\Http\Resources;

use App\Models\OrderStatusHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderStatusHistoryResource extends JsonResource
{
    public function __construct(OrderStatusHistory $resource)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'status'     => $this->status->value,
            'created_at' => $this->created_at->toIso8601String(),
            'meta'       => $this->meta,
        ];
    }
}
