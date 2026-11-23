<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Review;
use App\Models\User;
use App\Services\ItineraryService;
use App\Services\RecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian black-box sesuai kebutuhan fungsional SRS (BAB VI).
 */
class DeSanurTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_halaman_publik_dapat_diakses(): void
    {
        foreach (['/', '/explore', '/cari', '/rekomendasi', '/trip-planner', '/login', '/registrasi', '/destinasi/pantai-sanur'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_lima_kategori_resmi_dan_jumlah_destinasi_mvp(): void
    {
        $this->assertSame(
            ['Wisata Alam', 'Kuliner', 'Aktivitas dan Rekreasi', 'Wellness dan Relaksasi', 'Event dan Aktivitas Lokal'],
            Category::orderBy('id')->pluck('name')->all()
        );
        $total = Destination::count();
        $this->assertTrue($total >= 40 && $total <= 50, "Target MVP 40–50 destinasi, ada {$total}");
    }

    public function test_kf01_registrasi_role_default_wisatawan_dan_password_di_hash(): void
    {
        $this->post('/registrasi', ['name' => 'Uji', 'email' => 'uji@test.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertRedirect(route('login')); // UC-01 langkah 6: diarahkan ke halaman Login
        $this->assertGuest();
        $this->post('/registrasi', ['name' => 'Uji', 'email' => 'uji@test.id', 'password' => 'pendek', 'password_confirmation' => 'beda'])
            ->assertSessionHasErrors(['email', 'password']);
        $user = User::where('email', 'uji@test.id')->first();
        $this->assertSame('wisatawan', $user->role);
        $this->assertNotSame('rahasia123', $user->password_hash);
        $this->assertTrue($user->verifyPassword('rahasia123'));
    }

    public function test_kf02_login_mengarahkan_sesuai_role(): void
    {
        $this->post('/login', ['email' => 'admin@desanur.id', 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_knf01_halaman_admin_hanya_untuk_admin(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::where('role', 'wisatawan')->first())->get('/admin')->assertForbidden();
        $this->actingAs(User::where('role', 'admin')->first())->get('/admin')->assertOk();
    }

    public function test_uc04_draft_tidak_tampil_ke_publik(): void
    {
        $draft = Destination::where('status', 'draft')->first();
        $this->get('/destinasi/'.$draft->slug)->assertNotFound();
    }

    public function test_kf07_budget_wajib_dan_tanpa_harga_tidak_otomatis_sesuai(): void
    {
        $this->get('/rekomendasi?duration=3jam')->assertOk(); // form saja
        $this->get('/rekomendasi?budget=')->assertSessionHasErrors('budget');

        $unpriced = Destination::published()->first();
        $unpriced->update(['price_min' => null, 'price_max' => null]);

        $results = app(RecommendationService::class)->recommend(['budget' => 10_000_000]);
        $this->assertFalse($results->contains(fn ($r) => $r['destination']->id === $unpriced->id));
        $results->each(fn ($r) => $this->assertLessThanOrEqual(10_000_000, $r['destination']->price_min));
        $this->assertNotEmpty($results->first()['reasons']);
    }

    public function test_kf08_trip_planner_mematuhi_durasi_budget_dan_urutan(): void
    {
        $service = app(ItineraryService::class);
        foreach (config('desanur.durations') as $key => $d) {
            $result = $service->generate(['duration' => $key, 'budget' => 300000]);
            $this->assertTrue($result['ok']);
            $trip = $service->present($result['draft']);
            $this->assertLessThanOrEqual($d['minutes'], $trip['used_minutes']);
            $this->assertLessThanOrEqual($d['max_stops'], count($trip['stops']));
            $this->assertLessThanOrEqual(300000, $trip['total_cost']);
            $this->assertStringContainsString('google.com/maps/dir', $trip['google_maps_url']);
            $this->assertSame(range(1, count($trip['stops'])), array_column($trip['stops'], 'sequence'));
        }
    }

    public function test_kf08_pilihan_melebihi_durasi_ditolak(): void
    {
        $ids = Destination::published()->whereNotNull('latitude')->orderByDesc('estimated_visit_minutes')->take(3)->pluck('id')->all();
        $result = app(ItineraryService::class)->generate(['duration' => '3jam', 'budget' => 10_000_000], $ids);
        $this->assertFalse($result['ok']);
    }

    public function test_kf09_simpan_itinerary_butuh_login_dan_judul(): void
    {
        // Pengunjung: Generate & simpan diarahkan ke Login.
        $this->post('/trip-planner/generate', ['duration' => '3jam', 'budget' => 150000])->assertRedirect('/login');
        $this->get('/trip-planner/hasil')->assertRedirect('/login');

        $user = User::where('email', 'wisatawan@desanur.id')->first();
        $this->actingAs($user)->post('/trip-planner/generate', ['duration' => '3jam', 'budget' => 150000])->assertRedirect(route('planner.result'));
        $this->actingAs($user)->post('/itinerary-saya', ['title' => ''])->assertSessionHasErrors('title');
        $this->actingAs($user)->post('/itinerary-saya', ['title' => 'Uji Trip'])->assertRedirect();
        $this->assertDatabaseHas('itineraries', ['user_id' => $user->id, 'title' => 'Uji Trip', 'duration_minutes' => 180]);
    }

    public function test_kf09_hanya_pemilik_yang_dapat_mengelola_itinerary(): void
    {
        $owner = User::where('email', 'wisatawan@desanur.id')->first();
        $other = User::where('role', 'wisatawan')->where('id', '!=', $owner->id)->first();
        $itinerary = $owner->itineraries()->first();
        $this->actingAs($other)->get('/itinerary-saya/'.$itinerary->id)->assertForbidden();
        $this->actingAs($other)->delete('/itinerary-saya/'.$itinerary->id)->assertForbidden();
    }

    public function test_kf10_favorit_sekali_per_pengguna(): void
    {
        $user = User::where('email', 'wisatawan@desanur.id')->first();
        $d = Destination::where('slug', 'pantai-karang')->first();
        $this->actingAs($user)->post("/destinasi/{$d->id}/favorit");
        $this->assertDatabaseCount('favorites', 4);
        $this->actingAs($user)->post("/destinasi/{$d->id}/favorit");
        $this->assertDatabaseMissing('favorites', ['user_id' => $user->id, 'destination_id' => $d->id]);
    }

    public function test_kf11_review_baru_berstatus_pending(): void
    {
        $user = User::where('email', 'wisatawan@desanur.id')->first();
        $d = Destination::where('slug', 'pantai-karang')->first();
        $this->actingAs($user)->post("/destinasi/{$d->id}/review", ['rating' => '', 'comment' => ''])->assertSessionHasErrors(['rating', 'comment']);
        $this->actingAs($user)->post("/destinasi/{$d->id}/review", ['rating' => 5, 'comment' => 'Sangat menyenangkan!']);
        $this->assertDatabaseHas('reviews', ['destination_id' => $d->id, 'user_id' => $user->id, 'status' => 'pending']);
    }

    public function test_kf14_moderasi_review(): void
    {
        $admin = User::where('role', 'admin')->first();
        $review = Review::where('status', 'pending')->first();
        $this->actingAs($admin)->patch("/admin/review/{$review->id}", ['status' => 'approved']);
        $this->assertSame('approved', $review->fresh()->status);
    }

    public function test_kf12_status_hanya_published_atau_draft(): void
    {
        $admin = User::where('role', 'admin')->first();
        $d = Destination::first();
        $this->actingAs($admin)->patch("/admin/destinasi/{$d->id}/status", ['status' => 'arsip'])->assertSessionHasErrors('status');
        $this->actingAs($admin)->patch("/admin/destinasi/{$d->id}/status", ['status' => 'draft']);
        $this->assertSame('draft', $d->fresh()->status);
    }

    public function test_knf05_backup_data_transaksi(): void
    {
        $this->artisan('desanur:backup')->assertSuccessful();
    }

    public function test_kf03_logout_kembali_ke_beranda(): void
    {
        $this->actingAs(User::where('role', 'wisatawan')->first())->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
