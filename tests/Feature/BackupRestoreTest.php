<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Favorite;
use App\Models\Itinerary;
use App\Models\ItineraryItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** KNF-05: backup lalu pulihkan favorit, review, dan itinerary. */
class BackupRestoreTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function dataAwal(): array
    {
        $user = User::where('email', 'wisatawan@desanur.id')->first();
        [$a, $b] = Destination::published()->orderBy('id')->take(2)->get()->all();
        Favorite::addFavorite($user->id, $a->id);
        Review::createReview($user->id, $b->id, 5, 'Pantainya bersih dan tenang.');
        $it = Itinerary::createItinerary($user, 'Trip Pagi', 180);
        ItineraryItem::addDestination($it, $a->id, 1, 60);
        ItineraryItem::addDestination($it, $b->id, 2, 45);

        return [$user, $it];
    }

    public function test_backup_lalu_restore_mengembalikan_data_yang_hilang(): void
    {
        Storage::fake('local');
        [$user, $it] = $this->dataAwal();
        $favorit = Favorite::count();
        $review = Review::count();

        $this->artisan('desanur:backup')->assertSuccessful();
        $this->assertCount(1, Storage::disk('local')->files('backups'));

        DB::table('itinerary_items')->delete();
        DB::table('itineraries')->delete();
        DB::table('reviews')->delete();
        DB::table('favorites')->delete();

        $this->artisan('desanur:restore', ['--force' => true])->assertSuccessful();

        $this->assertSame($favorit, Favorite::count());
        $this->assertSame($review, Review::count());
        $restored = Itinerary::with('items')->find($it->id);
        $this->assertSame('Trip Pagi', $restored->title);
        $this->assertSame($user->id, $restored->user_id);
        $this->assertSame([1, 2], $restored->items->sortBy('sequence')->pluck('sequence')->values()->all());
        $this->assertSame([60, 45], $restored->items->sortBy('sequence')->pluck('planned_duration')->values()->all());

        // Pemulihan aman diulang: tidak membuat data ganda.
        $this->artisan('desanur:restore', ['--force' => true])->assertSuccessful();
        $this->assertSame($favorit, Favorite::count());
        $this->assertSame(2, ItineraryItem::where('itinerary_id', $it->id)->count());
    }

    public function test_restore_tidak_menimpa_itinerary_milik_akun_lain(): void
    {
        Storage::fake('local');
        [, $it] = $this->dataAwal();
        $this->artisan('desanur:backup')->assertSuccessful();

        // id yang sama kini milik akun lain.
        $lain = User::factory()->create();
        DB::table('itinerary_items')->where('itinerary_id', $it->id)->delete();
        DB::table('itineraries')->where('id', $it->id)->update(['user_id' => $lain->id, 'title' => 'Milik orang lain']);

        $this->artisan('desanur:restore', ['--force' => true])->assertSuccessful();
        $this->assertSame('Milik orang lain', Itinerary::find($it->id)->title);
        $this->assertSame($lain->id, Itinerary::find($it->id)->user_id);
    }

    public function test_restore_tanpa_file_backup_gagal_dengan_pesan(): void
    {
        Storage::fake('local');
        $this->artisan('desanur:restore', ['--force' => true])
            ->expectsOutputToContain('File backup tidak ditemukan')
            ->assertFailed();
    }
}
