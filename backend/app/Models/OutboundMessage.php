<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tenant_id', 'booking_id', 'channel', 'template', 'recipient', 'body', 'sent_at'])]
class OutboundMessage extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return ['sent_at' => 'immutable_datetime'];
    }
}
