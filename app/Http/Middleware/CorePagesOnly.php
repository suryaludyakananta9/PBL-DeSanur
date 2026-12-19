<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mode sementara: hanya Beranda, Login, dan Registrasi yang bisa dibuka.
 * Aktif bila DESANUR_CORE_PAGES_ONLY=true di .env. Halaman lain tidak dihapus,
 * hanya dialihkan kembali ke Beranda.
 */
class CorePagesOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('desanur.core_pages_only')) {
            return $next($request);
        }

        $name = (string) $request->route()?->getName();

        // Route yang diizinkan + permintaan internal Livewire.
        if (in_array($name, config('desanur.core_routes'), true) || Str::contains($name, 'livewire')) {
            return $next($request);
        }

        return redirect()->route('home')->with('error', 'Halaman ini belum dibuat.');
    }
}
