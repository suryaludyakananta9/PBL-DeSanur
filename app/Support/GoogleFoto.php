<?php

namespace App\Support;

use App\Models\Destination;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Foto asli tempat dari Google Maps lewat Places API (New) resmi.
 *
 * Dipakai hanya untuk destinasi yang belum punya foto sendiri (foto tim / Wikimedia).
 * Gambar tidak disalin ke server: browser diarahkan ke URL foto dari Google, dan nama
 * fotografer (authorAttributions) selalu ditampilkan sesuai kebijakan Google Maps Platform.
 * Tanpa GOOGLE_PLACES_API_KEY fitur ini mati dan halaman menampilkan "Foto asli menyusul".
 */
class GoogleFoto
{
    public static function aktif(): bool
    {
        return filled(config('desanur.google_places_key'));
    }

    /** URL gambar (rute aplikasi) untuk foto ke-$n sebuah destinasi. */
    public static function url(Destination $d, int $n = 0): string
    {
        return route('foto.google', ['slug' => $d->slug, 'n' => $n]);
    }

    /**
     * Daftar foto: [['name' => 'places/.../photos/...', 'author' => 'Nama'], ...] maks. 4.
     * Disimpan di cache 12 jam agar hemat kuota (nama foto boleh disimpan sementara).
     */
    public static function daftar(Destination $d): array
    {
        if (! self::aktif()) {
            return [];
        }

        return Cache::remember('gfoto:v1:'.$d->slug, now()->addHours(12), function () use ($d) {
            try {
                $body = ['textQuery' => $d->name.' Sanur Bali', 'maxResultCount' => 1, 'languageCode' => 'id'];
                if ($d->hasCoordinates()) {
                    $body['locationBias'] = ['circle' => ['center' => ['latitude' => (float) $d->latitude, 'longitude' => (float) $d->longitude], 'radius' => 300.0]];
                }
                $res = Http::timeout(8)->withHeaders([
                    'X-Goog-Api-Key' => config('desanur.google_places_key'),
                    'X-Goog-FieldMask' => 'places.id,places.photos',
                ])->post('https://places.googleapis.com/v1/places:searchText', $body);

                if (! $res->ok()) {
                    return [];
                }

                return collect($res->json('places.0.photos', []))->take(4)->map(fn ($p) => [
                    'name' => (string) ($p['name'] ?? ''),
                    'author' => (string) ($p['authorAttributions'][0]['displayName'] ?? 'Google Maps'),
                ])->filter(fn ($p) => $p['name'] !== '')->values()->all();
            } catch (Throwable) {
                return [];
            }
        });
    }

    /** URL gambar Google (berumur pendek) untuk satu foto, atau null. */
    public static function media(string $photoName): ?string
    {
        return Cache::remember('gfoto:media:'.sha1($photoName), now()->addMinutes(50), function () use ($photoName) {
            try {
                $res = Http::timeout(8)->get('https://places.googleapis.com/v1/'.$photoName.'/media', [
                    'key' => config('desanur.google_places_key'),
                    'maxWidthPx' => 1600,
                    'skipHttpRedirect' => 'true',
                ]);

                return $res->ok() ? $res->json('photoUri') : null;
            } catch (Throwable) {
                return null;
            }
        });
    }
}
