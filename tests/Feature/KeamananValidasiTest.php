<?php

namespace Tests\Feature;

use App\Livewire\Public\Search\SmartSearch;
use App\Livewire\Traveler\Favorite\FavoriteButton;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Pengujian keamanan & validasi sesuai SRS BAB VI:
 * Security Testing (SC-01 – SC-08), Unit Testing validasi (UT-02, UT-04, UT-12 – UT-14),
 * dan System Testing untuk pesan validasi (ST-02, ST-03, ST-06, ST-15, ST-22, ST-27, ST-30, ST-33).
 * SC-06 (form tanpa token CSRF) diuji di browser karena Laravel mematikan cek CSRF saat unit test.
 */
class KeamananValidasiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.timebox_duration' => 0]); // timebox anti timing-attack tidak perlu saat pengujian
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

    private function validDestination(array $override = []): array
    {
        return array_merge([
            'category_id' => Category::where('slug', 'wisata-alam')->value('id'),
            'name' => 'Pantai Uji Validasi',
            'description' => 'Deskripsi uji.',
            'address' => 'Sanur',
            'latitude' => '-8.6905',
            'longitude' => '115.2610',
            'price_min' => 0,
            'price_max' => 10000,
            'opening_hours' => '24 jam',
            'estimated_visit_minutes' => 60,
            'status' => 'draft',
            'source_url' => 'https://www.indonesia.travel/',
        ], $override);
    }

    // ------------------------------------------------------------------ SC-01
    public function test_sc01_password_tersimpan_sebagai_hash(): void
    {
        $this->post('/registrasi', ['name' => 'Budi Santoso', 'email' => 'budi@test.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123']);
        $hash = User::where('email', 'budi@test.id')->value('password_hash');
        $this->assertNotSame('rahasia123', $hash);
        $this->assertStringStartsWith('$2y$', $hash); // bcrypt
    }

    // ------------------------------------------------------------------ SC-02
    public function test_sc02_halaman_admin_ditolak_untuk_tamu_dan_wisatawan(): void
    {
        foreach (['/admin', '/admin/destinasi', '/admin/kategori', '/admin/review', '/admin/event-kuliner'] as $url) {
            $this->get($url)->assertRedirect('/login');
            $this->actingAs($this->wisatawan())->get($url)->assertForbidden();
            auth()->logout();
        }
        $this->actingAs($this->wisatawan())->post('/admin/kategori', ['name' => 'Retas'])->assertForbidden();
        $this->assertDatabaseMissing('categories', ['name' => 'Retas']);
    }

    // ------------------------------------------------------------------ SC-03
    public function test_sc03_data_tidak_valid_ditolak_server(): void
    {
        // Registrasi tanpa nama dan format email salah (melewati validasi browser).
        $this->post('/registrasi', ['name' => '', 'email' => 'bukan-email', 'password' => '12345678', 'password_confirmation' => '12345678'])
            ->assertSessionHasErrors(['name', 'email']);

        // Review dengan rating di luar 1–5.
        $d = $this->published();
        $this->actingAs($this->wisatawan())->post("/destinasi/{$d->id}/review", ['rating' => 9, 'comment' => 'Bagus sekali'])
            ->assertSessionHasErrors('rating');

        // Admin: koordinat di luar kawasan Sanur, harga maks < harga min, status asing.
        $this->actingAs($this->admin())->post('/admin/destinasi', $this->validDestination([
            'latitude' => '-6.2', 'longitude' => '106.8', 'price_min' => 50000, 'price_max' => 1000, 'status' => 'arsip',
        ]))->assertSessionHasErrors(['latitude', 'longitude', 'price_max', 'status']);
        $this->assertDatabaseMissing('destinations', ['name' => 'Pantai Uji Validasi']);
    }

    // ------------------------------------------------------------------ SC-04
    public function test_sc04_sql_injection_pada_pencarian_aman(): void
    {
        $total = Destination::count();
        Livewire::test(SmartSearch::class)->set('q', "' OR 1=1 --")->assertOk()->assertSee('Tidak ditemukan destinasi yang sesuai');
        Livewire::test(SmartSearch::class)->set('q', "'; DROP TABLE destinations; --")->assertOk();
        $this->get('/cari?q='.urlencode("' OR '1'='1"))->assertOk();
        $this->assertSame($total, Destination::count());

        // Nilai filter asing dari URL diabaikan, bukan dipakai di query.
        $this->get('/cari?kategori='.urlencode("x' OR 1=1--").'&urut=hapus&minat[]=bukan')->assertOk();
    }

    // ------------------------------------------------------------------ SC-05
    public function test_sc05_skrip_pada_review_tampil_sebagai_teks(): void
    {
        $d = $this->published();
        $payload = '<script>alert("xss")</script> keren';
        $this->actingAs($this->wisatawan())->post("/destinasi/{$d->id}/review", ['rating' => 5, 'comment' => $payload])->assertSessionHasNoErrors();
        Review::where('comment', $payload)->update(['status' => Review::STATUS_APPROVED]);

        $this->get("/destinasi/{$d->slug}")
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    // ------------------------------------------------------------------ SC-07
    public function test_sc07_itinerary_milik_orang_lain_ditolak(): void
    {
        $owner = $this->wisatawan();
        $itinerary = Itinerary::createItinerary($owner, 'Trip Pemilik', 300);
        $other = User::create(['name' => 'Penyusup', 'email' => 'lain@test.id', 'password_hash' => 'password']);

        $this->actingAs($other)->get("/itinerary-saya/{$itinerary->id}")->assertForbidden();
        $this->actingAs($other)->put("/itinerary-saya/{$itinerary->id}", ['title' => 'Diganti'])->assertForbidden();
        $this->actingAs($other)->delete("/itinerary-saya/{$itinerary->id}")->assertForbidden();
        $this->assertDatabaseHas('itineraries', ['id' => $itinerary->id, 'title' => 'Trip Pemilik']);

        // ID bukan angka langsung 404 (tidak sampai ke query).
        $this->actingAs($owner)->get('/itinerary-saya/1%20OR%201=1')->assertNotFound();
    }

    // ------------------------------------------------------------------ SC-08
    public function test_sc08_halaman_personal_tidak_dicache_dan_wajib_login_setelah_logout(): void
    {
        $response = $this->actingAs($this->wisatawan())->get('/favorit')->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
        $this->get('/favorit')->assertRedirect('/login');
        $this->get('/itinerary-saya')->assertRedirect('/login');
    }

    public function test_header_keamanan_terpasang(): void
    {
        $this->get('/')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    // ------------------------------------------------- Login (UC-02, ST-06)
    public function test_login_salah_dan_pembatasan_percobaan(): void
    {
        $this->post('/login', ['email' => 'wisatawan@desanur.id', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau password tidak cocok.']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'wisatawan@desanur.id', 'password' => 'salah']);
        }
        // Password benar pun ditolak sementara (anti brute force).
        $this->post('/login', ['email' => 'wisatawan@desanur.id', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan login', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_login_email_tidak_peka_huruf_besar(): void
    {
        $this->post('/login', ['email' => '  WISATAWAN@DeSanur.id ', 'password' => 'password'])->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }

    // ------------------------------------------- Registrasi (UT-02, ST-02, ST-03)
    public function test_ut02_validasi_registrasi_lengkap(): void
    {
        $this->post('/registrasi', ['name' => 'Ani', 'email' => 'WISATAWAN@desanur.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertSessionHasErrors(['email' => 'Email sudah terdaftar.']);
        $this->post('/registrasi', ['name' => 'Ani', 'email' => 'ani@test.id', 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors(['password' => 'Password minimal 8 karakter.']);
        $this->post('/registrasi', ['name' => 'Ani', 'email' => 'ani@test.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia999'])
            ->assertSessionHasErrors(['password' => 'Konfirmasi password tidak cocok.']);
        $this->post('/registrasi', ['name' => '<b>Ani</b>123', 'email' => 'ani@test.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertSessionHasErrors('name');
        // Mencoba mendaftar sebagai admin: role diabaikan.
        $this->post('/registrasi', ['name' => 'Ani Lestari', 'email' => 'ani@test.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'admin']);
        $this->assertSame('wisatawan', User::where('email', 'ani@test.id')->value('role'));
    }

    // ------------------------------------------------ Rekomendasi (UT-04, ST-15)
    public function test_ut04_rekomendasi_validasi_kriteria(): void
    {
        $this->get('/rekomendasi?budget=')->assertSessionHasErrors(['budget' => 'Budget wajib diisi karena kriteria budget bersifat wajib.']);
        $this->get('/rekomendasi?budget=-5000')->assertSessionHasErrors('budget');
        $this->get('/rekomendasi?budget=100000&zone=bulan')->assertSessionHasErrors('zone');
        $this->get('/rekomendasi?budget=100000&interests[]=hacking')->assertSessionHasErrors('interests.0');
        $this->get('/rekomendasi?budget=150.000')->assertOk()->assertSessionHasNoErrors();
    }

    // ------------------------------------------------------ Trip Planner (UC-08)
    public function test_trip_planner_validasi(): void
    {
        $this->post('/trip-planner/generate', ['duration' => '2minggu', 'budget' => 100000])->assertSessionHasErrors('duration');
        $this->post('/trip-planner/generate', ['duration' => '3jam'])->assertSessionHasErrors('budget');
        $draft = Destination::where('status', 'draft')->first();
        $this->post('/trip-planner/generate', ['duration' => '3jam', 'budget' => 500000, 'picks' => [$draft->id]])->assertSessionHasErrors('picks.0');
        $this->post('/trip-planner/generate', ['duration' => '3jam', 'budget' => 500000, 'start' => '25:00'])->assertSessionHasErrors('start');
    }

    // ------------------------------------------- Review (UT-12, ST-27)
    public function test_ut12_review_validasi_dan_spam(): void
    {
        $d = $this->published();
        $user = $this->wisatawan();
        $this->actingAs($user)->post("/destinasi/{$d->id}/review", ['rating' => '', 'comment' => ''])
            ->assertSessionHasErrors(['rating' => 'Rating wajib dipilih.', 'comment' => 'Komentar wajib diisi.']);
        $this->actingAs($user)->post("/destinasi/{$d->id}/review", ['rating' => 4, 'comment' => 'Pantainya bersih.'])->assertSessionHasNoErrors();
        // Review kedua saat yang pertama masih pending ditolak.
        $this->actingAs($user)->post("/destinasi/{$d->id}/review", ['rating' => 5, 'comment' => 'Review kedua.'])->assertSessionHasErrors('comment');
        $this->assertSame(1, Review::where('user_id', $user->id)->where('destination_id', $d->id)->where('status', 'pending')->count());

        // Destinasi draft tidak dapat direview.
        $draft = Destination::where('status', 'draft')->first();
        $this->actingAs($user)->post("/destinasi/{$draft->id}/review", ['rating' => 5, 'comment' => 'Tidak boleh.'])->assertNotFound();

        // Aturan pada model (UT-12).
        $this->expectException(\InvalidArgumentException::class);
        Review::createReview($user->id, $d->id, 6, 'Rating tidak valid');
    }

    // ------------------------------------------- Itinerary (UT-14, ST-22, UT-08)
    public function test_ut14_itinerary_validasi(): void
    {
        $user = $this->wisatawan();
        $itinerary = Itinerary::createItinerary($user, 'Trip Sanur', 180);
        $ids = Destination::published()->take(2)->pluck('id');

        $this->actingAs($user)->put("/itinerary-saya/{$itinerary->id}", ['title' => '   '])->assertSessionHasErrors(['title' => 'Judul itinerary wajib diisi.']);
        $this->actingAs($user)->put("/itinerary-saya/{$itinerary->id}", ['title' => 'Trip', 'items' => [
            ['id' => $ids[0], 'planned_duration' => 60], ['id' => $ids[0], 'planned_duration' => 60],
        ]])->assertSessionHasErrors('items.0.id');
        // Total 120 + 15 + 120 = 255 menit > 180 menit (3 jam).
        $this->actingAs($user)->put("/itinerary-saya/{$itinerary->id}", ['title' => 'Trip', 'items' => [
            ['id' => $ids[0], 'planned_duration' => 120], ['id' => $ids[1], 'planned_duration' => 120],
        ]])->assertSessionHasErrors('items');
        $this->actingAs($user)->put("/itinerary-saya/{$itinerary->id}", ['title' => 'Trip Pagi', 'items' => [
            ['id' => $ids[0], 'planned_duration' => 60], ['id' => $ids[1], 'planned_duration' => 60],
        ]])->assertSessionHasNoErrors();
        $this->assertSame([1, 2], $itinerary->fresh()->items->pluck('sequence')->all()); // UT-09

        $this->assertFalse($itinerary->updateTitle(''));
    }

    // ------------------------------------------- Admin destinasi (ST-30, UT-13)
    public function test_st30_admin_validasi_destinasi(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/destinasi', $this->validDestination(['name' => '']))->assertSessionHasErrors('name');
        $this->actingAs($admin)->post('/admin/destinasi', $this->validDestination([
            'source_url' => 'javascript:alert(1)',
            'image_urls' => "https://images.pexels.com/a.jpg\njavascript://%0Aalert(1)",
        ]))->assertSessionHasErrors(['source_url', 'image_urls']);
        $this->actingAs($admin)->post('/admin/destinasi', $this->validDestination(['latitude' => '-8.69', 'longitude' => '']))->assertSessionHasErrors('longitude');

        // Data valid tersimpan; koma desimal pada koordinat diterima.
        $this->actingAs($admin)->post('/admin/destinasi', $this->validDestination(['latitude' => '-8,6905', 'longitude' => '115,2610']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('destinations', ['slug' => 'pantai-uji-validasi', 'status' => 'draft']);

        $d = Destination::where('slug', 'pantai-uji-validasi')->first();
        $this->actingAs($admin)->patch("/admin/destinasi/{$d->id}/status", ['status' => 'hapus'])->assertSessionHasErrors('status');
        $this->assertFalse($d->updateStatus('arsip'));
    }

    // --------------------------------------------- Admin kategori (ST-31, ST-33)
    public function test_st33_admin_validasi_kategori(): void
    {
        $admin = $this->admin();
        $kuliner = Category::where('slug', 'kuliner')->first();

        $this->actingAs($admin)->post('/admin/kategori', ['name' => ''])->assertSessionHasErrors('name');
        $this->actingAs($admin)->post('/admin/kategori', ['name' => 'Kuliner'])->assertSessionHasErrors('name'); // nama duplikat
        $this->actingAs($admin)->put("/admin/kategori/{$kuliner->id}", ['name' => 'Kuliner', 'slug' => 'makanan'])->assertSessionHasErrors('slug');
        $this->actingAs($admin)->delete("/admin/kategori/{$kuliner->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['slug' => 'kuliner']);

        $this->actingAs($admin)->post('/admin/kategori', ['name' => 'Wisata Edukasi'])->assertSessionHasNoErrors();
        $baru = Category::where('slug', 'wisata-edukasi')->first();
        $this->actingAs($admin)->delete("/admin/kategori/{$baru->id}")->assertSessionHas('success');
    }

    public function test_admin_moderasi_hanya_approve_atau_reject(): void
    {
        $review = Review::where('status', 'pending')->first() ?? Review::createReview($this->wisatawan()->id, $this->published()->id, 4, 'Bagus.');
        $this->actingAs($this->admin())->patch("/admin/review/{$review->id}", ['status' => 'hapus'])->assertSessionHasErrors('status');
        $this->assertSame('pending', $review->fresh()->status);
    }

    // ------------------------------------------- Livewire (manipulasi dari browser)
    public function test_id_destinasi_pada_tombol_favorit_tidak_dapat_diubah(): void
    {
        $this->actingAs($this->wisatawan());
        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(FavoriteButton::class, ['destinationId' => $this->published()->id])->set('destinationId', 999);
    }

    public function test_favorit_destinasi_draft_ditolak(): void
    {
        $draft = Destination::where('status', 'draft')->first();
        $this->actingAs($this->wisatawan());
        Livewire::test(FavoriteButton::class, ['destinationId' => $draft->id])->call('toggle')->assertDispatched('toast');
        $this->assertDatabaseMissing('favorites', ['destination_id' => $draft->id]);
        $this->post("/destinasi/{$draft->id}/favorit")->assertNotFound();
    }
}
