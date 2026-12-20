<?php

namespace Tests\Feature;

use App\Livewire\Public\Search\SmartSearch;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Favorite;
use App\Models\Itinerary;
use App\Models\Review;
use App\Models\User;
use App\Services\ItineraryService;
use App\Services\RecommendationService;
use App\Support\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Skenario uji SRS BAB VI yang belum tercakup tes lain, dinamai sesuai kode SRS
 * (UT = Unit, IT = Integration, ST = System) agar Tabel 47 Rekapitulasi mudah diisi.
 * Kode lain ada di DeSanurTest, KeamananValidasiTest (SC/UT/ST), StrixSecurityTest, GuestQuotaTest.
 */
class SrsSkenarioTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.timebox_duration' => 0, 'desanur.guest_limits.enabled' => false]);
    }

    private function wisatawan(): User
    {
        return User::where('email', 'wisatawan@desanur.id')->first();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@desanur.id')->first();
    }

    // ------------------------------------------------------------------ Unit Testing

    public function test_ut01_verify_password_benar_dan_salah(): void
    {
        $u = $this->wisatawan();
        $this->assertTrue($u->verifyPassword('password'));
        $this->assertFalse($u->verifyPassword('salah-sekali'));
    }

    public function test_ut03_akun_baru_role_wisatawan_dan_password_hash(): void
    {
        $this->post('/registrasi', ['name' => 'Uji Tiga', 'email' => 'ut03@contoh.id', 'password' => 'Pantai#Sanur26', 'password_confirmation' => 'Pantai#Sanur26']);
        $u = User::where('email', 'ut03@contoh.id')->first();
        $this->assertSame(User::ROLE_WISATAWAN, $u->role);
        $this->assertNotSame('Pantai#Sanur26', $u->password_hash);
        $this->assertTrue($u->verifyPassword('Pantai#Sanur26'));
    }

    public function test_ut05_destinasi_tanpa_harga_tidak_otomatis_sesuai(): void
    {
        $d = Destination::published()->first();
        $d->update(['price_min' => null, 'price_max' => null]);
        $ids = app(RecommendationService::class)->recommend(['budget' => 100000000])->pluck('destination.id');
        $this->assertNotContains($d->id, $ids);
    }

    public function test_ut06_skor_terurut_dan_setiap_hasil_punya_alasan(): void
    {
        $results = app(RecommendationService::class)->recommend(['budget' => 300000, 'duration' => '5jam', 'zone' => 'tengah', 'interests' => ['pantai-laut']]);
        $this->assertNotEmpty($results);
        $scores = $results->pluck('score')->all();
        $sorted = $scores;
        rsort($sorted);
        $this->assertSame($sorted, $scores, 'Rekomendasi harus terurut dari skor tertinggi.');
        foreach ($results as $r) {
            $this->assertNotEmpty($r['reasons']);
            $this->assertLessThanOrEqual(100, $r['score']);
        }
    }

    public function test_ut07_destinasi_draft_tidak_muncul_di_rekomendasi(): void
    {
        $draftIds = Destination::where('status', Destination::STATUS_DRAFT)->pluck('id');
        $ids = app(RecommendationService::class)->recommend(['budget' => 100000000])->pluck('destination.id');
        $this->assertEmpty($draftIds->intersect($ids));
    }

    public function test_ut10_tautan_google_maps_sesuai_urutan_itinerary(): void
    {
        $stops = Destination::published()->whereNotNull('latitude')->orderBy('id')->take(3)->get();
        $url = app(ItineraryService::class)->googleMapsUrl($stops);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        $this->assertSame($stops[2]->latitude.','.$stops[2]->longitude, $q['destination']);
        $this->assertSame($stops[0]->latitude.','.$stops[0]->longitude.'|'.$stops[1]->latitude.','.$stops[1]->longitude, $q['waypoints']);
    }

    public function test_ut11_add_dan_remove_favorite(): void
    {
        $u = $this->wisatawan();
        $d = Destination::published()->first();
        Favorite::removeFavorite($u->id, $d->id);
        Favorite::addFavorite($u->id, $d->id);
        Favorite::addFavorite($u->id, $d->id);
        $this->assertSame(1, Favorite::where('user_id', $u->id)->where('destination_id', $d->id)->count());
        $this->assertTrue(Favorite::removeFavorite($u->id, $d->id));
        $this->assertSame(0, Favorite::where('user_id', $u->id)->where('destination_id', $d->id)->count());
    }

    // ----------------------------------------------------------- Integration Testing

    public function test_it01_explore_per_kategori_hanya_published(): void
    {
        $draft = Destination::where('status', Destination::STATUS_DRAFT)->with('category')->first();
        $res = $this->get('/explore?kategori='.$draft->category->slug)->assertOk();
        $res->assertDontSee($draft->name);
        $other = Destination::published()->whereHas('category', fn ($q) => $q->where('slug', '!=', $draft->category->slug))->first();
        $res->assertDontSee($other->name);
    }

    public function test_it02_smart_search_menggabungkan_semua_filter(): void
    {
        Livewire::test(SmartSearch::class)
            ->set('q', 'pantai')->set('category', 'wisata-alam')->set('priceMax', '0')
            ->assertSee('Pantai Sanur')->assertDontSee('Warung Mak Beng')->assertDontSee('Bali Beach Golf Course');
    }

    public function test_it03_detail_menampilkan_gambar_fasilitas_dan_review_approved_saja(): void
    {
        $d = Destination::published()->has('facilities')->has('images')->first();
        $u = $this->wisatawan();
        Review::create(['user_id' => $u->id, 'destination_id' => $d->id, 'rating' => 4, 'comment' => 'Ulasan yang disetujui.', 'status' => 'approved']);
        Review::create(['user_id' => $u->id, 'destination_id' => $d->id, 'rating' => 1, 'comment' => 'Ulasan yang ditolak.', 'status' => 'rejected']);
        $this->get('/destinasi/'.$d->slug)->assertOk()
            ->assertSee($d->facilities->first()->name)->assertSee('destination-map', false)
            ->assertSee('Ulasan yang disetujui.')->assertDontSee('Ulasan yang ditolak.');
    }

    public function test_it04_st13_tanpa_koordinat_hanya_informasi_tekstual(): void
    {
        $d = Destination::published()->first();
        $d->update(['latitude' => null, 'longitude' => null]);
        $this->get('/destinasi/'.$d->slug)->assertOk()
            ->assertDontSee('id="destination-map"', false)
            ->assertSee('Koordinat destinasi ini belum tersedia');
    }

    public function test_it07_simpan_itinerary_gagal_tidak_tersimpan_sebagian(): void
    {
        $ok = Destination::published()->first();
        $draft = ['duration' => '3jam', 'items' => [['id' => $ok->id, 'planned_duration' => 60], ['id' => 999999, 'planned_duration' => 60]]];
        try {
            app(ItineraryService::class)->save($this->wisatawan(), 'Trip Rollback', $draft);
            $this->fail('Penyimpanan seharusnya gagal.');
        } catch (\Throwable $e) {
            // diharapkan gagal karena destinasi kedua tidak ada
        }
        $this->assertDatabaseMissing('itineraries', ['title' => 'Trip Rollback']);
    }

    public function test_it08_review_tampil_hanya_setelah_disetujui_admin(): void
    {
        $d = Destination::published()->first();
        $this->actingAs($this->wisatawan())->post('/destinasi/'.$d->id.'/review', ['rating' => 5, 'comment' => 'Pantainya bersih sekali.']);
        auth()->logout();
        $this->get('/destinasi/'.$d->slug)->assertDontSee('Pantainya bersih sekali.');
        $review = Review::where('comment', 'Pantainya bersih sekali.')->first();
        $this->actingAs($this->admin())->patch('/admin/review/'.$review->id, ['status' => 'approved']);
        auth()->logout();
        $this->get('/destinasi/'.$d->slug)->assertSee('Pantainya bersih sekali.');
    }

    public function test_it09_draft_hilang_dari_explore_cari_rekomendasi_lalu_muncul_lagi(): void
    {
        $d = Destination::published()->where('price_min', 0)->first();
        $this->actingAs($this->admin())->patch('/admin/destinasi/'.$d->id.'/status', ['status' => 'draft']);
        auth()->logout();
        $this->get('/explore?kategori='.$d->category->slug)->assertDontSee(route('destination.detail', $d->slug), false);
        $this->get('/destinasi/'.$d->slug)->assertNotFound();
        $this->assertNotContains($d->id, app(RecommendationService::class)->recommend(['budget' => 100000000], 100)->pluck('destination.id'));

        $this->actingAs($this->admin())->patch('/admin/destinasi/'.$d->id.'/status', ['status' => 'published']);
        auth()->logout();
        $this->get('/destinasi/'.$d->slug)->assertOk();
    }

    public function test_it10_destinasi_kuliner_dan_event_tampil_di_beranda(): void
    {
        $kuliner = Category::where('slug', 'kuliner')->first();
        $this->actingAs($this->admin())->post('/admin/destinasi', [
            'name' => 'Abadi Warung Uji Kuliner', 'category_id' => $kuliner->id, 'description' => 'Warung untuk uji integrasi.',
            'status' => 'published', 'latitude' => '-8.69', 'longitude' => '115.26', 'price_min' => 10000, 'price_max' => 20000,
            'estimated_visit_minutes' => 45, 'opening_hours' => '08.00 – 20.00',
        ])->assertRedirect();
        auth()->logout();
        $this->get('/explore?kategori=kuliner')->assertSee('Abadi Warung Uji Kuliner');
    }

    public function test_it11_it12_middleware_role_dan_pengalihan_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs($this->wisatawan())->get('/admin')->assertForbidden();
        auth()->logout();
        $this->post('/login', ['email' => 'admin@desanur.id', 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
    }

    // --------------------------------------------------------------- System Testing

    public function test_st09_kategori_tanpa_destinasi_menampilkan_pesan(): void
    {
        Category::create(['name' => 'Kategori Kosong', 'slug' => 'kategori-kosong', 'description' => 'Uji ST-09']);
        $this->get('/explore?kategori=kategori-kosong')->assertOk()->assertSee('Belum ada destinasi pada kategori ini');
    }

    public function test_st11_kata_kunci_tidak_ada_menampilkan_saran(): void
    {
        Livewire::test(SmartSearch::class)->set('q', 'kapal pesiar')
            ->assertSee('Tidak ditemukan destinasi yang sesuai')->assertSee('Coba ubah kriteria');
    }

    public function test_pencarian_wildcard_dianggap_huruf_biasa(): void
    {
        Livewire::test(SmartSearch::class)->set('q', '%')
            ->assertSee('Tidak ditemukan destinasi yang sesuai');
        Livewire::test(SmartSearch::class)->set('q', '_')
            ->assertSee('Tidak ditemukan destinasi yang sesuai');
    }

    public function test_st16_rekomendasi_tanpa_hasil(): void
    {
        // Semua destinasi berharga minimal Rp50.000, budget hanya Rp1.000 -> tidak ada yang memenuhi.
        Destination::query()->update(['price_min' => 50000]);
        $this->get('/rekomendasi?budget=1000&duration=3jam')->assertOk()
            ->assertSee('Tidak ditemukan destinasi yang sesuai');
    }

    public function test_st20_pilihan_melebihi_durasi_menampilkan_peringatan(): void
    {
        $long = Destination::published()->whereNotNull('latitude')->orderByDesc('estimated_visit_minutes')->take(3)->pluck('id')->all();
        $this->actingAs($this->wisatawan())->from('/trip-planner')
            ->post('/trip-planner/generate', ['duration' => '3jam', 'budget' => 100000000, 'picks' => $long])
            ->assertRedirect(route('planner.index'))->assertSessionHas('planner_error');
    }

    public function test_pilihan_melebihi_budget_ditolak_dan_meter_biaya_tersedia(): void
    {
        $d = Destination::published()->whereNotNull('latitude')->where('price_min', '>', 0)->orderBy('estimated_visit_minutes')->first();

        // Form memuat data harga untuk meter biaya di sisi klien.
        $this->get('/trip-planner')->assertOk()
            ->assertSee('data-cap-cost', false)->assertSee('data-cap-cost-bar', false)
            ->assertSee('data-price="'.(float) $d->price_min.'"', false)
            ->assertSee('data-priced="1"', false)
            ->assertSee(__('Estimasi biaya'));

        // Server tetap menolak bila validasi klien dilewati.
        $this->actingAs($this->wisatawan())->from('/trip-planner')
            ->post('/trip-planner/generate', ['duration' => '1hari', 'budget' => (float) $d->price_min - 1, 'picks' => [$d->id], 'autofill' => 0])
            ->assertRedirect(route('planner.index'))->assertSessionHas('planner_error');

        $this->actingAs($this->wisatawan())
            ->post('/trip-planner/generate', ['duration' => '1hari', 'budget' => (float) $d->price_min, 'picks' => [$d->id], 'autofill' => 0])
            ->assertRedirect(route('planner.result'));
    }

    public function test_st24_itinerary_milik_orang_lain_ditolak(): void
    {
        $it = Itinerary::first();
        $other = User::create(['name' => 'Orang Lain', 'email' => 'lain@contoh.id', 'password_hash' => 'Pantai#Sanur26']);
        $this->actingAs($other)->get('/itinerary-saya/'.$it->id)->assertForbidden();
    }

    public function test_st34_st35_approve_dan_reject_review(): void
    {
        $pending = Review::where('status', 'pending')->first();
        $this->actingAs($this->admin())->patch('/admin/review/'.$pending->id, ['status' => 'rejected']);
        $this->assertSame('rejected', $pending->fresh()->status);
        $this->actingAs($this->admin())->patch('/admin/review/'.$pending->id, ['status' => 'approved']);
        $this->assertSame('approved', $pending->fresh()->status);
    }

    public function test_halaman_indonesia_tidak_memuat_teks_jamak_bahasa_inggris(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertSee('5 kategori')->assertDontSee('5 categories');
        $this->actingAs($this->wisatawan())->get('/itinerary-saya')->assertOk()->assertDontSee('destinations');
    }

    public function test_proxy_tepercaya_dibaca_dari_config(): void
    {
        config(['security.trusted_proxies' => ['10.0.0.1']]);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '203.0.113.9'])
            ->get('/')->assertOk();
        $this->assertSame('203.0.113.9', request()->ip());
    }

    public function test_media_eksternal_memakai_salinan_lokal_bila_tersedia(): void
    {
        $url = 'https://images.pexels.com/photos/1/pexels-photo-1.jpeg?w=10';
        $this->assertSame($url, Media::url($url));
        $local = public_path(Media::localPath($url));
        @mkdir(dirname($local), 0755, true);
        file_put_contents($local, 'x');
        try {
            $this->assertSame(asset(Media::localPath($url)), Media::url($url));
        } finally {
            @unlink($local);
        }
    }
}
