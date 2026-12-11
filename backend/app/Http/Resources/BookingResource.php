<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Booking */
final class BookingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'status' => $this->status->value,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'price_cents' => $this->price_cents,
            'service' => $this->whenLoaded('service', fn () => ['id' => $this->service->id, 'name' => $this->service->name]),
            'professional' => $this->whenLoaded('professional', fn () => ['id' => $this->professional->id, 'name' => $this->professional->name]),
            'customer' => $this->whenLoaded('customer', fn () => [
                'name' => $this->customer->name,
                'email' => $this->customer->email,
                'phone' => $this->customer->phone,
            ]),
            'payment' => PaymentResource::make($this->whenLoaded('payment')),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
        ];
    }
}
