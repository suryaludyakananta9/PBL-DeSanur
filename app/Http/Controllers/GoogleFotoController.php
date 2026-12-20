<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Support\GoogleFoto;

/** Mengarahkan browser ke foto asli tempat dari Google Maps (lihat App\Support\GoogleFoto). */
class GoogleFotoController extends Controller
{
    public function show(string $slug, int $n)
    {
        $destination = Destination::published()->where('slug', $slug)->firstOrFail();
        $photo = GoogleFoto::daftar($destination)[$n] ?? null;
        $uri = $photo ? GoogleFoto::media($photo['name']) : null;

        // Hanya URL https dari Google yang diikuti; selain itu gambar "Foto asli menyusul".
        if (! $uri || ! preg_match('#^https://lh[3-6]\.googleusercontent\.com/#i', $uri)) {
            return redirect()->to(asset(config('desanur.fallback_image')));
        }

        return redirect()->away($uri)->header('Cache-Control', 'public, max-age=1800');
    }
}
