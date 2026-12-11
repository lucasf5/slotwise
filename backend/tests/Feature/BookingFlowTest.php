<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Jobs\SendBookingMessage;
use App\Messaging\MessageTemplate;
use App\Models\Booking;
use App\Models\OutboundMessage;
use App\Models\Payment;
use App\Models\Professional;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Payments\PaymentGateway;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    private Service $service;

    private Professional $professional;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2030-03-04 10:00:00 UTC');

        [
            'tenant' => $this->tenant,
            'owner' => $this->owner,
            'service' => $this->service,
            'professional' => $this->professional,
        ] = $this->createBusiness();
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function the_storefront_lists_only_active_offerings(): void
    {
        $this->withinTenant($this->tenant);
        Service::factory()->create(['is_active' => false]);

        $this->getJson("/api/public/{$this->tenant->slug}")
            ->assertOk()
            ->assertJsonPath('data.tenant.slug', $this->tenant->slug)
            ->assertJsonCount(1, 'data.services')
            ->assertJsonPath('data.services.0.professional_ids', [$this->professional->id]);
    }

    #[Test]
    public function unknown_storefronts_return_not_found(): void
    {
        $this->getJson('/api/public/does-not-exist')->assertNotFound();
    }

    #[Test]
    public function slots_follow_availability_in_the_tenant_timezone(): void
    {
        $slots = $this->slots('2030-03-05');

        $this->assertSame('2030-03-05T12:00:00+00:00', $slots[0]);
        $this->assertSame('2030-03-05T20:00:00+00:00', end($slots));
        $this->assertCount(33, $slots);
    }

    #[Test]
    public function slots_respect_the_minimum_lead_time(): void
    {
        CarbonImmutable::setTestNow('2030-03-05 14:10:00 UTC');

        $this->assertSame('2030-03-05T15:15:00+00:00', $this->slots('2030-03-05')[0]);
    }

    #[Test]
    public function days_without_availability_have_no_slots(): void
    {
        $this->assertSame([], $this->slots('2030-03-10'));
    }

    #[Test]
    public function a_customer_books_and_receives_a_pix_charge(): void
    {
        $response = $this->book('2030-03-05T12:00:00Z')
            ->assertCreated()
            ->assertJsonPath('data.status', BookingStatus::PendingPayment->value)
            ->assertJsonPath('data.payment.status', PaymentStatus::Pending->value)
            ->assertJsonPath('data.payment.amount_cents', 15000)
            ->assertJsonMissingPath('data.customer');

        $this->assertStringStartsWith('000201', $response->json('data.payment.pix_code'));
        $this->assertStringContainsString('5406150.00', $response->json('data.payment.pix_code'));

        $this->assertSlotsExclude('2030-03-05', ['2030-03-05T11:15:00+00:00', '2030-03-05T12:00:00+00:00', '2030-03-05T12:45:00+00:00']);
        $this->assertContains('2030-03-05T13:00:00+00:00', $this->slots('2030-03-05'));
    }

    #[Test]
    public function a_taken_slot_cannot_be_booked_twice(): void
    {
        $this->book('2030-03-05T12:00:00Z')->assertCreated();

        $this->book('2030-03-05T12:30:00Z', 'other@example.com')->assertStatus(409);
    }

    #[Test]
    public function times_outside_availability_are_rejected(): void
    {
        $this->book('2030-03-05T23:00:00Z')->assertStatus(409);
        $this->book('2030-03-05T12:05:00Z')->assertStatus(409);
    }

    #[Test]
    public function the_database_rejects_overlapping_bookings_even_if_the_application_check_is_bypassed(): void
    {
        $this->book('2030-03-05T12:00:00Z')->assertCreated();
        $this->withinTenant($this->tenant);
        $existing = Booking::query()->sole();

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('bookings_no_overlap');

        Booking::query()->create([
            'service_id' => $existing->service_id,
            'professional_id' => $existing->professional_id,
            'customer_id' => $existing->customer_id,
            'starts_at' => $existing->starts_at->addMinutes(30),
            'ends_at' => $existing->ends_at->addMinutes(30),
            'status' => BookingStatus::Confirmed,
            'price_cents' => 100,
        ]);
    }

    #[Test]
    public function a_signed_webhook_confirms_the_booking_exactly_once(): void
    {
        Queue::fake();
        $bookingId = $this->book('2030-03-05T12:00:00Z')->json('data.id');

        $this->webhook('evt_1', $this->referenceFor($bookingId))->assertOk()->assertJsonPath('outcome', 'confirmed');
        $this->webhook('evt_1', $this->referenceFor($bookingId))->assertOk()->assertJsonPath('outcome', 'duplicate');
        $this->webhook('evt_2', $this->referenceFor($bookingId))->assertOk()->assertJsonPath('outcome', 'ignored');

        $this->getJson("/api/public/{$this->tenant->slug}/bookings/{$bookingId}")
            ->assertJsonPath('data.status', BookingStatus::Confirmed->value)
            ->assertJsonPath('data.payment.status', PaymentStatus::Paid->value)
            ->assertJsonMissingPath('data.payment.pix_code');

        Queue::assertPushed(SendBookingMessage::class, 1);
        $this->assertSame(2, WebhookEvent::query()->whereNotNull('processed_at')->count());
    }

    #[Test]
    public function webhooks_with_a_bad_signature_are_rejected(): void
    {
        $bookingId = $this->book('2030-03-05T12:00:00Z')->json('data.id');

        $this->postJson('/api/webhooks/payments', $this->webhookPayload('evt_1', $this->referenceFor($bookingId)), ['X-Signature' => 'forged'])
            ->assertUnauthorized();

        $this->assertSame(0, WebhookEvent::query()->count());
    }

    #[Test]
    public function webhooks_are_rejected_when_no_secret_is_configured(): void
    {
        $bookingId = $this->book('2030-03-05T12:00:00Z')->json('data.id');
        config()->set('slotwise.payments.webhook_secret', null);
        $this->app->forgetInstance(PaymentGateway::class);

        $payload = $this->webhookPayload('evt_1', $this->referenceFor($bookingId));
        $unsignedSignature = hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), '');

        $this->postJson('/api/webhooks/payments', $payload, ['X-Signature' => $unsignedSignature])->assertUnauthorized();
    }

    #[Test]
    public function unpaid_charges_expire_and_release_the_slot(): void
    {
        $bookingId = $this->book('2030-03-05T12:00:00Z')->json('data.id');

        CarbonImmutable::setTestNow('2030-03-04 10:16:00 UTC');
        $this->artisan('payments:expire')->expectsOutput('Expired 1 payment(s).')->assertSuccessful();

        $this->getJson("/api/public/{$this->tenant->slug}/bookings/{$bookingId}")
            ->assertJsonPath('data.status', BookingStatus::Cancelled->value)
            ->assertJsonPath('data.payment.status', PaymentStatus::Expired->value);

        $this->assertContains('2030-03-05T12:00:00+00:00', $this->slots('2030-03-05'));
    }

    #[Test]
    public function a_payment_arriving_after_expiry_is_flagged_for_refund(): void
    {
        Queue::fake();
        $bookingId = $this->book('2030-03-05T12:00:00Z')->json('data.id');

        CarbonImmutable::setTestNow('2030-03-04 10:16:00 UTC');
        $this->artisan('payments:expire')->assertSuccessful();

        $this->webhook('evt_late', $this->referenceFor($bookingId))->assertJsonPath('outcome', 'refund_required');

        $this->assertSame(PaymentStatus::RefundPending, Payment::acrossTenants()->sole()->status);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function the_sandbox_can_simulate_a_payment(): void
    {
        $bookingId = $this->book('2030-03-05T12:00:00Z')->json('data.id');

        $this->postJson("/api/public/{$this->tenant->slug}/bookings/{$bookingId}/simulate-payment")
            ->assertOk()
            ->assertJsonPath('data.status', BookingStatus::Confirmed->value);

        $message = OutboundMessage::acrossTenants()->sole();
        $this->assertSame(MessageTemplate::BookingConfirmed->value, $message->template);
        $this->assertNotNull($message->sent_at);
        $this->assertStringContainsString('05/03/2030 às 09:00', $message->body);
    }

    #[Test]
    public function a_queue_worker_delivers_confirmations_without_request_context(): void
    {
        Queue::fake();
        $bookingId = $this->book('2030-03-05T12:00:00Z')->json('data.id');
        $this->postJson("/api/public/{$this->tenant->slug}/bookings/{$bookingId}/simulate-payment")->assertOk();
        $this->app->make(TenantContext::class)->clear();

        Queue::pushed(SendBookingMessage::class)->each(fn (SendBookingMessage $job) => $this->app->call([$job, 'handle']));

        $message = OutboundMessage::acrossTenants()->sole();
        $this->assertNotNull($message->sent_at);
        $this->assertSame($this->tenant->id, $message->tenant_id);
        $this->assertStringContainsString('Cliente Teste', $message->body);
        $this->assertNull($this->app->make(TenantContext::class)->id());
    }

    #[Test]
    public function bookings_are_not_visible_through_another_storefront(): void
    {
        $bookingId = $this->book('2030-03-05T12:00:00Z')->json('data.id');
        $other = $this->createBusiness()['tenant'];

        $this->getJson("/api/public/{$other->slug}/bookings/{$bookingId}")->assertNotFound();
    }

    #[Test]
    public function reminders_are_queued_once_for_confirmed_bookings_within_a_day(): void
    {
        $bookingId = $this->book('2030-03-05T12:00:00Z')->json('data.id');
        $this->postJson("/api/public/{$this->tenant->slug}/bookings/{$bookingId}/simulate-payment")->assertOk();
        Queue::fake();
        CarbonImmutable::setTestNow('2030-03-04 13:00:00 UTC');

        $this->artisan('bookings:remind')->expectsOutput('Queued 1 reminder(s).');
        $this->artisan('bookings:remind')->expectsOutput('Queued 0 reminder(s).');

        Queue::assertPushed(SendBookingMessage::class, fn (SendBookingMessage $job): bool => $job->template === MessageTemplate::BookingReminder);
    }

    #[Test]
    public function owners_cancel_bookings_and_paid_ones_are_flagged_for_refund(): void
    {
        $bookingId = $this->book('2030-03-05T12:00:00Z')->json('data.id');
        $this->postJson("/api/public/{$this->tenant->slug}/bookings/{$bookingId}/simulate-payment")->assertOk();

        $this->actingAs($this->owner)
            ->patchJson("/api/bookings/{$bookingId}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', BookingStatus::Cancelled->value)
            ->assertJsonPath('data.payment.status', PaymentStatus::RefundPending->value);

        $this->actingAs($this->owner)->patchJson("/api/bookings/{$bookingId}/cancel")->assertJsonValidationErrors('status');
    }

    #[Test]
    public function the_dashboard_summarises_the_tenant(): void
    {
        $bookingId = $this->book('2030-03-05T12:00:00Z')->json('data.id');
        $this->postJson("/api/public/{$this->tenant->slug}/bookings/{$bookingId}/simulate-payment")->assertOk();
        $this->book('2030-03-05T15:00:00Z', 'second@example.com')->assertCreated();

        $this->actingAs($this->owner)
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.revenue_month_cents', 15000)
            ->assertJsonPath('data.pending_payments', 1)
            ->assertJsonCount(1, 'data.upcoming')
            ->assertJsonCount(1, 'data.recent_messages');

        $this->actingAs($this->owner)
            ->getJson('/api/bookings?status=pending_payment')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customer.email', 'second@example.com');
    }

    /** @return list<string> */
    private function slots(string $date): array
    {
        return $this->getJson("/api/public/{$this->tenant->slug}/slots?".http_build_query([
            'service_id' => $this->service->id,
            'professional_id' => $this->professional->id,
            'date' => $date,
        ]))->assertOk()->json('data');
    }

    /** @param list<string> $excluded */
    private function assertSlotsExclude(string $date, array $excluded): void
    {
        $slots = $this->slots($date);

        foreach ($excluded as $slot) {
            $this->assertNotContains($slot, $slots);
        }
    }

    private function book(string $startsAt, string $email = 'cliente@example.com'): TestResponse
    {
        return $this->postJson("/api/public/{$this->tenant->slug}/bookings", [
            'service_id' => $this->service->id,
            'professional_id' => $this->professional->id,
            'starts_at' => $startsAt,
            'customer' => ['name' => 'Cliente Teste', 'email' => $email, 'phone' => '+5585999990000'],
        ]);
    }

    private function referenceFor(string $bookingId): string
    {
        return Payment::acrossTenants()
            ->whereHas('booking', fn ($query) => $query->withoutGlobalScopes()->where('public_id', $bookingId))
            ->value('provider_reference');
    }

    /** @return array<string, mixed> */
    private function webhookPayload(string $eventId, string $reference): array
    {
        return ['id' => $eventId, 'type' => 'charge.paid', 'data' => ['reference' => $reference]];
    }

    private function webhook(string $eventId, string $reference): TestResponse
    {
        $payload = $this->webhookPayload($eventId, $reference);
        $signature = hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), 'test-webhook-secret');

        return $this->postJson('/api/webhooks/payments', $payload, ['X-Signature' => $signature]);
    }
}
