<?php

namespace App\Payments;

use App\Models\Booking;

interface PaymentGateway
{
    public function provider(): string;

    public function createPixCharge(Booking $booking): PixCharge;

    public function verifySignature(string $payload, ?string $signature): bool;
}
