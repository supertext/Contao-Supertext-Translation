<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

/** What a human-review order would cost and how long it would take; characterCount for files only. */
final class FusedQuote
{
    public function __construct(
        /** @var array<string, float> */
        public readonly array $prices,
        public readonly int $estimatedDurationSeconds,
        public readonly int $wordCount,
        public readonly ?int $characterCount,
        public readonly bool $briefingApplied,
        public readonly string $serviceLabel,
    ) {
    }
}
