<?php

namespace Tests\Feature;

use App\Http\Middleware\SafeRedirects;
use App\Livewire\Public\Search\SmartSearch;
use App\Models\Destination;
use App\Models\DestinationImage;
use App\Models\Favorite;
use App\Models\Itinerary;
use App\Models\Review;
use App\Models\User;
use App\Rules\StrongPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Pengujian pertahanan DeSanur terhadap kelas kerentanan yang diuji Strix
 * (strix/skills/vulnerabilities/*.md). Satu metode = satu kelas serangan.
 * Pemetaan lengkap: docs/KEAMANAN-STRIX.md
 */
class StrixSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        // Timebox login (anti timing attack) tidak diperlukan saat pengujian otomatis.
        config(['auth.timebox_duration' => 0]);
    }

    private function wisatawan(): User
    {
        return User::where('email', 'wisatawan@desanur.id')->first();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@desanur.id')->first();
    }

    private function published(): Destination
    {
        return Destination::published()->whereNotNull('latitude')->orderBy('id')->first();
    }

    // ===================================================================== sql_injection
    public function test_sql_injection_pada_semua_input_pencarian_dan_filter(): void
    {
        $total = Destination::count();
        $payloads = ["' OR 1=1 --", "1' UNION SELECT email,password_hash FROM users --", "'; DROP TABLE users; --", '1 AND SLEEP(5)', '") OR ("a"="a'];

        foreach ($payloads as $payload) {
            Livewire::test(SmartSearch::class)->set('q', $payload)->assertOk()->assertDontSee('$2y$'); // tidak ada hash password yang bocor
            Livewire::test(SmartSearch::class)->set('category', $payload)->set('sort', $payload)->assertOk();
            $this->get('/cari?q='.urlencode($payload).'&urut='.urlencode($payload))->assertOk();
            $this->get('/rekomendasi?budget=100000&zone='.urlencode($payload))->assertSessionHasErrors('zone');
            $this->actingAs($this->admin())->get('/admin/destinasi?q='.urlencode($payload))->assertOk();
            $this->get('/destinasi/'.rawurlencode($payload))->assertNotFound();
        }
        auth()->logout();
        $this->assertSame($total, Destination::count());
        $this->assertSame(5, User::count());
    }

    // ============================================================================== xss
    public function test_xss_tersimpan_dan_csp_ber_nonce(): void
    {
        $d = $this->published();
        $payloads = ['<img src=x onerror=alert(1)>', '"><svg onload=alert(1)>', "</textarea><script>alert('x')</script>"];
        foreach ($payloads as $i => $payload) {
            Review::forceCreate(['user_id' => $this->wisatawan()->id, 'destination_id' => $d->id, 'rating' => 5, 'comment' => $payload.' #'.$i, 'status' => 'approved']);
        }
        $html = $this->get("/destinasi/{$d->slug}")->assertOk()->getContent();
        $this->assertStringNotContainsString('<img src=x onerror', $html);
        $this->assertStringNotContainsString('<svg onload', $html);
        $this->assertStringNotContainsString("<script>alert('x')", $html);

        // CSP: skrip inline hanya dengan nonce, atribut event inline diblokir, tanpa unsafe-eval/unsafe-inline pada skrip.
        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src [^;]*'nonce-[A-Za-z0-9+\/=]+'/", $csp);
        $this->assertStringContainsString("script-src-attr 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
        preg_match('/script-src ([^;]*)/', $csp, $m);
        $this->assertStringNotContainsString("'unsafe-inline'", $m[1]);
        $this->assertStringNotContainsString("'unsafe-eval'", $m[1]);
        // Setiap <script> inline di halaman membawa nonce yang sama dengan header.
        preg_match("/'nonce-([^']+)'/", $csp, $n);
        $page = $this->get('/')->getContent();
        preg_match_all('/<script(?![^>]*\bsrc=)(?![^>]*application\/json)[^>]*>/', $page, $tags);
        foreach ($tags[0] as $tag) {
            $this->assertStringContainsString('nonce="', $tag, "Skrip inline tanpa nonce: {$tag}");
        }

        // Skema javascript: ditolak pada semua URL yang disimpan admin.
        $this->actingAs($this->admin())->put("/admin/destinasi/{$d->id}", [
            'category_id' => $d->category_id, 'name' => $d->name, 'status' => 'published',
            'source_url' => 'javascript:alert(document.cookie)', 'image_urls' => 'data:text/html,<script>alert(1)</script>',
        ])->assertSessionHasErrors(['source_url', 'image_urls']);
    }

    // ============================================================================= csrf
    public function test_csrf_form_tanpa_token_ditolak(): void
    {
        // Laravel mematikan cek CSRF saat unit test; aktifkan kembali dengan env selain "testing".
        $this->app['env'] = 'local';
        $this->post('/login', ['email' => 'wisatawan@desanur.id', 'password' => 'password'])->assertStatus(419);
        $this->actingAs($this->wisatawan())->post("/destinasi/{$this->published()->id}/favorit")->assertStatus(419);
        $this->actingAs($this->admin())->delete('/admin/kategori/1')->assertStatus(419);
        $this->assertDatabaseHas('categories', ['id' => 1]);
        // Laporan CSP sengaja tanpa CSRF (dikirim browser otomatis).
        $this->postJson('/csp-report', ['csp-report' => ['blocked-uri' => 'inline']])->assertNoContent();
        $this->app['env'] = 'testing';

        // Cookie sesi: HttpOnly + SameSite.
        $this->assertTrue(config('session.http_only'));
        $this->assertContains(config('session.same_site'), ['lax', 'strict']);
    }

    // ============================================================================= idor
    public function test_idor_objek_milik_pengguna_lain(): void
    {
        $owner = $this->wisatawan();
        $itinerary = Itinerary::createItinerary($owner, 'Rahasia Pemilik', 300);
        $intruder = User::create(['name' => 'Penyusup Satu', 'email' => 'penyusup@test.id', 'password_hash' => 'password']);

        foreach (['get', 'put', 'delete'] as $method) {
            $this->actingAs($intruder)->{$method}("/itinerary-saya/{$itinerary->id}", ['title' => 'Diambil alih'])->assertForbidden();
        }
        $this->actingAs($intruder)->get('/itinerary-saya')->assertDontSee('Rahasia Pemilik');
        // Admin pun tidak membaca data personal wisatawan.
        $this->actingAs($this->admin())->get("/itinerary-saya/{$itinerary->id}")->assertRedirect();

        // Item itinerary tidak boleh menunjuk destinasi draft (objek yang tidak dipublikasikan).
        $draft = Destination::where('status', 'draft')->first();
        $this->actingAs($owner)->put("/itinerary-saya/{$itinerary->id}", ['title' => 'Trip', 'items' => [['id' => $draft->id, 'planned_duration' => 60]]])
            ->assertSessionHasErrors('items.0.id');
        $this->assertDatabaseMissing('itinerary_items', ['destination_id' => $draft->id]);
    }

    // =============================================== broken_function_level_authorization
    public function test_bfla_aksi_admin_dan_method_override(): void
    {
        $user = $this->wisatawan();
        $d = $this->published();
        $review = Review::forceCreate(['user_id' => $user->id, 'destination_id' => $d->id, 'rating' => 4, 'comment' => 'Menunggu moderasi', 'status' => 'pending']);

        $this->actingAs($user)->patch("/admin/review/{$review->id}", ['status' => 'approved'])->assertForbidden();
        $this->actingAs($user)->patch("/admin/destinasi/{$d->id}/status", ['status' => 'draft'])->assertForbidden();
        $this->actingAs($user)->delete("/admin/destinasi/{$d->id}")->assertForbidden();
        $this->actingAs($user)->post('/admin/destinasi', ['name' => 'X'])->assertForbidden();
        $this->assertSame('pending', $review->fresh()->status);
        $this->assertSame('published', $d->fresh()->status);

        // Header override method / URL ditolak firewall.
        foreach (['X-HTTP-Method-Override' => 'DELETE', 'X-Original-URL' => '/admin', 'X-Rewrite-URL' => '/admin'] as $header => $value) {
            $this->actingAs($user)->withHeaders([$header => $value])->post('/destinasi/'.$d->id.'/favorit')->assertStatus(400);
        }
        // GET tidak pernah mengubah data (logout & hapus hanya lewat POST/DELETE).
        $this->flushHeaders();
        $this->get('/logout')->assertStatus(405);
    }

    // ================================================================== mass_assignment
    public function test_mass_assignment_field_terlarang_diabaikan(): void
    {
        $this->post('/registrasi', ['name' => 'Rina Wulandari', 'email' => 'rina@test.id', 'password' => 'Pantai#Sanur9', 'password_confirmation' => 'Pantai#Sanur9', 'role' => 'admin', 'id' => 1]);
        $rina = User::where('email', 'rina@test.id')->first();
        $this->assertSame('wisatawan', $rina->role);
        $this->assertNotSame(1, $rina->id);

        $this->actingAs($rina)->put('/profil', ['name' => 'Rina W', 'email' => 'rina@test.id', 'role' => 'admin']);
        $this->assertSame('wisatawan', $rina->fresh()->role);

        // Review tidak bisa langsung "approved" atau atas nama orang lain.
        $d = $this->published();
        $this->actingAs($rina)->post("/destinasi/{$d->id}/review", ['rating' => 5, 'comment' => 'Bagus sekali', 'status' => 'approved', 'user_id' => $this->admin()->id]);
        $this->assertDatabaseHas('reviews', ['user_id' => $rina->id, 'destination_id' => $d->id, 'status' => 'pending']);
        $this->assertDatabaseMissing('reviews', ['user_id' => $this->admin()->id]);

        // Model User: role tidak termasuk fillable.
        $this->assertNotContains('role', (new User)->getFillable());
    }

    // =================================================================== business_logic
    public function test_business_logic_nilai_di_luar_aturan(): void
    {
        $this->get('/rekomendasi?budget=-1')->assertSessionHasErrors('budget');
        $this->get('/rekomendasi?budget=999999999999')->assertSessionHasErrors('budget');
        $this->post('/trip-planner/generate', ['duration' => '3jam', 'budget' => 100000, 'picks' => range(1, 20)])->assertSessionHasErrors('picks');
        $d = $this->published();
        foreach ([0, 6, -1, '5.5', 'lima'] as $rating) {
            $this->actingAs($this->wisatawan())->post("/destinasi/{$d->id}/review", ['rating' => $rating, 'comment' => 'Uji rating'])->assertSessionHasErrors('rating');
        }
        $this->actingAs($this->admin())->post('/admin/destinasi', [
            'category_id' => $d->category_id, 'name' => 'Harga Negatif', 'status' => 'draft', 'price_min' => -5000, 'estimated_visit_minutes' => 99999,
        ])->assertSessionHasErrors(['price_min', 'estimated_visit_minutes']);
    }

    // =================================================================== race_conditions
    public function test_race_condition_review_ganda_terkunci(): void
    {
        $d = $this->published();
        $user = $this->wisatawan();
        // Simulasikan permintaan lain yang sedang memproses review yang sama.
        $lock = Cache::lock('review:'.$user->id.':'.$d->id, 10);
        $this->assertTrue($lock->get());
        $this->actingAs($user)->post("/destinasi/{$d->id}/review", ['rating' => 5, 'comment' => 'Kiriman bersamaan'])->assertSessionHasErrors('comment');
        $lock->release();
        $this->assertDatabaseMissing('reviews', ['comment' => 'Kiriman bersamaan']);

        // Favorit: indeks unik di basis data menjamin satu baris walau dipanggil berulang.
        Favorite::addFavorite($user->id, $d->id);
        Favorite::addFavorite($user->id, $d->id);
        $this->assertSame(1, Favorite::where('user_id', $user->id)->where('destination_id', $d->id)->count());
    }

    // ===================================================================== open_redirect
    public function test_open_redirect_diblokir(): void
    {
        $request = Request::create('http://127.0.0.1/');
        foreach (['https://evil.com', '//evil.com', '/\\evil.com', 'javascript:alert(1)', 'data:text/html,x', 'https://127.0.0.1.evil.com/', 'https://user@evil.com', "/\t/evil.com"] as $url) {
            $this->assertFalse(SafeRedirects::isSafe($url, $request), $url);
        }
        foreach (['/explore', 'http://127.0.0.1/favorit'] as $url) {
            $this->assertTrue(SafeRedirects::isSafe($url, $request), $url);
        }

        // Setelah login, "intended" yang menunjuk situs lain diganti ke Beranda.
        $this->withSession(['url.intended' => 'https://evil.com/phish'])
            ->post('/login', ['email' => 'wisatawan@desanur.id', 'password' => 'password'])
            ->assertRedirect(url('/'));
        // Referer dari situs lain tidak dipakai untuk redirect()->back().
        auth()->logout();
        $this->withHeaders(['Referer' => 'https://evil.com/'])->post('/registrasi', ['name' => ''])
            ->assertRedirect(url('/'));
    }

    // ================================================================= header_injection
    public function test_header_injection_dan_host_palsu(): void
    {
        // Host header palsu ditolak di luar mode local (TrustHosts).
        $this->app['env'] = 'production';
        $this->assertContains($this->get('http://evil.example/')->status(), [400, 404]);
        $this->app['env'] = 'testing';
        \Symfony\Component\HttpFoundation\Request::setTrustedHosts([]);

        // X-Forwarded-For tidak dipercaya: IP tidak bisa dipalsukan untuk mengakali pembatasan.
        $this->withHeaders(['X-Forwarded-For' => '6.6.6.6'])->get('/up');
        $this->assertSame('127.0.0.1', request()->ip());

        // Content-Length ganda (request smuggling) ditolak.
        $this->withHeaders(['Transfer-Encoding' => 'chunked', 'Content-Length' => '4'])->post('/login', [])->assertStatus(400);
    }

    // ============================================================ information_disclosure
    public function test_information_disclosure(): void
    {
        $home = $this->get('/');
        $this->assertFalse($home->headers->has('X-Powered-By'));
        $home->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Kredensial akun uji tidak tampil di luar mode local.
        $this->get('/login')->assertDontSee('admin@desanur.id')->assertDontSee('· password');

        // Halaman error tanpa jejak teknis.
        $this->get('/destinasi/tidak-ada')->assertNotFound()->assertDontSee('Illuminate\\')->assertDontSee('vendor/');
        $this->actingAs($this->wisatawan())->get('/admin')->assertForbidden()->assertDontSee('AdminMiddleware');

        auth()->logout();
        // Pesan login sama untuk email tidak terdaftar & password salah (tidak membocorkan akun).
        $message = function (string $email) {
            $errors = $this->post('/login', ['email' => $email, 'password' => 'salah123'])->assertSessionHasErrors('email')->getSession()->get('errors');

            return $errors instanceof ViewErrorBag ? $errors->first('email') : (array) $errors;
        };
        $a = $message('tidakada@test.id');
        $b = $message('wisatawan@desanur.id');
        $this->assertSame('Email atau password tidak cocok.', $a);
        $this->assertSame($a, $b);

        // Data pengguna tidak membocorkan hash password saat diubah ke array/JSON.
        $this->assertArrayNotHasKey('password_hash', $this->wisatawan()->toArray());
    }

    // ============================================================ path_traversal_lfi_rfi
    public function test_path_traversal_dan_null_byte(): void
    {
        foreach (['/destinasi/..%2F..%2F.env', '/destinasi/%2e%2e%2fconfig', '/itinerary-saya/..%2f1'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->get('/cari?q=abc%00.php')->assertStatus(400);
        $this->get('/destinasi/pantai%00sanur')->assertStatus(400);

        // Hapus gambar hanya di dalam folder destinations/.
        Storage::fake('public');
        Storage::disk('public')->put('rahasia.txt', 'jangan dihapus');
        $image = DestinationImage::create(['destination_id' => $this->published()->id, 'image_path' => 'storage/destinations/../rahasia.txt', 'alt_text' => 'x', 'sort_order' => 99]);
        $this->actingAs($this->admin())->delete("/admin/gambar/{$image->id}");
        Storage::disk('public')->assertExists('rahasia.txt');
    }

    // =========================================================== insecure_file_uploads
    public function test_unggahan_file_berbahaya(): void
    {
        Storage::fake('public');
        $d = $this->published();
        $base = ['category_id' => $d->category_id, 'name' => $d->name, 'status' => 'published', 'latitude' => $d->latitude, 'longitude' => $d->longitude];
        $admin = $this->admin();

        // PHP berkedok .jpg, SVG berisi skrip, dan HTML: ditolak.
        $bad = [
            UploadedFile::fake()->createWithContent('shell.jpg', '<?php system($_GET["c"]); ?>'),
            UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>'),
            UploadedFile::fake()->createWithContent('page.png', '<html><script>alert(1)</script></html>'),
        ];
        foreach ($bad as $file) {
            $this->actingAs($admin)->put("/admin/destinasi/{$d->id}", $base + ['images' => [$file]])->assertSessionHasErrors('images.0');
        }

        // Polyglot: JPEG asli + kode PHP di belakangnya -> disimpan ulang tanpa kode, nama acak.
        $jpeg = UploadedFile::fake()->image('foto.php.jpg', 640, 480);
        file_put_contents($jpeg->getRealPath(), file_get_contents($jpeg->getRealPath()).'<?php system("id"); ?>');
        $this->actingAs($admin)->put("/admin/destinasi/{$d->id}", $base + ['images' => [$jpeg]])->assertSessionHasNoErrors();

        $stored = collect(Storage::disk('public')->allFiles('destinations'));
        $this->assertCount(1, $stored);
        $this->assertMatchesRegularExpression('#^destinations/[0-9a-f\-]{36}\.jpg$#', $stored->first());
        $this->assertStringNotContainsString('<?php', Storage::disk('public')->get($stored->first()));

        $this->assertFileExists(storage_path('app/public/.htaccess'));
    }

    // =========================================================== weak_password_detection
    public function test_password_lemah_dan_brute_force(): void
    {
        $register = fn (string $password, string $name = 'Komang Ardana', string $email = 'komang@test.id') => $this->post('/registrasi', [
            'name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $password,
        ]);
        $register('password123')->assertSessionHasErrors('password');   // umum
        $register('12345678')->assertSessionHasErrors('password');      // urutan
        $register('aaaaaaaa')->assertSessionHasErrors('password');      // berulang
        $register('komangbali1')->assertSessionHasErrors('password');   // memuat nama/email
        $register(str_repeat('Ab1!', 17))->assertSessionHasErrors('password'); // > 64 karakter
        // (IP lain agar tidak terkena batas 5 registrasi/menit dari pengujian di atas)
        $this->withServerVariables(['REMOTE_ADDR' => '10.1.1.1'])->post('/registrasi', [
            'name' => 'Komang Ardana', 'email' => 'komang@test.id', 'password' => 'Sunrise-Sanur-27', 'password_confirmation' => 'Sunrise-Sanur-27',
        ])->assertSessionHasNoErrors();
        $this->assertNotNull(User::where('email', 'komang@test.id')->first());

        // Brute force: password benar pun ditolak setelah 5 kali gagal (per email + IP).
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'wisatawan@desanur.id', 'password' => 'salah'.$i]);
        }
        $this->post('/login', ['email' => 'wisatawan@desanur.id', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Rotasi IP tidak membantu: batas per email (lintas IP) tetap berlaku.
        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])->post('/login', ['email' => 'ayu@contoh.id', 'password' => 'salah']);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])->post('/login', ['email' => 'ayu@contoh.id', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->assertContains('password', StrongPassword::commonPasswords());
    }

    // ========================================================= authentication (sesi)
    public function test_sesi_aman_setelah_ganti_password(): void
    {
        $user = $this->wisatawan();
        // Sesi lain milik akun yang sama (mis. perangkat yang dicuri sesinya).
        \DB::table('sessions')->insert(['id' => 'sesi-lain-123', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        config(['session.driver' => 'database']);
        $this->actingAs($user)->put('/profil', [
            'name' => $user->name, 'email' => $user->email,
            'current_password' => 'password', 'password' => 'Ombak-Tenang-88', 'password_confirmation' => 'Ombak-Tenang-88',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lain-123']);
        $this->assertTrue($user->fresh()->verifyPassword('Ombak-Tenang-88'));
    }

    // ======================================================== ssrf / xxe / rce / ssti / deserialization
    public function test_tidak_ada_sink_server_side_berbahaya(): void
    {
        // SSRF: URL gambar tidak pernah diambil server (hanya disimpan sebagai teks src).
        // RCE/SSTI/deserialization: kode aplikasi tidak memakai eval, shell, unserialize, atau Blade::render dengan input pengguna.
        $sinks = '/\b(eval|exec|shell_exec|system|passthru|popen|proc_open|unserialize|file_get_contents|curl_exec|fsockopen|simplexml_load_string|DOMDocument)\s*\(|Blade::render|Http::(get|post)|->loadXML\(/';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path()));
        $allowed = ['ImageSanitizer.php', 'ContentSecurityPolicy.php', 'SecurityCheck.php']; // file lokal milik aplikasi / teks label // membaca file lokal milik aplikasi (bukan input URL)
        foreach ($files as $file) {
            if ($file->isFile() && $file->getExtension() === 'php' && ! in_array($file->getFilename(), $allowed, true)) {
                $this->assertDoesNotMatchRegularExpression($sinks, file_get_contents($file->getPathname()), $file->getPathname());
            }
        }

        // Template injection: ekspresi Blade/Twig dari pengguna ditampilkan apa adanya, tidak dievaluasi.
        Livewire::test(SmartSearch::class)->set('q', '{{ 7*7 }}')->assertSee('{{ 7*7 }}', false)->assertDontSee('“49”');
    }

    // ========================================================== OWASP A09: log keamanan
    public function test_peristiwa_keamanan_tercatat(): void
    {
        $file = storage_path('logs/security-test.log');
        @unlink($file);
        config(['logging.channels.security' => ['driver' => 'single', 'path' => $file, 'level' => 'debug']]);

        $this->post('/login', ['email' => 'wisatawan@desanur.id', 'password' => 'salah']);
        $this->get('/cari?q='.urlencode("' UNION SELECT password_hash FROM users --"));
        $this->actingAs($this->wisatawan())->get('/admin');

        $log = (string) @file_get_contents($file);
        @unlink($file);
        $this->assertStringContainsString('security.login_failed', $log);
        $this->assertStringContainsString('security.attack_pattern', $log);
        $this->assertStringContainsString('"type":"sql_injection"', $log);
        $this->assertStringContainsString('security.http_403', $log);
        // Password tidak pernah ikut tercatat.
        $this->assertStringNotContainsString('"password":"salah"', $log);
    }
}
