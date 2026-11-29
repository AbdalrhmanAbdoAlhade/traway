<?php

namespace App\Http\Controllers\Api\V1\Webhooks;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Provider webhook intake.
 *
 * The endpoint always acknowledges receipt once the payload is stored, even
 * when the signature is invalid or the event cannot be applied: providers must
 * not retry forever because of our internal state. The stored event carries the
 * verification result for operators.
 */
class PaymentWebhookController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function handle(Request $request, string $provider): JsonResponse
    {
        $raw = $request->getContent();

        $payload = json_decode($raw, true);

        if (! is_array($payload)) {
            return response()->json(['message' => 'The webhook payload is not valid JSON.'], 400);
        }

        $signature = $request->header('X-Webhook-Signature')
            ?? $request->header('Stripe-Signature')
            ?? $request->header('X-Signature');

        try {
            $event = $this->payments->handleWebhook($provider, $raw, $payload, $signature);
        } catch (BusinessRuleException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Log::error('Payment webhook intake failed.', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'The webhook could not be processed.'], 500);
        }

        return response()->json([
            'received' => true,
            'event_id' => $event->event_id,
            'status' => $event->status,
            'signature_valid' => $event->signature_valid,
        ], 202);
    }
}
