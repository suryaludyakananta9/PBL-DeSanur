<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menetapkan bahasa tampilan sebelum halaman dirender (lihat App\Support\Locale).
 * Bahasa sudah ditentukan di server, jadi tidak ada kedipan bahasa lain saat halaman dibuka.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $lang = Locale::boot($request);
        View::share('desanurLang', $lang);

        $response = $next($request);

        // Isi halaman berbeda per bahasa: beri tahu cache/proxy.
        $response->headers->set('Content-Language', $lang['locale']);
        $vary = array_filter(array_map('trim', explode(',', (string) $response->headers->get('Vary'))));
        foreach (['Accept-Language', 'Cookie'] as $h) {
            if (! in_array($h, $vary, true)) {
                $vary[] = $h;
            }
        }
        $response->headers->set('Vary', implode(', ', $vary));

        return $response;
    }
}
