<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

/**
 * The one exception of the v2 client (spec/v2/errors.json). `errorCode` is one of the constants;
 * `detail` is the API's explanation (safe to show), `apiErrorCode` the problem's `code`, `errorId`
 * its `error_id` (quote it to Supertext support), `reason` its `reason` (e.g. insufficient_credit).
 * The API key never appears in any of these.
 */
final class SupertextException extends \RuntimeException
{
    public const MISSING_API_KEY = 'missing_api_key';
    public const AUTHENTICATION_FAILURE = 'authentication_failure';
    public const INSUFFICIENT_CREDIT = 'insufficient_credit';
    public const INVALID_REQUEST = 'invalid_request';
    public const UNSUPPORTED_LANGUAGE = 'unsupported_language';
    public const NOT_FOUND = 'not_found';
    public const CONFLICT = 'conflict';
    public const PAYLOAD_TOO_LARGE = 'payload_too_large';
    public const TOO_MANY_REQUESTS = 'too_many_requests';
    public const SERVICE_UNAVAILABLE = 'service_unavailable';
    public const UNEXPECTED_STATUS = 'unexpected_status';
    public const TRANSPORT_ERROR = 'transport_error';
    public const INCOMPLETE_RESPONSE = 'incomplete_response';
    public const TRANSLATION_ERROR = 'translation_error';
    public const FILE_DELETED = 'file_deleted';
    public const TIMEOUT = 'timeout';
    public const INVALID_WEBHOOK = 'invalid_webhook';

    private const MESSAGES = [
        self::MISSING_API_KEY => 'No Supertext API key is configured.',
        self::AUTHENTICATION_FAILURE => 'Supertext rejected the API key. Please check it.',
        self::INSUFFICIENT_CREDIT => 'The Supertext credit balance does not cover this request. Please top up.',
        self::INVALID_REQUEST => 'Supertext rejected the request.',
        self::UNSUPPORTED_LANGUAGE => 'This language has no Supertext language code. Map it to a Supertext language.',
        self::NOT_FOUND => 'Not found at Supertext (expired or already deleted).',
        self::CONFLICT => 'Supertext refused the change.',
        self::PAYLOAD_TOO_LARGE => 'The document is too large for Supertext.',
        self::TOO_MANY_REQUESTS => 'Too many requests to Supertext. Please try again shortly.',
        self::SERVICE_UNAVAILABLE => 'The Supertext service is unavailable.',
        self::UNEXPECTED_STATUS => 'Supertext sent an unexpected HTTP status.',
        self::TRANSPORT_ERROR => 'Could not reach Supertext.',
        self::INCOMPLETE_RESPONSE => 'The Supertext answer is incomplete.',
        self::TRANSLATION_ERROR => 'Supertext failed to translate.',
        self::FILE_DELETED => 'The Supertext file was deleted before it could be downloaded.',
        self::TIMEOUT => 'Timed out waiting for the Supertext translation to finish.',
        self::INVALID_WEBHOOK => 'The webhook request is not a valid, signed Supertext event.',
    ];

    public function __construct(
        public readonly string $errorCode,
        public readonly ?int $status = null,
        public readonly ?string $detail = null,
        public readonly ?string $apiErrorCode = null,
        public readonly ?string $errorId = null,
        public readonly ?string $reason = null,
        ?\Throwable $previous = null,
    ) {
        $message = self::MESSAGES[$errorCode] ?? 'Supertext request failed.';
        if ($status !== null) {
            $message .= ' (HTTP ' . $status . ')';
        }
        if ($detail !== null && $detail !== '') {
            $message .= ' ' . $detail;
        }
        if ($errorId !== null) {
            $message .= ' (error id ' . $errorId . ')';
        }
        parent::__construct($message, $status ?? 0, $previous);
    }

    /** Maps a non-2xx answer (problem+json) to an exception. */
    public static function forResponse(int $status, string $body): self
    {
        $data = json_decode($body);
        $text = static function (string $name) use ($data): ?string {
            $value = $data instanceof \stdClass ? ($data->{$name} ?? null) : null;

            return \is_string($value) && $value !== '' ? $value : null;
        };
        $detail = self::cut($text('detail') ?? (string) preg_replace('/<[^>]*>/', '', $body));
        $code = match (true) {
            $status === 401, $status === 403 => self::AUTHENTICATION_FAILURE,
            $status === 402 => self::INSUFFICIENT_CREDIT,
            $status === 404 => self::NOT_FOUND,
            $status === 409 => self::CONFLICT,
            $status === 413 => self::PAYLOAD_TOO_LARGE,
            $status === 422 => self::INVALID_REQUEST,
            $status === 429 => self::TOO_MANY_REQUESTS,
            $status >= 500 && $status <= 599 => self::SERVICE_UNAVAILABLE,
            default => self::UNEXPECTED_STATUS,
        };

        return new self($code, $status, $detail, $text('code'), $text('error_id'), $text('reason'));
    }

    /** The error for a polled status, or null: AI file ("file") error/deleted, human review ("fused") failed. */
    public static function forStatusValue(string $kind, string $status, ?string $error = null): ?self
    {
        $detail = self::cut($error ?? '');

        return match (true) {
            $kind === 'file' && $status === 'error', $kind === 'fused' && $status === 'failed' => new self(self::TRANSLATION_ERROR, null, $detail),
            $kind === 'file' && $status === 'deleted' => new self(self::FILE_DELETED),
            default => null,
        };
    }

    private static function cut(string $text): ?string
    {
        $text = trim($text, " \t\n\r\f");
        if ($text === '') {
            return null;
        }
        $cut = preg_match('/^.{0,200}/su', $text, $m) === 1 ? $m[0] : substr($text, 0, 200);

        return $cut;
    }
}
