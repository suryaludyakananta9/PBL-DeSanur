<?php

namespace App\Support;

/**
 * Konten dari basis data (nama/deskripsi destinasi, kategori, fasilitas) dalam bahasa tampilan.
 *
 * Konten ditulis Admin dalam Bahasa Indonesia (sesuai SRS: struktur tabel tidak berubah).
 * Versi Inggris disimpan di lang/en/content.php, dikunci dengan sidik teks asli ("src").
 * Bila Admin mengubah teks Indonesia, sidiknya tidak cocok lagi sehingga halaman Inggris
 * menampilkan teks Indonesia terbaru (tidak pernah menampilkan terjemahan yang sudah usang).
 */
class Content
{
    public static function get(string $group, ?string $key, string $field, ?string $source): ?string
    {
        if ($source === null || $source === '' || $key === null || app()->isLocale('id')) {
            return $source;
        }

        $entry = trans("content.{$group}.{$key}");
        if (! is_array($entry) || ! isset($entry[$field]) || ! is_string($entry[$field])) {
            return $source;
        }

        $expected = $entry['src'][$field] ?? null;
        if ($expected !== null && $expected !== self::hash($source)) {
            return $source;
        }

        return $entry[$field];
    }

    /**
     * Kunci (slug) yang nama/deskripsi terjemahannya memuat kata kunci. Dipakai pencarian
     * agar pengunjung berbahasa Inggris bisa mencari "beach", "temple", dst.
     */
    public static function matchingKeys(string $group, string $keyword): array
    {
        $keyword = mb_strtolower(trim($keyword));
        if ($keyword === '' || app()->isLocale('id')) {
            return [];
        }
        $entries = trans("content.{$group}");
        if (! is_array($entries)) {
            return [];
        }

        return collect($entries)
            ->filter(fn ($e) => is_array($e) && str_contains(mb_strtolower(($e['name'] ?? '').' '.($e['description'] ?? '')), $keyword))
            ->keys()->all();
    }

    /** Jam operasional: frasa lengkap dari kamus, lalu penggantian kata umum + format jam. */
    public static function hours(?string $value): ?string
    {
        if ($value === null || $value === '' || app()->isLocale('id')) {
            return $value;
        }

        $exact = trans('content.hours.exact');
        if (is_array($exact) && isset($exact[$value])) {
            return $exact[$value];
        }

        $words = trans('content.hours.words');
        $text = $value;
        if (is_array($words) && $words) {
            // Hanya kata utuh yang diganti (mis. "jam" tidak mengubah "jamu"), frasa terpanjang lebih dulu.
            uksort($words, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
            $pattern = '/(?<![\p{L}])('.implode('|', array_map(fn ($w) => preg_quote($w, '/'), array_keys($words))).')(?![\p{L}])/u';
            $text = (string) preg_replace_callback($pattern, fn ($m) => $words[$m[1]], $value);
        }

        return Format::time($text);
    }

    /** Sidik pendek teks asli (spasi dirapikan). */
    public static function hash(string $text): string
    {
        return substr(md5(trim((string) preg_replace('/\s+/u', ' ', $text))), 0, 10);
    }
}
