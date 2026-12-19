<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** KNF-01: halaman admin hanya dapat diakses oleh role admin. */
class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isAdmin()) {
            abort(403, __('Akses khusus administrator.'));
        }

        return $next($request);
    }
}
