<?php

namespace App\Payments;

use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

final readonly class FakePixGateway implements PaymentGateway
{
    public function __construct(
        private string $webhookSecret,
        private int $expiresInMinutes,
    ) {}

    public function provider(): string
    {
        return 'fake';
    }

    public function createPixCharge(Booking $booking): PixCharge
    {
        $reference = 'SW'.Str::upper(Str::random(23));
        $tenant = $booking->tenant;

        $code = new PixBrCode(
            pixKey: $tenant->pix_key,
            merchantName: $tenant->name,
            merchantCity: $tenant->city,
            amountCents: $booking->price_cents,
            txid: $reference,
        );

        return new PixCharge(
            reference: $reference,
            pixCode: $code->payload(),
            expiresAt: CarbonImmutable::now()->addMinutes($this->expiresInMinutes),
        );
    }

    public function sign(string $payload): string
    {
        return hash_hmac('sha256', $payload, $this->webhookSecret);
    }

    public function verifySignature(string $payload, ?string $signature): bool
    {
        return $this->webhookSecret !== ''
            && $signature !== null
            && hash_equals($this->sign($payload), $signature);
    }
}
