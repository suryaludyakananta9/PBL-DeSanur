<?php

namespace App\Support\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;

/**
 * Penyusun header Content-Security-Policy (CSP).
 *
 * Inti perlindungan XSS di sisi browser:
 * - skrip hanya boleh dari situs ini, host pihak ketiga yang dipakai, atau skrip inline ber-nonce;
 * - atribut event inline (onerror=, onclick=) diblokir;
 * - <base>, <object>, dan pengiriman form ke situs lain diblokir;
 * - halaman tidak dapat dimuat di iframe situs lain (clickjacking).
 */
class ContentSecurityPolicy
{
    public static function header(Request $request): string
    {
        $h = config('security.csp.hosts');
        $nonce = Vite::cspNonce();
        $dev = self::viteDevServer();

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => array_merge(["'self'"], $nonce ? ["'nonce-{$nonce}'"] : [], $h['translate'], $dev),
            'script-src-attr' => ["'none'"],
            'style-src' => array_merge(["'self'", "'unsafe-inline'"], $h['fonts_css'], $h['translate'], $dev),
            'img-src' => array_merge(["'self'", 'data:', 'blob:', 'https:'], $dev),
            'font-src' => array_merge(["'self'", 'data:'], $h['fonts'], $dev),
            'media-src' => array_merge(["'self'", 'blob:'], $h['media'], $dev),
            'connect-src' => array_merge(["'self'"], $h['translate'], $h['tiles'], $dev, self::devSockets($dev)),
            'frame-src' => $h['translate'],
            'worker-src' => ["'self'", 'blob:'],
            'manifest-src' => ["'self'"],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'self'"],
        ];

        $parts = [];
        foreach ($directives as $name => $values) {
            $parts[] = $name.' '.implode(' ', array_unique($values));
        }
        if ($request->isSecure()) {
            $parts[] = 'upgrade-insecure-requests';
        }
        $parts[] = 'report-uri '.url(config('security.csp.report_uri'));

        return implode('; ', $parts);
    }

    /** Mode pengembangan: `npm run dev` sedang berjalan (ada file public/hot). */
    public static function devServerRunning(): bool
    {
        return is_file(public_path('hot'));
    }

    /**
     * Saat `npm run dev`, izinkan server Vite (dibaca dari public/hot).
     * Alamat IPv6 seperti http://[::1]:5173 tidak bisa ditulis di CSP, jadi dipakai juga
     * localhost & 127.0.0.1 pada port yang sama; selain itu, di mode dev CSP hanya melapor
     * (lihat SecurityHeaders) agar tampilan tidak pernah rusak saat pengembangan.
     */
    private static function viteDevServer(): array
    {
        if (! self::devServerRunning()) {
            return [];
        }
        $url = rtrim(trim((string) @file_get_contents(public_path('hot'))), '/');
        $port = parse_url($url, PHP_URL_PORT) ?: 5173;
        $scheme = parse_url($url, PHP_URL_SCHEME) === 'https' ? 'https' : 'http';
        $sources = ["{$scheme}://localhost:{$port}", "{$scheme}://127.0.0.1:{$port}"];
        if (preg_match('#^https?://[A-Za-z0-9.\-]+(:\d+)?$#', $url)) {
            $sources[] = $url;
        }

        return array_values(array_unique($sources));
    }

    private static function devSockets(array $dev): array
    {
        return array_map(fn ($u) => preg_replace('#^http#', 'ws', $u), $dev);
    }
}
