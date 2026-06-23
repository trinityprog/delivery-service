<?php

namespace App\DTOs;

final readonly class AssignCourierDTO
{
    public function __construct(
        public int $courierId,
    ) {}
}
