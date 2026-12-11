<?php

namespace App\Enums;

enum BookingStatus: string
{
    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    /** @return list<self> */
    public static function holdingSlot(): array
    {
        return [self::PendingPayment, self::Confirmed];
    }

    public function isCancellable(): bool
    {
        return in_array($this, self::holdingSlot(), true);
    }
}
