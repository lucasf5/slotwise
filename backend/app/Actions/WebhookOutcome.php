<?php

namespace App\Actions;

enum WebhookOutcome: string
{
    case Confirmed = 'confirmed';
    case RefundRequired = 'refund_required';
    case Duplicate = 'duplicate';
    case Ignored = 'ignored';
}
