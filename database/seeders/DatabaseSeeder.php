<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Destination;
use App\Models\DestinationImage;
use App\Models\Facility;
use App\Models\Favorite;
use App\Models\Review;
use App\Models\User;
use App\Services\ItineraryService;
use App\Support\FotoLokal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data awal DeSanur (MVP).
 * - 1 akun admin utama + akun wisatawan contoh (SRS: hanya satu admin).
 * - 5 kategori resmi (SRS 4.6 Kelas Categories).
 * - 45 destinasi kawasan Sanur (44 published + 1 draft), 8–10 per kategori (SRS 1.2.2: 40–50).
 *
 * CATATAN KNF-07: setiap destinasi punya source_url. 41 dari 44 destinasi published sudah
 * diverifikasi daring (verified_at = 19 Des 2026); 3 sisanya (harga/jam belum ditemukan)
 * tetap ditandai "belum diverifikasi" di UI sampai dicek tim. Koordinat destinasi baru
 * masih perkiraan dan perlu dicocokkan dengan Google Maps.
 */
class DatabaseSeeder extends Seeder
{
    private function px(int $id): string
    {
        return "https://images.pexels.com/photos/{$id}/pexels-photo-{$id}.jpeg?auto=compress&cs=tinysrgb&w=1600";
    }

    private function wm(string $file): string
    {
        return 'https://commons.wikimedia.org/wiki/Special:FilePath/'.rawurlencode($file).'?width=1600';
    }

    public function run(): void
    {
        // Seeder hanya untuk database kosong: menjalankannya lagi (mis. `composer setup` ulang)
        // tidak membuat data ganda. Untuk mengulang dari awal: php artisan migrate:fresh --seed
        if (Category::exists() || User::exists()) {
            $this->command?->warn('Data awal sudah ada, seeder dilewati. Untuk mengulang dari awal: php artisan migrate:fresh --seed');

            return;
        }

        // ---------------------------------------------------------------- Users
        // Keamanan (weak_password_detection - default credentials):
        // password akun awal hanya "password" di mode local/testing. Di server lain dipakai
        // DESANUR_ADMIN_PASSWORD dari .env atau password acak yang ditampilkan SEKALI di terminal.
        $adminPassword = config('security.admin_seed_password') ?: (app()->environment('local', 'testing') ? 'password' : Str::password(20));
        $demoPassword = app()->environment('local', 'testing') ? 'password' : Str::password(20);
        if (! app()->environment('local', 'testing') && ! config('security.admin_seed_password')) {
            $this->command?->warn("Password admin@desanur.id: {$adminPassword} (simpan sekarang, tidak ditampilkan lagi)");
        }

        $makeUser = fn (string $name, string $email, string $password, string $role) => tap(
            (new User)->forceFill(['name' => $name, 'email' => $email, 'password_hash' => $password, 'role' => $role])
        )->save();

        $makeUser('Administrator DeSanur', 'admin@desanur.id', $adminPassword, User::ROLE_ADMIN);
        $traveler = $makeUser('Wisatawan Sanur', 'wisatawan@desanur.id', $demoPassword, User::ROLE_WISATAWAN);
        $others = collect([
            ['Ayu Lestari', 'ayu@contoh.id'], ['Made Wirawan', 'made@contoh.id'], ['Sarah Jensen', 'sarah@contoh.id'],
        ])->map(fn ($u) => $makeUser($u[0], $u[1], $demoPassword, User::ROLE_WISATAWAN));

        // ----------------------------------------------------------- Categories
        $categories = collect([
            ['Wisata Alam', 'wisata-alam', 'Pantai berpasir putih, laut tenang berlapis terumbu, mangrove, dan matahari terbit di pesisir timur Bali.'],
            ['Kuliner', 'kuliner', 'Warung legendaris, pasar malam, hingga kafe tepi pantai. Rasa Sanur dari pagi sampai malam.'],
            ['Aktivitas dan Rekreasi', 'aktivitas-dan-rekreasi', 'Bersepeda di jalur pesisir, snorkeling, kitesurfing, museum, dan jejak sejarah Sanur.'],
            ['Wellness dan Relaksasi', 'wellness-dan-relaksasi', 'Yoga pagi di tepi pantai, spa tradisional Bali, dan ruang hening untuk memulihkan diri.'],
            ['Event dan Aktivitas Lokal', 'event-dan-aktivitas-lokal', 'Festival desa, layang-layang raksasa, upacara adat, dan keseharian warga pesisir Sanur.'],
        ])->mapWithKeys(fn ($c) => [$c[1] => Category::create(['name' => $c[0], 'slug' => $c[1], 'description' => $c[2]])]);

        // ----------------------------------------------------------- Facilities
        $facilityNames = [
            'parkir' => ['Area Parkir', 'Parkir kendaraan roda dua dan roda empat.'],
            'toilet' => ['Toilet Umum', 'Toilet umum / kamar bilas untuk pengunjung.'],
            'gazebo' => ['Gazebo & Area Duduk', 'Tempat berteduh dan bersantai.'],
            'kuliner' => ['Warung & Kafe Sekitar', 'Pilihan makanan dan minuman di sekitar lokasi.'],
            'sewa' => ['Penyewaan Peralatan', 'Sewa sepeda, papan, atau alat snorkeling.'],
            'difabel' => ['Akses Ramah Difabel', 'Jalur atau fasilitas yang memudahkan pengguna kursi roda.'],
            'wifi' => ['Wi-Fi', 'Akses internet nirkabel.'],
            'pemandu' => ['Pemandu / Instruktur', 'Tersedia pemandu lokal atau instruktur bersertifikat.'],
            'jalur' => ['Jalur Pejalan Kaki', 'Terhubung dengan jalur pesisir (beach walk) Sanur.'],
            'ibadah' => ['Tempat Ibadah Terdekat', 'Pura atau tempat ibadah di sekitar lokasi.'],
        ];
        $facilities = collect($facilityNames)->map(fn ($f) => Facility::create(['name' => $f[0], 'description' => $f[1]]));

        // --------------------------------------------------------------- Images
        $img = [
            'sanur_boats_sunset' => $this->px(15559166),
            'sanur_walk_mountain' => $this->px(15167059), 'sanur_sunset_silhouette' => $this->px(15118404), 'sanur_pier_drone' => $this->px(21544601),
            'sanur_rocks_couple' => $this->px(11462434), 'sanur_dawn_walk' => $this->px(15167061),
            'sanur_kids_sunset' => $this->px(15559162), 'sanur_kids_attire' => $this->px(15001881), 'gazebo_sunrise' => $this->px(7633835), 'hut_sunset' => $this->px(5939986), 'fishing_boats' => $this->px(17260783),
            'beach_activities' => $this->px(36342390), 'sunrise_pavilions' => $this->px(6965498),
            'sanur_monochrome' => $this->px(6801575), 'sanur_photographer' => $this->px(15559163), 'calm_sunset' => $this->px(7471705),
            'nasi_campur' => $this->px(37138336), 'satay_sambal' => $this->px(37179934), 'crispy_duck' => $this->px(37107155),
            'street_food' => $this->px(36892251), 'coffee_dessert' => $this->px(9007299),
            'brunch_cafe' => $this->px(15195710), 'pizza_cafe' => $this->px(31651222), 'chef_outdoor' => $this->px(6019592),
            'group_meal' => $this->px(33473442), 'yoga_beach_sunrise' => $this->px(18252921), 'yoga_group_beach' => $this->px(31196615), 'meditate_garden' => $this->px(4458021),
            'yoga_group_lush' => $this->px(31196616), 'foot_massage' => $this->px(9146381), 'couple_massage' => $this->px(19695981),
            'massage' => $this->px(18120171), 'massage_therapy' => $this->px(3881073), 'spa_bath' => $this->px(32208792),
            'kite_board' => $this->px(15577303), 'kite_surf' => $this->px(13862922), 'kayak' => $this->px(34606622), 'paddleboard' => $this->px(8811428),
            'ogoh_statue' => $this->px(31909703), 'ogoh_carry' => $this->px(35814388), 'ogoh_parade' => $this->px(36717206),
            'kecak' => $this->px(35246692), 'nyepi_prayer' => $this->px(15192997),
            'blanjong_temple' => $this->wm('Blanjong temple Bali-05.jpg'),
            'blanjong_temple_2' => $this->wm('Blanjong temple Bali-02.jpg'), 'kite_giant' => $this->wm('Layang-layang Tradisional Raksasa dan Bendera Merah Putih.jpg'),
            'melasti' => $this->wm('Upacara Melasti Masyarakat Hindu Bali.jpg'), 'jukung_morning' => $this->wm('Di Suatu Pagi Bersama Perahu Nelayan.jpg'),
            'jukung' => $this->wm('Jukung Bali (Bali Traditional Boat).jpg'), 'sanur_port' => $this->wm('Sanur Port SF0001.jpg'),
            // Foto lokasi asli kawasan Sanur (Wikimedia Commons, lisensi bebas + kredit di config/desanur.php)
            'pemandangan_sanur' => $this->wm('Pemandangan Pantai Sanur.jpg'), 'agung_sunrise' => $this->wm('Le volcan Agung vu à Sanur (Bali).JPG'),
            'sanur_aspere_08' => $this->wm('250217 Sanur Beach 08.jpg'), 'sanur_aspere_03' => $this->wm('250217 Sanur Beach 03.jpg'),
            'sanur_aspere_07' => $this->wm('250217 Sanur Beach 07.jpg'), 'segara_ayu_view' => $this->wm('Sanur Beach, Bali.jpg'),
            'lemayeur_gate' => $this->wm('Museum Le Mayeur - 2025-02-17 - Andy Mabbett - 01.jpg'), 'lemayeur_house' => $this->wm('Museum Le Mayeur - 2025-02-17 - Andy Mabbett - 04.jpg'),
            'port_arrival' => $this->wm('People Activity at Sanur Beach.jpg'), 'svf_parade' => $this->wm('Parade Budaya SVF 2017.jpg'),
            'kite_mertasari' => $this->wm('Potret Layang-layang Tradisional Raksasa dan Bendera Merah Putih di Pantai Mertasari.jpg'),
            'kite_intl_mertasari' => $this->wm('Festival Layang-layang Internasional Pantai Mertasari.jpg'),
            'offerings_sanur' => $this->wm('Offerings at Sanur Beach, Bali, Indonesia - panoramio.jpg'),
            'pura_segara' => $this->wm('019 Guardian, Pura Segara Sanur, Bali, photograph by Anandajoti Bhikkhu.jpg'),
            'morning_sanur' => $this->wm('Morning in Sanur Beach, Bali.jpg'),
            'terbit_sanur' => $this->wm('Pantai Sanur di waktu terbit matahari.jpg'), 'karang_sunrise' => $this->wm('ESEAP2018 Sunrise at Pantai Karang.jpg'),
            'karang_bale' => $this->wm('Pagi di Sanur-1.jpg'), 'mertasari_aerial' => $this->wm('Sanur, Bali 2017-08-19 (2).jpg'),
            'padang_galak_kite' => $this->wm('Bali Kite Festival (Padang Galak).jpg'), 'pelabuhan_terminal' => $this->wm('Pelabuhan Sanur.jpg'),
            'sanur_reef_air' => $this->wm('Sanur Reef, Bali - Indonesia, seen from the air. (8296731590) (2).jpg'),
            // Foto ilustrasi (Pexels) untuk tempat usaha: menggambarkan jenis layanan/menu, bukan foto tempatnya
            'fish_head_soup' => $this->px(37171020), 'gelato' => $this->px(36583362),
            'beach_cafe' => $this->px(11854678), 'beach_club_pool' => $this->px(7969329),
            'snorkel_reef' => $this->px(2772155), 'freediver_reef' => $this->px(3041866), 'diver_goggles' => $this->px(4747781),
            'craft_market' => $this->px(693617), 'rattan_crafts' => $this->px(37981153), 'shell_crafts_stall' => $this->px(38241595),
            'spa_salon_room' => $this->px(4974567), 'spa_candle_oils' => $this->px(35884502), 'spa_back_massage' => $this->px(6188042),
            'traditional_massage' => $this->px(6186770), 'beachside_massage' => $this->px(37719630), 'outdoor_massage' => $this->px(37719540),
            'luxury_spa_room' => $this->px(35546242), 'spa_massage_calm' => $this->px(6187418),
        ];

        // ---------------------------------------------------------- Destinations
        // [nama, kategori, deskripsi, alamat, lat, lng, harga_min, harga_max, jam, menit, [gambar], [fasilitas], status, source_url, tgl_verifikasi]
        // KNF-07: source_url = halaman rujukan yang dibuka saat verifikasi daring; tgl_verifikasi null = belum terverifikasi
        // (UI menampilkan label "belum diverifikasi"). Verifikasi daring dilakukan 19 Des 2026.
        $data = [
            // ===== WISATA ALAM (8)
            ['Pantai Sanur', 'wisata-alam', 'Pantai ikonik di pesisir timur Bali dengan ombak tenang karena terlindung terumbu karang. Cocok untuk berenang santai, berjalan di jalur pesisir, dan menikmati jukung warna-warni.', 'Jl. Pantai Sanur, Sanur, Denpasar Selatan', -8.676, 115.2641, 0, 0, '24 jam', 90, ['pemandangan_sanur', 'wm:Morning Sunrise at Sanur.jpg', 'wm:Sanur Beach.JPG'], ['parkir', 'toilet', 'gazebo', 'kuliner', 'jalur'], 'published', 'https://www.indonesia.travel/id/id/destination/bali-nusa-tenggara/bali/daya-tarik-pantai-sanur', '2026-12-19'],
            ['Pantai Matahari Terbit', 'wisata-alam', 'Titik favorit menyambut matahari terbit di Sanur Utara. Pagi hari ramai warga lokal berolahraga, perahu nelayan, dan penyeberangan menuju Nusa Penida.', 'Jl. Matahari Terbit, Sanur, Denpasar Selatan', -8.6707861, 115.2616849, 0, 10000, '24 jam (terbaik 05.30–07.30)', 60, ['terbit_sanur', 'agung_sunrise', 'wm:Sunrise in Sanur (44391680675).jpg'], ['parkir', 'toilet', 'kuliner', 'gazebo'], 'published', 'https://www.detik.com/bali/wisata/d-6491163/5-pantai-di-denpasar-yang-cocok-untuk-menikmati-sunrise-pertama-2023', '2026-12-19'],
            ['Pantai Sindhu', 'wisata-alam', 'Pantai berpasir putih yang tenang di Sanur Tengah, terhubung dengan beach walk. Lagunanya dangkal saat surut, aman untuk anak-anak dan keluarga.', 'Jl. Pantai Sindhu, Sanur, Denpasar Selatan', -8.6843724, 115.2645885, 0, 0, '24 jam', 90, ['sanur_aspere_08', 'wm:250217 Sanur Beach 01.jpg', 'wm:250217 Sanur Beach 02.jpg'], ['toilet', 'gazebo', 'kuliner', 'jalur', 'sewa'], 'published', 'https://uk.hotels.com/go/indonesia/sanur-beach', '2026-12-19'],
            ['Pantai Karang', 'wisata-alam', 'Pantai tenang dengan hamparan karang dan perahu nelayan. Spot foto pagi yang syahdu dan titik masuk snorkeling di terumbu dekat pantai.', 'Jl. Pantai Karang, Sanur, Denpasar Selatan', -8.6936599, 115.2666781, 0, 0, '24 jam', 60, ['karang_sunrise', 'karang_bale', 'wm:Sanur beach ESEAP.jpg'], ['gazebo', 'kuliner', 'jalur'], 'published', 'https://www.detik.com/bali/wisata/d-8279117/5-rekomendasi-spot-menyaksikan-sunrise-2026-di-bali', '2026-12-19'],
            ['Pantai Segara Ayu', 'wisata-alam', 'Pantai berlatar pohon kelapa di depan kawasan Segara Village, ideal untuk bermain pasir, berenang, dan menikmati matahari pagi.', 'Jl. Segara Ayu, Sanur, Denpasar Selatan', -8.6824631, 115.2643001, 0, 0, '24 jam', 75, ['segara_ayu_view', 'wm:250214 Wikisource Conference Day 1 - Sanur Beach at the morning 1.jpg', 'wm:250214 Wikisource Conference Day 1 - Sanur Beach at the morning 3.jpg'], ['toilet', 'gazebo', 'kuliner', 'jalur'], 'published', 'https://za.hotels.com/see/go/indonesia/best-sanur-things-to-do', '2026-12-19'],
            ['Pantai Semawang', 'wisata-alam', 'Pantai yang lebih sepi di Sanur Selatan dengan gazebo kayu dan pemandangan perahu. Tempat menyendiri sambil membaca atau bersepeda pelan.', 'Jl. Pantai Semawang, Sanur, Denpasar Selatan', -8.7071293, 115.2627048, 0, 0, '24 jam', 60, ['sanur_aspere_07', 'wm:250217 Sanur Beach 04.jpg', 'wm:250217 Sanur Beach 05.jpg'], ['gazebo', 'jalur', 'kuliner'], 'published', 'https://bali.antaranews.com/berita/284617/berwisata-bahari-menyaksikan-matahari-bangun-di-pantai-sanur', '2026-12-19'],
            ['Pantai Mertasari', 'wisata-alam', 'Pantai luas di ujung selatan Sanur, populer untuk keluarga, layang-layang, dan kitesurfing saat angin musim kemarau. Saat surut, hamparan pasirnya sangat lebar.', 'Jl. Mertasari, Sidakarya, Denpasar Selatan', -8.7125026, 115.2517831, 0, 5000, '24 jam', 90, ['mertasari_aerial', 'wm:Sanur, Bali 2017-08-19 (1).jpg', 'wm:Sanur, Bali 2017-08-19 (3).jpg'], ['parkir', 'toilet', 'gazebo', 'kuliner'], 'published', 'https://uk.hotels.com/go/indonesia/mertasari-beach-sanur', '2026-12-19'],
            ['Pantai Padang Galak', 'wisata-alam', 'Pantai berpasir hitam di utara Sanur yang menjadi lokasi Festival Layang-Layang Bali. Anginnya kencang, langitnya lapang, cocok untuk menikmati senja.', 'Jl. Padang Galak, Kesiman, Denpasar Timur', -8.6581906, 115.26538, 0, 5000, '24 jam', 60, ['padang_galak_kite', 'wm:Pantai Sanur Menghadap Pulau Lembongan.jpg', 'wm:Reflection of the sky at sunrise, Sanur, Bali, Indonesia.jpg'], ['parkir', 'kuliner'], 'published', 'https://www.detik.com/bali/wisata/d-6491163/5-pantai-di-denpasar-yang-cocok-untuk-menikmati-sunrise-pertama-2023', '2026-12-19'],
            // ===== KULINER (9)
            ['Warung Mak Beng', 'kuliner', 'Warung legendaris sejak 1941 dengan satu menu andalan: ikan goreng renyah, sup ikan kepala, dan sambal khas. Antre sedikit, tapi sepadan.', 'Jl. Hang Tuah No. 45, Sanur Kaja', -8.6736875, 115.2629375, 55000, 85000, '08.00 – 22.00', 45, ['fish_head_soup'], ['parkir', 'toilet'], 'published', 'https://www.indonesia.travel/us-en/travel-ideas/gastronomy/warung-mak-beng', '2026-12-19'],
            ['Pasar Malam Sindhu', 'kuliner', 'Pasar malam kecil yang hidup setiap sore: sate, babi guling, nasi campur, martabak, dan jajanan Bali dengan harga warga lokal.', 'Jl. Pungutan No. 2, Sanur', -8.6851101, 115.259878, 15000, 50000, '18.00 – 23.00', 60, ['wm:Pasar Sindu Food Market.jpg', 'wm:Bakso on the Street (Sanur, Bali).jpg', 'wm:Otak-otak Sanur.jpg'], ['parkir'], 'published', 'https://ebooks.denpasartourism.com/en/?p=3903', '2026-12-19'],
            ['Massimo Italian Restaurant', 'kuliner', 'Restoran Italia favorit di Jalan Danau Tamblingan, terkenal dengan pizza oven kayu dan gelato buatan sendiri yang selalu ramai di malam hari.', 'Jl. Danau Tamblingan No. 228, Sanur', -8.7046949, 115.2606167, 80000, 250000, '11.00 – 23.00', 75, ['pizza_cafe', 'gelato'], ['parkir', 'toilet', 'wifi', 'difabel'], 'published', 'https://www.nowbali.co.id/?p=56101', '2026-12-19'],
            ['Genius Cafe Sanur', 'kuliner', 'Kafe tepi pantai berkonsep komunitas dengan menu sehat, kopi, dan kolam renang menghadap laut. Nyaman untuk kerja jarak jauh sambil menikmati angin pantai.', 'Jl. Kusuma Sari, Sanur Kauh (tutup sejak 25 Okt 2026)', -8.7114724, 115.2537421, 60000, 180000, '07.00 – 22.00', 90, ['brunch_cafe'], ['toilet', 'wifi', 'jalur'], 'draft', 'https://thehoneycombers.com/bali/best-restaurants-in-sanur/', '2026-12-19'],
            ['Soul on the Beach', 'kuliner', 'Restoran santai langsung di beach walk dengan menu seafood, salad, dan jus segar. Tempat sarapan atau makan siang sambil menatap jukung.', 'Jl. Pantai Sindhu, Sanur', -8.6852298, 115.2644609, 70000, 200000, '07.00 – 23.00', 75, ['group_meal', 'beach_cafe'], ['toilet', 'wifi', 'jalur'], 'published', 'https://www.liputan6.com/regional/read/6060370/catat-6-rekomendasi-tempat-makan-populer-di-sanur', '2026-12-19'],
            ['Three Monkeys Sanur', 'kuliner', 'Restoran bernuansa taman dengan menu fusion Asia-Mediterania dan musik akustik pada malam tertentu.', 'Jl. Danau Tamblingan, Sanur', -8.6919982, 115.2636004, 90000, 250000, '07.00 – 23.00', 75, ['chef_outdoor'], ['parkir', 'toilet', 'wifi'], 'published', 'https://www.nowbali.co.id/?p=56101', '2026-12-19'],
            ['Byrdhouse Beach Club', 'kuliner', 'Beach club keluarga di Segara Village dengan kolam renang, ayunan, dan menu santai. Ada aktivitas untuk anak pada akhir pekan.', 'Segara Village, Jl. Segara Ayu, Sanur', -8.6833406, 115.2639741, 100000, 300000, 'Setiap hari mulai 06.30', 120, ['beach_club_pool'], ['toilet', 'wifi', 'difabel', 'jalur'], 'published', 'https://thehoneycombers.com/bali/best-restaurants-in-sanur/', '2026-12-19'],
            ['Lilla Warung', 'kuliner', 'Warung keluarga di gang tenang Sanur yang menyajikan masakan Bali dan Indonesia dengan sentuhan menu Barat. Harga bersahabat dan suasana tradisional yang teduh.', 'Jl. Bumi Ayu No. 6, Sanur', -8.6899375, 115.2624375, 30000, 100000, 'Pagi – malam (cek jam terbaru)', 60, ['nasi_campur', 'crispy_duck'], ['parkir'], 'published', 'https://bali.live/places/lilla-warung-1', null],
            ['Café Batu Jimbar', 'kuliner', 'Kafe legendaris di jalan utama Sanur dengan menu Indonesia dan internasional, kue rumahan, dan bahan organik. Setiap Minggu pagi ada pasar organik di depannya.', 'Jl. Danau Tamblingan No. 75A, Sanur', -8.6955436, 115.2637755, 60000, 200000, '07.00 – 23.00', 75, ['coffee_dessert'], ['toilet', 'wifi', 'parkir'], 'published', 'https://www.nowbali.co.id/?p=56101', '2026-12-19'],
            // ===== AKTIVITAS DAN REKREASI (10)
            ['Museum Le Mayeur', 'aktivitas-dan-rekreasi', 'Rumah-museum pelukis Belgia Adrien-Jean Le Mayeur dan penari legong Ni Pollok di tepi Pantai Sanur. Menyimpan lukisan, perabot ukir, dan kisah cinta lintas budaya.', 'Jl. Hang Tuah, Pantai Sanur', -8.6748773, 115.2636777, 20000, 100000, 'Sabtu–Kamis 08.30 – 15.30 (Jumat 08.30 – 12.30)', 60, ['lemayeur_gate', 'lemayeur_house', 'wm:Museum Le Mayeur - 2025-02-17 - Andy Mabbett - 02.jpg', 'wm:Museum Le Mayeur - 2025-02-17 - Andy Mabbett - 03.jpg'], ['toilet', 'pemandu', 'jalur'], 'published', 'https://www.indonesia.travel/gb-en/destination/bali-nusa-tenggara/bali/museum-le-mayeur/', '2026-12-19'],
            ['Jalur Sepeda Pesisir Sanur', 'aktivitas-dan-rekreasi', 'Jalur paving ±5 km dari Pantai Matahari Terbit hingga Mertasari. Sewa sepeda tersedia di banyak titik. Rute datar dan teduh, cocok untuk semua usia.', 'Beach Walk Sanur (Matahari Terbit – Mertasari)', -8.6863, 115.2646, 30000, 50000, '06.00 – 18.00', 90, ['wm:250216 Wikisource Conference Day 3 Photowalk 29.jpg', 'wm:Beautiful morning at Sanur beach, Bali, Indonesia.jpg', 'wm:Pantai Sanur, Bali, Indonesia.jpg', 'wm:Sanur beach.jpg'], ['sewa', 'jalur', 'kuliner', 'toilet'], 'published', 'https://guides.travel.sygic.com/production/en/Sanur', '2026-12-19'],
            ['Snorkeling Terumbu Sanur', 'aktivitas-dan-rekreasi', 'Naik jukung tradisional ke terumbu di lepas pantai Sanur untuk melihat ikan karang dan taman koral. Paket biasanya termasuk alat dan pemandu.', 'Titik keberangkatan Pantai Sindhu, Sanur', -8.6845, 115.2645, 150000, 300000, '08.00 – 15.00', 120, ['sanur_reef_air', 'wm:Traditional boat at Sanur beach.jpg', 'wm:Balinese Jukung Boat.JPG'], ['sewa', 'pemandu', 'toilet'], 'published', 'https://www.water-sports-bali.com/sanur-snorkeling-price/', null],
            ['Diving Sanur Reef', 'aktivitas-dan-rekreasi', 'Penyelaman dangkal di reef Sanur untuk pemula maupun penyelam bersertifikat. Visibilitas terbaik pagi hari saat laut tenang.', 'Titik keberangkatan kapal di Pantai Semawang, Sanur', -8.7068, 115.2626, 1000000, 1500000, '08.00 – 16.00', 180, ['wm:Jukung.JPG', 'wm:SunriseBoat.jpg', 'wm:Sanur Beach - 2015.03 - panoramio.jpg'], ['sewa', 'pemandu', 'toilet'], 'published', 'https://getmyboat.com/trips/2NJrbkNk/', '2026-12-19'],
            ['Stand Up Paddle Pantai Sindhu', 'aktivitas-dan-rekreasi', 'Mendayung di atas papan di laguna tenang Sanur, paling nyaman pagi hari sebelum angin bertiup. Bisa sewa per jam.', 'Tepi Pantai Sindhu (sewa papan di bibir pantai), Sanur', -8.6848, 115.2644, 250000, 700000, '08.00 – 18.00', 60, ['wm:Pantai Sanur.jpg', 'wm:Sanur (beach).jpg', 'wm:Pantai sanur Bali.jpg'], ['sewa', 'pemandu'], 'published', 'https://www.traveloka.com/en-en/activities/indonesia/product/8973388854519', '2026-12-19'],
            ['Kitesurfing Mertasari', 'aktivitas-dan-rekreasi', 'Salah satu spot kitesurfing terbaik di Bali saat angin tenggara (sekitar Juni–September). Tersedia kursus untuk pemula dengan instruktur.', 'Sanur Surf School, Jl. Pantai Mertasari, Sanur', -8.7117699, 115.2496991, 750000, 1500000, '08.00 – 17.00 (bergantung angin)', 180, ['wm:Sanur, Bali 2017-08-19 (4).jpg', 'wm:Sanur Beach Bali Indonesia - panoramio.jpg', 'wm:Panorama Sanur.jpg'], ['sewa', 'pemandu', 'toilet'], 'published', 'https://megatix.asia/events/kitesurfing-in-sanur', null],
            ['Pura & Prasasti Blanjong', 'aktivitas-dan-rekreasi', 'Situs prasasti batu bertarikh 914 M, salah satu catatan tertulis tertua di Bali, yang tersimpan di kompleks Pura Blanjong. Wajib berpakaian sopan dan memakai kain.', 'Jl. Danau Poso, Banjar Blanjong, Sanur Kauh', -8.7058256, 115.2541485, 0, 10000, '08.00 – 17.00', 45, ['blanjong_temple', 'wm:Sanur Belankong Pillar.jpg', 'wm:Sanur Pilar top inscription.jpg', 'blanjong_temple_2'], ['ibadah', 'pemandu'], 'published', 'https://www.kebudayaan.denpasarkota.go.id/public/uploads/download/download_221910091038_berkas-rekomendasi-belanjong.pdf', '2026-12-19'],
            ['Pasar Seni Sanur', 'aktivitas-dan-rekreasi', 'Deretan kios kerajinan, kain, lukisan, dan suvenir di tepi pantai. Tawar-menawar dengan ramah adalah bagian dari pengalaman.', 'Jl. Pantai Sindhu – beach walk Segara Ayu, Sanur', -8.6858714, 115.2646182, 20000, 300000, '09.00 – 20.00', 60, ['craft_market', 'rattan_crafts'], ['jalur', 'kuliner'], 'published', 'https://id.hotels.com/go/indonesia/best-sanur-shopping', '2026-12-19'],
            ['Penyeberangan Pelabuhan Sanur', 'aktivitas-dan-rekreasi', 'Pelabuhan baru Sanur untuk menyeberang ke Nusa Penida, Lembongan, dan Ceningan. Ramai aktivitas pagi hari.', 'Pelabuhan Sanur, Jl. Matahari Terbit', -8.6695742, 115.2608268, 170000, 215000, '06.00 – 17.00', 60, ['pelabuhan_terminal', 'sanur_port', 'wm:Fast boat transportation at Sanur harbor.jpg', 'wm:Sanur Port.jpg'], ['parkir', 'toilet', 'kuliner'], 'published', 'https://nusapenida.org/id/hoe-kom-je-naar-nusa-penida', '2026-12-19'],
            ['ICON Bali', 'aktivitas-dan-rekreasi', 'Pusat belanja dan budaya di tepi Pantai Sanur yang dibuka Juni 2024: pasar terapung jajanan Bali, amfiteater pertunjukan tari, bioskop IMAX, dan promenade pantai. Masuk gratis.', 'Jl. Danau Tamblingan No. 27, Sanur', -8.6868254, 115.2633624, 0, 0, '10.00 – 22.00', 120, ['beach_activities', 'sanur_pier_drone'], ['parkir', 'toilet', 'wifi', 'difabel', 'kuliner'], 'published', 'https://www.nowbali.co.id/icon-bali-mall-opens-in-sanur/', '2026-12-19'],
            // ===== WELLNESS DAN RELAKSASI (9)
            ['Power of Now Oasis', 'wellness-dan-relaksasi', 'Studio yoga bambu menghadap laut di Sanur. Kelas hatha, vinyasa, dan meditasi untuk semua level. Kelas pagi paling diminati.', 'Jl. Mertasari (area Mercure Resort Sanur), Sanur Kauh', -8.7108906, 115.2549206, 140000, 140000, '07.30 – 18.30 (jadwal kelas)', 90, ['yoga_beach_sunrise', 'yoga_group_beach'], ['toilet', 'pemandu', 'jalur'], 'published', 'https://www.yogitimes.com/review/yoga-studios-in-sanur', '2026-12-19'],
            ['Glo Day Spa & Salon', 'wellness-dan-relaksasi', 'Day spa modern dengan pijat Bali, refleksi, dan perawatan wajah. Harga bersahabat untuk perawatan singkat setelah bersepeda.', 'Gopa Town Centre, Jl. Danau Poso No. 57, Sanur', -8.704751, 115.2594992, 200000, 600000, '09.00 – 21.00', 90, ['spa_salon_room', 'foot_massage'], ['toilet', 'wifi', 'parkir'], 'published', 'https://thehoneycombers.com/bali/?p=155910', '2026-12-19'],
            ['Spa at Maya Sanur', 'wellness-dan-relaksasi', 'Spa resor tepi pantai dengan ruang perawatan menghadap taman dan laut. Pilihan premium untuk relaksasi panjang.', 'Jl. Danau Tamblingan No. 89M, Sanur', -8.6977278, 115.264939, 897000, 2000000, '10.00 – 20.00', 120, ['couple_massage', 'spa_candle_oils'], ['toilet', 'wifi', 'parkir', 'difabel'], 'published', 'https://thehoneycombers.com/bali/best-spas-in-sanur-massage-mani-pedi/', '2026-12-19'],
            ['Umah Shakti Yoga', 'wellness-dan-relaksasi', 'Studio yoga di dalam rumah tradisional Bali yang asri, jauh dari keramaian pantai. Kelas hatha, ashtanga, yin, vinyasa, hingga prenatal untuk semua level.', 'Gg. XI No. 14, Sanur Kauh (dekat Bali Island School)', -8.6788125, 115.2565625, 75000, 120000, 'Jadwal kelas (cek Instagram resmi)', 75, ['yoga_group_lush', 'meditate_garden'], ['toilet', 'pemandu'], 'published', 'https://www.allyogatraining.com/?p=26713', '2026-12-19'],
            ['Koa Shala Spa', 'wellness-dan-relaksasi', 'Spa butik di jalan utama Sanur dengan pijat Bali, perawatan wajah, dan ruang perawatan yang tenang. Favorit warga Sanur untuk perawatan setelah bersepeda.', 'Jl. Danau Tamblingan No. 77A, Sanur', -8.6961421, 115.2642059, 420000, 900000, '09.00 – 21.00', 90, ['spa_back_massage', 'massage_therapy'], ['toilet', 'wifi'], 'published', 'https://thehoneycombers.com/bali/best-spas-in-sanur-massage-mani-pedi/', '2026-12-19'],
            ['Camelia Spa', 'wellness-dan-relaksasi', 'Spa lokal yang sederhana dan bersih dengan pijat Bali dan refleksi berharga terjangkau. Buka sampai malam, cocok untuk perawatan singkat.', 'Jl. Danau Tamblingan No. 78, Sanur', -8.6963079, 115.2636909, 100000, 300000, '09.00 – 23.00', 60, ['traditional_massage', 'spa_massage_calm'], ['parkir', 'toilet'], 'published', 'https://www.traveloka.com/en-en/activities/indonesia/product/2000435988073', '2026-12-19'],
            ['The Nest Beachside Spa', 'wellness-dan-relaksasi', 'Spa tepi pantai dengan pijat drainase limfatik, perawatan wajah, dan body wrap penyejuk kulit setelah berjemur.', 'Semawang Beach Walk, Jl. Kusuma Sari No. 6B, Sanur', -8.7068787, 115.2628296, 255000, 700000, '09.00 – 20.00', 90, ['beachside_massage', 'outdoor_massage'], ['toilet', 'jalur'], 'published', 'https://thehoneycombers.com/bali/best-spas-in-sanur-massage-mani-pedi/', '2026-12-19'],
            ['Shankha Spa Hyatt Regency Bali', 'wellness-dan-relaksasi', 'Spa resor bintang lima dengan pijat batu sungai hangat, perawatan rambut botani, dan shirodhara. Pilihan premium untuk relaksasi panjang.', 'Hyatt Regency Bali, Jl. Danau Tamblingan No. 89, Sanur', -8.7014932, 115.2630137, 1300000, 2500000, '09.00 – 21.00', 120, ['luxury_spa_room', 'spa_bath'], ['parkir', 'toilet', 'wifi', 'difabel'], 'published', 'https://thehoneycombers.com/bali/best-spas-in-sanur-massage-mani-pedi/', '2026-12-19'],
            ['Sanctuary Toko', 'wellness-dan-relaksasi', 'Tempat pijat lokal berharga terjangkau dekat ICON Bali, dengan pijat Bali dan pijat kaki. Tanpa kesan mewah, tetapi bersih dan ramah.', 'Jl. Danau Buyan No. 67, Sanur', -8.6820018, 115.2597186, 140000, 150000, '09.30 – 22.00', 60, ['massage'], ['toilet'], 'published', 'https://www.trvlogue.com/en/bali-sanur-toko-massage', '2026-12-19'],
            // ===== EVENT DAN AKTIVITAS LOKAL (8)
            ['Sanur Village Festival', 'event-dan-aktivitas-lokal', 'Festival tahunan warga Sanur sejak 2006 berisi bazar kuliner, pentas seni, lomba jukung, dan kegiatan peduli lingkungan. Tanggal dan lokasi berganti setiap tahun, cek pengumuman panitia.', 'Kawasan Pantai Sanur (lokasi berganti tiap tahun; 2024 di Pantai Mertasari)', -8.676, 115.2641, 0, 50000, 'Tahunan (2024: 16–20 Oktober; 2025: November)', 180, ['wm:Lomba Balap Jukung.jpg', 'svf_parade', 'wm:Sanur 2 - panoramio.jpg'], ['parkir', 'toilet', 'kuliner'], 'published', 'https://rri.co.id/en/archipelago/1964313/sanur-village-festival-draws-40-000-visitors-earns-idr-1-billion-in-revenue', '2026-12-19'],
            ['Festival Layang-Layang Bali', 'event-dan-aktivitas-lokal', 'Ratusan layang-layang tradisional raksasa (bebean, janggan, pecukan) diterbangkan oleh banjar-banjar di Pantai Padang Galak pada musim angin.', 'Pantai Padang Galak, Sanur', -8.6611382, 115.2633006, 0, 10000, 'Musiman (±Juli – Agustus)', 120, ['kite_mertasari', 'kite_giant', 'wm:Bermain Layang-layang.jpg'], ['parkir', 'kuliner'], 'published', 'https://themerusanur.com/blog/festivals-in-sanur-bali/', '2026-12-19'],
            ['Upacara Melasti di Pantai Sanur', 'event-dan-aktivitas-lokal', 'Prosesi penyucian menjelang Nyepi: umat berpakaian putih membawa pratima ke laut. Saksikan dengan hormat dari jarak yang sopan.', 'Pantai Padang Galak dan pantai-pantai di Sanur', -8.6581906, 115.26538, 0, 0, 'Tahunan, beberapa hari sebelum Nyepi (2026: 16 Maret)', 90, ['offerings_sanur', 'wm:WSC2025-Denpasar-sanur beach-traditional prayer- like India.jpg', 'melasti'], ['ibadah'], 'published', 'https://bali.antaranews.com/berita/311037/ribuan-warga-hindu-di-bali-ikuti-upacara-melasti-jelang-hari-nyepi', '2026-12-19'],
            ['Parade Ogoh-Ogoh Sanur Metangi', 'event-dan-aktivitas-lokal', 'Parade ogoh-ogoh karya pemuda desa-desa adat di Sanur yang dikoordinasikan Yayasan Pembangunan Sanur. Ogoh-ogoh raksasa diarak dengan iringan baleganjur di kawasan Pantai Mertasari.', 'Pantai Mertasari, Sanur', -8.7122, 115.2512, 0, 0, 'Tahunan (menjelang Nyepi)', 120, ['ogoh_parade', 'ogoh_carry', 'ogoh_statue'], [], 'published', 'https://www.merdeka.com/peristiwa/read/8087229/parade-ogoh-ogoh-sanur-metangi-2026-seni-budaya-bali-memukau-wisatawan-di-pantai-mertasari', '2026-12-19'],
            ['Piodalan Pura Segara Sanur', 'event-dan-aktivitas-lokal', 'Upacara odalan di pura tepi laut Sanur dengan tari sakral dan gamelan. Pengunjung wajib berkain dan mengikuti arahan pemangku.', 'Pura Segara, Jl. Hang Tuah, Sanur', -8.6737826, 115.2632179, 0, 0, 'Mengikuti kalender Bali (210 hari)', 60, ['pura_segara', 'wm:001 Various Shrines, Pura Segara Sanur, Bali, photograph by Anandajoti Bhikkhu.jpg', 'wm:008 Main Shrine, Pura Segara Sanur, Bali, photograph by Anandajoti Bhikkhu.jpg', 'wm:020 Gateway, Pura Segara Sanur, Bali, photograph by Anandajoti Bhikkhu.jpg'], ['ibadah'], 'published', 'https://www.expedia.com/Pura-Segara-Temple-Bali.d6227028.Vacation-Attraction', '2026-12-19'],
            ['Pagi Nelayan Jukung Sanur', 'event-dan-aktivitas-lokal', 'Saksikan nelayan menurunkan jukung dan menjual hasil tangkapan di pagi hari. Potret keseharian pesisir yang autentik.', 'Pantai Karang – Pantai Sanur', -8.693, 115.2664, 0, 0, '05.30 – 08.00', 45, ['morning_sanur', 'jukung_morning', 'wm:Sunrise boats.jpg'], ['jalur'], 'published', 'https://www.detik.com/bali/wisata/d-8279117/5-rekomendasi-spot-menyaksikan-sunrise-2026-di-bali', '2026-12-19'],
            ['Pesona Budaya Sanur Kauh', 'event-dan-aktivitas-lokal', 'Festival seni dan budaya tahunan Karang Taruna Desa Sanur Kauh: penampilan sekaa teruna, lomba baleganjur, pemilihan teruna-teruni, dan bazar UMKM.', 'Kawasan Muntig Siokan, Pantai Mertasari, Sanur', -8.7120324, 115.2477632, 0, 0, 'Tahunan (2025: 7–9 Agustus)', 120, ['kecak'], ['parkir', 'kuliner'], 'published', 'https://bali.antaranews.com/berita/384885/pemkot-denpasar-pesona-budaya-sanur-ruang-kreatif-seniman-dan-ekraf', '2026-12-19'],
            ['Rare Angon International Kite Festival', 'event-dan-aktivitas-lokal', 'Festival layang-layang internasional di Pantai Mertasari yang memadukan layangan tradisional Bali dengan layangan kreasi dari puluhan negara, ditambah lomba baleganjur dan workshop.', 'Pantai Mertasari, Sanur', -8.7127, 115.2522, 0, 0, 'Tahunan (2026: 23–26 Juli)', 120, ['kite_intl_mertasari', 'wm:Festival layang-layang.jpg', 'wm:Sanur Beach, Bali, in 2012 01.JPG'], ['parkir', 'toilet', 'kuliner'], 'published', 'https://rri.co.id/denpasar/hiburan/2608942/rare-angon-international-kite-festival-2026-jadi-magnet-wisata-denpasar', '2026-12-19'],

            // Draft (belum terverifikasi, tidak tampil ke publik)
            ['Sanur Sunday Market', 'kuliner', 'Pasar Minggu bulanan di tepi pantai dengan kerajinan, kuliner rumahan, dan produk lokal. Status penyelenggaraan terbaru belum diverifikasi.', 'Byrd House, Segara Village, Jl. Segara Ayu, Sanur', -8.6834302, 115.2642277, null, null, 'Minggu terakhir tiap bulan, 10.00 – 18.00 (perlu dicek)', 90, ['shell_crafts_stall'], [], 'draft', 'https://indonesiaexpat.biz/lifestyle/expats-look-balis-vibrant-weekend-market-scene/', null],
            ['The Matcha Sanur', 'kuliner', 'Kafe matcha mungil di beach walk Sanur dekat Museum Le Mayeur. Minuman matcha dan donat dinikmati sambil melihat matahari terbit di tepi pantai.', 'Jl. Sanur Beach Street Walk, Sanur Kaja', -8.6748484, 115.2637754, null, null, 'Mulai 06.00 (konfirmasi)', 45, [], ['kuliner', 'jalur'], 'published', 'https://www.google.com/maps/place/The+Matcha+Sanur/@-8.6748484,115.2637754,17z', '2026-12-20'],
            ['Warung Krishna', 'kuliner', 'Warung makanan khas Bali di gang tenang Sanur Kauh yang ramai dikunjungi, dengan menu nasi campur dan olahan ayam serta babi bumbu Bali.', 'Jl. Kutat Lestari No. 4, Sanur', -8.6990182, 115.2534889, null, null, 'Mulai 07.00 (konfirmasi)', 60, [], ['parkir'], 'published', 'https://www.google.com/maps/place/Warung+Krishna/@-8.6990182,115.2534889,17z', '2026-12-20'],
            ['Naughty Nuri\'s Warung Sanur', 'kuliner', 'Cabang Sanur dari warung legendaris asal Ubud yang terkenal dengan iga babi panggang (BBQ ribs). Lokasinya di Jl. Bypass Ngurah Rai.', 'Jl. Bypass Ngurah Rai No. 77, Sanur', -8.687823, 115.2583441, null, null, 'Mulai 11.00 (konfirmasi)', 75, [], ['parkir', 'toilet'], 'published', 'https://www.google.com/maps/place/Naughty+Nuri\'s+Warung,+Sanur/@-8.687823,115.2583441,17z', '2026-12-20'],
            ['Men Tinggen Nasi Bali', 'kuliner', 'Warung nasi Bali yang buka dari sore hingga dini hari, langganan warga lokal untuk nasi campur Bali pedas.', 'Jl. Pajang Sari, Sanur', -8.684475, 115.2504056, null, null, '14.00 – 04.00 (konfirmasi)', 45, [], ['parkir'], 'published', 'https://www.google.com/maps/place/Men+Tinggen+Nasi+Bali/@-8.684475,115.2504056,17z', '2026-12-20'],
            ['Parisi French Cuisine', 'kuliner', 'Restoran Prancis di Sanur dengan suasana santai, menyajikan sarapan hingga makan malam ala Prancis.', 'Jl. Batur Sari No. 36, Sanur', -8.6938324, 115.2530003, null, null, 'Mulai 07.00 (konfirmasi)', 75, [], ['parkir', 'wifi'], 'published', 'https://www.google.com/maps/place/Parisi+French+Cuisine/@-8.6938324,115.2530003,17z', '2026-12-20'],
        ];

        $sortedFacilityKeys = array_keys($facilityNames);
        foreach ($data as $row) {
            [$name, $cat, $desc, $addr, $lat, $lng, $pmin, $pmax, $hours, $minutes, $imgs, $facs, $status, $source, $verified] = $row;
            $destination = Destination::create([
                'category_id' => $categories[$cat]->id, 'name' => $name, 'slug' => Str::slug($name), 'description' => $desc, 'address' => $addr, 'latitude' => $lat, 'longitude' => $lng, 'price_min' => $pmin, 'price_max' => $pmax, 'opening_hours' => $hours, 'estimated_visit_minutes' => $minutes, 'status' => $status, 'source_url' => $source, 'verified_at' => $verified,
            ]);
            // Foto milik tim di public/images/destinasi/<slug>-1.jpg, -2.jpg, ... selalu didahulukan
            // (lihat FotoLokal). Tanpa itu dipakai foto bersumber: kunci $img atau "wm:<nama file Wikimedia>".
            $paths = FotoLokal::forSlug($destination->slug)
                ?: array_values(array_filter(
                    array_map(fn ($key) => str_starts_with($key, 'wm:') ? $this->wm(substr($key, 3)) : $img[$key], $imgs),
                    // Hanya foto asli lokasi (Wikimedia/foto tim). Foto stok ilustrasi tidak dipakai lagi.
                    fn ($path) => ! str_contains($path, 'pexels.com')
                ));
            foreach ($paths as $i => $path) {
                DestinationImage::create([
                    'destination_id' => $destination->id, 'image_path' => $path, 'alt_text' => Str::limit($name.', Sanur, Bali', 150, ''), 'sort_order' => $i,
                ]);
            }
            $destination->facilities()->attach(collect($facs)->map(fn ($k) => $facilities[$k]->id)->all());
        }

        // --------------------------------------------------------------- Reviews
        $reviews = [
            ['pantai-sanur', $others[0], 5, 'Ombaknya tenang sekali, anak-anak bisa main air dengan aman. Jalur pesisirnya enak untuk jalan pagi.', 'approved'],
            ['pantai-sanur', $others[2], 4, 'Sunrise-nya cantik, banyak warung kecil di sepanjang pantai. Datang sebelum jam 6.', 'approved'],
            ['warung-mak-beng', $others[1], 5, 'Ikan goreng dan sup kepalanya juara. Antre sebentar tapi pelayanannya cepat.', 'approved'],
            ['museum-le-mayeur', $others[2], 4, 'Rumahnya indah dan penuh cerita. Beberapa lukisan butuh perawatan, tapi tetap layak dikunjungi.', 'approved'],
            ['pantai-matahari-terbit', $others[0], 5, 'Tempat terbaik melihat matahari terbit di Sanur!', 'approved'],
            ['power-of-now-oasis', $others[2], 5, 'Kelas yoga pagi dengan suara ombak. Instrukturnya sabar dan ramah.', 'approved'],
            ['jalur-sepeda-pesisir-sanur', $others[1], 4, 'Rute datar dan teduh, sewa sepeda gampang dicari.', 'approved'],
            ['pasar-malam-sindhu', $others[0], 4, 'Murah dan enak, sate babinya favorit saya.', 'approved'],
            ['pantai-sindhu', $traveler, 5, 'Lagunanya dangkal dan bersih, cocok untuk keluarga.', 'pending'],
            ['kitesurfing-mertasari', $others[1], 2, 'Promo spam: hubungi nomor ini untuk diskon!', 'rejected'],
        ];
        foreach ($reviews as [$slug, $user, $rating, $comment, $status]) {
            Review::create(['user_id' => $user->id, 'destination_id' => Destination::where('slug', $slug)->value('id'), 'rating' => $rating, 'comment' => $comment, 'status' => $status]);
        }

        // ----------------------------------------- Contoh favorit & itinerary wisatawan
        foreach (['pantai-sanur', 'warung-mak-beng', 'museum-le-mayeur'] as $slug) {
            Favorite::create(['user_id' => $traveler->id, 'destination_id' => Destination::where('slug', $slug)->value('id')]);
        }

        $service = app(ItineraryService::class);
        $draft = $service->generate(['duration' => '5jam', 'budget' => 200000, 'interests' => ['pantai-laut', 'kuliner-lokal'], 'start' => '07:00'],
            Destination::whereIn('slug', ['pantai-matahari-terbit', 'museum-le-mayeur'])->pluck('id')->all());
        if ($draft['ok']) {
            $service->save($traveler, 'Pagi Santai di Sanur Utara', $draft['draft']);
        }
    }
}
