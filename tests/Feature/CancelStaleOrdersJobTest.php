<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Jobs\CancelStaleOrdersJob;
use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CancelStaleOrdersJobTest extends TestCase
{
    use RefreshDatabase;

    private function runJob(): void
    {
        app(CancelStaleOrdersJob::class)->handle();
    }

    public function test_stale_new_orders_are_cancelled(): void
    {
        $tenant = Tenant::factory()->create();
        $stale  = Order::factory()->stale()->create(['tenant_id' => $tenant->id]);
        $fresh  = Order::factory()->create(['tenant_id' => $tenant->id]);

        $this->runJob();

        $this->assertSame(OrderStatus::Cancelled, $stale->refresh()->status);
        $this->assertSame(OrderStatus::New, $fresh->refresh()->status);
    }

    public function test_stale_order_receives_history_record(): void
    {
        $tenant = Tenant::factory()->create();
        $stale  = Order::factory()->stale()->create(['tenant_id' => $tenant->id]);

        $this->runJob();

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $stale->id,
            'status'   => 'cancelled',
        ]);
    }

    public function test_job_is_idempotent(): void
    {
        $tenant = Tenant::factory()->create();
        $stale  = Order::factory()->stale()->create(['tenant_id' => $tenant->id]);

        $this->runJob();
        $this->runJob();

        $this->assertDatabaseCount('order_status_histories', 1);
        $this->assertSame(OrderStatus::Cancelled, $stale->refresh()->status);
    }

    public function test_already_assigned_order_is_not_auto_cancelled(): void
    {
        $tenant = Tenant::factory()->create();
        Order::factory()->stale()->create([
            'tenant_id' => $tenant->id,
            'status'    => OrderStatus::Assigned,
        ]);

        $this->runJob();

        $this->assertDatabaseMissing('order_status_histories', ['status' => 'cancelled']);
    }
}
