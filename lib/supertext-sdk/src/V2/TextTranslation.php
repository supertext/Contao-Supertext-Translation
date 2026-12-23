<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

/** The answer of POST translate/ai/text. */
final class TextTranslation
{
    public function __construct(
        /** @var list<string> one translation per input text, same order */
        public readonly array $translations,
        public readonly ?string $detectedSourceLang,
        /** @var array<string, string>|null glossary terms applied; null when no glossary was sent */
        public readonly ?array $enforcedTerms,
        public readonly ?string $requestId,
    ) {
    }
}
