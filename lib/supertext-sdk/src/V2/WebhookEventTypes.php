<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

/**
 * The event types a webhook can subscribe to (`eventTypes` of Client::createWebhook() and
 * Client::updateWebhook()), as in Supertext's Webhooks section. There is no wildcard: list each one.
 */
final class WebhookEventTypes
{
    /** An AI file translation finished. `data`: `file_id`. */
    public const AI_FILE_COMPLETED = 'translation.ai_file.completed';
    /** An AI file translation failed. `data`: `file_id`, `error`. */
    public const AI_FILE_FAILED = 'translation.ai_file.failed';
    /** A human-reviewed text (orderFusedText) was delivered. `data`: `translation_id`. */
    public const FUSED_TEXT_COMPLETED = 'translation.fused_text.completed';
    /** A human-reviewed document (orderFusedFile) was delivered. `data`: `translation_id`. */
    public const FUSED_FILE_COMPLETED = 'translation.fused_file.completed';
    /** A human-reviewed document failed. `data`: `translation_id`, `error` (generic: see getFusedFileStatus()). */
    public const FUSED_FILE_FAILED = 'translation.fused_file.failed';
    public const WALLET_LOW_BALANCE = 'wallet.low_balance';
    public const WALLET_TOPPED_UP = 'wallet.topped_up';
    public const INVOICE_ISSUED = 'invoice.issued';
    public const SUBSCRIPTION_PAYMENT_FAILED = 'subscription.payment_failed';
    public const SUBSCRIPTION_PAYMENT_RECOVERED = 'subscription.payment_recovered';
    public const API_KEY_EXPIRING = 'api_key.expiring';
    public const API_KEY_REVOKED = 'api_key.revoked';

    /** What Client::testWebhook() sends. Not subscribable. */
    public const WEBHOOK_TEST = 'webhook.test';

    private function __construct()
    {
    }
}
