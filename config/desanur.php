<?php

/*
|--------------------------------------------------------------------------
| DeSanur: Aturan Bisnis Terdokumentasi (KNF-06 Maintainability)
|--------------------------------------------------------------------------
| Seluruh aturan rekomendasi rule-based (KF-07 / UC-07) dan Trip Planner
| (KF-08 / UC-08) didefinisikan di file ini agar mudah dibaca, diuji, dan
| diubah tanpa menyentuh kode program.
*/

return [

    /*
    | Video latar Beranda. Jika file public/videos/sanur-hero.mp4 tersedia,
    | file lokal itu yang dipakai. Jika tidak, dipakai URL di bawah (Pexels,
    | lisensi bebas pakai). Bisa diganti lewat .env: DESANUR_HERO_VIDEO=...
    */
    'hero_video_local' => 'videos/sanur-hero.mp4',
    'hero_video' => env('DESANUR_HERO_VIDEO', 'https://videos.pexels.com/video-files/39613029/16885191_2560_1440_30fps.mp4'),
    'hero_video_alt' => 'https://videos.pexels.com/video-files/38446689/16326083_1920_1440_30fps.mp4',
    'hero_poster' => 'https://images.pexels.com/photos/15559166/pexels-photo-15559166.jpeg?auto=compress&cs=tinysrgb&w=1920',

    /* Foto asli Google Maps (Places API resmi) untuk tempat yang belum punya foto sendiri. Kosong = mati. */
    'google_places_key' => env('GOOGLE_PLACES_API_KEY'),

    'fallback_image' => 'images/foto-menyusul.svg',

    /* Titik pusat kawasan Sanur untuk peta. */
    'center' => ['lat' => -8.6905, 'lng' => 115.2610],

    /*
    | Zona lokasi kawasan Sanur (input "lokasi" pada Rekomendasi & Trip Planner).
    | Zona diturunkan otomatis dari latitude destinasi, sehingga tidak perlu
    | kolom tambahan di tabel destinations (tetap sesuai SRS 5.1.1).
    */
    'zones' => [
        'utara' => ['label' => 'Sanur Utara', 'hint' => 'Matahari Terbit · Le Mayeur · Padang Galak', 'lat_max' => -8.600, 'lat_min' => -8.680],
        'tengah' => ['label' => 'Sanur Tengah', 'hint' => 'Sindhu · Karang · Danau Tamblingan', 'lat_max' => -8.680, 'lat_min' => -8.698],
        'selatan' => ['label' => 'Sanur Selatan', 'hint' => 'Blanjong · Semawang · Mertasari', 'lat_max' => -8.698, 'lat_min' => -8.800],
    ],

    /*
    | Minat wisatawan (input "minat" pada Cari & Filter, Rekomendasi, Trip Planner).
    | Sebuah destinasi dianggap cocok dengan suatu minat jika:
    |   (a) kategorinya termasuk dalam 'categories', ATAU
    |   (b) nama/deskripsinya mengandung salah satu 'keywords'.
    */
    'interests' => [
        'pantai-laut' => ['label' => 'Pantai & Laut', 'categories' => ['wisata-alam'], 'keywords' => ['pantai', 'laut', 'sunrise', 'perahu', 'snorkel', 'terumbu']],
        'budaya-sejarah' => ['label' => 'Budaya & Sejarah', 'categories' => ['event-dan-aktivitas-lokal'], 'keywords' => ['pura', 'museum', 'prasasti', 'upacara', 'tari', 'budaya', 'sejarah', 'tradisi']],
        'kuliner-lokal' => ['label' => 'Kuliner Lokal', 'categories' => ['kuliner'], 'keywords' => ['kuliner', 'warung', 'sate', 'kopi', 'makan']],
        'petualangan' => ['label' => 'Petualangan & Olahraga', 'categories' => ['aktivitas-dan-rekreasi'], 'keywords' => ['snorkel', 'diving', 'sepeda', 'paddle', 'kitesurf', 'golf', 'olahraga']],
        'santai-wellness' => ['label' => 'Santai & Wellness', 'categories' => ['wellness-dan-relaksasi'], 'keywords' => ['spa', 'yoga', 'pijat', 'meditasi', 'santai', 'tenang']],
        'keluarga' => ['label' => 'Ramah Keluarga', 'categories' => [], 'keywords' => ['keluarga', 'anak']],
    ],

    /*
    | Durasi Trip Planner (SRS: 3 jam, 5 jam, atau 1 hari).
    | 1 hari dihitung 8 jam aktivitas (09.00 – 17.00).
    | max_stops = batas jumlah destinasi agar itinerary tetap realistis.
    */
    'durations' => [
        '3jam' => ['label' => '3 Jam', 'minutes' => 180, 'max_stops' => 3],
        '5jam' => ['label' => '5 Jam', 'minutes' => 300, 'max_stops' => 4],
        '1hari' => ['label' => '1 Hari', 'minutes' => 480, 'max_stops' => 6],
    ],

    /*
    | Aturan Trip Planner (UC-08).
    | - transfer_minutes: jeda tetap antar destinasi. BUKAN waktu tempuh real-time
    |   (sesuai batasan SRS: tanpa perhitungan waktu tempuh real-time / lalu lintas).
    | - default_visit_minutes: dipakai bila estimated_visit_minutes kosong.
    | - require_kuliner_for: durasi yang wajib memuat minimal 1 destinasi Kuliner
    |   (waktu makan) bila tersedia dan masih muat.
    | - Urutan kunjungan: nearest-neighbour sederhana (jarak garis lurus) dimulai
    |   dari destinasi pertama yang dipilih pengguna atau titik terdekat dari lokasi
    |   pengguna. Bukan optimasi rute kompleks.
    */
    'planner' => [
        'transfer_minutes' => 15,
        'default_visit_minutes' => 60,
        'default_start' => '09:00',
        'require_kuliner_for' => ['5jam', '1hari'],
    ],

    /*
    | Bobot skor kesesuaian rekomendasi (UC-07). Total maksimum = 100.
    | Filter wajib (destinasi gugur bila tidak memenuhi):
    |   1. status = published
    |   2. price_min tidak kosong (tanpa data harga TIDAK otomatis dianggap sesuai)
    |   3. price_min <= budget   (budget bersifat WAJIB)
    |   4. estimated_visit_minutes <= durasi yang dipilih
    |   5. jika minat dipilih: destinasi harus cocok dengan minimal satu minat
    | Skor:
    |   - budget_full      : seluruh rentang harga (price_max) masuk budget / gratis
    |   - budget_partial   : hanya harga minimum yang masuk budget
    |   - interest_match   : cocok dengan minat yang dipilih
    |   - interest_neutral : minat tidak dipilih
    |   - duration_relaxed : durasi kunjungan <= 50% durasi tersedia
    |   - duration_fit     : durasi kunjungan muat tetapi > 50%
    |   - location_match   : zona destinasi = zona pilihan pengguna
    |   - location_neutral : lokasi tidak dipilih
    */
    'scoring' => [
        'budget_full' => 25,
        'budget_partial' => 15,
        'interest_match' => 35,
        'interest_neutral' => 15,
        'duration_relaxed' => 20,
        'duration_fit' => 10,
        'location_match' => 20,
        'location_neutral' => 10,
        'max_results' => 12,
    ],

    /* Foto sampul kategori (Pexels / Wikimedia Commons, lisensi bebas pakai). */
    'category_images' => [
        'wisata-alam' => 'https://images.pexels.com/photos/39028875/pexels-photo-39028875.jpeg?auto=compress&cs=tinysrgb&w=1400',
        'kuliner' => 'https://images.pexels.com/photos/37138336/pexels-photo-37138336.jpeg?auto=compress&cs=tinysrgb&w=1400',
        'aktivitas-dan-rekreasi' => 'https://images.pexels.com/photos/13862922/pexels-photo-13862922.jpeg?auto=compress&cs=tinysrgb&w=1400',
        'wellness-dan-relaksasi' => 'https://images.pexels.com/photos/18252921/pexels-photo-18252921.jpeg?auto=compress&cs=tinysrgb&w=1400',
        'event-dan-aktivitas-lokal' => 'https://images.pexels.com/photos/36717206/pexels-photo-36717206.jpeg?auto=compress&cs=tinysrgb&w=1400',
    ],

    /* Foto latar per halaman. */
    'page_images' => [
        'sky' => 'https://images.pexels.com/photos/15167059/pexels-photo-15167059.jpeg?auto=compress&cs=tinysrgb&w=1920',
        'explore' => 'https://images.pexels.com/photos/21544601/pexels-photo-21544601.jpeg?auto=compress&cs=tinysrgb&w=1920',
        'search' => 'https://images.pexels.com/photos/15118404/pexels-photo-15118404.jpeg?auto=compress&cs=tinysrgb&w=1920',
        'recommendation' => 'https://images.pexels.com/photos/7633835/pexels-photo-7633835.jpeg?auto=compress&cs=tinysrgb&w=1920',
        'planner' => 'https://images.pexels.com/photos/38563958/pexels-photo-38563958.jpeg?auto=compress&cs=tinysrgb&w=1920',
        'auth' => 'https://images.pexels.com/photos/15559166/pexels-photo-15559166.jpeg?auto=compress&cs=tinysrgb&w=1920',
        'favorites' => 'https://images.pexels.com/photos/6801565/pexels-photo-6801565.jpeg?auto=compress&cs=tinysrgb&w=1920',
        'itineraries' => 'https://images.pexels.com/photos/17260783/pexels-photo-17260783.jpeg?auto=compress&cs=tinysrgb&w=1920',
        'profile' => 'https://images.pexels.com/photos/15167061/pexels-photo-15167061.jpeg?auto=compress&cs=tinysrgb&w=1920',
        'closing' => 'https://images.pexels.com/photos/5939986/pexels-photo-5939986.jpeg?auto=compress&cs=tinysrgb&w=1920',
        'teaser' => 'https://images.pexels.com/photos/21544601/pexels-photo-21544601.jpeg?auto=compress&cs=tinysrgb&w=1400',
    ],

    'category_icons' => [
        'wisata-alam' => 'wave',
        'kuliner' => 'bowl',
        'aktivitas-dan-rekreasi' => 'compass',
        'wellness-dan-relaksasi' => 'lotus',
        'event-dan-aktivitas-lokal' => 'kite',
    ],

    /*
    |--------------------------------------------------------------------------
    | Validasi & Keamanan (KNF-01)
    |--------------------------------------------------------------------------
    | Batas nilai yang dipakai validasi sisi server. Seluruh input diperiksa
    | di server walaupun browser sudah memeriksa lebih dulu (SC-03).
    */
    'validation' => [
        'budget_max' => 100000000,        // budget Rekomendasi & Trip Planner (Rp)
        'price_max' => 100000000,         // harga destinasi (Rp)
        'search_max_length' => 100,       // panjang kata kunci pencarian
        'comment_min' => 5,               // review (UC-11)
        'comment_max' => 1000,
        'password_min' => 8,              // SRS UC-01: password minimal 8 karakter
        'password_max' => 64,
        'max_picks' => 10,                // destinasi yang dapat dipilih di Trip Planner
        'max_images' => 8,                // gambar per unggahan destinasi
        'image_max_kb' => 3072,           // 3 MB per gambar
        'image_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        // Cakupan wilayah hanya kawasan Sanur (SRS 1.2.2): koordinat destinasi harus di dalam kotak ini.
        'sanur_bounds' => ['lat_min' => -8.80, 'lat_max' => -8.60, 'lng_min' => 115.20, 'lng_max' => 115.32],
        // Kategori resmi (SRS Class Diagram): tidak dapat dihapus atau diganti slug-nya.
        'official_categories' => ['wisata-alam', 'kuliner', 'aktivitas-dan-rekreasi', 'wellness-dan-relaksasi', 'event-dan-aktivitas-lokal'],
    ],

    /*
    | Bahasa tampilan (hybrid). Bahasa sistem: id & en (dirender langsung oleh server).
    | detect_device: pakai bahasa perangkat (Accept-Language) bila pengunjung belum memilih.
    | Bahasa lain memakai Google Translate setelah dipilih lewat translate browser / menu Bahasa.
    */
    'locale' => [
        'detect_device' => env('DESANUR_DETECT_LOCALE', true),
        'native' => ['id' => 'Indonesia', 'en' => 'English'],
    ],

    /*
    | Kuota Pengunjung (belum login). Pengunjung tetap dapat mencoba Rekomendasi
    | (UC-07), tetapi jumlahnya dibatasi per hari. (Generate Trip Planner tidak
    | memakai kuota: fitur itu wajib login.) Setelah kuota
    | habis, sistem meminta Login / Registrasi sebagai Wisatawan (tanpa batas).
    | - per_session: batas per browser (yang ditampilkan ke pengguna)
    | - per_ip     : batas cadangan per alamat IP (mencegah akal-akalan hapus cookie;
    |                dibuat longgar karena satu jaringan kampus/hotel bisa berbagi IP)
    | Hanya permintaan yang berhasil menghasilkan output yang dihitung.
    */
    'guest_limits' => [
        'enabled' => env('DESANUR_GUEST_LIMITS', true),
        'decay_seconds' => 86400, // 24 jam
        'recommendation' => [
            'per_session' => (int) env('DESANUR_GUEST_RECOMMENDATION', 5), // Tampilkan Rekomendasi
            'per_ip' => (int) env('DESANUR_GUEST_RECOMMENDATION_IP', 60),
        ],
    ],

    /*
    | Batas percobaan (rate limiting) untuk mencegah brute force dan spam.
    | Format: jumlah percobaan per menit.
    */
    'rate_limits' => [
        'login' => 5,           // per email + IP; setelah itu dikunci 1 menit
        'register' => 5,        // per IP
        'review' => 5,          // per pengguna
        'personal' => 30,       // favorit & itinerary per pengguna
        'planner' => 20,        // susun Trip Planner per IP
        'admin' => 60,          // aksi tulis admin
    ],

    /*
    | Kredit foto Wikimedia Commons (wajib untuk lisensi CC BY / CC BY-SA).
    | lokasi = true      -> foto asli tempat itu sendiri ("Foto: ...")
    | lokasi = 'kawasan' -> foto asli kawasan pantai/pesisir Sanur, titik persisnya tidak dipastikan ("Foto kawasan Sanur: ...")
    | lokasi = false -> foto bertema sama tetapi lokasinya tidak dipastikan ("Foto ilustrasi: ...")
    | Foto Pexels selalu ditandai "Foto ilustrasi · Pexels" (lihat DestinationImage::credit).
    */
    'image_credits' => [
        '250216 Wikisource Conference Day 3 Photowalk 29.jpg' => ['author' => 'Aspere', 'license' => 'CC0', 'lokasi' => true],
        'Pemandangan Pantai Sanur.jpg' => ['author' => 'Arthamade', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Le volcan Agung vu à Sanur (Bali).JPG' => ['author' => 'Guy Serriere', 'license' => 'CC BY-SA 3.0', 'lokasi' => true],
        '250217 Sanur Beach 08.jpg' => ['author' => 'Aspere', 'license' => 'CC0', 'lokasi' => 'kawasan'],
        '250217 Sanur Beach 03.jpg' => ['author' => 'Aspere', 'license' => 'CC0', 'lokasi' => 'kawasan'],
        '250217 Sanur Beach 07.jpg' => ['author' => 'Aspere', 'license' => 'CC0', 'lokasi' => 'kawasan'],
        'Sanur Beach, Bali.jpg' => ['author' => 'Sententiosus', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Museum Le Mayeur - 2025-02-17 - Andy Mabbett - 01.jpg' => ['author' => 'Andy Mabbett', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Museum Le Mayeur - 2025-02-17 - Andy Mabbett - 04.jpg' => ['author' => 'Andy Mabbett', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'People Activity at Sanur Beach.jpg' => ['author' => 'Simonsiregar', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Parade Budaya SVF 2017.jpg' => ['author' => 'Mario P. Manalu', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Potret Layang-layang Tradisional Raksasa dan Bendera Merah Putih di Pantai Mertasari.jpg' => ['author' => 'Yohanes Nindito Adisuryo', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Layang-layang Tradisional Raksasa dan Bendera Merah Putih.jpg' => ['author' => 'Yohanes Nindito Adisuryo', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Festival Layang-layang Internasional Pantai Mertasari.jpg' => ['author' => 'Yohanes Nindito Adisuryo', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Offerings at Sanur Beach, Bali, Indonesia - panoramio.jpg' => ['author' => 'Rudi M', 'license' => 'CC BY-SA 3.0', 'lokasi' => 'kawasan'],
        '019 Guardian, Pura Segara Sanur, Bali, photograph by Anandajoti Bhikkhu.jpg' => ['author' => 'Anandajoti Bhikkhu', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Morning in Sanur Beach, Bali.jpg' => ['author' => 'Danangtrihartanto', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Blanjong temple Bali-05.jpg' => ['author' => 'DayakSibiriak', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Blanjong temple Bali-02.jpg' => ['author' => 'DayakSibiriak', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Sanur Port SF0001.jpg' => ['author' => 'Stefan Fussan', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Upacara Melasti Masyarakat Hindu Bali.jpg' => ['author' => 'Ihsan ef', 'license' => 'CC BY-SA 4.0', 'lokasi' => false],
        'Di Suatu Pagi Bersama Perahu Nelayan.jpg' => ['author' => 'Paco Pater', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Jukung Bali (Bali Traditional Boat).jpg' => ['author' => 'Budi Santoso Adji', 'license' => 'CC BY-SA 4.0', 'lokasi' => false],
        'Pantai Sanur di waktu terbit matahari.jpg' => ['author' => 'Nleni1976', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'ESEAP2018 Sunrise at Pantai Karang.jpg' => ['author' => '2ndoct', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Pagi di Sanur-1.jpg' => ['author' => 'Arthamade', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Sanur, Bali 2017-08-19 (2).jpg' => ['author' => 'Magul', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Bali Kite Festival (Padang Galak).jpg' => ['author' => 'Rarioj', 'license' => 'Public domain', 'lokasi' => true],
        'Pelabuhan Sanur.jpg' => ['author' => 'Ardfeb', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Sanur Reef, Bali - Indonesia, seen from the air. (8296731590) (2).jpg' => ['author' => 'Andrew Thomas', 'license' => 'CC BY-SA 2.0', 'lokasi' => true],
        'Morning Sunrise at Sanur.jpg' => ['author' => 'Zexsen Xie', 'license' => 'CC BY 2.0', 'lokasi' => 'kawasan'],
        'Sanur Beach.JPG' => ['author' => 'Matt Croxson', 'license' => 'Public domain', 'lokasi' => 'kawasan'],
        'Sunrise in Sanur (44391680675).jpg' => ['author' => 'Tomasz Baranowski', 'license' => 'CC BY 2.0', 'lokasi' => 'kawasan'],
        '250217 Sanur Beach 01.jpg' => ['author' => 'Aspere', 'license' => 'CC0', 'lokasi' => 'kawasan'],
        '250217 Sanur Beach 02.jpg' => ['author' => 'Aspere', 'license' => 'CC0', 'lokasi' => 'kawasan'],
        '250217 Sanur Beach 04.jpg' => ['author' => 'Aspere', 'license' => 'CC0', 'lokasi' => 'kawasan'],
        '250217 Sanur Beach 05.jpg' => ['author' => 'Aspere', 'license' => 'CC0', 'lokasi' => 'kawasan'],
        'Sanur beach ESEAP.jpg' => ['author' => 'Mike Dickison', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        '250214 Wikisource Conference Day 1 - Sanur Beach at the morning 1.jpg' => ['author' => 'Aspere', 'license' => 'CC0', 'lokasi' => 'kawasan'],
        '250214 Wikisource Conference Day 1 - Sanur Beach at the morning 3.jpg' => ['author' => 'Aspere', 'license' => 'CC0', 'lokasi' => 'kawasan'],
        'Sanur, Bali 2017-08-19 (1).jpg' => ['author' => 'Magul', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Sanur, Bali 2017-08-19 (3).jpg' => ['author' => 'Magul', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Sanur, Bali 2017-08-19 (4).jpg' => ['author' => 'Magul', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Pantai Sanur Menghadap Pulau Lembongan.jpg' => ['author' => 'WMWis', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Reflection of the sky at sunrise, Sanur, Bali, Indonesia.jpg' => ['author' => 'Hariyono Suwardi', 'license' => 'CC0', 'lokasi' => 'kawasan'],
        'Museum Le Mayeur - 2025-02-17 - Andy Mabbett - 02.jpg' => ['author' => 'Andy Mabbett', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Museum Le Mayeur - 2025-02-17 - Andy Mabbett - 03.jpg' => ['author' => 'Andy Mabbett', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Pantai Sanur, Bali, Indonesia.jpg' => ['author' => 'WMWis', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Sanur beach.jpg' => ['author' => 'LiriCipta', 'license' => 'CC BY 4.0', 'lokasi' => 'kawasan'],
        'Beautiful morning at Sanur beach, Bali, Indonesia.jpg' => ['author' => 'Hariyono Suwardi', 'license' => 'CC0', 'lokasi' => 'kawasan'],
        'Traditional boat at Sanur beach.jpg' => ['author' => 'Imadedana', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Balinese Jukung Boat.JPG' => ['author' => 'Ev Röhm', 'license' => 'CC BY-SA 3.0', 'lokasi' => 'kawasan'],
        'Jukung.JPG' => ['author' => 'Dajobimi', 'license' => 'Public domain', 'lokasi' => 'kawasan'],
        'Sunrise boats.jpg' => ['author' => 'Wiaskara', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'SunriseBoat.jpg' => ['author' => 'Wiaskara', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Sanur (beach).jpg' => ['author' => 'Dan arndt', 'license' => 'CC BY-SA 3.0', 'lokasi' => 'kawasan'],
        'Pantai Sanur.jpg' => ['author' => 'Moh. Aripin', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Panorama Sanur.jpg' => ['author' => 'Moh. Aripin', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Pantai sanur Bali.jpg' => ['author' => 'Astari28', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Sanur Beach Bali Indonesia - panoramio.jpg' => ['author' => 'Michelle Maria', 'license' => 'CC BY 3.0', 'lokasi' => 'kawasan'],
        'Sanur Belankong Pillar.jpg' => ['author' => 'PHGCOM', 'license' => 'CC BY-SA 3.0', 'lokasi' => true],
        'Sanur Pilar top inscription.jpg' => ['author' => 'PHGCOM', 'license' => 'CC BY-SA 3.0', 'lokasi' => true],
        'Fast boat transportation at Sanur harbor.jpg' => ['author' => 'Imadedana', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Sanur Port.jpg' => ['author' => 'JyotiPN', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Pasar Sindu Food Market.jpg' => ['author' => 'Deerpeter', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Bakso on the Street (Sanur, Bali).jpg' => ['author' => 'Deerpeter', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Otak-otak Sanur.jpg' => ['author' => 'Brunk-Tan', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'Lomba Balap Jukung.jpg' => ['author' => 'Wawansatriawan bali', 'license' => 'CC BY-SA 4.0', 'lokasi' => 'kawasan'],
        'WSC2025-Denpasar-sanur beach-traditional prayer- like India.jpg' => ['author' => 'Info-farmer', 'license' => 'CC BY 4.0', 'lokasi' => 'kawasan'],
        '001 Various Shrines, Pura Segara Sanur, Bali, photograph by Anandajoti Bhikkhu.jpg' => ['author' => 'Anandajoti Bhikkhu', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        '008 Main Shrine, Pura Segara Sanur, Bali, photograph by Anandajoti Bhikkhu.jpg' => ['author' => 'Anandajoti Bhikkhu', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        '020 Gateway, Pura Segara Sanur, Bali, photograph by Anandajoti Bhikkhu.jpg' => ['author' => 'Anandajoti Bhikkhu', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Sanur Beach - 2015.03 - panoramio.jpg' => ['author' => 'rheins', 'license' => 'CC BY 3.0', 'lokasi' => 'kawasan'],
        'Sanur 2 - panoramio.jpg' => ['author' => 'zoet', 'license' => 'CC BY 3.0', 'lokasi' => 'kawasan'],
        'Festival layang-layang.jpg' => ['author' => 'Adisuadnyana', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Bermain Layang-layang.jpg' => ['author' => 'Herryz', 'license' => 'CC BY-SA 4.0', 'lokasi' => true],
        'Sanur Beach, Bali, in 2012 01.JPG' => ['author' => 'Crisco 1492', 'license' => 'CC BY-SA 3.0', 'lokasi' => 'kawasan'],
    ],
];
