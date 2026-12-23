<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

/** The workspace and key behind the API key (GET account). */
final class Account
{
    public function __construct(
        public readonly string $workspaceId,
        public readonly string $workspaceName,
        public readonly string $apiKeyName,
        public readonly string $apiKeyPrefix,
        public readonly string $apiKeyExpiresAt,
    ) {
    }
}
