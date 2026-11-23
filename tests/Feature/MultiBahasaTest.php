<?php

namespace Tests\Feature;

use App\Livewire\Public\Search\SmartSearch;
use App\Models\Destination;
use App\Models\User;
use App\Support\Locale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Multibahasa hybrid:
 *  - Bahasa sistem Indonesia & Inggris dirender langsung oleh server sesuai bahasa perangkat.
 *  - Pilihan bahasa (menu Bahasa / translate browser) disimpan di cookie dan diutamakan.
 *  - Bahasa lain dirender dalam Inggris + Google Translate (target dikirim ke JavaScript).
 */
class MultiBahasaTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.timebox_duration' => 0, 'desanur.locale.detect_device' => true]);
    }

    private function device(string $acceptLanguage)
    {
        return $this->withHeader('Accept-Language', $acceptLanguage);
    }

    public function test_perangkat_bahasa_inggris_langsung_mendapat_halaman_inggris(): void
    {
        $this->device('en-US,en;q=0.9')->get('/')
            ->assertOk()
            ->assertHeader('Content-Language', 'en')
            ->assertSee('<html lang="en"', false)
            ->assertSee('Home')->assertSee('Recommendations')
            ->assertDontSee('Beranda');

        $vary = $this->device('en-US')->get('/explore')->headers->get('Vary');
        $this->assertStringContainsString('Accept-Language', $vary);
        $this->assertStringContainsString('Cookie', $vary);
    }

    public function test_perangkat_bahasa_indonesia_langsung_mendapat_halaman_indonesia(): void
    {
        $this->device('id-ID,id;q=0.9,en;q=0.8')->get('/')
            ->assertOk()
            ->assertHeader('Content-Language', 'id')
            ->assertSee('<html lang="id"', false)
            ->assertSee('Beranda')->assertSee('Rekomendasi');
    }

    public function test_bahasa_lain_tampil_inggris_tanpa_penerjemah_sampai_dipilih(): void
    {
        // Perangkat Jepang: halaman Inggris; browser yang akan menawarkan terjemahan.
        $html = $this->device('ja-JP,ja;q=0.9')->get('/')->assertOk()->assertSee('<html lang="en"', false)->getContent();
        $this->assertStringContainsString('"target":null', $html);

        // Bahasa sistem kedua dalam daftar perangkat tetap diutamakan.
        $this->device('ja-JP,id;q=0.8,en;q=0.5')->get('/')->assertSee('<html lang="id"', false);
    }

    public function test_pilihan_bahasa_lain_dari_translate_browser_diingat(): void
    {
        $html = $this->device('id-ID')->withUnencryptedCookie(Locale::COOKIE, 'ja')->get('/explore')
            ->assertOk()->assertHeader('Content-Language', 'en')
            ->assertSee('<html lang="ja"', false)
            ->getContent();
        $this->assertStringContainsString('"target":"ja"', $html);
        $this->assertStringContainsString("pageLanguage: 'en'", $html);

        // Kode wilayah dinormalkan ke kode Google Translate.
        $this->withUnencryptedCookie(Locale::COOKIE, 'zh-Hant-TW')->get('/')->assertSee('<html lang="zh-TW"', false);
    }

    public function test_pilihan_tersimpan_mengalahkan_bahasa_perangkat(): void
    {
        $this->device('id-ID')->withUnencryptedCookie(Locale::COOKIE, 'en')->get('/')->assertSee('<html lang="en"', false)->assertSee('Home');
        $this->device('en-US')->withUnencryptedCookie(Locale::COOKIE, 'id')->get('/')->assertSee('<html lang="id"', false)->assertSee('Beranda');
    }

    public function test_nilai_cookie_bahasa_yang_tidak_sah_diabaikan(): void
    {
        foreach (['<script>', 'en"onload=x', '../../etc', str_repeat('a', 40)] as $bad) {
            $this->device('id-ID')->withUnencryptedCookie(Locale::COOKIE, $bad)->get('/')
                ->assertOk()->assertSee('<html lang="id"', false)->assertDontSee('<script>"', false);
        }
    }

    public function test_menu_bahasa_mengganti_dan_mengembalikan_ke_bahasa_perangkat(): void
    {
        $this->from('/explore')->get('/bahasa/en')->assertRedirect('/explore')->assertCookie(Locale::COOKIE, 'en', false);
        $this->from('/explore')->get('/bahasa/ja')->assertRedirect('/explore')->assertCookie(Locale::COOKIE, 'ja', false);
        $this->from('/explore')->get('/bahasa/auto')->assertRedirect('/explore')->assertCookieExpired(Locale::COOKIE);
        $this->get('/bahasa/x1')->assertNotFound();
        // Tidak bisa dipakai untuk redirect ke situs lain.
        $this->from('https://evil.example/phish')->get('/bahasa/en')->assertRedirect(route('home'));
    }

    public function test_konten_destinasi_tampil_dalam_bahasa_inggris_dan_aman_dari_terjemahan_usang(): void
    {
        $this->device('en-US')->get('/destinasi/pantai-sanur')
            ->assertOk()->assertSee('Sanur Beach')->assertSee('An iconic beach on Bali')
            ->assertSee('Nature')->assertDontSee('Pantai ikonik');

        // Admin mengubah deskripsi Indonesia: halaman Inggris menampilkan teks terbaru, bukan terjemahan lama.
        Destination::where('slug', 'pantai-sanur')->update(['description' => 'Deskripsi baru dari admin.']);
        $this->device('en-US')->get('/destinasi/pantai-sanur')
            ->assertSee('Sanur Beach')->assertSee('Deskripsi baru dari admin.')->assertDontSee('An iconic beach on Bali');

        // Halaman Indonesia selalu memakai data asli.
        $this->device('id-ID')->get('/destinasi/pantai-sanur')->assertSee('Pantai Sanur');
    }

    public function test_pencarian_bahasa_inggris_mengenali_kata_kunci_inggris(): void
    {
        app()->setLocale('en');
        $component = Livewire::test(SmartSearch::class)->set('q', 'beach');
        $component->assertSee('Sanur Beach')->assertSee('Mertasari Beach');
    }

    public function test_pesan_validasi_dan_rekomendasi_mengikuti_bahasa(): void
    {
        $this->device('en-US')->from('/registrasi')->post('/registrasi', [])
            ->assertSessionHasErrors(['name' => 'Please enter your name.', 'email' => 'Please enter your email.']);

        $this->device('en-US')->get('/rekomendasi?budget=150000&duration=3jam')
            ->assertOk()->assertSee('top recommendations')->assertSee('to visit');

        $this->device('id-ID')->from('/registrasi')->post('/registrasi', [])->assertSessionHasErrors(['name' => 'Nama wajib diisi.']);
    }

    public function test_halaman_pribadi_dan_admin_juga_dwibahasa(): void
    {
        $this->actingAs(User::where('email', 'wisatawan@desanur.id')->first());
        $this->device('en-US')->get('/profil')->assertOk()->assertSee('Profile details')->assertSee('Save Profile');

        $this->actingAs(User::where('email', 'admin@desanur.id')->first());
        $this->device('en-US')->get('/admin')->assertOk()->assertSee('Manage Destinations')->assertSee('<html lang="en"', false);
    }

    public function test_halaman_error_mengikuti_bahasa(): void
    {
        $this->device('en-US')->get('/destinasi/tidak-ada')->assertNotFound()->assertSee('Page not found');
        $this->device('id-ID')->get('/destinasi/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }

    public function test_kamus_inggris_memuat_semua_teks_antarmuka(): void
    {
        $en = json_decode(File::get(lang_path('en.json')), true);
        $this->assertIsArray($en);

        $missing = [];
        $files = array_merge(
            File::allFiles(resource_path('views')),
            File::allFiles(app_path()),
            array_filter(File::allFiles(resource_path('js')), fn ($f) => $f->getFilename() !== 'i18n.js'),
        );
        foreach ($files as $file) {
            $isJs = str_ends_with($file->getFilename(), '.js');
            $pattern = $isJs ? "/\\bt\\('((?:[^'\\\\]|\\\\.)*)'/" : "/(?<![\\w>])(?:__|trans_choice)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/";
            preg_match_all($pattern, $file->getContents(), $m);
            foreach ($m[1] as $key) {
                $key = str_replace("\\'", "'", $key);
                if (! array_key_exists($key, $en)) {
                    $missing[] = $file->getRelativePathname().': '.$key;
                }
            }
        }
        $this->assertSame([], array_values(array_unique($missing)), 'Teks belum ada di lang/en.json');
    }

    public function test_semua_konten_awal_memiliki_terjemahan_inggris(): void
    {
        $this->artisan('desanur:content-hash')->expectsOutputToContain('Semua konten sudah memiliki terjemahan Inggris')->assertSuccessful();
    }
}
