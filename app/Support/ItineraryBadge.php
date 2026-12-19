<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Notifikasi angka di avatar akun: jumlah itinerary yang disimpan sejak
 * Wisatawan terakhir membuka halaman "Itinerary Saya".
 *
 * Waktu terakhir dilihat disimpan di cache (CACHE_STORE=database, permanen),
 * jadi struktur tabel SRS tidak berubah. Bila cache dikosongkan, hitungan mulai
 * lagi dari nol (tidak ada notifikasi palsu).
 */
class ItineraryBadge
{
    private static function key(User $user): string
    {
        return 'itinerary-seen:'.$user->id;
    }

    /** Kapan Wisatawan terakhir melihat daftar itinerary-nya. */
    public static function seenAt(User $user): CarbonImmutable
    {
        $ts = Cache::get(self::key($user));
        if ($ts === null) {
            // Pertama kali: itinerary lama tidak dihitung sebagai "baru".
            $ts = now()->getTimestamp();
            Cache::forever(self::key($user), $ts);
        }

        return CarbonImmutable::createFromTimestamp((int) $ts);
    }

    public static function unseen(User $user): int
    {
        return $user->itineraries()->where('created_at', '>', self::seenAt($user))->count();
    }

    public static function markSeen(User $user): void
    {
        Cache::forever(self::key($user), now()->getTimestamp());
    }
}
