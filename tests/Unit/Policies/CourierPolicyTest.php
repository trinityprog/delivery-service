<?php

namespace Tests\Unit\Policies;

use App\Models\Courier;
use App\Models\Tenant;
use App\Policies\CourierPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourierPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_courier_of_same_tenant_is_assignable(): void
    {
        $tenant  = Tenant::factory()->create();
        $courier = Courier::factory()->create(['tenant_id' => $tenant->id, 'active' => true]);

        $this->assertTrue((new CourierPolicy())->isAssignable($tenant, $courier));
    }

    public function test_courier_of_other_tenant_is_not_assignable(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $courier = Courier::factory()->create(['tenant_id' => $tenantB->id, 'active' => true]);

        $this->assertFalse((new CourierPolicy())->isAssignable($tenantA, $courier));
    }

    public function test_inactive_courier_is_not_assignable(): void
    {
        $tenant  = Tenant::factory()->create();
        $courier = Courier::factory()->create(['tenant_id' => $tenant->id, 'active' => false]);

        $this->assertFalse((new CourierPolicy())->isAssignable($tenant, $courier));
    }
}
