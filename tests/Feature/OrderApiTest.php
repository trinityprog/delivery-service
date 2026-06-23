<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private string $apiKey;

    protected function setUp(): void
    {
        parent::setUp();
        $this->apiKey = Tenant::generateApiKey();
        $this->tenant = Tenant::factory()->create(['api_key' => $this->apiKey]);
    }

    private function headers(): array
    {
        return ['X-API-Key' => $this->apiKey];
    }

    // ── POST /orders ────────────────────────────────────────────────────────────

    public function test_create_order_returns_201(): void
    {
        $response = $this->postJson('/api/orders', $this->orderPayload(), $this->headers());

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'new')
            ->assertJsonPath('data.customer_name', 'John Doe');
    }

    public function test_create_order_records_status_history(): void
    {
        $this->postJson('/api/orders', $this->orderPayload(), $this->headers())
            ->assertStatus(201);

        $order = Order::where('tenant_id', $this->tenant->id)->first();
        $this->assertCount(1, $order->statusHistories);
        $this->assertSame(OrderStatus::New, $order->statusHistories->first()->status);
    }

    public function test_create_order_is_idempotent_by_external_id(): void
    {
        $payload = $this->orderPayload(['external_id' => 'EXT-001']);

        $r1 = $this->postJson('/api/orders', $payload, $this->headers());
        $r2 = $this->postJson('/api/orders', $payload, $this->headers());

        $r1->assertStatus(201);
        $r2->assertStatus(201);
        $this->assertSame($r1->json('data.id'), $r2->json('data.id'));
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_create_order_fails_without_required_fields(): void
    {
        $this->postJson('/api/orders', [], $this->headers())
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);
    }

    // ── GET /orders ──────────────────────────────────────────────────────────────

    public function test_list_orders_returns_paginated_results(): void
    {
        Order::factory()->count(5)->create(['tenant_id' => $this->tenant->id]);

        $response = $this->getJson('/api/orders', $this->headers());

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'last_page', 'per_page', 'total']]);
    }

    public function test_list_orders_filters_by_status(): void
    {
        Order::factory()->create(['tenant_id' => $this->tenant->id, 'status' => OrderStatus::New]);
        Order::factory()->create(['tenant_id' => $this->tenant->id, 'status' => OrderStatus::Cancelled]);

        $this->getJson('/api/orders?status=new', $this->headers())
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_list_orders_filters_by_delivery_date(): void
    {
        Order::factory()->create(['tenant_id' => $this->tenant->id, 'delivery_date' => '2026-07-01']);
        Order::factory()->create(['tenant_id' => $this->tenant->id, 'delivery_date' => '2026-08-01']);

        $this->getJson('/api/orders?delivery_date=2026-07-01', $this->headers())
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    // ── GET /orders/{id} ─────────────────────────────────────────────────────────

    public function test_show_order_returns_courier_and_history(): void
    {
        $order = Order::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->getJson("/api/orders/{$order->id}", $this->headers())
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['id', 'status', 'courier', 'status_history']]);
    }

    public function test_show_order_returns_404_for_nonexistent(): void
    {
        $this->getJson('/api/orders/99999', $this->headers())
            ->assertStatus(404);
    }

    // ── POST /orders/{id}/assign ─────────────────────────────────────────────────

    public function test_assign_courier_changes_status_to_assigned(): void
    {
        $order   = Order::factory()->create(['tenant_id' => $this->tenant->id]);
        $courier = Courier::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->postJson("/api/orders/{$order->id}/assign", ['courier_id' => $courier->id], $this->headers())
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'assigned');
    }

    public function test_assign_courier_from_other_tenant_fails(): void
    {
        $order   = Order::factory()->create(['tenant_id' => $this->tenant->id]);
        $courier = Courier::factory()->create(); // belongs to another tenant

        $this->postJson("/api/orders/{$order->id}/assign", ['courier_id' => $courier->id], $this->headers())
            ->assertStatus(422);
    }

    public function test_assign_inactive_courier_fails(): void
    {
        $order   = Order::factory()->create(['tenant_id' => $this->tenant->id]);
        $courier = Courier::factory()->inactive()->create(['tenant_id' => $this->tenant->id]);

        $this->postJson("/api/orders/{$order->id}/assign", ['courier_id' => $courier->id], $this->headers())
            ->assertStatus(422);
    }

    // ── POST /orders/{id}/status ─────────────────────────────────────────────────

    public function test_change_status_new_to_cancelled(): void
    {
        $order = Order::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->postJson("/api/orders/{$order->id}/status", ['status' => 'cancelled'], $this->headers())
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_invalid_status_transition_returns_422(): void
    {
        $order = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status'    => OrderStatus::New,
        ]);

        $this->postJson("/api/orders/{$order->id}/status", ['status' => 'delivering'], $this->headers())
            ->assertStatus(422);
    }

    public function test_full_status_flow(): void
    {
        $order   = Order::factory()->create(['tenant_id' => $this->tenant->id]);
        $courier = Courier::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->postJson("/api/orders/{$order->id}/assign", ['courier_id' => $courier->id], $this->headers())
            ->assertJsonPath('data.status', 'assigned');

        $this->postJson("/api/orders/{$order->id}/status", ['status' => 'delivering'], $this->headers())
            ->assertJsonPath('data.status', 'delivering');

        $this->postJson("/api/orders/{$order->id}/status", ['status' => 'delivered'], $this->headers())
            ->assertJsonPath('data.status', 'delivered');

        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'delivered']);
    }

    // ── Auth ─────────────────────────────────────────────────────────────────────

    public function test_missing_api_key_returns_401(): void
    {
        $this->getJson('/api/orders')->assertStatus(401);
    }

    public function test_invalid_api_key_returns_401(): void
    {
        $this->getJson('/api/orders', ['X-API-Key' => 'invalid'])->assertStatus(401);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────────

    private function orderPayload(array $overrides = []): array
    {
        return array_merge([
            'customer_name'    => 'John Doe',
            'phone'            => '+7-999-000-00-00',
            'pickup_address'   => 'Москва, ул. Ленина, 1',
            'delivery_address' => 'Москва, ул. Пушкина, 10',
            'delivery_date'    => '2026-07-15',
        ], $overrides);
    }
}
