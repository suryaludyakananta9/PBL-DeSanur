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
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data awal DeSanur (MVP).
 * - 1 akun admin utama + akun wisatawan contoh (SRS: hanya satu admin).
 * - 5 kategori resmi (SRS 4.6 Kelas Categories).
 * - 45 destinasi kawasan Sanur (43 published + 2 draft), ±9 per kategori (SRS 1.2.2: 40–50).
 *
 * CATATAN KNF-07: harga, jam operasional, dan koordinat adalah ESTIMASI awal.
 * verified_at sengaja dikosongkan sehingga UI menandai data sebagai "belum
 * diverifikasi". Admin mengisi source_url & menandai terverifikasi dari dashboard.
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
            'sanur_pavilion' => $this->px(39028875), 'sanur_gazebo' => $this->px(6801565), 'sanur_boats_sunset' => $this->px(15559166),
            'sanur_walk_mountain' => $this->px(15167059), 'sanur_sunset_silhouette' => $this->px(15118404), 'sanur_pier_drone' => $this->px(21544601),
            'sanur_rocks_couple' => $this->px(11462434), 'sanur_yachts' => $this->px(16123356), 'sanur_dawn_walk' => $this->px(15167061),
            'sanur_kids_sunset' => $this->px(15559162), 'sanur_kids_attire' => $this->px(15001881), 'boats_hotel' => $this->px(38792167),
            'gazebo_sunrise' => $this->px(7633835), 'hut_sunset' => $this->px(5939986), 'fishing_boats' => $this->px(17260783),
            'beach_activities' => $this->px(36342390), 'drone_boats' => $this->px(38563958), 'sunrise_pavilions' => $this->px(6965498),
            'sanur_monochrome' => $this->px(6801575), 'sanur_photographer' => $this->px(15559163), 'calm_sunset' => $this->px(7471705),
            'nasi_campur' => $this->px(37138336), 'satay_sambal' => $this->px(37179934), 'crispy_duck' => $this->px(37107155),
            'bali_meal_satay' => $this->px(37339410), 'street_food' => $this->px(36892251), 'coffee_dessert' => $this->px(9007299),
            'brunch_cafe' => $this->px(15195710), 'pizza_cafe' => $this->px(31651222), 'chef_outdoor' => $this->px(6019592),
            'group_meal' => $this->px(33473442), 'sate_lilit' => $this->px(37211519), 'nasi_campur_2' => $this->px(36892229),
            'yoga_beach_sunrise' => $this->px(18252921), 'yoga_group_beach' => $this->px(31196615), 'meditate_garden' => $this->px(4458021),
            'yoga_group_lush' => $this->px(31196616), 'foot_massage' => $this->px(9146381), 'couple_massage' => $this->px(19695981),
            'massage' => $this->px(18120171), 'massage_therapy' => $this->px(3881073), 'spa_bath' => $this->px(32208792),
            'kite_board' => $this->px(15577303), 'kite_surf' => $this->px(13862922), 'kayak' => $this->px(34606622), 'paddleboard' => $this->px(8811428),
            'ogoh_statue' => $this->px(31909703), 'ogoh_carry' => $this->px(35814388), 'ogoh_parade' => $this->px(36717206),
            'kecak' => $this->px(35246692), 'nyepi_prayer' => $this->px(15192997),
            'blanjong_temple' => $this->wm('Blanjong temple Bali-05.jpg'), 'blanjong_prasasti' => $this->wm('Prasasti Blanjong.jpg'),
            'blanjong_temple_2' => $this->wm('Blanjong temple Bali-02.jpg'), 'kite_giant' => $this->wm('Layang-layang Tradisional Raksasa dan Bendera Merah Putih.jpg'),
            'melasti' => $this->wm('Upacara Melasti Masyarakat Hindu Bali.jpg'), 'jukung_morning' => $this->wm('Di Suatu Pagi Bersama Perahu Nelayan.jpg'),
            'jukung' => $this->wm('Jukung Bali (Bali Traditional Boat).jpg'), 'sanur_port' => $this->wm('Sanur Port SF0001.jpg'),
            'mangrove_bridge' => $this->wm('Jembatan Hutan Mangrove.jpg'),
        ];

        // ---------------------------------------------------------- Destinations
        // [nama, kategori, deskripsi, alamat, lat, lng, harga_min, harga_max, jam, menit, [gambar], [fasilitas], status]
        $data = [
            // ===== WISATA ALAM (9)
            ['Pantai Sanur', 'wisata-alam', 'Pantai ikonik di pesisir timur Bali dengan ombak tenang karena terlindung terumbu karang. Cocok untuk berenang santai, berjalan di jalur pesisir, dan menikmati jukung warna-warni.', 'Jl. Pantai Sanur, Sanur, Denpasar Selatan', -8.6790, 115.2637, 0, 0, '24 jam', 90, ['sanur_pavilion', 'sanur_boats_sunset', 'sanur_walk_mountain'], ['parkir', 'toilet', 'gazebo', 'kuliner', 'jalur'], 'published'],
            ['Pantai Matahari Terbit', 'wisata-alam', 'Titik favorit menyambut matahari terbit di Sanur Utara. Pagi hari ramai warga lokal berolahraga, perahu nelayan, dan penyeberangan menuju Nusa Penida.', 'Jl. Matahari Terbit, Sanur, Denpasar Selatan', -8.6733, 115.2647, 0, 10000, '24 jam (terbaik 05.30–07.30)', 60, ['gazebo_sunrise', 'sunrise_pavilions', 'jukung_morning'], ['parkir', 'toilet', 'kuliner', 'gazebo'], 'published'],
            ['Pantai Sindhu', 'wisata-alam', 'Pantai berpasir putih yang tenang di Sanur Tengah, terhubung dengan beach walk. Lagunanya dangkal saat surut, aman untuk anak-anak dan keluarga.', 'Jl. Pantai Sindhu, Sanur, Denpasar Selatan', -8.6871, 115.2638, 0, 0, '24 jam', 90, ['sanur_kids_sunset', 'sanur_gazebo', 'calm_sunset'], ['toilet', 'gazebo', 'kuliner', 'jalur', 'sewa'], 'published'],
            ['Pantai Karang', 'wisata-alam', 'Pantai tenang dengan hamparan karang dan perahu nelayan. Spot foto pagi yang syahdu dan titik masuk snorkeling di terumbu dekat pantai.', 'Jl. Pantai Karang, Sanur, Denpasar Selatan', -8.6843, 115.2640, 0, 0, '24 jam', 60, ['sanur_rocks_couple', 'fishing_boats', 'sanur_dawn_walk'], ['gazebo', 'kuliner', 'jalur'], 'published'],
            ['Pantai Segara Ayu', 'wisata-alam', 'Pantai berlatar pohon kelapa di depan kawasan Segara Village, ideal untuk bermain pasir, berenang, dan menikmati matahari pagi.', 'Jl. Segara Ayu, Sanur, Denpasar Selatan', -8.6822, 115.2642, 0, 0, '24 jam', 75, ['sanur_photographer', 'hut_sunset', 'boats_hotel'], ['toilet', 'gazebo', 'kuliner', 'jalur'], 'published'],
            ['Pantai Semawang', 'wisata-alam', 'Pantai yang lebih sepi di Sanur Selatan dengan gazebo kayu dan pemandangan perahu. Tempat menyendiri sambil membaca atau bersepeda pelan.', 'Jl. Pantai Semawang, Sanur, Denpasar Selatan', -8.7058, 115.2582, 0, 0, '24 jam', 60, ['sanur_monochrome', 'sanur_gazebo', 'drone_boats'], ['gazebo', 'jalur', 'kuliner'], 'published'],
            ['Pantai Mertasari', 'wisata-alam', 'Pantai luas di ujung selatan Sanur, populer untuk keluarga, layang-layang, dan kitesurfing saat angin musim kemarau. Saat surut, hamparan pasirnya sangat lebar.', 'Jl. Mertasari, Sidakarya, Denpasar Selatan', -8.7128, 115.2537, 0, 5000, '24 jam', 90, ['beach_activities', 'sanur_kids_sunset', 'calm_sunset'], ['parkir', 'toilet', 'gazebo', 'kuliner'], 'published'],
            ['Pantai Padang Galak', 'wisata-alam', 'Pantai berpasir hitam di utara Sanur yang menjadi lokasi Festival Layang-Layang Bali. Anginnya kencang, langitnya lapang, cocok untuk menikmati senja.', 'Jl. Padang Galak, Kesiman, Denpasar Timur', -8.6556, 115.2688, 0, 5000, '24 jam', 60, ['kite_giant', 'sanur_sunset_silhouette'], ['parkir', 'kuliner'], 'published'],
            ['Ekowisata Mangrove Tahura Ngurah Rai', 'wisata-alam', 'Jalur jembatan kayu menembus hutan bakau di kawasan Taman Hutan Raya Ngurah Rai. Habitat burung pantai dan kepiting, sejuk dan edukatif untuk keluarga.', 'Jl. By Pass Ngurah Rai, Suwung, Denpasar Selatan', -8.7232, 115.2335, 15000, 30000, '08.00 – 17.00', 75, ['mangrove_bridge'], ['parkir', 'toilet', 'jalur', 'pemandu'], 'published'],

            // ===== KULINER (9)
            ['Warung Mak Beng', 'kuliner', 'Warung legendaris sejak 1941 dengan satu menu andalan: ikan goreng renyah, sup ikan kepala, dan sambal khas. Antre sedikit, tapi sepadan.', 'Jl. Hang Tuah No. 45, Sanur', -8.6745, 115.2630, 50000, 75000, '08.00 – 22.00', 45, ['bali_meal_satay', 'street_food'], ['parkir', 'toilet'], 'published'],
            ['Pasar Malam Sindhu', 'kuliner', 'Pasar malam kecil yang hidup setiap sore: sate, babi guling, nasi campur, martabak, dan jajanan Bali dengan harga warga lokal.', 'Jl. Danau Tamblingan, Sindhu, Sanur', -8.6862, 115.2601, 15000, 50000, '17.00 – 23.00', 60, ['street_food', 'satay_sambal', 'nasi_campur_2'], ['parkir'], 'published'],
            ['Massimo Italian Restaurant', 'kuliner', 'Restoran Italia favorit di Jalan Danau Tamblingan, terkenal dengan pizza oven kayu dan gelato buatan sendiri yang selalu ramai di malam hari.', 'Jl. Danau Tamblingan No. 228, Sanur', -8.7004, 115.2614, 80000, 250000, '11.00 – 23.00', 75, ['pizza_cafe', 'coffee_dessert'], ['parkir', 'toilet', 'wifi', 'difabel'], 'published'],
            ['Genius Cafe Sanur', 'kuliner', 'Kafe tepi pantai berkonsep komunitas dengan menu sehat, kopi, dan kolam renang menghadap laut. Nyaman untuk kerja jarak jauh sambil menikmati angin pantai.', 'Jl. Pantai Mertasari No. 9, Sanur', -8.6954, 115.2652, 60000, 180000, '07.00 – 23.00', 90, ['brunch_cafe', 'coffee_dessert'], ['toilet', 'wifi', 'jalur'], 'published'],
            ['Soul on the Beach', 'kuliner', 'Restoran santai langsung di beach walk dengan menu seafood, salad, dan jus segar. Tempat sarapan atau makan siang sambil menatap jukung.', 'Beach Walk Sindhu, Sanur', -8.6880, 115.2645, 70000, 200000, '08.00 – 22.00', 75, ['group_meal', 'brunch_cafe'], ['toilet', 'wifi', 'jalur'], 'published'],
            ['Three Monkeys Sanur', 'kuliner', 'Restoran bernuansa taman dengan menu fusion Asia-Mediterania dan musik akustik pada malam tertentu.', 'Jl. Danau Tamblingan, Sanur', -8.6952, 115.2627, 90000, 250000, '11.00 – 23.00', 75, ['chef_outdoor', 'group_meal'], ['parkir', 'toilet', 'wifi'], 'published'],
            ['Byrdhouse Beach Club', 'kuliner', 'Beach club keluarga di Segara Village dengan kolam renang, ayunan, dan menu santai. Ada aktivitas untuk anak pada akhir pekan.', 'Segara Village, Jl. Segara Ayu, Sanur', -8.6905, 115.2650, 100000, 300000, '08.00 – 23.00', 120, ['boats_hotel', 'pizza_cafe'], ['toilet', 'wifi', 'difabel', 'jalur'], 'published'],
            ['Sate Babi Bawah Pohon', 'kuliner', 'Kedai sederhana di bawah pohon rindang yang terkenal dengan sate babi bakar arang dan sambal matah. Ikonik di kalangan warga lokal.', 'Jl. Danau Poso, Sanur', -8.7038, 115.2570, 25000, 60000, '10.00 – 18.00 (sampai habis)', 45, ['sate_lilit', 'satay_sambal'], ['parkir'], 'published'],
            ['Warung Nasi Campur Sanur', 'kuliner', 'Nasi campur Bali dengan lawar, sate lilit, ayam betutu, dan sambal matah. Pilihan makan siang hemat di dekat Pantai Sindhu.', 'Jl. Danau Tamblingan, Sanur', -8.6875, 115.2610, 25000, 45000, '08.00 – 16.00', 45, ['nasi_campur', 'crispy_duck'], ['parkir'], 'published'],

            // ===== AKTIVITAS DAN REKREASI (9)
            ['Museum Le Mayeur', 'aktivitas-dan-rekreasi', 'Rumah-museum pelukis Belgia Adrien-Jean Le Mayeur dan penari legong Ni Pollok di tepi Pantai Sanur. Menyimpan lukisan, perabot ukir, dan kisah cinta lintas budaya.', 'Jl. Hang Tuah, Pantai Sanur', -8.6772, 115.2636, 20000, 50000, 'Sabtu–Kamis 08.00 – 15.30 (Jumat 08.30 – 12.30)', 60, ['sanur_pavilion', 'hut_sunset'], ['toilet', 'pemandu', 'jalur'], 'published'],
            ['Jalur Sepeda Pesisir Sanur', 'aktivitas-dan-rekreasi', 'Jalur paving ±5 km dari Pantai Matahari Terbit hingga Mertasari. Sewa sepeda tersedia di banyak titik. Rute datar dan teduh, cocok untuk semua usia.', 'Beach Walk Sanur (Matahari Terbit – Mertasari)', -8.6905, 115.2645, 25000, 50000, '06.00 – 18.00', 90, ['sanur_dawn_walk', 'sanur_walk_mountain'], ['sewa', 'jalur', 'kuliner', 'toilet'], 'published'],
            ['Snorkeling Terumbu Sanur', 'aktivitas-dan-rekreasi', 'Naik jukung tradisional ke terumbu di lepas pantai Sanur untuk melihat ikan karang dan taman koral. Paket biasanya termasuk alat dan pemandu.', 'Titik keberangkatan Pantai Sindhu, Sanur', -8.6866, 115.2655, 150000, 300000, '08.00 – 15.00', 120, ['drone_boats', 'jukung'], ['sewa', 'pemandu', 'toilet'], 'published'],
            ['Diving Sanur Reef', 'aktivitas-dan-rekreasi', 'Penyelaman dangkal di reef Sanur untuk pemula maupun penyelam bersertifikat. Visibilitas terbaik pagi hari saat laut tenang.', 'Pantai Sanur (pusat dive operator)', -8.6800, 115.2650, 600000, 1200000, '08.00 – 16.00', 180, ['drone_boats', 'beach_activities'], ['sewa', 'pemandu', 'toilet'], 'published'],
            ['Stand Up Paddle Pantai Sindhu', 'aktivitas-dan-rekreasi', 'Mendayung di atas papan di laguna tenang Sanur, paling nyaman pagi hari sebelum angin bertiup. Bisa sewa per jam.', 'Pantai Sindhu, Sanur', -8.6870, 115.2648, 100000, 200000, '07.00 – 17.00', 60, ['paddleboard', 'kayak'], ['sewa', 'pemandu'], 'published'],
            ['Kitesurfing Mertasari', 'aktivitas-dan-rekreasi', 'Salah satu spot kitesurfing terbaik di Bali saat angin tenggara (sekitar Juni–September). Tersedia kursus untuk pemula dengan instruktur.', 'Pantai Mertasari, Sanur', -8.7135, 115.2545, 750000, 1500000, '08.00 – 17.00 (bergantung angin)', 180, ['kite_surf', 'kite_board'], ['sewa', 'pemandu', 'toilet'], 'published'],
            ['Bali Beach Golf Course', 'aktivitas-dan-rekreasi', 'Lapangan golf 9 hole tepi pantai, salah satu yang tertua di Bali, dengan pemandangan laut dan Gunung Agung pada pagi cerah.', 'Jl. Hang Tuah, Sanur', -8.6728, 115.2615, 900000, 1500000, '06.00 – 18.00', 150, ['sanur_yachts', 'sanur_walk_mountain'], ['parkir', 'toilet', 'sewa', 'pemandu'], 'published'],
            ['Pura & Prasasti Blanjong', 'aktivitas-dan-rekreasi', 'Situs prasasti batu bertarikh 914 M, salah satu catatan tertulis tertua di Bali, yang tersimpan di kompleks Pura Blanjong. Wajib berpakaian sopan dan memakai kain.', 'Jl. Danau Poso, Banjar Blanjong, Sanur Kauh', -8.7020, 115.2600, 0, 10000, '08.00 – 17.00', 45, ['blanjong_prasasti', 'blanjong_temple', 'blanjong_temple_2'], ['ibadah', 'pemandu'], 'published'],
            ['Pasar Seni Sanur', 'aktivitas-dan-rekreasi', 'Deretan kios kerajinan, kain, lukisan, dan suvenir di tepi pantai. Tawar-menawar dengan ramah adalah bagian dari pengalaman.', 'Jl. Pantai Sindhu, Sanur', -8.6858, 115.2628, 20000, 300000, '09.00 – 20.00', 60, ['sanur_kids_attire', 'beach_activities'], ['jalur', 'kuliner'], 'published'],

            // ===== WELLNESS DAN RELAKSASI (9)
            ['Power of Now Oasis', 'wellness-dan-relaksasi', 'Studio yoga bambu menghadap laut di Sanur. Kelas hatha, vinyasa, dan meditasi untuk semua level. Kelas pagi paling diminati.', 'Beach Walk Mertasari, Sanur', -8.6915, 115.2648, 130000, 150000, '07.00 – 19.00 (jadwal kelas)', 90, ['yoga_group_beach', 'yoga_beach_sunrise'], ['toilet', 'pemandu', 'jalur'], 'published'],
            ['Yoga Pagi Pantai Sindhu', 'wellness-dan-relaksasi', 'Sesi yoga komunitas di atas pasir saat matahari terbit. Suasana tenang, cukup bawa matras dan air minum.', 'Pantai Sindhu, Sanur', -8.6873, 115.2643, 50000, 100000, '06.00 – 07.30', 90, ['yoga_beach_sunrise', 'meditate_garden'], ['jalur', 'pemandu'], 'published'],
            ['Meditasi Sunrise Matahari Terbit', 'wellness-dan-relaksasi', 'Meditasi napas terpandu menghadap cakrawala timur, cara pelan memulai hari di Sanur. Gratis bila dilakukan mandiri.', 'Pantai Matahari Terbit, Sanur', -8.6737, 115.2650, 0, 50000, '05.30 – 07.00', 45, ['sunrise_pavilions', 'gazebo_sunrise'], ['gazebo', 'jalur'], 'published'],
            ['Jamu Traditional Spa', 'wellness-dan-relaksasi', 'Spa bernuansa Jawa-Bali dengan ramuan jamu, lulur, dan pijat tradisional di taman tropis yang teduh.', 'Jl. Danau Tamblingan, Sanur', -8.6935, 115.2632, 350000, 900000, '09.00 – 21.00', 120, ['spa_bath', 'massage'], ['toilet', 'wifi', 'parkir'], 'published'],
            ['Glo Day Spa & Salon', 'wellness-dan-relaksasi', 'Day spa modern dengan pijat Bali, refleksi, dan perawatan wajah. Harga bersahabat untuk perawatan singkat setelah bersepeda.', 'Jl. Danau Tamblingan, Sanur', -8.6985, 115.2620, 200000, 600000, '09.00 – 21.00', 90, ['massage_therapy', 'foot_massage'], ['toilet', 'wifi', 'parkir'], 'published'],
            ['Spa at Maya Sanur', 'wellness-dan-relaksasi', 'Spa resor tepi pantai dengan ruang perawatan menghadap taman dan laut. Pilihan premium untuk relaksasi panjang.', 'Jl. Danau Tamblingan No. 89M, Sanur', -8.6918, 115.2650, 800000, 2000000, '09.00 – 21.00', 120, ['couple_massage', 'spa_bath'], ['toilet', 'wifi', 'parkir', 'difabel'], 'published'],
            ['Sudamala Spa Sanur', 'wellness-dan-relaksasi', 'Perawatan holistik bernuansa Bali di butik resor Sudamala: pijat, lulur, dan ritual mandi bunga.', 'Jl. Sudamala No. 20, Sanur', -8.6873, 115.2598, 500000, 1300000, '09.00 – 21.00', 120, ['spa_bath', 'couple_massage'], ['toilet', 'wifi', 'parkir'], 'published'],
            ['Prama Sanur Beach Spa', 'wellness-dan-relaksasi', 'Spa resor di ujung selatan beach walk dengan pijat batu panas dan perawatan pasangan.', 'Jl. Cemara, Sanur', -8.7085, 115.2565, 450000, 1200000, '09.00 – 22.00', 90, ['massage', 'massage_therapy'], ['toilet', 'wifi', 'parkir'], 'published'],
            ['Pijat Pantai Tradisional Sanur', 'wellness-dan-relaksasi', 'Pijat tradisional oleh terapis lokal di gazebo tepi pantai. Sederhana, ramah, dan murah. Tanyakan tarif sebelum mulai.', 'Pantai Sanur (sepanjang beach walk)', -8.6810, 115.2640, 75000, 150000, '09.00 – 18.00', 60, ['foot_massage', 'sanur_gazebo'], ['gazebo', 'jalur'], 'published'],

            // ===== EVENT DAN AKTIVITAS LOKAL (9)
            ['Sanur Village Festival', 'event-dan-aktivitas-lokal', 'Festival tahunan warga Sanur (umumnya Agustus) berisi bazar kuliner, pentas seni, lomba jukung, dan pameran budaya. Jadwal pasti mengikuti panitia setiap tahun.', 'Area Maisonette / Pantai Sanur', -8.6800, 115.2628, 0, 50000, 'Tahunan (umumnya Agustus)', 180, ['sanur_kids_attire', 'kecak', 'jukung'], ['parkir', 'toilet', 'kuliner'], 'published'],
            ['Festival Layang-Layang Bali', 'event-dan-aktivitas-lokal', 'Ratusan layang-layang tradisional raksasa (bebean, janggan, pecukan) diterbangkan oleh banjar-banjar di Pantai Padang Galak pada musim angin.', 'Pantai Padang Galak, Sanur', -8.6560, 115.2685, 0, 10000, 'Musiman (±Juli – Agustus)', 120, ['kite_giant'], ['parkir', 'kuliner'], 'published'],
            ['Upacara Melasti di Pantai Sanur', 'event-dan-aktivitas-lokal', 'Prosesi penyucian menjelang Nyepi: umat berpakaian putih membawa pratima ke laut. Saksikan dengan hormat dari jarak yang sopan.', 'Pantai Sanur & Pantai Matahari Terbit', -8.6750, 115.2645, 0, 0, 'Tahunan (beberapa hari sebelum Nyepi)', 90, ['melasti', 'nyepi_prayer'], ['ibadah'], 'published'],
            ['Pawai Ogoh-Ogoh Pengerupukan', 'event-dan-aktivitas-lokal', 'Malam sebelum Nyepi, pemuda banjar mengarak ogoh-ogoh raksasa keliling desa diiringi baleganjur. Pengalaman budaya yang sangat meriah.', 'Jalan utama Desa Sanur', -8.6900, 115.2600, 0, 0, 'Tahunan (malam sebelum Nyepi)', 120, ['ogoh_parade', 'ogoh_carry', 'ogoh_statue'], [], 'published'],
            ['Piodalan Pura Segara Sanur', 'event-dan-aktivitas-lokal', 'Upacara odalan di pura tepi laut Sanur dengan tari sakral dan gamelan. Pengunjung wajib berkain dan mengikuti arahan pemangku.', 'Pantai Matahari Terbit, Sanur', -8.6728, 115.2643, 0, 0, 'Mengikuti kalender Bali (210 hari)', 60, ['melasti', 'nyepi_prayer'], ['ibadah'], 'published'],
            ['Turtle Conservation and Education Center', 'event-dan-aktivitas-lokal', 'Pusat konservasi penyu di Pulau Serangan (±15 menit dari Sanur). Belajar siklus hidup penyu dan ikut kegiatan pelepasan tukik pada musimnya.', 'Jl. Tukad Punggawa, Serangan, Denpasar Selatan', -8.7262, 115.2348, 0, 50000, '09.00 – 17.00', 60, ['calm_sunset', 'sanur_monochrome'], ['parkir', 'toilet', 'pemandu'], 'published'],
            ['Pagi Nelayan Jukung Sanur', 'event-dan-aktivitas-lokal', 'Saksikan nelayan menurunkan jukung dan menjual hasil tangkapan di pagi hari. Potret keseharian pesisir yang autentik.', 'Pantai Karang – Pantai Sanur', -8.6835, 115.2645, 0, 0, '05.30 – 08.00', 45, ['jukung_morning', 'fishing_boats', 'jukung'], ['jalur'], 'published'],
            ['Pertunjukan Tari Kecak & Barong', 'event-dan-aktivitas-lokal', 'Pertunjukan seni tradisi Bali di panggung desa kawasan Sanur. Jadwal dan tempat dapat berubah, konfirmasi ke pengelola sebelum datang.', 'Banjar sekitar Sanur', -8.6950, 115.2590, 100000, 150000, 'Jadwal mingguan (konfirmasi)', 90, ['kecak'], ['parkir', 'toilet'], 'published'],
            ['Penyeberangan Pelabuhan Sanur', 'event-dan-aktivitas-lokal', 'Pelabuhan baru Sanur untuk menyeberang ke Nusa Penida, Lembongan, dan Ceningan. Ramai aktivitas pagi hari.', 'Pelabuhan Sanur, Jl. Matahari Terbit', -8.6718, 115.2655, 150000, 300000, '06.00 – 17.00', 60, ['sanur_port', 'sanur_yachts'], ['parkir', 'toilet', 'kuliner'], 'draft'],

            // Draft tambahan (belum terverifikasi, tidak tampil ke publik)
            ['Sanur Weekend Market', 'kuliner', 'Pasar akhir pekan produk lokal & kuliner rumahan. Data lokasi belum diverifikasi admin.', 'Kawasan Sanur', null, null, null, null, 'Sabtu–Minggu', 60, ['brunch_cafe'], [], 'draft'],
        ];

        $sortedFacilityKeys = array_keys($facilityNames);
        foreach ($data as $row) {
            [$name, $cat, $desc, $addr, $lat, $lng, $pmin, $pmax, $hours, $minutes, $imgs, $facs, $status] = $row;
            $destination = Destination::create([
                'category_id' => $categories[$cat]->id,
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => $desc,
                'address' => $addr,
                'latitude' => $lat,
                'longitude' => $lng,
                'price_min' => $pmin,
                'price_max' => $pmax,
                'opening_hours' => $hours,
                'estimated_visit_minutes' => $minutes,
                'status' => $status,
                'source_url' => null,
                'verified_at' => null,
            ]);
            foreach ($imgs as $i => $key) {
                DestinationImage::create([
                    'destination_id' => $destination->id,
                    'image_path' => $img[$key],
                    'alt_text' => Str::limit($name.', Sanur, Bali', 150, ''),
                    'sort_order' => $i,
                ]);
            }
            $destination->facilities()->attach(collect($facs)->map(fn ($k) => $facilities[$k]->id)->all());
        }

        // Contoh destinasi yang sudah diverifikasi admin beserta sumbernya (KNF-07).
        Destination::where('slug', 'pantai-sanur')->update([
            'verified_at' => now(),
            'source_url' => 'https://www.indonesia.travel/gb-en/destination/bali-nusa-tenggara/bali/pantai-sanur/',
        ]);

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
