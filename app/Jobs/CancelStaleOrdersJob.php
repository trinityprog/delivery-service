<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Repositories\OrderRepository;
use App\Repositories\OrderStatusHistoryRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class CancelStaleOrdersJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly OrderStatusHistoryRepository $historyRepository,
    ) {}

    public function handle(): void
    {
        $this->orderRepository->chunkStaleNew(30, 100, function ($orders): void {
            foreach ($orders as $order) {
                DB::transaction(function () use ($order): void {
                    $fresh = $this->orderRepository->findLockedById($order->id);

                    if ($fresh === null || $fresh->status !== OrderStatus::New) {
                        return;
                    }

                    $this->orderRepository->updateStatus($fresh, OrderStatus::Cancelled);

                    $this->historyRepository->record(
                        $fresh->tenant_id,
                        $fresh->id,
                        OrderStatus::Cancelled,
                        ['reason' => 'auto_cancelled_stale'],
                    );
                });
            }
        });
    }
}
