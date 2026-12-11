<?php

namespace App\Messaging;

use App\Models\OutboundMessage;

interface MessagingGateway
{
    public function channel(): string;

    public function send(OutboundMessage $message): void;
}
