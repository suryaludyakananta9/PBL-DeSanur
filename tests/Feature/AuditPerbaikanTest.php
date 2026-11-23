<?php

namespace Tests\Feature;

use App\Livewire\Public\Planner\TripPickButton;
use App\Livewire\Traveler\Favorite\FavoriteButton;
use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\ItineraryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Perbaikan hasil audit: terjemahan notifikasi dan destinasi yang dijadikan draft di itinerary tersimpan. */
class AuditPerbaikanTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function wisatawan(): User
    {
        return User::where('email', 'wisatawan@desanur.id')->first();
    }

    public function test_notifikasi_favorit_dan_trip_planner_ikut_bahasa_inggris(): void
    {
        $user = $this->wisatawan();
        $d = Destination::published()->whereNotIn('id', $user->favorites()->pluck('destination_id'))->first();
        // Bahasa pilihan pengunjung disimpan di cookie; dibaca ulang pada setiap permintaan Livewire.
        app()->setLocale('en');
        Livewire::withCookies(['desanur_lang' => 'en'])->actingAs($user)->test(FavoriteButton::class, ['destinationId' => $d->id])
            ->call('toggle')->assertDispatched('toast', message: 'Added to favourites.')
            ->call('toggle')->assertDispatched('toast', message: 'Removed from favourites.');

        Livewire::withCookies(['desanur_lang' => 'en'])->test(TripPickButton::class, ['destinationId' => $d->id])
            ->call('toggle')->assertDispatched('toast', message: 'Added to Trip Planner.')
            ->call('toggle')->assertDispatched('toast', message: 'Removed from Trip Planner.');
    }

    public function test_pesan_ubah_status_admin_memakai_label_status(): void
    {
        $admin = User::where('email', 'admin@desanur.id')->first();
        $d = Destination::published()->first();

        $this->actingAs($admin)->from(route('admin.destinations'))
            ->patch(route('admin.destinations.status', $d), ['status' => 'draft'])
            ->assertSessionHas('success', 'Status "'.$d->name.'" diubah menjadi Draft.');
    }

    public function test_destinasi_draft_di_itinerary_tersimpan_ditandai_tidak_tersedia(): void
    {
        $user = $this->wisatawan();
        [$a, $b] = Destination::published()->orderBy('id')->take(2)->get()->all();
        $it = Itinerary::createItinerary($user, 'Trip Sore', 300);
        ItineraryItem::addDestination($it, $a->id, 1, 60);
        ItineraryItem::addDestination($it, $b->id, 2, 60);
        $b->updateStatus(Destination::STATUS_DRAFT);

        $page = $this->actingAs($user)->get(route('traveler.itinerary.show', $it))->assertOk()
            ->assertSee('Tidak tersedia lagi')
            ->assertSee('class="stop-gone-note"', false)
            ->assertSee(route('destination.detail', $a->slug), false)
            ->assertDontSee(route('destination.detail', $b->slug), false);
        $this->assertSame(1, substr_count($page->getContent(), 'class="stop is-gone"'));

        $this->actingAs($user)->get(route('traveler.itineraries'))->assertSee('Tidak tersedia lagi');

        // Itinerary tetap bisa diubah walau berisi destinasi draft (destinasi lama boleh dipertahankan).
        $this->actingAs($user)->put(route('traveler.itinerary.update', $it), [
            'title' => 'Trip Sore Baru',
            'items' => [['id' => $b->id, 'planned_duration' => 60], ['id' => $a->id, 'planned_duration' => 60]],
        ])->assertSessionHasNoErrors();
        $this->assertSame('Trip Sore Baru', $it->fresh()->title);
    }

    public function test_itinerary_tanpa_destinasi_draft_tidak_menampilkan_tanda(): void
    {
        $user = $this->wisatawan();
        $it = Itinerary::createItinerary($user, 'Trip Biasa', 180);
        ItineraryItem::addDestination($it, Destination::published()->first()->id, 1, 60);

        $this->actingAs($user)->get(route('traveler.itinerary.show', $it))->assertOk()
            ->assertDontSee('stop-gone', false);
    }

    public function test_seeder_dijalankan_ulang_tidak_membuat_data_ganda(): void
    {
        $users = User::count();
        $destinations = Destination::count();

        $this->seed();

        $this->assertSame($users, User::count());
        $this->assertSame($destinations, Destination::count());
    }
}
