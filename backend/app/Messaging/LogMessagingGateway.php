<?php

namespace App\Messaging;

use App\Models\OutboundMessage;
use Illuminate\Support\Facades\Log;

final class LogMessagingGateway implements MessagingGateway
{
    public function channel(): string
    {
        return 'whatsapp';
    }

    public function send(OutboundMessage $message): void
    {
        Log::info('Outbound message delivered by log gateway.', [
            'message_id' => $message->id,
            'template' => $message->template,
            'recipient' => $message->recipient,
        ]);
    }
}
