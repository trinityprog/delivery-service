<?php

namespace App\DTOs;

use App\Enums\OrderStatus;

final readonly class ChangeStatusDTO
{
    public function __construct(
        public OrderStatus $status,
        public ?array $meta = null,
    ) {}
}
