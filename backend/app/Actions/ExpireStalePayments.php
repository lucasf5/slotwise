<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class ExpireStalePayments
{
    public function handle(): int
    {
        $ids = Payment::acrossTenants()
            ->where('status', PaymentStatus::Pending)
            ->where('expires_at', '<=', CarbonImmutable::now())
            ->pluck('id');

        return $ids->sum(fn (int $id): int => DB::transaction(function () use ($id): int {
            $payment = Payment::acrossTenants()->lockForUpdate()->find($id);

            if ($payment === null || $payment->status !== PaymentStatus::Pending) {
                return 0;
            }

            $payment->update(['status' => PaymentStatus::Expired]);

            $payment->booking()->withoutGlobalScopes()
                ->where('status', BookingStatus::PendingPayment)
                ->update(['status' => BookingStatus::Cancelled, 'cancelled_at' => CarbonImmutable::now()]);

            return 1;
        }));
    }
}
