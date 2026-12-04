<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Subscriptions\SubscriptionBillingWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class SubscriptionBillingWebhookController extends Controller
{
    public function __construct(protected SubscriptionBillingWebhookService $webhooks) {}

    public function handle(Request $request): JsonResponse
    {
        $enabled = (bool) config('subscriptions.billing_webhook.enabled');
        $configuredToken = (string) config('subscriptions.billing_webhook.token');
        $header = (string) (config('subscriptions.billing_webhook.header') ?: 'X-Billing-Webhook-Token');

        if (! $enabled || $configuredToken === '') {
            return response()->json(['ok' => false, 'message' => 'Billing webhook is not enabled.'], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $provided = (string) $request->header($header, '');
        if ($provided === '' || ! hash_equals($configuredToken, $provided)) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized webhook token.'], Response::HTTP_UNAUTHORIZED);
        }

        $payload = $request->all();

        try {
            $result = $this->webhooks->handle(is_array($payload) ? $payload : []);
        } catch (ValidationException $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Webhook payload could not be processed.',
                'errors' => $e->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json($result, Response::HTTP_OK);
    }
}
