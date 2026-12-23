<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

/** One language POST detect-languages found. */
final class DetectedLanguage
{
    public function __construct(
        public readonly string $langCode,
        public readonly ?float $confidence,
        public readonly bool $supportsTranslation,
    ) {
    }
}
