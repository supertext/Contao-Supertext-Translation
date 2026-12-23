<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

/** One language pair from GET features (supports_politeness, supports_glossary, supports_fused_translation). */
final class FeatureSupport
{
    public function __construct(
        public readonly string $sourceLang,
        public readonly string $targetLang,
        /** @var list<string> */
        public readonly array $features,
    ) {
    }
}
