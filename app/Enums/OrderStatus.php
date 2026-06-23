<?php

namespace App\Enums;

enum OrderStatus: string
{
    case New = 'new';
    case Assigned = 'assigned';
    case Delivering = 'delivering';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /** @return self[] */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::New => [self::Assigned, self::Cancelled],
            self::Assigned => [self::Delivering, self::Cancelled],
            self::Delivering => [self::Delivered, self::Cancelled],
            self::Delivered, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), strict: true);
    }
}
