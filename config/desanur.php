<?php

/*
|--------------------------------------------------------------------------
| DeSanur — Aturan Bisnis Terdokumentasi (KNF-06 Maintainability)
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

    'fallback_image' => 'images/karang.jpg',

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
];
