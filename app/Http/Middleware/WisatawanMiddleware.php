<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Fitur personal (Favorit, Review, Itinerary, Profil) hanya untuk role wisatawan. */
class WisatawanMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isWisatawan()) {
            if ($request->user()?->isAdmin()) {
                return redirect()->route('admin.dashboard')->with('error', __('Fitur ini khusus akun Wisatawan.'));
            }
            abort(403, __('Fitur khusus Wisatawan.'));
        }

        return $next($request);
    }
}
