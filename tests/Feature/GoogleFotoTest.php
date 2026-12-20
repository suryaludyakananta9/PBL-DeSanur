<?php

namespace Tests\Feature;

use App\Models\Destination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleFotoTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_tanpa_kunci_api_tampil_foto_menyusul(): void
    {
        config(['desanur.google_places_key' => null]);
        $d = Destination::published()->doesntHave('images')->firstOrFail();

        $this->assertStringContainsString('foto-menyusul', $d->cover_url);
        $this->get(route('destination.detail', $d->slug))->assertOk()->assertSee('Foto asli tempat ini sedang diambil tim DeSanur.', false);
    }

    public function test_dengan_kunci_api_foto_asli_google_maps_dan_nama_fotografer(): void
    {
        config(['desanur.google_places_key' => 'uji']);
        Http::fake([
            'places.googleapis.com/v1/places:searchText' => Http::response(['places' => [['id' => 'x', 'photos' => [
                ['name' => 'places/x/photos/a', 'authorAttributions' => [['displayName' => 'Wayan Uji']]],
                ['name' => 'places/x/photos/b', 'authorAttributions' => [['displayName' => 'Made Uji']]],
            ]]]]),
            'places.googleapis.com/v1/places/x/photos/*' => Http::response(['photoUri' => 'https://lh3.googleusercontent.com/foto-uji']),
        ]);
        $d = Destination::published()->doesntHave('images')->firstOrFail();

        $this->assertStringContainsString('/foto-tempat/'.$d->slug.'/0', $d->cover_url);
        $this->get(route('destination.detail', $d->slug))->assertOk()->assertSee('Wayan Uji · Google Maps', false);
        $this->get(route('foto.google', ['slug' => $d->slug, 'n' => 1]))->assertRedirect('https://lh3.googleusercontent.com/foto-uji');
    }

    public function test_url_foto_selain_google_ditolak(): void
    {
        config(['desanur.google_places_key' => 'uji']);
        Http::fake([
            'places.googleapis.com/v1/places:searchText' => Http::response(['places' => [['photos' => [['name' => 'places/x/photos/a']]]]]),
            'places.googleapis.com/v1/places/x/photos/*' => Http::response(['photoUri' => 'https://evil.example.com/x.jpg']),
        ]);
        $d = Destination::published()->doesntHave('images')->firstOrFail();

        $this->get(route('foto.google', ['slug' => $d->slug, 'n' => 0]))->assertRedirect(asset(config('desanur.fallback_image')));
    }
}
