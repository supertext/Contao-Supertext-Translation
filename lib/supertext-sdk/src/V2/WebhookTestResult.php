<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

/** The answer of a test event. */
final class WebhookTestResult
{
    public function __construct(
        public readonly bool $delivered,
        public readonly ?int $statusCode,
        public readonly ?string $error,
        public readonly int $durationMs,
    ) {
    }
}
