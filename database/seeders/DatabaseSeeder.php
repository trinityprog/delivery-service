<?php

namespace Database\Seeders;

use App\Models\Courier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $tenant = Tenant::create([
            'name'    => 'Test Company',
            'api_key' => 'test-key-123',
        ]);

        Courier::create([
            'tenant_id'    => $tenant->id,
            'name'         => 'Иван Курьеров',
            'phone'        => '+7-999-111-22-33',
            'vehicle_type' => 'car',
            'active'       => true,
        ]);

        $this->command->info("Tenant api_key: {$tenant->api_key}");
        $this->command->info("Courier created for tenant #{$tenant->id}");
    }
}
