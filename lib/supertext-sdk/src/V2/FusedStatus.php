<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

/** Status of a human-review order: in_progress, completed, failed. A negative estimatedSecondsLeft: the promised time has passed. */
final class FusedStatus
{
    public function __construct(
        public readonly string $status,
        public readonly ?string $detectedSourceLang,
        public readonly int $estimatedSecondsLeft,
        public readonly ?string $error,
    ) {
    }
}
