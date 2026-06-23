<?php

namespace App\Repositories;

use App\Models\Tenant;

class TenantRepository
{
    public function findByApiKey(string $apiKey): ?Tenant
    {
        return Tenant::where('api_key_hash', Tenant::hashApiKey($apiKey))->first();
    }
}
