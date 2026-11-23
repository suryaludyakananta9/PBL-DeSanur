<?php

namespace Tests\Feature;

use App\Models\Itinerary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Menu akun di header (avatar + kartu menu) dan notifikasi itinerary baru di avatar. */
class HeaderAkunTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function wisatawan(): User
    {
        return User::where('email', 'wisatawan@desanur.id')->first();
    }

    public function test_pengunjung_melihat_login_dan_registrasi_tanpa_menu_akun(): void
    {
        $this->get('/explore')->assertOk()
            ->assertSee('class="account-link"', false)
            ->assertSee('class="account-cta"', false)
            ->assertDontSee('data-account-toggle', false);
    }

    public function test_wisatawan_melihat_menu_akun_dengan_semua_tautan(): void
    {
        $user = $this->wisatawan();
        $this->actingAs($user)->get('/explore')->assertOk()
            ->assertSee('data-account-toggle', false)
            ->assertSee('data-account-menu', false)
            ->assertSee(route('traveler.favorites'), false)
            ->assertSee(route('traveler.itineraries'), false)
            ->assertSee(route('traveler.profile'), false)
            ->assertSee(route('logout'), false)
            ->assertSee($user->email);
    }

    public function test_itinerary_baru_memunculkan_angka_di_avatar_lalu_hilang_setelah_dilihat(): void
    {
        $user = $this->wisatawan();

        // Kunjungan pertama: itinerary lama tidak dihitung sebagai baru.
        $this->actingAs($user)->get('/explore')->assertDontSee('data-account-badge', false);

        $this->travel(5)->seconds();
        Itinerary::createItinerary($user, 'Trip Pantai', 180);
        $this->travel(5)->seconds();
        Itinerary::createItinerary($user, 'Trip Kuliner', 300);

        $this->actingAs($user)->get('/explore')
            ->assertSee('data-account-badge', false)
            ->assertSeeInOrder(['data-account-badge>', '2', '</span>'], false)
            ->assertSee('class="menu-dot"', false);

        // Membuka "Itinerary Saya": dua itinerary ditandai Baru, notifikasi dihapus.
        $page = $this->actingAs($user)->get('/itinerary-saya')->assertOk();
        $this->assertSame(2, substr_count($page->getContent(), 'class="itin-new"'));
        $page->assertDontSee('data-account-badge', false);

        $this->actingAs($user)->get('/explore')->assertDontSee('data-account-badge', false);
        $this->actingAs($user)->get('/itinerary-saya')->assertDontSee('class="itin-new"', false);
    }

    public function test_admin_melihat_dashboard_tanpa_notifikasi_itinerary(): void
    {
        $admin = User::where('email', 'admin@desanur.id')->first();
        $this->actingAs($admin)->get('/explore')->assertOk()
            ->assertSee(route('admin.dashboard'), false)
            ->assertDontSee('data-account-badge', false)
            ->assertDontSee(route('traveler.favorites'), false);
    }
}
