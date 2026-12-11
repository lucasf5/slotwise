<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Jobs\SendBookingMessage;
use App\Messaging\MessageTemplate;
use App\Models\Booking;
use Carbon\CarbonImmutable;

final class QueueDueReminders
{
    public function handle(): int
    {
        $now = CarbonImmutable::now();

        $ids = Booking::acrossTenants()
            ->where('status', BookingStatus::Confirmed)
            ->whereNull('reminder_sent_at')
            ->whereBetween('starts_at', [$now, $now->addDay()])
            ->pluck('id');

        return $ids->sum(function (int $id) use ($now): int {
            $claimed = Booking::acrossTenants()
                ->whereKey($id)
                ->whereNull('reminder_sent_at')
                ->update(['reminder_sent_at' => $now]);

            if ($claimed === 1) {
                SendBookingMessage::dispatch($id, MessageTemplate::BookingReminder);
            }

            return $claimed;
        });
    }
}
