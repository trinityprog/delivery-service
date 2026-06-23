<?php

namespace Tests\Feature;

use App\Models\Courier;
use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_cannot_see_other_tenants_orders(): void
    {
        $keyA = Tenant::generateApiKey();
        $keyB = Tenant::generateApiKey();
        $tenantA = Tenant::factory()->create(['api_key' => $keyA]);
        $tenantB = Tenant::factory()->create(['api_key' => $keyB]);

        Order::factory()->count(3)->create(['tenant_id' => $tenantA->id]);
        Order::factory()->count(2)->create(['tenant_id' => $tenantB->id]);

        $this->getJson('/api/orders', ['X-API-Key' => $keyA])
            ->assertStatus(200)
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/orders', ['X-API-Key' => $keyB])
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_tenant_cannot_access_other_tenants_order_by_id(): void
    {
        $keyA = Tenant::generateApiKey();
        $tenantA = Tenant::factory()->create(['api_key' => $keyA]);
        $tenantB = Tenant::factory()->create();

        $orderB = Order::factory()->create(['tenant_id' => $tenantB->id]);

        $this->getJson("/api/orders/{$orderB->id}", ['X-API-Key' => $keyA])
            ->assertStatus(404);
    }

    public function test_tenant_cannot_assign_courier_from_other_tenant(): void
    {
        $keyA = Tenant::generateApiKey();
        $tenantA = Tenant::factory()->create(['api_key' => $keyA]);
        $tenantB = Tenant::factory()->create();

        $order = Order::factory()->create(['tenant_id' => $tenantA->id]);
        $courierB = Courier::factory()->create(['tenant_id' => $tenantB->id]);

        $this->postJson(
            "/api/orders/{$order->id}/assign",
            ['courier_id' => $courierB->id],
            ['X-API-Key' => $keyA]
        )->assertStatus(422);
    }

    public function test_tenant_cannot_change_status_of_other_tenants_order(): void
    {
        $keyA = Tenant::generateApiKey();
        $tenantA = Tenant::factory()->create(['api_key' => $keyA]);
        $tenantB = Tenant::factory()->create();

        $order = Order::factory()->create(['tenant_id' => $tenantB->id]);

        $this->postJson(
            "/api/orders/{$order->id}/status",
            ['status' => 'cancelled'],
            ['X-API-Key' => $keyA]
        )->assertStatus(404);
    }
}
