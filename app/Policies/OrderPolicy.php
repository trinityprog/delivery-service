<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\Tenant;

class OrderPolicy
{
    public function belongsToTenant(Tenant $tenant, Order $order): bool
    {
        return $order->tenant_id === $tenant->id;
    }
}
