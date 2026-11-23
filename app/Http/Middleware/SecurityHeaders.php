<?php

namespace App\Http\Middleware;

use App\Support\Security\ContentSecurityPolicy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan HTTP untuk seluruh halaman (KNF-01).
 *
 * - Content-Security-Policy  : batasi sumber skrip/gaya/gambar; skrip inline wajib nonce (xss, browser_security).
 * - X-Frame-Options          : cegah clickjacking (frame-ancestors untuk browser lama).
 * - X-Content-Type-Options   : browser tidak menebak MIME (insecure_file_uploads, header_injection).
 * - Referrer-Policy          : alamat lengkap tidak dikirim ke situs lain (information_disclosure).
 * - Permissions-Policy       : kamera/mikrofon/pembayaran mati; lokasi hanya untuk situs ini (Trip Planner).
 * - Cross-Origin-Opener-Policy: jendela lain tidak bisa memegang referensi ke halaman ini (browser_security / XS-Leaks).
 * - Cross-Origin-Resource-Policy: aset tidak dapat disematkan oleh situs lain.
 * - Strict-Transport-Security: paksa HTTPS bila situs berjalan di HTTPS.
 * - X-Powered-By dihapus     : versi PHP tidak dibocorkan (information_disclosure).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Nonce acak per permintaan, dipakai @vite, Livewire, dan skrip inline di Blade.
        Vite::useCspNonce();

        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), payment=(), usb=(), magnetometer=(), gyroscope=(), geolocation=(self)');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set('Cross-Origin-Resource-Policy', 'same-site');
        $headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $headers->remove('X-Powered-By');
        $headers->remove('Server');
        if (function_exists('header_remove') && ! headers_sent()) {
            header_remove('X-Powered-By');
        }

        $mode = config('security.csp.mode', 'enforce');
        // Saat `npm run dev` (file public/hot ada), CSP hanya melapor agar server Vite
        // (termasuk alamat IPv6 [::1] di Windows) tidak terblokir. Build produksi tetap enforce.
        if ($mode === 'enforce' && ContentSecurityPolicy::devServerRunning()) {
            $mode = 'report';
        }
        if ($mode !== 'off' && $this->isHtml($response)) {
            $name = $mode === 'report' ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
            $headers->set($name, ContentSecurityPolicy::header($request));
        }

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function isHtml(Response $response): bool
    {
        $type = (string) $response->headers->get('Content-Type');

        return $type === '' || str_contains($type, 'text/html');
    }
}
