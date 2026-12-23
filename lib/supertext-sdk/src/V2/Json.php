<?php

declare(strict_types=1);

namespace Supertext\ContaoTranslation\Sdk\V2;

/** @internal Reads the API's JSON: fields only count with the documented types. */
final class Json
{
    private function __construct()
    {
    }

    public static function object(mixed $value): \stdClass
    {
        return $value instanceof \stdClass ? $value : new \stdClass();
    }

    public static function parse(string $body): \stdClass
    {
        return self::object(json_decode($body));
    }

    public static function text(\stdClass $o, string $name): string
    {
        $v = $o->{$name} ?? null;

        return \is_string($v) ? $v : '';
    }

    public static function textOrNull(\stdClass $o, string $name): ?string
    {
        $v = $o->{$name} ?? null;

        return \is_string($v) && $v !== '' ? $v : null;
    }

    public static function intOrNull(\stdClass $o, string $name): ?int
    {
        $v = $o->{$name} ?? null;

        return \is_int($v) ? $v : null;
    }

    public static function numberOrNull(\stdClass $o, string $name): ?float
    {
        $v = $o->{$name} ?? null;

        return \is_int($v) || \is_float($v) ? (float) $v : null;
    }

    /** @return list<string> */
    public static function strings(\stdClass $o, string $name): array
    {
        $v = $o->{$name} ?? null;

        return \is_array($v) ? array_values(array_filter($v, '\is_string')) : [];
    }

    /** @return array<string, string>|null */
    public static function stringMap(\stdClass $o, string $name): ?array
    {
        $v = $o->{$name} ?? null;
        if (!$v instanceof \stdClass) {
            return null;
        }
        $out = [];
        foreach ((array) $v as $key => $value) {
            if (\is_string($value)) {
                $out[(string) $key] = $value;
            }
        }

        return $out;
    }

    /** @return array<string, float> */
    public static function prices(\stdClass $o): array
    {
        $out = [];
        foreach ((array) self::object($o->prices ?? null) as $key => $value) {
            if (\is_int($value) || \is_float($value)) {
                $out[(string) $key] = (float) $value;
            }
        }

        return $out;
    }

    /** @return array<string, mixed> */
    public static function toArray(\stdClass $o): array
    {
        $out = [];
        foreach ((array) $o as $key => $value) {
            $out[(string) $key] = $value instanceof \stdClass ? self::toArray($value) : (\is_array($value) ? self::listToArray($value) : $value);
        }

        return $out;
    }

    /**
     * @param array<mixed> $list
     *
     * @return array<mixed>
     */
    private static function listToArray(array $list): array
    {
        return array_map(static fn ($v) => $v instanceof \stdClass ? self::toArray($v) : (\is_array($v) ? self::listToArray($v) : $v), $list);
    }
}
