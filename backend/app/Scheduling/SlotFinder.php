<?php

namespace App\Scheduling;

use App\Models\Booking;
use App\Models\Professional;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final readonly class SlotFinder
{
    public function __construct(
        private int $stepMinutes,
        private int $minimumLeadMinutes,
    ) {}

    /** @return Collection<int, CarbonImmutable> */
    public function forDay(Professional $professional, Service $service, CarbonImmutable $day, string $timezone): Collection
    {
        $localDay = CarbonImmutable::parse($day->toDateString(), $timezone)->startOfDay();
        $earliest = CarbonImmutable::now()->addMinutes($this->minimumLeadMinutes);

        $rules = $professional->availabilityRules()
            ->where('weekday', $localDay->dayOfWeek)
            ->orderBy('starts_at')
            ->get();

        $busy = Booking::query()
            ->where('professional_id', $professional->id)
            ->holdingSlot()
            ->where('starts_at', '<', $localDay->addDay()->utc())
            ->where('ends_at', '>', $localDay->utc())
            ->get(['starts_at', 'ends_at']);

        return $rules
            ->flatMap(function ($rule) use ($localDay, $service): array {
                $windowStart = $localDay->setTimeFromTimeString($rule->starts_at);
                $windowEnd = $localDay->setTimeFromTimeString($rule->ends_at);
                $starts = [];

                for ($start = $windowStart; $start->addMinutes($service->duration_minutes) <= $windowEnd; $start = $start->addMinutes($this->stepMinutes)) {
                    $starts[] = $start->utc();
                }

                return $starts;
            })
            ->filter(fn (CarbonImmutable $start): bool => $start >= $earliest)
            ->reject(function (CarbonImmutable $start) use ($busy, $service): bool {
                $end = $start->addMinutes($service->duration_minutes);

                return $busy->contains(fn (Booking $booking): bool => $booking->starts_at < $end && $booking->ends_at > $start);
            })
            ->unique(fn (CarbonImmutable $start): int => $start->getTimestamp())
            ->sort()
            ->values();
    }

    public function isAvailable(Professional $professional, Service $service, CarbonImmutable $startsAt, string $timezone): bool
    {
        return $this->forDay($professional, $service, $startsAt->setTimezone($timezone), $timezone)
            ->contains(fn (CarbonImmutable $slot): bool => $slot->equalTo($startsAt));
    }
}
