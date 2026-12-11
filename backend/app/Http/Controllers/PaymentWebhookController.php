<?php

namespace App\Http\Controllers;

use App\Actions\ProcessPaymentWebhook;
use App\Payments\PaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentGateway $gateway, ProcessPaymentWebhook $webhook): JsonResponse
    {
        abort_unless($gateway->verifySignature($request->getContent(), $request->header('X-Signature')), 401, 'Invalid signature.');

        $data = $request->validate([
            'id' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:100'],
            'data.reference' => ['required', 'string', 'max:255'],
        ]);

        $outcome = $webhook->handle(
            provider: $gateway->provider(),
            eventId: $data['id'],
            type: $data['type'],
            reference: $data['data']['reference'],
            payload: $request->json()->all(),
        );

        return response()->json(['outcome' => $outcome->value]);
    }
}
