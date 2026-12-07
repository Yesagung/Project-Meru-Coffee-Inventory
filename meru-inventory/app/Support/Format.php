<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

final class Format
{
    public static function date(DateTimeInterface|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return Carbon::parse($value)->format('d/m/Y');
    }

    public static function dateTime(DateTimeInterface|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return Carbon::parse($value)->timezone('Asia/Jakarta')->format('d/m/Y H:i');
    }

    public static function qty(float|int|string|null $value, int $maxDecimals = 3): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $num = round((float) $value, $maxDecimals);
        if (abs($num) < 1e-9) {
            $num = 0.0;
        }

        $formatted = number_format($num, $maxDecimals, ',', '.');
        if (str_contains($formatted, ',')) {
            $formatted = rtrim($formatted, '0');
            $formatted = rtrim($formatted, ',');
        }

        return $formatted;
    }

    public static function signedQty(float|int|string|null $value, int $maxDecimals = 3): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $num = (float) $value;
        $prefix = $num > 0.0000001 ? '+' : '';

        return $prefix.self::qty($num, $maxDecimals);
    }

    public static function normalizeDecimal(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return $trimmed;
        }

        // Convert Indonesian decimal comma to dot when there is no dot, or strip thousand dots if formatted like 1.234,56
        if (str_contains($trimmed, ',') && str_contains($trimmed, '.')) {
            $trimmed = str_replace('.', '', $trimmed);
            $trimmed = str_replace(',', '.', $trimmed);
        } elseif (str_contains($trimmed, ',')) {
            $trimmed = str_replace(',', '.', $trimmed);
        }

        return $trimmed;
    }
}
