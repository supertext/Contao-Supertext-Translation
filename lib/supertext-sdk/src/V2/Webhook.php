<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

/** A registered webhook. `secret` (whsec_…) is set only on the result of createWebhook(), shown once. */
final class Webhook
{
    public function __construct(
        public readonly string $id,
        public readonly string $url,
        /** @var list<string> */
        public readonly array $eventTypes,
        public readonly ?string $description,
        public readonly string $status,
        public readonly ?string $disabledReason,
        public readonly string $createdAt,
        public readonly ?string $lastDeliveryAt,
        public readonly ?string $lastFailureAt,
        public readonly ?string $lastFailureReason,
        public readonly int $consecutiveFailures,
        #[\SensitiveParameter] public readonly ?string $secret = null,
    ) {
    }
}
