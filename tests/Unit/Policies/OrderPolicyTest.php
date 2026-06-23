<?php

namespace Tests\Unit\Policies;

use App\Models\Order;
use App\Models\Tenant;
use App\Policies\OrderPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_belongs_to_owning_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $order  = Order::factory()->create(['tenant_id' => $tenant->id]);

        $this->assertTrue((new OrderPolicy())->belongsToTenant($tenant, $order));
    }

    public function test_order_does_not_belong_to_other_tenant(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $order   = Order::factory()->create(['tenant_id' => $tenantB->id]);

        $this->assertFalse((new OrderPolicy())->belongsToTenant($tenantA, $order));
    }
}
