<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\PreventBackHistory;
use App\Http\Middleware\RequestFirewall;
use App\Http\Middleware\SafeRedirects;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\WisatawanMiddleware;
use App\Support\Locale;
use App\Support\Security\SecurityLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'wisatawan' => WisatawanMiddleware::class,
        ]);

        // ------------------------------------------------------------------ Keamanan (KNF-01)
        // Lihat docs/KEAMANAN-STRIX.md untuk pemetaan tiap lapisan ke kelas serangan Strix.
        // Firewall berjalan paling awal untuk SEMUA permintaan (sebelum routing).
        $middleware->prepend(RequestFirewall::class); // tolak permintaan cacat, catat pola serangan

        // Bahasa tampilan (ID/EN asli + bahasa lain via Google Translate). Cookie bahasa tidak
        // dienkripsi karena juga ditulis oleh JavaScript saat translate browser terdeteksi;
        // nilainya selalu disaring ketat oleh App\Support\Locale::normalize().
        $middleware->encryptCookies(except: [Locale::COOKIE, 'googtrans']);

        $middleware->web(append: [
            SetLocale::class,      // bahasa ditentukan sebelum halaman dirender
            SecurityHeaders::class,    // CSP ber-nonce, anti clickjacking, nosniff, HSTS
            PreventBackHistory::class, // halaman personal tidak dicache (SC-08)
            SafeRedirects::class,      // tidak ada redirect ke situs lain
            'throttle:global',                              // batas permintaan per IP (anti flood)
        ]);

        // CSRF (csrf): token wajib + pemeriksaan Origin/Sec-Fetch-Site. Laporan CSP dikirim browser tanpa token.
        $middleware->preventRequestForgery(except: ['csp-report']);

        // Header_injection: hanya host di APP_URL yang diterima (di luar mode local).
        $middleware->trustHosts(at: fn () => array_filter([parse_url((string) config('app.url'), PHP_URL_HOST)]), subdomains: false);

        // Header X-Forwarded-* hanya dipercaya dari proxy yang didaftarkan di TRUSTED_PROXIES
        // (mencegah IP palsu untuk mengakali pembatasan login). Dibaca dari config/security.php
        // oleh App\Http\Middleware\TrustProxies agar tetap berlaku setelah `config:cache`.
        $middleware->replace(TrustProxies::class, App\Http\Middleware\TrustProxies::class);

        // Pengguna yang belum login diarahkan ke Login; yang sudah login diarahkan sesuai role.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn ($request) => $request->user()?->isAdmin() ? route('admin.dashboard') : route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Data sensitif tidak pernah ikut dikembalikan ke form saat validasi gagal.
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password']);

        // OWASP A09: penolakan akses, CSRF gagal, dan pembatasan dicatat ke log keamanan.
        $exceptions->render(function (Throwable $e, Request $request) {
            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode()
                : ($e instanceof TokenMismatchException ? 419 : ($e instanceof AuthorizationException ? 403 : null));
            if (in_array($status, [403, 405, 419, 429], true)) {
                SecurityLog::event('http_'.$status, ['reason' => class_basename($e)], $status === 403 ? 'warning' : 'notice', $request);
            }

            return null; // lanjutkan ke tampilan error bawaan (resources/views/errors)
        });
    })->create();
