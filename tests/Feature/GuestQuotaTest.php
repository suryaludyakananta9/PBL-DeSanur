<?php

namespace Tests\Feature;

use App\Http\Controllers\TripPlannerController;
use App\Models\Destination;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pembatasan fitur Pengunjung (belum login):
 *  - Generate Trip Planner, halaman hasil, dan tombol Google Maps WAJIB login;
 *    setelah login trip langsung disusun dari kriteria yang sudah diisi.
 *  - Rekomendasi tetap bisa dicoba, dengan kuota harian.
 */
class GuestQuotaTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.timebox_duration' => 0]);
    }

    private function wisatawan(): User
    {
        return User::where('email', 'wisatawan@desanur.id')->first();
    }

    public function test_pengunjung_bisa_membuka_form_trip_planner_dan_memilih_destinasi(): void
    {
        $this->get('/trip-planner')->assertOk()->assertSee('Login &amp; Generate Trip Planner', false);
        $d = Destination::published()->whereNotNull('latitude')->first();
        $this->postJson("/trip-planner/pilihan/{$d->id}")->assertOk()->assertJson(['added' => true]);
    }

    public function test_pengunjung_generate_diarahkan_ke_login_dan_hasil_tidak_bisa_dibuka(): void
    {
        $this->post('/trip-planner/generate', ['duration' => '5jam', 'budget' => 300000])
            ->assertRedirect('/login')->assertSessionHas('error');
        $this->assertNull(session(TripPlannerController::DRAFT));
        $this->assertSame(route('planner.resume'), session('url.intended'));

        // Halaman hasil (peta + tombol Google Maps) tertutup untuk pengunjung.
        $this->get('/trip-planner/hasil')->assertRedirect('/login');
        $this->get('/login')->assertSee('Kriteria Trip Planner-mu sudah tersimpan');
    }

    public function test_validasi_tetap_berjalan_sebelum_diminta_login(): void
    {
        $this->post('/trip-planner/generate', ['duration' => '3jam'])->assertSessionHasErrors('budget');
        $this->assertNull(session(TripPlannerController::PENDING));
    }

    public function test_setelah_login_trip_langsung_disusun_tanpa_isi_ulang(): void
    {
        $picks = Destination::published()->whereNotNull('latitude')->orderBy('estimated_visit_minutes')->take(2)->pluck('id')->all();
        $this->post('/trip-planner/generate', ['duration' => '1hari', 'budget' => 500000, 'picks' => $picks, 'autofill' => 1])
            ->assertRedirect('/login');

        $this->post('/login', ['email' => 'wisatawan@desanur.id', 'password' => 'password'])
            ->assertRedirect(route('planner.resume'));
        $this->get('/trip-planner/lanjutkan')->assertRedirect(route('planner.result'));

        $draft = session(TripPlannerController::DRAFT);
        $this->assertSame('1hari', $draft['duration']);
        $this->assertNull(session(TripPlannerController::PENDING));
        $this->get('/trip-planner/hasil')->assertOk()->assertSee('Buka di Google Maps');
    }

    public function test_wisatawan_langsung_bisa_generate(): void
    {
        $this->actingAs($this->wisatawan());
        $this->get('/trip-planner')->assertOk()->assertDontSee('Login &amp; Generate', false);
        for ($i = 0; $i < 4; $i++) {
            $this->post('/trip-planner/generate', ['duration' => '3jam', 'budget' => 300000])->assertRedirect(route('planner.result'));
        }
        $this->get('/trip-planner/lanjutkan')->assertRedirect(route('planner.index')); // tanpa kriteria tertunda
    }

    public function test_data_tertunda_yang_dimanipulasi_ditolak(): void
    {
        $this->actingAs($this->wisatawan())
            ->withSession([TripPlannerController::PENDING => ['duration' => '2minggu', 'budget' => -5]])
            ->get('/trip-planner/lanjutkan')->assertRedirect(route('planner.index'))->assertSessionHasErrors(['duration', 'budget']);
    }

    public function test_rekomendasi_pengunjung_dibatasi_lalu_diminta_login(): void
    {
        config(['desanur.guest_limits.recommendation.per_session' => 2]);

        $this->get('/rekomendasi?budget=150000')->assertOk()->assertSee('rekomendasi teratas');
        $this->get('/rekomendasi?budget=200000')->assertOk()->assertSee('rekomendasi teratas');
        $this->get('/rekomendasi?budget=250000')->assertOk()
            ->assertSee('Lanjutkan sebagai Wisatawan')->assertDontSee('rekomendasi teratas');
        $this->get('/rekomendasi?budget=')->assertSessionHasErrors('budget');
    }

    public function test_kuota_rekomendasi_ip_mencegah_akal_akalan_hapus_cookie(): void
    {
        config(['desanur.guest_limits.recommendation.per_session' => 5, 'desanur.guest_limits.recommendation.per_ip' => 2]);

        $this->get('/rekomendasi?budget=150000')->assertSee('rekomendasi teratas');
        $this->flushSession();
        $this->get('/rekomendasi?budget=150000')->assertSee('rekomendasi teratas');
        $this->flushSession();
        $this->get('/rekomendasi?budget=150000')->assertSee('Lanjutkan sebagai Wisatawan');
    }
}
