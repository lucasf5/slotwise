<?php

namespace App\Http\Controllers\Public;

use App\Actions\CreateBooking;
use App\Actions\ProcessPaymentWebhook;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Professional;
use App\Models\Service;
use App\Payments\PaymentGateway;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

final class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, TenantContext $context, CreateBooking $createBooking): JsonResponse
    {
        $service = Service::query()->findOrFail($request->integer('service_id'));
        $professional = Professional::query()->findOrFail($request->integer('professional_id'));

        abort_unless($professional->services()->whereKey($service->id)->exists(), 422, 'The professional does not offer this service.');

        $booking = $createBooking->handle(
            tenant: $context->tenant(),
            service: $service,
            professional: $professional,
            startsAt: CarbonImmutable::parse($request->string('starts_at'))->utc(),
            customerData: $request->validated('customer'),
        );

        $booking->unsetRelation('customer');

        return BookingResource::make($booking)->response()->setStatusCode(201);
    }

    public function show(string $publicId): BookingResource
    {
        return BookingResource::make($this->find($publicId)->load(['service', 'professional', 'payment']));
    }

    public function simulatePayment(string $publicId, PaymentGateway $gateway, ProcessPaymentWebhook $webhook): BookingResource
    {
        abort_unless($gateway->provider() === 'fake', 404);

        $booking = $this->find($publicId)->load('payment');

        abort_if($booking->payment === null, 404);

        $webhook->handle(
            provider: $gateway->provider(),
            eventId: 'sim_'.Str::uuid7(),
            type: ProcessPaymentWebhook::CHARGE_PAID,
            reference: $booking->payment->provider_reference,
            payload: ['source' => 'sandbox-simulation'],
        );

        return BookingResource::make($booking->refresh()->load(['service', 'professional', 'payment']));
    }

    private function find(string $publicId): Booking
    {
        abort_unless(Str::isUuid($publicId), 404);

        return Booking::query()->where('public_id', $publicId)->firstOrFail();
    }
}
