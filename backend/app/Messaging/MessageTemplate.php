<?php

namespace App\Messaging;

use App\Models\Booking;

enum MessageTemplate: string
{
    case BookingConfirmed = 'booking_confirmed';
    case BookingReminder = 'booking_reminder';

    public function render(Booking $booking): string
    {
        $startsAt = $booking->starts_at
            ->setTimezone($booking->tenant->timezone)
            ->format('d/m/Y \à\s H:i');

        return match ($this) {
            self::BookingConfirmed => "Olá, {$booking->customer->name}! Seu horário de {$booking->service->name} com {$booking->professional->name} está confirmado para {$startsAt}.",
            self::BookingReminder => "Lembrete: {$booking->service->name} com {$booking->professional->name} amanhã, {$startsAt}. Até lá!",
        };
    }
}
