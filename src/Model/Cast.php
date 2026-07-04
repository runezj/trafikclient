<?php

declare(strict_types=1);

namespace Runezj\TrafikClient\Model;

/**
 * Small internal helpers for reading loosely-typed decoded JSON into
 * strongly-typed model properties. Missing keys and JSON nulls both
 * yield null so partial payloads never fatal.
 *
 * @internal
 */
final class Cast
{
    /** @param array<string, mixed> $data */
    public static function nullableString(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return $value === null ? null : (string) $value;
    }

    /** @param array<string, mixed> $data */
    public static function string(array $data, string $key): string
    {
        return (string) ($data[$key] ?? '');
    }

    /** @param array<string, mixed> $data */
    public static function nullableInt(array $data, string $key): ?int
    {
        $value = $data[$key] ?? null;

        return $value === null ? null : (int) $value;
    }

    /** @param array<string, mixed> $data */
    public static function int(array $data, string $key): int
    {
        return (int) ($data[$key] ?? 0);
    }

    /** @param array<string, mixed> $data */
    public static function nullableFloat(array $data, string $key): ?float
    {
        $value = $data[$key] ?? null;

        return $value === null ? null : (float) $value;
    }

    /** @param array<string, mixed> $data */
    public static function float(array $data, string $key): float
    {
        return (float) ($data[$key] ?? 0.0);
    }

    /** @param array<string, mixed> $data */
    public static function nullableBool(array $data, string $key): ?bool
    {
        $value = $data[$key] ?? null;

        return $value === null ? null : (bool) $value;
    }
}
