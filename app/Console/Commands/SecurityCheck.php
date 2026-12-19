<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * php artisan desanur:security-check
 *
 * Audit konfigurasi sebelum dipublikasikan (security misconfiguration / OWASP A02, A04, A07).
 * Kode keluar 1 bila ada temuan berstatus GAGAL, sehingga bisa dipakai di CI.
 */
class SecurityCheck extends Command
{
    protected $signature = 'desanur:security-check {--production : Periksa dengan standar server produksi walaupun APP_ENV bukan production}';

    protected $description = 'Periksa konfigurasi keamanan DeSanur (debug, kunci, cookie, HTTPS, CSP, kredensial bawaan, file sensitif).';

    private int $failed = 0;

    public function handle(): int
    {
        $prod = $this->option('production') || app()->isProduction();
        $this->info('Pemeriksaan keamanan DeSanur ('.($prod ? 'standar produksi' : 'standar pengembangan').')');
        $this->newLine();

        $this->check('APP_KEY terisi (enkripsi cookie & sesi)', filled(config('app.key')), true);
        $this->check('APP_DEBUG mati (tidak membocorkan stack trace)', ! config('app.debug'), $prod);
        $this->check('APP_ENV = production', app()->isProduction(), $prod);
        $this->check('APP_URL memakai https://', str_starts_with((string) config('app.url'), 'https://'), $prod);
        $this->check('Cookie sesi hanya dikirim lewat HTTPS (SESSION_SECURE_COOKIE=true)', (bool) config('session.secure'), $prod);
        $this->check('Cookie sesi HttpOnly (tidak terbaca JavaScript)', (bool) config('session.http_only'), true);
        $this->check('Cookie sesi SameSite lax/strict (anti CSRF)', in_array(config('session.same_site'), ['lax', 'strict'], true), true);
        $this->check('Isi sesi dienkripsi (SESSION_ENCRYPT=true)', (bool) config('session.encrypt'), $prod);
        $this->check('Masa sesi ≤ 120 menit', (int) config('session.lifetime') <= 120, false);
        $this->check('Content-Security-Policy aktif (CSP_MODE=enforce)', config('security.csp.mode') === 'enforce', $prod);
        $this->check('Firewall permintaan aktif', (bool) config('security.firewall.enabled'), true);
        $this->check('Livewire tanpa eval (csp_safe)', (bool) config('livewire.csp_safe'), $prod);
        $this->check('Cache bukan "array" (pembatasan login tersimpan antar permintaan)', config('cache.default') !== 'array', true);
        $this->check('Log keamanan terkonfigurasi', is_array(config('logging.channels.security')), true);
        $this->check('File .env tidak berada di folder public', ! file_exists(public_path('.env')), true);
        $this->check('Tidak ada file sensitif di public (.git, .sql, .zip, .bak, phpinfo)', $this->publicIsClean(), true);
        $this->check('public/hot tidak ada (server Vite dev tidak dipakai di produksi)', ! file_exists(public_path('hot')), $prod);
        $this->check('Folder unggahan tidak menjalankan PHP (storage/app/public/.htaccess)', file_exists(storage_path('app/public/.htaccess')), true);

        if (Schema::hasTable('users')) {
            $weak = User::where('role', User::ROLE_ADMIN)->get()->contains(fn ($u) => Hash::check('password', $u->password_hash));
            $this->check('Akun admin tidak memakai password bawaan "password"', ! $weak, $prod);
            $this->check('Hanya satu akun admin (SRS: satu admin utama)', User::where('role', User::ROLE_ADMIN)->count() <= 1, true);
        }

        $this->newLine();
        if ($this->failed) {
            $this->error("{$this->failed} pemeriksaan GAGAL. Perbaiki sebelum dipublikasikan.");

            return self::FAILURE;
        }
        $this->info('Semua pemeriksaan wajib lulus.');

        return self::SUCCESS;
    }

    /** @param bool $required GAGAL bila wajib, PERINGATAN bila tidak */
    private function check(string $label, bool $ok, bool $required): void
    {
        if ($ok) {
            $this->line("  <fg=green>LULUS</>       {$label}");
        } elseif ($required) {
            $this->failed++;
            $this->line("  <fg=red>GAGAL</>       {$label}");
        } else {
            $this->line("  <fg=yellow>PERINGATAN</>  {$label}");
        }
    }

    private function publicIsClean(): bool
    {
        foreach (['.git', '.env.backup', 'phpinfo.php', 'info.php', 'database.sql', 'backup.zip'] as $f) {
            if (file_exists(public_path($f))) {
                return false;
            }
        }

        foreach (['sql', 'bak', 'old', 'zip', 'tar', 'gz', 'swp', 'log'] as $ext) {
            if (glob(public_path('*.'.$ext))) {
                return false;
            }
        }

        return true;
    }
}
