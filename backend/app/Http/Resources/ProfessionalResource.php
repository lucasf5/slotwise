<?php

namespace App\Http\Resources;

use App\Models\AvailabilityRule;
use App\Models\Professional;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Professional */
final class ProfessionalResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'is_active' => $this->is_active,
            'service_ids' => $this->whenLoaded('services', fn () => $this->services->modelKeys()),
            'availability' => $this->whenLoaded('availabilityRules', fn () => $this->availabilityRules
                ->sortBy(['weekday', 'starts_at'])
                ->values()
                ->map(fn (AvailabilityRule $rule): array => [
                    'weekday' => $rule->weekday,
                    'starts_at' => substr($rule->starts_at, 0, 5),
                    'ends_at' => substr($rule->ends_at, 0, 5),
                ])),
        ];
    }
}
