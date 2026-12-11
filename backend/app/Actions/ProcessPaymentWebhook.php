<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Jobs\SendBookingMessage;
use App\Messaging\MessageTemplate;
use App\Models\Payment;
use App\Models\WebhookEvent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class ProcessPaymentWebhook
{
    public const string CHARGE_PAID = 'charge.paid';

    /** @param array<string, mixed> $payload */
    public function handle(string $provider, string $eventId, string $type, string $reference, array $payload): WebhookOutcome
    {
        return DB::transaction(function () use ($provider, $eventId, $type, $reference, $payload): WebhookOutcome {
            $inserted = WebhookEvent::query()->insertOrIgnore([
                'provider' => $provider,
                'event_id' => $eventId,
                'type' => $type,
                'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($inserted === 0) {
                return WebhookOutcome::Duplicate;
            }

            $outcome = $type === self::CHARGE_PAID
                ? $this->markPaid($provider, $reference)
                : WebhookOutcome::Ignored;

            WebhookEvent::query()
                ->where('provider', $provider)
                ->where('event_id', $eventId)
                ->update(['processed_at' => now()]);

            return $outcome;
        });
    }

    private function markPaid(string $provider, string $reference): WebhookOutcome
    {
        $payment = Payment::acrossTenants()
            ->where('provider', $provider)
            ->where('provider_reference', $reference)
            ->lockForUpdate()
            ->first();

        if ($payment === null) {
            return WebhookOutcome::Ignored;
        }

        if ($payment->status !== PaymentStatus::Pending && $payment->status !== PaymentStatus::Expired) {
            return WebhookOutcome::Ignored;
        }

        $booking = $payment->booking()->withoutGlobalScopes()->lockForUpdate()->firstOrFail();

        if ($booking->status !== BookingStatus::PendingPayment) {
            $payment->update(['status' => PaymentStatus::RefundPending, 'paid_at' => CarbonImmutable::now()]);

            return WebhookOutcome::RefundRequired;
        }

        $payment->update(['status' => PaymentStatus::Paid, 'paid_at' => CarbonImmutable::now()]);
        $booking->update(['status' => BookingStatus::Confirmed]);

        SendBookingMessage::dispatch($booking->id, MessageTemplate::BookingConfirmed)->afterCommit();

        return WebhookOutcome::Confirmed;
    }
}
