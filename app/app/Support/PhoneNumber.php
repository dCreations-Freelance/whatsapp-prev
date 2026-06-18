<?php

namespace App\Support;

class PhoneNumber
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        $hasPlus = str_starts_with($trimmed, '+');

        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if ($digits === '') {
            return null;
        }

        return $hasPlus ? '+'.$digits : $digits;
    }

    public static function digits(?string $value): ?string
    {
        $normalized = self::normalize($value);

        if ($normalized === null) {
            return null;
        }

        return ltrim($normalized, '+');
    }

    public static function matches(?string $a, ?string $b): bool
    {
        $left = self::digits($a);
        $right = self::digits($b);

        if ($left === null || $right === null) {
            return false;
        }

        return $left === $right;
    }
}
