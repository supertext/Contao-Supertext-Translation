<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

use Supertext\ContaoTranslation\Sdk\V1\Client as V1Client;
use Supertext\ContaoTranslation\Sdk\V1\Segment;
use Supertext\ContaoTranslation\Sdk\V1\Utf8;

/** Protocol helpers of API v2 that need no HTTP (spec/v2/). */
final class Protocol
{
    public const LIVE_BASE_URL = 'https://api-platform.supertext.com/v1/';

    /** Characters per POST translate/ai/text: the API's limit. */
    public const DEFAULT_MAX_TEXT_CHARACTERS = 10000;

    public const DEFAULT_MAX_RETRIES = 4;

    private const TYPES = [
        'html' => 'text/html',
        'htm' => 'text/html',
        'txt' => 'text/plain',
        'srt' => 'application/x-subrip',
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    private function __construct()
    {
    }

    /**
     * `Bearer <key>` for a key as an administrator pasted it (spec/v2/auth-header.json).
     *
     * @throws SupertextException missing_api_key for a blank key
     */
    public static function authHeader(#[\SensitiveParameter] string $apiKey): string
    {
        $key = trim((string) preg_replace('/^Bearer(?:[ \t\n\r\f]+|$)/i', '', trim($apiKey, " \t\n\r\f")), " \t\n\r\f");
        if ($key === '') {
            throw new SupertextException(SupertextException::MISSING_API_KEY);
        }

        return 'Bearer ' . $key;
    }

    /** SHA-256 (lower-case hex) of the key as authHeader() sends it; '' for a blank key. */
    public static function apiKeyFingerprint(#[\SensitiveParameter] ?string $apiKey): string
    {
        try {
            return hash('sha256', substr(self::authHeader($apiKey ?? ''), \strlen('Bearer ')));
        } catch (SupertextException) {
            return '';
        }
    }

    /**
     * Splits segments into requests (spec/v2/batching.json): a list of [kind, keys], kind 'text',
     * 'html' or 'file'. Keys are the array keys of $segments.
     *
     * @template K of array-key
     *
     * @param array<K, Segment> $segments
     *
     * @return list<array{0: 'text'|'html'|'file', 1: list<K>}>
     */
    public static function planRequests(array $segments, int $maxCharacters = self::DEFAULT_MAX_TEXT_CHARACTERS): array
    {
        $plain = [];
        $html = [];
        $oversized = [];
        foreach ($segments as $key => $segment) {
            if ($segment->isBlank()) {
                continue;
            }
            $length = Utf8::length($segment->text);
            if ($length > $maxCharacters) {
                $oversized[$key] = $segment;
            } elseif ($segment->html) {
                $html[$key] = $length;
            } else {
                $plain[$key] = $length;
            }
        }
        $out = [];
        foreach (self::split($plain, $maxCharacters) as $keys) {
            $out[] = ['text', $keys];
        }
        foreach (self::split($html, $maxCharacters) as $keys) {
            $out[] = ['html', $keys];
        }
        foreach (V1Client::batches($oversized) as $batch) {
            $out[] = ['file', array_keys($batch)];
        }

        return $out;
    }

    /**
     * @template K of array-key
     *
     * @param array<K, int> $lengths
     *
     * @return list<list<K>>
     */
    private static function split(array $lengths, int $maxCharacters): array
    {
        $out = [];
        $current = [];
        $size = 0;
        foreach ($lengths as $key => $length) {
            if ($current !== [] && $size + $length > $maxCharacters) {
                $out[] = $current;
                $current = [];
                $size = 0;
            }
            $current[] = $key;
            $size += $length;
        }
        if ($current !== []) {
            $out[] = $current;
        }

        return $out;
    }

    /** The Content-Type for a file name's extension (the formats the API takes); else application/octet-stream. */
    public static function contentTypeFor(string $filename): string
    {
        $dot = strrpos($filename, '.');

        return $dot === false ? 'application/octet-stream' : (self::TYPES[strtolower(substr($filename, $dot + 1))] ?? 'application/octet-stream');
    }

    /** The file name of a Content-Disposition header (filename*=UTF-8''… preferred). */
    public static function filenameFrom(?string $disposition): ?string
    {
        if ($disposition === null || $disposition === '') {
            return null;
        }
        if (preg_match("/filename\\*\\s*=\\s*UTF-8''([^;]+)/i", $disposition, $m) === 1) {
            $name = rawurldecode(trim($m[1]));
            if (preg_match('//u', $name) === 1) {
                return $name;
            }
        }
        if (preg_match('/filename\s*=\s*(?:"([^"]*)"|([^;\s]+))/i', $disposition, $m) === 1) {
            return ($m[2] ?? '') !== '' ? $m[2] : $m[1];
        }

        return null;
    }
}
