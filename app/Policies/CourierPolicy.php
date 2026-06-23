<?php

namespace App\Policies;

use App\Models\Courier;
use App\Models\Tenant;

class CourierPolicy
{
    public function isAssignable(Tenant $tenant, Courier $courier): bool
    {
        return $courier->tenant_id === $tenant->id && $courier->active;
    }
}
