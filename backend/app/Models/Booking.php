<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property BookingStatus $status
 */
#[Fillable(['service_id', 'professional_id', 'customer_id', 'starts_at', 'ends_at', 'status', 'price_cents', 'cancelled_at', 'reminder_sent_at'])]
class Booking extends Model
{
    use BelongsToTenant;

    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            $booking->public_id ??= (string) Str::uuid7();
        });
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'reminder_sent_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'status' => BookingStatus::class,
            'price_cents' => 'integer',
        ];
    }

    /** @param Builder<Booking> $query */
    public function scopeHoldingSlot(Builder $query): void
    {
        $query->whereIn('status', BookingStatus::holdingSlot());
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** @return BelongsTo<Professional, $this> */
    public function professional(): BelongsTo
    {
        return $this->belongsTo(Professional::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasOne<Payment, $this> */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
