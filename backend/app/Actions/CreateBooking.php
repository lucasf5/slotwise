<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\SlotUnavailable;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Professional;
use App\Models\Service;
use App\Models\Tenant;
use App\Payments\PaymentGateway;
use App\Scheduling\SlotFinder;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final readonly class CreateBooking
{
    private const string EXCLUSION_VIOLATION = '23P01';

    public function __construct(
        private SlotFinder $slots,
        private PaymentGateway $payments,
    ) {}

    /** @param array{name: string, email: string, phone: string} $customerData */
    public function handle(Tenant $tenant, Service $service, Professional $professional, CarbonImmutable $startsAt, array $customerData): Booking
    {
        if (! $this->slots->isAvailable($professional, $service, $startsAt, $tenant->timezone)) {
            throw new SlotUnavailable;
        }

        try {
            return DB::transaction(function () use ($tenant, $service, $professional, $startsAt, $customerData): Booking {
                $customer = Customer::query()->updateOrCreate(
                    ['email' => mb_strtolower($customerData['email'])],
                    ['name' => $customerData['name'], 'phone' => $customerData['phone']],
                );

                $booking = Booking::query()->create([
                    'service_id' => $service->id,
                    'professional_id' => $professional->id,
                    'customer_id' => $customer->id,
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->addMinutes($service->duration_minutes),
                    'status' => BookingStatus::PendingPayment,
                    'price_cents' => $service->price_cents,
                ]);

                $booking->setRelation('tenant', $tenant);
                $charge = $this->payments->createPixCharge($booking);

                $booking->payment()->create([
                    'provider' => $this->payments->provider(),
                    'provider_reference' => $charge->reference,
                    'amount_cents' => $booking->price_cents,
                    'status' => PaymentStatus::Pending,
                    'pix_code' => $charge->pixCode,
                    'expires_at' => $charge->expiresAt,
                ]);

                return $booking->load(['payment', 'service', 'professional', 'customer']);
            });
        } catch (QueryException $exception) {
            if ($exception->getCode() === self::EXCLUSION_VIOLATION) {
                throw new SlotUnavailable(previous: $exception);
            }

            throw $exception;
        }
    }
}
