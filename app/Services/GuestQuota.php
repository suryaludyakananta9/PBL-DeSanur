<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Kuota pemakaian fitur untuk Pengunjung (belum login).
 *
 * Pengunjung masih dapat memakai Rekomendasi (UC-07), tetapi dengan jumlah
 * terbatas per hari (Generate Trip Planner wajib login, lihat TripPlannerController). Setelah kuota
 * habis, Pengunjung diarahkan untuk Login / Registrasi sebagai Wisatawan.
 * Wisatawan dan Admin yang sudah login tidak dibatasi kuota ini.
 *
 * Dua lapis penghitung:
 *  - per sesi browser  : batas utama yang ditampilkan ke pengguna (disimpan di
 *                        session, sehingga ikut terbawa saat ID sesi diperbarui);
 *  - per alamat IP     : batas cadangan agar kuota tidak bisa diakali dengan
 *                        menghapus cookie / membuka jendela penyamaran.
 */
class GuestQuota
{
    public function __construct(private Request $request) {}

    /** Fitur yang dikenal, sesuai kunci di config('desanur.guest_limits'). */
    public function limit(string $feature): int
    {
        return (int) config("desanur.guest_limits.{$feature}.per_session", 0);
    }

    /** Kuota hanya berlaku untuk pengunjung yang belum login. */
    public function applies(string $feature): bool
    {
        return config('desanur.guest_limits.enabled', true)
            && $this->request->user() === null
            && $this->limit($feature) > 0;
    }

    /** Jumlah pemakaian dalam sesi ini (penghitung disimpan di session, berlaku 24 jam). */
    public function used(string $feature): int
    {
        $entry = $this->sessionEntry($feature);

        return $entry ? (int) $entry['count'] : 0;
    }

    /** Sisa kuota hari ini, atau null bila tidak dibatasi (sudah login). */
    public function remaining(string $feature): ?int
    {
        if (! $this->applies($feature)) {
            return null;
        }

        if (RateLimiter::tooManyAttempts($this->ipKey($feature), $this->ipLimit($feature))) {
            return 0;
        }

        return max(0, $this->limit($feature) - $this->used($feature));
    }

    public function exhausted(string $feature): bool
    {
        return $this->remaining($feature) === 0;
    }

    /** Catat satu pemakaian (dipanggil hanya bila fitur berhasil menghasilkan output). */
    public function hit(string $feature): void
    {
        if (! $this->applies($feature)) {
            return;
        }

        $decay = $this->decay();
        if ($this->request->hasSession()) {
            $entry = $this->sessionEntry($feature) ?? ['count' => 0, 'reset_at' => time() + $decay];
            $entry['count']++;
            $this->request->session()->put("guest_quota.{$feature}", $entry);
        }
        RateLimiter::hit($this->ipKey($feature), $decay);
    }

    /** Ringkasan untuk tampilan: ['limit' => 3, 'remaining' => 2] atau null bila sudah login. */
    public function summary(string $feature): ?array
    {
        $remaining = $this->remaining($feature);

        return $remaining === null ? null : ['limit' => $this->limit($feature), 'remaining' => $remaining];
    }

    /** Setelah login / registrasi, pengguna dikembalikan ke halaman fitur ini. */
    public function rememberReturnTo(string $url): void
    {
        if ($this->request->hasSession()) {
            $this->request->session()->put('url.intended', $url);
        }
    }

    private function ipLimit(string $feature): int
    {
        return (int) config("desanur.guest_limits.{$feature}.per_ip", $this->limit($feature) * 10);
    }

    private function decay(): int
    {
        return (int) config('desanur.guest_limits.decay_seconds', 86400);
    }

    /** Penghitung sesi yang masih berlaku; null bila belum ada atau sudah lewat 24 jam. */
    private function sessionEntry(string $feature): ?array
    {
        if (! $this->request->hasSession()) {
            return null;
        }
        $entry = $this->request->session()->get("guest_quota.{$feature}");
        if (! is_array($entry) || ! isset($entry['count'], $entry['reset_at']) || $entry['reset_at'] <= time()) {
            return null;
        }

        return $entry;
    }

    private function ipKey(string $feature): string
    {
        return 'guest-quota:'.$feature.':ip:'.hash('sha256', (string) $this->request->ip());
    }
}
