<?php

declare(strict_types=1);

namespace Facturisimo;

use Facturisimo\Exception\InvalidArgumentException;
use Facturisimo\Exception\InvalidWebhookException;
use Facturisimo\Exception\UnexpectedResponseException;
use Facturisimo\Internal\Data;
use Facturisimo\Model\WebhookEvent;
use SensitiveParameter;

/**
 * Checks the webhook requests of Facturisimo.
 */
final class Webhook
{
    /** The request header with the signature. */
    public const SIGNATURE_HEADER = 'Facturisimo-Signature';

    /** The oldest signature accepted, seconds. */
    public const TOLERANCE = 300;

    /**
     * The event, once its signature is checked. An event may arrive twice or out of order: remember WebhookEvent::$id and
     * compare WebhookEvent::$createdAt.
     *
     * @param  string  $payload  The raw body of the request (`file_get_contents('php://input')`, `$request->getContent()`).
     * @param  string  $signatureHeader  The value of the header Facturisimo-Signature.
     * @param  string  $secret  The secret of the webhook (`whsec_…`).
     * @param  int|null  $now  Unix timestamp, for tests; null = now.
     *
     * @throws InvalidWebhookException Not from Facturisimo, too old or unreadable: answer 400.
     */
    public static function verify(
        string $payload,
        string $signatureHeader,
        #[SensitiveParameter]
        string $secret,
        int $tolerance = self::TOLERANCE,
        ?int $now = null,
    ): WebhookEvent {
        // With an empty secret anyone could sign.
        if ($secret === '') {
            throw new InvalidArgumentException('The webhook secret is empty.');
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($key === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === []) {
            throw new InvalidWebhookException('The webhook signature is missing or malformed.');
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
        $valid = false;

        foreach ($signatures as $signature) {
            $valid = hash_equals($expected, $signature) || $valid;
        }

        if (! $valid) {
            throw new InvalidWebhookException('The webhook signature does not match.');
        }

        if (abs(($now ?? time()) - $timestamp) > $tolerance) {
            throw new InvalidWebhookException('The webhook signature is too old.');
        }

        try {
            return WebhookEvent::fromData(Data::fromJson($payload));
        } catch (UnexpectedResponseException $exception) {
            throw new InvalidWebhookException('The webhook body cannot be read: '.$exception->getMessage(), 0, $exception);
        }
    }
}
