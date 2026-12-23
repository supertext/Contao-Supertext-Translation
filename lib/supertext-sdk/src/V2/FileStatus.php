<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

/** Status of an AI file translation: translating, done, error, deleted. */
final class FileStatus
{
    public function __construct(
        public readonly string $status,
        public readonly ?string $error,
        public readonly ?int $estimatedSecondsLeft,
        public readonly ?string $detectedSourceLang,
    ) {
    }
}
