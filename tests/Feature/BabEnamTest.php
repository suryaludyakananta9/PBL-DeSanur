<?php

namespace Tests\Feature;

use App\Livewire\Traveler\Favorite\FavoriteButton;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Favorite;
use App\Models\Review;
use App\Models\User;
use App\Services\ItineraryService;
use App\Services\RecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Skenario SRS Bab 6 yang sebelumnya belum punya bukti uji otomatis:
 * IT-04, IT-05, ST-12, ST-14, ST-17, ST-18, ST-25, ST-28, ST-39, NF-08.
 * (UAT, Performance, dan uji lintas browser dijalankan terpisah; lihat Hasil Uji Bab 6.)
 */
class BabEnamTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function wisatawan(): User
    {
        return User::where('email', 'wisatawan@desanur.id')->first();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@desanur.id')->first();
    }

    public function test_it04_st12_detail_dengan_koordinat_menampilkan_peta_galeri_dan_review(): void
    {
        $d = Destination::published()->whereNotNull('latitude')->has('images')->has('facilities')->first();
        Review::create(['user_id' => $this->wisatawan()->id, 'destination_id' => $d->id, 'rating' => 5, 'comment' => 'Review disetujui ST-12.', 'status' => 'approved']);

        $this->get('/destinasi/'.$d->slug)->assertOk()
            ->assertSee('id="destination-map"', false)
            ->assertSee('data-lat="'.$d->latitude.'"', false)
            ->assertSee('data-lng="'.$d->longitude.'"', false)
            ->assertSee('class="gallery', false)
            ->assertSee($d->facilities->first()->name)
            ->assertSee('Review disetujui ST-12.');
    }

    public function test_st14_rekomendasi_menampilkan_daftar_beserta_alasan(): void
    {
        $res = $this->get('/rekomendasi?budget=300000&duration=5jam&zone=tengah&interests[]=pantai-laut')->assertOk();
        $html = $res->getContent();
        $this->assertGreaterThan(0, substr_count($html, '/destinasi/'), 'Daftar rekomendasi harus berisi destinasi.');
        $first = app(RecommendationService::class)->recommend(['budget' => 300000, 'duration' => '5jam', 'zone' => 'tengah', 'interests' => ['pantai-laut']])->first();
        $res->assertSee($first['destination']->display_name)->assertSee($first['reasons'][0]);
    }

    public function test_it05_st17_st18_trip_planner_tiga_durasi_peta_dan_google_maps(): void
    {
        $this->actingAs($this->wisatawan());
        foreach (array_keys(config('desanur.durations')) as $durasi) {
            $this->post('/trip-planner/generate', ['duration' => $durasi, 'budget' => 300000])->assertRedirect(route('planner.result'));
            $res = $this->get('/trip-planner/hasil')->assertOk()
                ->assertSee('id="trip-map"', false)
                ->assertSee('google.com/maps/dir', false)
                ->assertSee('target="_blank"', false);
        }

        // ST-18: urutan tujuan di tautan Google Maps sama dengan urutan itinerary.
        $result = app(ItineraryService::class)->generate(['duration' => '1hari', 'budget' => 500000]);
        $trip = app(ItineraryService::class)->present($result['draft']);
        $last = end($trip['stops']);
        parse_str((string) parse_url($trip['google_maps_url'], PHP_URL_QUERY), $q);
        $this->assertSame($last['destination']->latitude.','.$last['destination']->longitude, $q['destination']);
    }

    public function test_st25_tambah_lalu_hapus_favorit_lewat_tombol(): void
    {
        $u = $this->wisatawan();
        $d = Destination::published()->first();
        Favorite::where('user_id', $u->id)->where('destination_id', $d->id)->delete();

        $this->actingAs($u);
        $c = Livewire::test(FavoriteButton::class, ['destinationId' => $d->id])->call('toggle')->assertSet('isFavorite', true);
        $this->assertDatabaseHas('favorites', ['user_id' => $u->id, 'destination_id' => $d->id]);
        $this->get('/favorit')->assertOk()->assertSee($d->name);

        $c->call('toggle')->assertSet('isFavorite', false);
        $this->assertDatabaseMissing('favorites', ['user_id' => $u->id, 'destination_id' => $d->id]);
    }

    public function test_st28_admin_menambah_destinasi_lengkap(): void
    {
        $this->actingAs($this->admin())->post('/admin/destinasi', [
            'category_id' => Category::where('slug', 'wisata-alam')->value('id'),
            'name' => 'Pantai Uji ST-28', 'description' => 'Data lengkap untuk uji ST-28.', 'address' => 'Sanur',
            'latitude' => '-8.6905', 'longitude' => '115.2610', 'price_min' => 0, 'price_max' => 10000,
            'opening_hours' => '24 jam', 'estimated_visit_minutes' => 60, 'status' => 'published',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('destinations', ['slug' => 'pantai-uji-st-28', 'status' => 'published', 'latitude' => -8.6905]);
        $this->get('/admin/destinasi')->assertOk()->assertSee('Pantai Uji ST-28');
    }

    public function test_st39_hapus_destinasi_yang_dipakai_itinerary_ditolak(): void
    {
        $d = Destination::published()->whereNotNull('latitude')->first();
        app(ItineraryService::class)->save($this->wisatawan(), 'Trip ST-39', ['duration' => '3jam', 'items' => [['id' => $d->id, 'planned_duration' => 60]]]);

        $this->actingAs($this->admin())->delete('/admin/destinasi/'.$d->id)->assertSessionHas('error');
        $this->assertDatabaseHas('destinations', ['id' => $d->id]);
    }

    public function test_nf08_destinasi_published_punya_sumber_dan_status_verifikasi(): void
    {
        foreach (Destination::published()->get() as $d) {
            $this->assertNotEmpty($d->source_url, "{$d->name} belum punya sumber informasi.");
        }
        $unverified = Destination::published()->whereNull('verified_at')->first();
        if ($unverified) {
            $this->get('/destinasi/'.$unverified->slug)->assertOk()->assertSee('Estimasi, belum diverifikasi');
        }
        $verified = Destination::published()->whereNotNull('verified_at')->first();
        $this->get('/destinasi/'.$verified->slug)->assertOk()->assertSee('Terverifikasi', false);
    }
}
