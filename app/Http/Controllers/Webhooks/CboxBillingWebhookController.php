<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Platform\Organizations\ProductEnrollments;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Cbox Billing's webhooks (`POST /webhooks/cbox-billing`), from the endpoint registered in
 * Billing for `product.enrolled` and `product.left` (docs/decisions/0003). The signature is
 * the authentication: `X-Cbox-Signature: t=<unix>,v1=<hex>[,v1=<hex>]`, HMAC-SHA256 over
 * "{t}.{raw body}", any `v1` may match while a secret rotates. Without a secret the endpoint
 * does not exist (404). Other event types are acknowledged and ignored.
 */
final readonly class CboxBillingWebhookController
{
    private const TOLERANCE_SECONDS = 300;

    public function __construct(private ProductEnrollments $enrollments) {}

    public function __invoke(Request $request): JsonResponse
    {
        $secret = config('services.cbox_billing.webhook_secret');
        abort_if(! is_string($secret) || $secret === '', 404);

        if (! self::verify($secret, $request->getContent(), (string) $request->headers->get('X-Cbox-Signature', ''), now()->getTimestamp())) {
            return new JsonResponse(['message' => 'Invalid signature.'], 401);
        }

        $type = $request->json('type');
        $organizationId = $request->json('data.cbox_org_id');
        $product = $request->json('data.product');

        if (in_array($type, ['product.enrolled', 'product.left'], true)) {
            // An enrollment Cbox ID cannot place is refused, so Billing retries and the
            // delivery shows up as failing instead of being dropped.
            if (! is_string($organizationId) || $organizationId === '' || ! is_string($product) || $product === '') {
                return new JsonResponse(['message' => 'The event names no Cbox ID organization or product.'], 422);
            }

            $this->enrollments->record(strtolower($organizationId), $product, $type === 'product.enrolled', self::occurredAt($request));
        }

        return new JsonResponse(['received' => true], 202);
    }

    private static function occurredAt(Request $request): CarbonImmutable
    {
        $at = $request->json('data.occurred_at');

        try {
            return is_string($at) && $at !== '' ? CarbonImmutable::parse($at) : CarbonImmutable::now();
        } catch (Throwable) {
            return CarbonImmutable::now();
        }
    }

    public static function sign(string $secret, string $body, int $timestamp): string
    {
        return 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    private static function verify(string $secret, string $body, string $header, int $now): bool
    {
        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$name, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($name === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($name === 'v1' && $value !== '') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === [] || abs($now - $timestamp) > self::TOLERANCE_SECONDS) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        return array_any($signatures, fn (string $signature): bool => hash_equals($expected, $signature));
    }
}
