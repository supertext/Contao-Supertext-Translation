<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

use Supertext\ContaoTranslation\Sdk\Http\CurlTransport;
use Supertext\ContaoTranslation\Sdk\Http\HttpRequest;
use Supertext\ContaoTranslation\Sdk\Http\HttpResponse;
use Supertext\ContaoTranslation\Sdk\Http\HttpTransport;
use Supertext\ContaoTranslation\Sdk\V1\ApiKeyCheck;
use Supertext\ContaoTranslation\Sdk\V1\HtmlDocument;
use Supertext\ContaoTranslation\Sdk\V1\Politeness;
use Supertext\ContaoTranslation\Sdk\V1\Protocol as V1Protocol;
use Supertext\ContaoTranslation\Sdk\V1\Segment;

/**
 * Client for the Supertext API v2 (https://api-platform.supertext.com/v1, workspace keys sent as
 * `Bearer st_live_…`): text translation in one request, AI file translation, language detection,
 * human review ("fused"), quotes, the account and webhooks.
 *
 * A blank key doesn't fail here: the first request throws missing_api_key without sending anything.
 * Times are in seconds. Files are strings of bytes.
 */
final class Client
{
    private const USER_AGENT = 'supertext-sdk-php';

    private readonly string $baseUrl;
    private readonly HttpTransport $transport;
    private readonly string $userAgent;

    /** @var callable(float): void */
    private $sleep;

    /** @var callable(): float */
    private $clock;

    /** @var callable(): float */
    private $now;

    /**
     * @param (callable(float): void)|null $sleep seconds; tests
     * @param (callable(): float)|null     $clock monotonic seconds; tests
     * @param (callable(): float)|null     $now   Unix time for ApiKeyCheck::$checkedAt; tests
     */
    public function __construct(
        #[\SensitiveParameter] private readonly string $apiKey,
        string $baseUrl = Protocol::LIVE_BASE_URL,
        private readonly float $pollInterval = 2.0,
        private readonly float $timeout = 180.0,
        private readonly float $requestTimeout = 30.0,
        private readonly int $maxRetries = Protocol::DEFAULT_MAX_RETRIES,
        ?string $userAgent = null,
        ?HttpTransport $transport = null,
        ?callable $sleep = null,
        ?callable $clock = null,
        ?callable $now = null,
    ) {
        $baseUrl = trim($baseUrl);
        $this->baseUrl = rtrim($baseUrl !== '' ? $baseUrl : Protocol::LIVE_BASE_URL, '/') . '/';
        $userAgent = $userAgent === null ? '' : trim($userAgent);
        $this->userAgent = $userAgent === '' ? self::USER_AGENT : self::USER_AGENT . ' ' . $userAgent;
        $this->transport = $transport ?? new CurlTransport();
        $this->sleep = $sleep ?? static function (float $seconds): void {
            if ($seconds > 0) {
                usleep((int) round($seconds * 1_000_000));
            }
        };
        $this->clock = $clock ?? static fn (): float => hrtime(true) / 1e9;
        $this->now = $now ?? static fn (): float => microtime(true);
    }

    /** Keeps the key out of var_dump() and print_r(). */
    public function __debugInfo(): array
    {
        return ['baseUrl' => $this->baseUrl, 'userAgent' => $this->userAgent];
    }

    // ---- account and features

    /** The workspace and key behind the API key. Cost-free. */
    public function getAccount(): Account
    {
        $o = $this->json('GET', 'account');

        return new Account(Json::text($o, 'workspace_id'), Json::text($o, 'workspace_name'), Json::text($o, 'api_key_name'), Json::text($o, 'api_key_prefix'), Json::text($o, 'api_key_expires_at'));
    }

    /**
     * The language pairs and their features, optionally filtered. Cost-free.
     *
     * @return list<FeatureSupport>
     */
    public function getFeatures(?string $sourceLang = null, ?string $targetLang = null): array
    {
        $query = http_build_query(array_filter(['source_lang' => $sourceLang, 'target_lang' => $targetLang], static fn ($v) => $v !== null && $v !== ''), '', '&', PHP_QUERY_RFC3986);
        $list = $this->json('GET', $query === '' ? 'features' : 'features?' . $query)->supported_features ?? null;
        $out = [];
        foreach (\is_array($list) ? $list : [] as $item) {
            $item = Json::object($item);
            $source = $item->source_lang ?? null;
            $target = $item->target_lang ?? null;
            if (\is_string($source) && \is_string($target)) {
                $out[] = new FeatureSupport($source, $target, Json::strings($item, 'features'));
            }
        }

        return $out;
    }

    /** Throws unless the key is accepted (GET account). */
    public function validateApiKey(): void
    {
        $this->request('GET', 'account');
    }

    /** The automatic key check (spec/v2/api-key-check.json). Never throws. */
    public function checkApiKey(): ApiKeyCheck
    {
        $checkedAt = ApiKeyCheck::timestamp(($this->now)());
        $fingerprint = Protocol::apiKeyFingerprint($this->apiKey);
        if ($fingerprint === '') {
            return new ApiKeyCheck(ApiKeyCheck::MISSING, $checkedAt, null, null, '');
        }
        try {
            $response = $this->request('GET', 'account', timeout: min((float) ApiKeyCheck::TIMEOUT, $this->requestTimeout));

            return new ApiKeyCheck(ApiKeyCheck::OK, $checkedAt, $response->status, null, $fingerprint);
        } catch (\Throwable $e) {
            return self::keyCheckFromError($e, $checkedAt, $fingerprint);
        }
    }

    /** The key check for a failed GET account. */
    public static function keyCheckFromError(\Throwable $error, string $checkedAt, string $fingerprint): ApiKeyCheck
    {
        if (!$error instanceof SupertextException) {
            return new ApiKeyCheck(ApiKeyCheck::ERROR, $checkedAt, null, null, $fingerprint);
        }
        $status = match (true) {
            $error->errorCode === SupertextException::MISSING_API_KEY => ApiKeyCheck::MISSING,
            $error->status === 401, $error->status === 403 => ApiKeyCheck::INVALID,
            $error->status === null, $error->status >= 500 => ApiKeyCheck::UNREACHABLE,
            default => ApiKeyCheck::ERROR,
        };

        return new ApiKeyCheck($status, $checkedAt, $error->status, $error->apiErrorCode === null ? null : substr($error->apiErrorCode, 0, 100), $fingerprint);
    }

    // ---- text

    /**
     * One POST translate/ai/text: the translations in input order. Codes are sent as given.
     *
     * @param list<string>               $texts
     * @param array<string, string>|null $glossary   source → target terms, at most 100
     * @param string                     $tagHandling none, xml or html
     */
    public function translateText(array $texts, string $targetLang, ?string $sourceLang = null, string $politeness = Politeness::DEFAULT, ?array $glossary = null, string $tagHandling = 'none'): TextTranslation
    {
        $o = $this->json('POST', 'translate/ai/text', self::jsonBody(self::textPayload($texts, $targetLang, $sourceLang, $politeness, $glossary, $tagHandling)), 'application/json');
        $translations = Json::strings($o, 'translated_text');
        if (!\is_array($o->translated_text ?? null) || \count($translations) !== \count($texts)) {
            throw new SupertextException(SupertextException::INCOMPLETE_RESPONSE, null, 'expected ' . \count($texts) . ' translations');
        }

        return new TextTranslation($translations, Json::textOrNull($o, 'detected_source_lang'), Json::stringMap($o, 'enforced_terms'), Json::textOrNull($o, 'request_id'));
    }

    /**
     * What translateText() would cost (a free dry run).
     *
     * @param list<string>               $texts
     * @param array<string, string>|null $glossary
     */
    public function quoteText(array $texts, string $targetLang, ?string $sourceLang = null, string $politeness = Politeness::DEFAULT, ?array $glossary = null, string $tagHandling = 'none'): Quote
    {
        return self::quote($this->json('POST', 'translate/ai/text/quote', self::jsonBody(self::textPayload($texts, $targetLang, $sourceLang, $politeness, $glossary, $tagHandling)), 'application/json'));
    }

    /**
     * Translates texts by key (spec/v2/batching.json): the same keys in the same order, blanks unchanged.
     * Up to 10,000 characters per request; a longer segment goes through an HTML file.
     *
     * @template K of array-key
     *
     * @param array<K, Segment|string>   $segments
     * @param array<string, string>|null $glossary
     *
     * @return array<K, string>
     */
    public function translateTexts(array $segments, string $targetLang, ?string $sourceLang = null, string $politeness = Politeness::DEFAULT, ?array $glossary = null, int $maxCharacters = Protocol::DEFAULT_MAX_TEXT_CHARACTERS): array
    {
        if (trim($targetLang, " \t\n\r\f") === '') {
            throw new SupertextException(SupertextException::UNSUPPORTED_LANGUAGE);
        }
        $items = [];
        $result = [];
        foreach ($segments as $key => $segment) {
            $items[$key] = $segment instanceof Segment ? $segment : Segment::text($segment);
            $result[$key] = $items[$key]->text;
        }
        foreach (Protocol::planRequests($items, $maxCharacters) as [$kind, $keys]) {
            $batch = array_map(static fn ($k) => $items[$k], $keys);
            if ($kind === 'file') {
                $parsed = HtmlDocument::parse($this->translateHtml(HtmlDocument::build($batch), $targetLang, $sourceLang, $politeness, $glossary), $batch);
                $missing = [];
                foreach ($parsed as $i => $text) {
                    if ($text === null) {
                        $missing[] = (string) $keys[$i];
                    } else {
                        $result[$keys[$i]] = $text;
                    }
                }
                if ($missing !== []) {
                    throw new SupertextException(SupertextException::INCOMPLETE_RESPONSE, null, 'missing: ' . implode(', ', $missing));
                }
            } else {
                $out = $this->translateText(array_map(static fn (Segment $s) => $s->text, $batch), $targetLang, $sourceLang, $politeness, $glossary, $kind === 'html' ? 'html' : 'none');
                foreach ($keys as $i => $key) {
                    $result[$key] = $out->translations[$i];
                }
            }
        }

        return $result;
    }

    // ---- AI file translation

    /**
     * Uploads a document for AI translation; returns the file id.
     *
     * @param array<string, string>|null $glossary
     */
    public function submitFile(string $content, string $filename, string $targetLang, ?string $sourceLang = null, string $politeness = Politeness::DEFAULT, ?array $glossary = null, ?bool $useOcr = null): string
    {
        [$body, $type] = self::fileForm($content, $filename, $targetLang, $sourceLang, $politeness, $glossary, $useOcr);
        $fileId = Json::textOrNull($this->json('POST', 'translate/ai/file', $body, $type), 'file_id');
        if ($fileId === null) {
            throw new SupertextException(SupertextException::INCOMPLETE_RESPONSE, null, 'no file_id');
        }

        return $fileId;
    }

    public function getFileStatus(string $fileId): FileStatus
    {
        $o = $this->json('GET', 'translate/ai/file/' . rawurlencode($fileId) . '/status');

        return new FileStatus(Json::text($o, 'status'), Json::textOrNull($o, 'error'), Json::intOrNull($o, 'estimated_duration_left_in_seconds'), Json::textOrNull($o, 'detected_source_lang'));
    }

    /** Polls until done; throws translation_error, file_deleted or timeout. */
    public function waitForFile(string $fileId): FileStatus
    {
        $start = ($this->clock)();
        while (true) {
            $status = $this->getFileStatus($fileId);
            if ($status->status === 'done') {
                return $status;
            }
            $error = SupertextException::forStatusValue('file', $status->status, $status->error);
            if ($error !== null) {
                throw $error;
            }
            if (($this->clock)() - $start + $this->pollInterval > $this->timeout) {
                throw new SupertextException(SupertextException::TIMEOUT);
            }
            ($this->sleep)($this->pollInterval);
        }
    }

    /** The translated document, or null while it isn't ready (HTTP 202). */
    public function downloadFile(string $fileId): ?DownloadedFile
    {
        return self::download($this->request('GET', 'translate/ai/file/' . rawurlencode($fileId) . '/translation'));
    }

    /** Deletes the document and its translation. Never throws. */
    public function deleteFile(string $fileId): void
    {
        try {
            $this->request('DELETE', 'translate/ai/file/' . rawurlencode($fileId));
        } catch (\Throwable) {
            // Best effort: files expire after 24 hours anyway.
        }
    }

    /**
     * Upload, wait, download, and always delete.
     *
     * @param array<string, string>|null $glossary
     */
    public function translateFile(string $content, string $filename, string $targetLang, ?string $sourceLang = null, string $politeness = Politeness::DEFAULT, ?array $glossary = null, ?bool $useOcr = null): DownloadedFile
    {
        $fileId = $this->submitFile($content, $filename, $targetLang, $sourceLang, $politeness, $glossary, $useOcr);
        try {
            $this->waitForFile($fileId);
            $file = $this->downloadFile($fileId);
            if ($file === null || $file->content === '') {
                throw new SupertextException(SupertextException::INCOMPLETE_RESPONSE, null, 'empty document');
            }

            return $file;
        } finally {
            $this->deleteFile($fileId);
        }
    }

    /**
     * One HTML document through the file endpoint (as content.html).
     *
     * @param array<string, string>|null $glossary
     */
    public function translateHtml(string $html, string $targetLang, ?string $sourceLang = null, string $politeness = Politeness::DEFAULT, ?array $glossary = null): string
    {
        return $this->translateFile($html, 'content.html', $targetLang, $sourceLang, $politeness, $glossary)->content;
    }

    /** @param array<string, string>|null $glossary */
    public function quoteFile(string $content, string $filename, string $targetLang, ?string $sourceLang = null, string $politeness = Politeness::DEFAULT, ?array $glossary = null, ?bool $useOcr = null): Quote
    {
        [$body, $type] = self::fileForm($content, $filename, $targetLang, $sourceLang, $politeness, $glossary, $useOcr);

        return self::quote($this->json('POST', 'translate/ai/file/quote', $body, $type));
    }

    // ---- language detection

    /**
     * The language of a text (the first 500 characters are read). Empty when none was found.
     *
     * @return list<DetectedLanguage>
     */
    public function detectLanguage(string $text): array
    {
        return self::detected($this->json('POST', 'detect-languages/text', self::jsonBody(['text' => $text]), 'application/json'));
    }

    public function quoteDetection(string $text): Quote
    {
        return self::quote($this->json('POST', 'detect-languages/text/quote', self::jsonBody(['text' => $text]), 'application/json'));
    }

    /** @return list<DetectedLanguage> */
    public function detectFileLanguage(string $content, string $filename): array
    {
        [$body, $type] = self::multipart([], $content, $filename);

        return self::detected($this->json('POST', 'detect-languages/file', $body, $type));
    }

    public function quoteFileDetection(string $content, string $filename): Quote
    {
        [$body, $type] = self::multipart([], $content, $filename);

        return self::quote($this->json('POST', 'detect-languages/file/quote', $body, $type));
    }

    // ---- human review ("fused")

    /** Orders a reviewed translation; the source language is required. Charged when accepted. */
    public function orderFusedText(string $text, string $sourceLang, string $targetLang, string $politeness = Politeness::DEFAULT, ?string $briefing = null, ?string $idempotencyKey = null): FusedOrder
    {
        $extra = $idempotencyKey !== null && $idempotencyKey !== '' ? ['Idempotency-Key' => $idempotencyKey] : [];

        return self::fusedOrder($this->json('POST', 'translate/fused/text', self::jsonBody(self::fusedPayload($text, $sourceLang, $targetLang, $politeness, $briefing)), 'application/json', $extra));
    }

    public function getFusedTextStatus(string $translationId): FusedStatus
    {
        return self::fusedStatus($this->json('GET', 'translate/fused/text/' . rawurlencode($translationId) . '/status'));
    }

    /** The reviewed text, or null while it isn't delivered yet (HTTP 202). */
    public function getFusedText(string $translationId): ?string
    {
        $response = $this->request('GET', 'translate/fused/text/' . rawurlencode($translationId) . '/translation');
        if ($response->status === 202) {
            return null;
        }
        $value = Json::parse($response->body)->translated_text ?? null;
        if (!\is_string($value)) {
            throw new SupertextException(SupertextException::INCOMPLETE_RESPONSE, null, 'no translated_text');
        }

        return $value;
    }

    public function quoteFusedText(string $text, string $sourceLang, string $targetLang, string $politeness = Politeness::DEFAULT, ?string $briefing = null): FusedQuote
    {
        return self::fusedQuote($this->json('POST', 'translate/fused/text/quote', self::jsonBody(self::fusedPayload($text, $sourceLang, $targetLang, $politeness, $briefing)), 'application/json'));
    }

    /** Orders a reviewed translation of a document; it comes back in its own format (HTML as HTML), a PDF as DOCX. */
    public function orderFusedFile(string $content, string $filename, string $sourceLang, string $targetLang, string $politeness = Politeness::DEFAULT, ?string $briefing = null, ?bool $useOcr = null): FusedOrder
    {
        [$body, $type] = self::fusedForm($content, $filename, $sourceLang, $targetLang, $politeness, $briefing, $useOcr);

        return self::fusedOrder($this->json('POST', 'translate/fused/file', $body, $type));
    }

    public function getFusedFileStatus(string $translationId): FusedStatus
    {
        return self::fusedStatus($this->json('GET', 'translate/fused/file/' . rawurlencode($translationId) . '/status'));
    }

    /** The reviewed document, or null until a reviewer delivers (HTTP 202). */
    public function downloadFusedFile(string $translationId): ?DownloadedFile
    {
        return self::download($this->request('GET', 'translate/fused/file/' . rawurlencode($translationId) . '/translation'));
    }

    public function quoteFusedFile(string $content, string $filename, string $sourceLang, string $targetLang, string $politeness = Politeness::DEFAULT, ?string $briefing = null, ?bool $useOcr = null): FusedQuote
    {
        [$body, $type] = self::fusedForm($content, $filename, $sourceLang, $targetLang, $politeness, $briefing, $useOcr);

        return self::fusedQuote($this->json('POST', 'translate/fused/file/quote', $body, $type));
    }

    // ---- webhooks

    /** @return list<Webhook> */
    public function listWebhooks(): array
    {
        $items = $this->json('GET', 'webhooks')->items ?? null;

        return \is_array($items) ? array_values(array_map(static fn ($i) => self::webhook(Json::object($i)), $items)) : [];
    }

    /**
     * Registers a webhook; the result's secret is shown only once: store it.
     *
     * @param list<string> $eventTypes
     */
    public function createWebhook(string $url, array $eventTypes, ?string $description = null): Webhook
    {
        $body = ['url' => $url, 'event_types' => $eventTypes];
        if ($description !== null) {
            $body['description'] = $description;
        }

        return self::webhook($this->json('POST', 'webhooks', self::jsonBody($body), 'application/json'), true);
    }

    public function getWebhook(string $webhookId): Webhook
    {
        return self::webhook($this->json('GET', 'webhooks/' . rawurlencode($webhookId)));
    }

    /**
     * Changes only the fields given. `clearDescription` sends description null.
     *
     * @param list<string>|null $eventTypes
     */
    public function updateWebhook(string $webhookId, ?string $url = null, ?array $eventTypes = null, ?string $description = null, ?bool $enabled = null, bool $clearDescription = false): Webhook
    {
        $body = [];
        if ($url !== null) {
            $body['url'] = $url;
        }
        if ($eventTypes !== null) {
            $body['event_types'] = $eventTypes;
        }
        if ($description !== null || $clearDescription) {
            $body['description'] = $description;
        }
        if ($enabled !== null) {
            $body['enabled'] = $enabled;
        }

        return self::webhook($this->json('PATCH', 'webhooks/' . rawurlencode($webhookId), self::jsonBody($body === [] ? new \stdClass() : $body), 'application/json'));
    }

    public function deleteWebhook(string $webhookId): void
    {
        $this->request('DELETE', 'webhooks/' . rawurlencode($webhookId));
    }

    /** Sends a test event (at most one per 5 seconds). */
    public function testWebhook(string $webhookId): WebhookTestResult
    {
        $o = $this->json('POST', 'webhooks/' . rawurlencode($webhookId) . '/test');

        return new WebhookTestResult(($o->delivered ?? null) === true, Json::intOrNull($o, 'status_code'), Json::textOrNull($o, 'error'), Json::intOrNull($o, 'duration_ms') ?? 0);
    }

    // ---- HTTP

    /** @param array<string, string> $extra */
    private function json(string $method, string $path, ?string $body = null, ?string $contentType = null, array $extra = []): \stdClass
    {
        return Json::parse($this->request($method, $path, $body, $contentType, null, $extra)->body);
    }

    /** @param array<string, string> $extra */
    private function request(string $method, string $path, ?string $body = null, ?string $contentType = null, ?float $timeout = null, array $extra = []): HttpResponse
    {
        $authorization = Protocol::authHeader($this->apiKey);
        $key = substr($authorization, \strlen('Bearer '));
        $headers = $extra + [
            'Authorization' => $authorization,
            'Accept' => 'application/json, application/problem+json',
            'User-Agent' => $this->userAgent,
        ];
        if ($contentType !== null) {
            $headers['Content-Type'] = $contentType;
        }
        $request = new HttpRequest($method, $this->baseUrl . $path, $headers, $body, $timeout ?? $this->requestTimeout);
        for ($attempt = 0; ; $attempt++) {
            try {
                $response = $this->transport->send($request);
            } catch (\Throwable $e) {
                $message = trim($e->getMessage());
                $detail = str_replace($key, '***', $message);
                throw new SupertextException(SupertextException::TRANSPORT_ERROR, null, $detail !== '' ? $detail : null, previous: $detail === $message ? $e : null);
            }
            if ($response->status !== 429 || $attempt >= $this->maxRetries) {
                break;
            }
            ($this->sleep)(V1Protocol::retryDelayMs($attempt, $response->header('Retry-After')) / 1000);
        }
        if ($response->status >= 200 && $response->status < 300) {
            return $response;
        }

        throw SupertextException::forResponse($response->status, str_replace($key, '***', $response->body));
    }

    // ---- payloads

    private static function required(?string $code): string
    {
        $value = trim($code ?? '', " \t\n\r\f");
        if ($value === '') {
            throw new SupertextException(SupertextException::UNSUPPORTED_LANGUAGE);
        }

        return $value;
    }

    /**
     * @param list<string>               $texts
     * @param array<string, string>|null $glossary
     *
     * @return array<string, mixed>
     */
    private static function textPayload(array $texts, string $targetLang, ?string $sourceLang, string $politeness, ?array $glossary, string $tagHandling): array
    {
        $body = ['text' => $texts, 'target_lang' => self::required($targetLang)];
        $source = trim($sourceLang ?? '', " \t\n\r\f");
        if ($source !== '') {
            $body['source_lang'] = $source;
        }
        if ($politeness === Politeness::MORE || $politeness === Politeness::LESS) {
            $body['politeness'] = $politeness;
        }
        if ($glossary !== null && $glossary !== []) {
            $body['glossary'] = (object) $glossary;
        }
        if ($tagHandling !== '' && $tagHandling !== 'none') {
            $body['tag_handling'] = $tagHandling;
        }

        return $body;
    }

    /**
     * @param array<string, string>|null $glossary
     *
     * @return array{0: string, 1: string}
     */
    private static function fileForm(string $content, string $filename, string $targetLang, ?string $sourceLang, string $politeness, ?array $glossary, ?bool $useOcr): array
    {
        $fields = ['target_lang' => self::required($targetLang)];
        $source = trim($sourceLang ?? '', " \t\n\r\f");
        if ($source !== '') {
            $fields['source_lang'] = $source;
        }
        if ($politeness === Politeness::MORE || $politeness === Politeness::LESS) {
            $fields['politeness'] = $politeness;
        }
        if ($glossary !== null && $glossary !== []) {
            $fields['glossary'] = self::jsonBody((object) $glossary);
        }
        if ($useOcr !== null) {
            $fields['use_ocr'] = $useOcr ? 'true' : 'false';
        }

        return self::multipart($fields, $content, $filename);
    }

    /** @return array<string, string> */
    private static function fusedPayload(string $text, string $sourceLang, string $targetLang, string $politeness, ?string $briefing): array
    {
        $body = ['text' => $text, 'source_lang' => self::required($sourceLang), 'target_lang' => self::required($targetLang)];
        if ($politeness === Politeness::MORE || $politeness === Politeness::LESS) {
            $body['politeness'] = $politeness;
        }
        if ($briefing !== null && $briefing !== '') {
            $body['briefing'] = $briefing;
        }

        return $body;
    }

    /** @return array{0: string, 1: string} */
    private static function fusedForm(string $content, string $filename, string $sourceLang, string $targetLang, string $politeness, ?string $briefing, ?bool $useOcr): array
    {
        $fields = ['target_lang' => self::required($targetLang), 'source_lang' => self::required($sourceLang)];
        if ($politeness === Politeness::MORE || $politeness === Politeness::LESS) {
            $fields['politeness'] = $politeness;
        }
        if ($briefing !== null && $briefing !== '') {
            $fields['briefing'] = $briefing;
        }
        if ($useOcr !== null) {
            $fields['use_ocr'] = $useOcr ? 'true' : 'false';
        }

        return self::multipart($fields, $content, $filename);
    }

    private static function jsonBody(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, string> $fields
     *
     * @return array{0: string, 1: string}
     */
    private static function multipart(array $fields, string $content, string $filename): array
    {
        $boundary = '----supertext-' . bin2hex(random_bytes(12));
        $body = '';
        foreach ($fields as $name => $value) {
            $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"{$name}\"\r\n\r\n{$value}\r\n";
        }
        $safe = (string) preg_replace('/["\r\n\\\\]/', '_', $filename);
        $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"file\"; filename=\"{$safe}\"\r\n"
            . 'Content-Type: ' . Protocol::contentTypeFor($filename) . "\r\n\r\n{$content}\r\n--{$boundary}--\r\n";

        return [$body, 'multipart/form-data; boundary=' . $boundary];
    }

    // ---- answers

    private static function quote(\stdClass $o): Quote
    {
        return new Quote(Json::intOrNull($o, 'character_count') ?? 0, Json::prices($o));
    }

    /** @return list<DetectedLanguage> */
    private static function detected(\stdClass $o): array
    {
        $out = [];
        foreach (\is_array($o->detected_languages ?? null) ? $o->detected_languages : [] as $item) {
            $d = Json::object($item);
            if (\is_string($d->lang_code ?? null)) {
                $out[] = new DetectedLanguage($d->lang_code, Json::numberOrNull($d, 'confidence'), ($d->supports_translation ?? null) === true);
            }
        }

        return $out;
    }

    private static function fusedOrder(\stdClass $o): FusedOrder
    {
        $id = Json::textOrNull($o, 'translation_id');
        if ($id === null) {
            throw new SupertextException(SupertextException::INCOMPLETE_RESPONSE, null, 'no translation_id');
        }

        return new FusedOrder($id, ($o->briefing_applied ?? null) === true, Json::text($o, 'service_label'), Json::textOrNull($o, 'request_id'));
    }

    private static function fusedStatus(\stdClass $o): FusedStatus
    {
        return new FusedStatus(Json::text($o, 'status'), Json::textOrNull($o, 'detected_source_lang'), Json::intOrNull($o, 'estimated_duration_left_in_seconds') ?? 0, Json::textOrNull($o, 'error'));
    }

    private static function fusedQuote(\stdClass $o): FusedQuote
    {
        return new FusedQuote(Json::prices($o), Json::intOrNull($o, 'estimated_duration_in_seconds') ?? 0, Json::intOrNull($o, 'word_count') ?? 0, Json::intOrNull($o, 'character_count'), ($o->briefing_applied ?? null) === true, Json::text($o, 'service_label'));
    }

    private static function webhook(\stdClass $o, bool $withSecret = false): Webhook
    {
        return new Webhook(
            Json::text($o, 'id'),
            Json::text($o, 'url'),
            Json::strings($o, 'event_types'),
            Json::textOrNull($o, 'description'),
            Json::text($o, 'status'),
            Json::textOrNull($o, 'disabled_reason'),
            Json::text($o, 'created_at'),
            Json::textOrNull($o, 'last_delivery_at'),
            Json::textOrNull($o, 'last_failure_at'),
            Json::textOrNull($o, 'last_failure_reason'),
            Json::intOrNull($o, 'consecutive_failures') ?? 0,
            $withSecret ? Json::text($o, 'secret') : null,
        );
    }

    private static function download(HttpResponse $response): ?DownloadedFile
    {
        return $response->status === 202 ? null : new DownloadedFile($response->body, Protocol::filenameFrom($response->header('Content-Disposition')));
    }
}
