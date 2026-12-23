<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

/** Verifies webhook requests the Standard Webhooks way (spec/v2/webhooks.json). */
final class Webhooks
{
    /** How far a webhook's timestamp may be from now, either way. */
    public const TOLERANCE_SECONDS = 300;

    private function __construct()
    {
    }

    /**
     * The verified event; throws invalid_webhook otherwise. Pass the raw body exactly as received.
     *
     * @param array<string, string|list<string>> $headers header names in any case
     */
    public static function verify(#[\SensitiveParameter] string $secret, array $headers, string $rawBody, ?int $now = null): WebhookEvent
    {
        $encoded = str_starts_with($secret, 'whsec_') ? substr($secret, \strlen('whsec_')) : $secret;
        $key = $encoded !== '' && \strlen($encoded) % 4 === 0 && preg_match('#^[A-Za-z0-9+/]*={0,2}$#', $encoded) === 1
            ? base64_decode($encoded, true)
            : false;
        if ($key === false || $key === '') {
            throw self::invalid();
        }
        $id = self::header($headers, 'webhook-id');
        $timestamp = self::header($headers, 'webhook-timestamp');
        $signatures = self::header($headers, 'webhook-signature');
        if ($id === null || $id === '' || $timestamp === null || $signatures === null || preg_match('/^[0-9]+$/', $timestamp) !== 1) {
            throw self::invalid();
        }
        if (abs(($now ?? time()) - (int) $timestamp) > self::TOLERANCE_SECONDS) {
            throw self::invalid();
        }
        $expected = base64_encode(hash_hmac('sha256', $id . '.' . $timestamp . '.' . $rawBody, $key, true));
        $matched = false;
        foreach (explode(' ', $signatures) as $entry) {
            $parts = explode(',', $entry, 2);
            if (\count($parts) === 2 && $parts[0] === 'v1' && hash_equals($expected, $parts[1])) {
                $matched = true;
            }
        }
        if (!$matched) {
            throw self::invalid();
        }
        $event = json_decode($rawBody);
        if (!$event instanceof \stdClass || !\is_string($event->type ?? null) || !\is_string($event->timestamp ?? null)) {
            throw self::invalid();
        }
        $data = $event->data ?? null;

        return new WebhookEvent($id, $event->type, $event->timestamp, $data instanceof \stdClass ? Json::toArray($data) : []);
    }

    /** @param array<string, string|list<string>> $headers */
    private static function header(array $headers, string $name): ?string
    {
        foreach ($headers as $key => $value) {
            if (strcasecmp((string) $key, $name) === 0) {
                return \is_array($value) ? ($value[0] ?? null) : $value;
            }
        }

        return null;
    }

    private static function invalid(): SupertextException
    {
        return new SupertextException(SupertextException::INVALID_WEBHOOK);
    }
}
