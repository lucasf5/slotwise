<?php

namespace App\Payments;

use Carbon\CarbonImmutable;

final readonly class PixCharge
{
    public function __construct(
        public string $reference,
        public string $pixCode,
        public CarbonImmutable $expiresAt,
    ) {}
}
