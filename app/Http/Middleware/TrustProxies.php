<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;

/**
 * Proxy tepercaya dibaca dari config('security.trusted_proxies') saat permintaan berjalan,
 * bukan lewat env() di bootstrap/app.php. Dengan begitu nilainya tetap terbaca setelah
 * `php artisan config:cache` di server produksi (env() bernilai null setelah config di-cache).
 */
class TrustProxies extends Middleware
{
    protected function proxies()
    {
        $configured = config('security.trusted_proxies', []);

        return $configured ?: parent::proxies();
    }
}
