<?php

namespace App\Support;

/** Format angka sesuai bahasa tampilan (id: Rp150.000 · 1,2 km | en: Rp150,000 · 1.2 km). */
class Format
{
    public static function rupiah(float|int|string $value): string
    {
        return 'Rp'.number_format((float) $value, 0, self::decimal(), self::thousands());
    }

    public static function km(float|int|string $value): string
    {
        return number_format((float) $value, 1, self::decimal(), self::thousands());
    }

    /** Jam "08.00" (penulisan Indonesia) menjadi "08:00" pada bahasa Inggris. */
    public static function time(string $value): string
    {
        return app()->isLocale('id') ? $value : preg_replace('/\b(\d{1,2})\.(\d{2})\b/', '$1:$2', $value);
    }

    private static function decimal(): string
    {
        return app()->isLocale('id') ? ',' : '.';
    }

    private static function thousands(): string
    {
        return app()->isLocale('id') ? '.' : ',';
    }
}
