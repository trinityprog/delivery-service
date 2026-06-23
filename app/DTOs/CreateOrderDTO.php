<?php

namespace App\DTOs;

final readonly class CreateOrderDTO
{
    public function __construct(
        public string $customerName,
        public string $phone,
        public string $pickupAddress,
        public string $deliveryAddress,
        public string $deliveryDate,
        public ?string $externalId = null,
    ) {}
}
