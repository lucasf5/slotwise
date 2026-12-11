<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CancelBooking
{
    public function handle(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking): Booking {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $locked->status->isCancellable()) {
                throw ValidationException::withMessages(['status' => 'Only pending or confirmed bookings can be cancelled.']);
            }

            $locked->update(['status' => BookingStatus::Cancelled, 'cancelled_at' => CarbonImmutable::now()]);

            $payment = $locked->payment()->lockForUpdate()->first();

            if ($payment !== null) {
                $payment->update(['status' => match ($payment->status) {
                    PaymentStatus::Paid => PaymentStatus::RefundPending,
                    PaymentStatus::Pending => PaymentStatus::Expired,
                    default => $payment->status,
                }]);
            }

            return $locked->load(['payment', 'service', 'professional', 'customer']);
        });
    }
}
