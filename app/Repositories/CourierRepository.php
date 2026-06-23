<?php

namespace App\Repositories;

use App\Models\Courier;

class CourierRepository
{
    public function findActiveForTenant(int $courierId, int $tenantId): ?Courier
    {
        return Courier::where('id', $courierId)
            ->where('tenant_id', $tenantId)
            ->where('active', true)
            ->first();
    }
}
