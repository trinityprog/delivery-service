<?php

namespace App\Repositories;

use App\Models\Assignment;

class AssignmentRepository
{
    public function create(int $tenantId, int $orderId, int $courierId): Assignment
    {
        return Assignment::create([
            'tenant_id'   => $tenantId,
            'order_id'    => $orderId,
            'courier_id'  => $courierId,
            'assigned_at' => now(),
        ]);
    }
}
