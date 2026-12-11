<?php

namespace App\Jobs;

use App\Messaging\MessageTemplate;
use App\Messaging\MessagingGateway;
use App\Models\Booking;
use App\Models\OutboundMessage;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SendBookingMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 30, 60, 120];

    public function __construct(
        public readonly int $bookingId,
        public readonly MessageTemplate $template,
    ) {}

    public function handle(MessagingGateway $gateway, TenantContext $context): void
    {
        $booking = Booking::acrossTenants()->with('tenant')->findOrFail($this->bookingId);
        $context->set($booking->tenant);

        try {
            $this->deliver($booking->load(['customer', 'service', 'professional']), $gateway);
        } finally {
            $context->clear();
        }
    }

    private function deliver(Booking $booking, MessagingGateway $gateway): void
    {
        $message = OutboundMessage::acrossTenants()->firstOrCreate(
            [
                'booking_id' => $booking->id,
                'template' => $this->template->value,
            ],
            [
                'tenant_id' => $booking->tenant_id,
                'channel' => $gateway->channel(),
                'recipient' => $booking->customer->phone,
                'body' => $this->template->render($booking),
            ],
        );

        if ($message->sent_at !== null) {
            return;
        }

        $gateway->send($message);

        $message->update(['sent_at' => now()]);
    }
}
