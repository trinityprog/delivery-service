<?php

namespace App\Repositories;

use App\Enums\OrderStatus;
use App\Models\OrderStatusHistory;

class OrderStatusHistoryRepository
{
    public function record(int $tenantId, int $orderId, OrderStatus $status, ?array $meta = null): void
    {
        OrderStatusHistory::create([
            'tenant_id'  => $tenantId,
            'order_id'   => $orderId,
            'status'     => $status,
            'created_at' => now(),
            'meta'       => $meta,
        ]);
    }
}
