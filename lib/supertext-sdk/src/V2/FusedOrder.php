<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

/** An accepted human-review order. briefingApplied: Optimisation (true) or Verification; serviceLabel is for display only. */
final class FusedOrder
{
    public function __construct(
        public readonly string $translationId,
        public readonly bool $briefingApplied,
        public readonly string $serviceLabel,
        public readonly ?string $requestId,
    ) {
    }
}
