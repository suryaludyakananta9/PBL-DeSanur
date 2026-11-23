<?php

namespace App\Providers;

use App\Support\Security\SecurityLog;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Keamanan (KNF-01) --------------------------------------------------
        // Di server produksi, seluruh tautan memakai HTTPS.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Parameter ID pada URL hanya menerima angka (input lain langsung 404, tidak sampai ke query).
        Route::patterns(['destination' => '[0-9]+', 'itinerary' => '[0-9]+', 'image' => '[0-9]+', 'category' => '[0-9]+', 'review' => '[0-9]+']);

        $this->configureRateLimiting();
        $this->configureSecurityLogging();
    }

    /** Peristiwa autentikasi dicatat ke log keamanan (OWASP A09). */
    private function configureSecurityLogging(): void
    {
        Event::listen(Login::class, fn (Login $e) => SecurityLog::event('login_success', ['user_id' => $e->user->getAuthIdentifier(), 'role' => $e->user->role ?? null], 'info'));
        Event::listen(Logout::class, fn (Logout $e) => SecurityLog::event('logout', ['user_id' => $e->user?->getAuthIdentifier()], 'info'));
        Event::listen(Lockout::class, fn (Lockout $e) => SecurityLog::event('lockout', [], 'warning', $e->request));
    }

    /**
     * Pembatasan jumlah permintaan (anti brute force & spam). Nilai di config/desanur.php -> rate_limits.
     * Login dibatasi langsung di App\Http\Requests\Auth\LoginRequest (per email + IP).
     */
    private function configureRateLimiting(): void
    {
        $limits = config('desanur.rate_limits');
        $message = fn (string $what) => function (Request $request, array $headers) use ($what) {
            $seconds = $headers['Retry-After'] ?? 60;
            SecurityLog::event('rate_limited', ['limiter' => $what], 'notice', $request);
            $text = __('Terlalu banyak :what. Coba lagi dalam :seconds detik.', ['what' => __($what), 'seconds' => $seconds]);

            return $request->expectsJson()
                ? response()->json(['message' => $text], 429, $headers)
                : back()->with('error', $text)->withInput($request->except(['password', 'password_confirmation', 'current_password']));
        };

        RateLimiter::for('register', fn (Request $r) => Limit::perMinute($limits['register'])->by($r->ip())->response($message('percobaan registrasi')));
        RateLimiter::for('review', fn (Request $r) => Limit::perMinute($limits['review'])->by($r->user()?->id ?: $r->ip())->response($message('review dikirim')));
        RateLimiter::for('personal', fn (Request $r) => Limit::perMinute($limits['personal'])->by($r->user()?->id ?: $r->ip())->response($message('permintaan')));
        RateLimiter::for('planner', fn (Request $r) => Limit::perMinute($limits['planner'])->by($r->ip())->response($message('permintaan Trip Planner')));
        RateLimiter::for('global', fn (Request $r) => Limit::perMinute((int) config('security.global_rate_limit'))->by($r->ip()));
        RateLimiter::for('csp-report', fn (Request $r) => Limit::perMinute(20)->by($r->ip())->response(fn () => response()->noContent()));
        RateLimiter::for('admin', fn (Request $r) => Limit::perMinute($limits['admin'])->by($r->user()?->id ?: $r->ip())->response($message('perubahan data')));
    }
}
