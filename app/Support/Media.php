<?php

namespace App\Support;

/**
 * Media eksternal (Pexels / Wikimedia) dengan salinan lokal.
 *
 * `php artisan desanur:media-lokal` mengunduh semua foto & video eksternal ke public/media.
 * Selama salinan lokal ada, halaman memakai file lokal (cepat, tetap tampil walau situs
 * sumber diblokir jaringan kampus). Bila belum diunduh, URL asli tetap dipakai.
 */
class Media
{
    public const DIR = 'media';

    public static function url(?string $url): ?string
    {
        if (! $url || ! self::isExternal($url)) {
            return $url;
        }
        $local = self::localPath($url);

        return is_file(public_path($local)) ? asset($local) : $url;
    }

    public static function isExternal(string $url): bool
    {
        return str_starts_with($url, 'http://') || str_starts_with($url, 'https://') || str_starts_with($url, '//');
    }

    /** Nama file lokal tetap untuk satu URL (mis. media/3f2a9c1e5b7d.jpg). */
    public static function localPath(string $url, ?string $extension = null): string
    {
        $extension ??= self::guessExtension($url);

        return self::DIR.'/'.substr(sha1($url), 0, 16).'.'.$extension;
    }

    public static function guessExtension(string $url): string
    {
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));
        foreach (['mp4', 'webm', 'png', 'webp', 'jpeg', 'jpg'] as $ext) {
            if (str_ends_with($path, '.'.$ext)) {
                return $ext === 'jpeg' ? 'jpg' : $ext;
            }
        }

        return 'jpg';
    }
}
