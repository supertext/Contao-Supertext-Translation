<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

/** A verified webhook event. `id` is the webhook-id header: de-duplicate on it (delivery is at least once). */
final class WebhookEvent
{
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly string $timestamp,
        /** @var array<string, mixed> */
        public readonly array $data,
    ) {
    }
}
