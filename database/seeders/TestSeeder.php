<?php

namespace Database\Seeders;

use App\Models\Courier;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class TestSeeder extends Seeder
{
    public function run(): void
    {
        $plainKey = 'test-key-123';

        $tenant = Tenant::create([
            'name'    => 'Test Company',
            'api_key' => $plainKey,
        ]);

        Courier::create([
            'tenant_id'    => $tenant->id,
            'name'         => 'Иван Курьеров',
            'phone'        => '+7-999-111-22-33',
            'vehicle_type' => 'car',
            'active'       => true,
        ]);

        $this->command->info("Tenant api_key: {$plainKey}");
        $this->command->info("Courier created for tenant #{$tenant->id}");
    }
}
