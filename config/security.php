<?php

/*
|--------------------------------------------------------------------------
| DeSanur: Konfigurasi Keamanan Aplikasi (KNF-01)
|--------------------------------------------------------------------------
| Setiap bagian dipetakan ke kelas kerentanan yang diuji oleh Strix
| (strix/skills/vulnerabilities/*.md). Penjelasan lengkap: docs/KEAMANAN-STRIX.md
*/

return [

    /*
    | Content Security Policy (xss, browser_security, information_disclosure).
    | mode: enforce = diblokir browser, report = hanya dilaporkan, off = dimatikan.
    | Skrip inline hanya berjalan bila memiliki nonce acak per permintaan.
    */
    'csp' => [
        'mode' => env('CSP_MODE', 'enforce'),
        'report_uri' => '/csp-report',
        // Sumber pihak ketiga yang memang dipakai DeSanur.
        'hosts' => [
            // Google Translate Website Widget (fitur terjemahan otomatis)
            'translate' => ['https://translate.google.com', 'https://translate.googleapis.com', 'https://translate-pa.googleapis.com', 'https://www.gstatic.com', 'https://www.google.com'],
            // Google Fonts
            'fonts_css' => ['https://fonts.googleapis.com'],
            'fonts' => ['https://fonts.gstatic.com'],
            // Peta OpenStreetMap (Leaflet)
            'tiles' => ['https://*.tile.openstreetmap.org', 'https://tile.openstreetmap.org'],
            // Video latar Beranda (Pexels)
            'media' => ['https://videos.pexels.com'],
        ],
    ],

    /*
    | Firewall permintaan (header_injection, path_traversal, sql_injection, xss,
    | broken_function_level_authorization, http_request_smuggling).
    | block : permintaan yang jelas berbahaya langsung ditolak (400).
    | detect: pola serangan umum dicatat ke log keamanan tanpa memblokir
    |         (Eloquent & Blade sudah menetralkannya; pencatatan untuk audit A09).
    */
    'firewall' => [
        'enabled' => env('SECURITY_FIREWALL', true),
        // Header yang dapat mengubah method/URL setelah pemeriksaan otorisasi.
        'blocked_headers' => ['X-HTTP-Method-Override', 'X-HTTP-Method', 'X-Method-Override', 'X-Original-URL', 'X-Rewrite-URL'],
        'max_input_length' => 20000,      // karakter per field (kecuali file)
        'max_input_depth' => 5,           // kedalaman array input (items[0][id] = 3)
        'max_input_fields' => 300,        // jumlah field per permintaan
        'detect_patterns' => [
            'sql_injection' => '/(\bunion\b[\s\S]{0,40}\bselect\b|\bselect\b[\s\S]{0,40}\bfrom\b|\b(sleep|benchmark|pg_sleep)\s*\(|\bwaitfor\s+delay\b|(\'|")\s*(or|and)\s+[\'"\d]+\s*=\s*[\'"\d]+|--\s*$|;\s*(drop|delete|insert|update|alter)\b|\binformation_schema\b|\bload_file\s*\(|\binto\s+(out|dump)file\b)/i',
            'xss' => '/(<\s*script\b|<\s*\/\s*script|javascript\s*:|\bon(error|load|click|mouseover|focus|toggle|animationstart)\s*=|<\s*(iframe|svg|object|embed|img|body|details)\b[^>]*\bon\w+\s*=|<\s*base\b|srcdoc\s*=)/i',
            'path_traversal' => '/(\.\.[\/\\\\]|%2e%2e(%2f|%5c|\/)|\.\.%2f|%252e%252e|\/etc\/(passwd|shadow)|php:\/\/|phar:\/\/|zip:\/\/|data:\/\/|expect:\/\/|file:\/\/)/i',
            'template_injection' => '/(\{\{\s*[\d\w]+\s*[\*\+]\s*[\d\w]+\s*\}\}|\$\{\s*\d+\s*\*\s*\d+\s*\}|<%=|\{\{.*(constructor|__class__|config|request)\b.*\}\}|@php\b)/i',
            'command_injection' => '/(;|\||`|\$\()\s*(cat|ls|id|whoami|uname|curl|wget|nc|bash|sh|powershell|cmd)\b/i',
            'ssrf' => '/(169\.254\.169\.254|metadata\.google\.internal|\b(gopher|dict|ldap|tftp):\/\/|\blocalhost\b:\d+|127\.0\.0\.1:\d+)/i',
        ],
    ],

    /*
    | Redirect aman (open_redirect): server tidak pernah mengarahkan pengguna ke
    | host lain selain host aplikasi dan host di daftar ini.
    */
    // Hanya CDN foto Google Maps (dipakai rute foto-tempat untuk foto asli tempat).
    'redirect_allowed_hosts' => ['lh3.googleusercontent.com', 'lh4.googleusercontent.com', 'lh5.googleusercontent.com', 'lh6.googleusercontent.com'],

    /*
    | Proxy tepercaya (header_injection): alamat reverse proxy / load balancer yang boleh
    | mengirim header X-Forwarded-*. Kosong = tidak ada (aman untuk server tanpa proxy).
    | Contoh .env: TRUSTED_PROXIES=10.0.0.1,10.0.0.2   atau   TRUSTED_PROXIES=*  (di belakang Cloudflare/PaaS)
    */
    'trusted_proxies' => (function () {
        $value = trim((string) env('TRUSTED_PROXIES', ''));

        return $value === '*' ? '*' : array_values(array_filter(array_map('trim', explode(',', $value))));
    })(),

    /*
    | Kebijakan password (weak_password_detection).
    | SRS UC-01: minimal 8 karakter. Ditambah: maksimal 64 (NIST 800-63B),
    | tidak boleh password umum, dan tidak boleh memuat nama/email pengguna.
    | check_breached: cek ke basis data password bocor (Have I Been Pwned, k-anonymity).
    */
    'password' => [
        'min' => 8,
        'max' => 64,
        'check_breached' => env('PASSWORD_CHECK_BREACHED', false),
    ],

    /*
    | Pembatasan percobaan login (weak_password_detection, race_conditions).
    | Tiga lapis: per email+IP, per email (lintas IP), dan per IP (lintas email).
    */
    'login_throttle' => [
        'per_email_ip' => ['attempts' => 5, 'decay' => 60],        // 5 kali / 1 menit
        'per_email' => ['attempts' => 10, 'decay' => 900],         // 10 kali / 15 menit (rotasi IP)
        'per_ip' => ['attempts' => 30, 'decay' => 900],            // 30 kali / 15 menit (credential stuffing)
    ],

    /* Batas permintaan umum per IP untuk seluruh halaman (anti flood). */
    'global_rate_limit' => (int) env('SECURITY_GLOBAL_RATE_LIMIT', 300), // per menit

    /*
    | Unggahan gambar (insecure_file_uploads): gambar dibuat ulang (re-encode)
    | memakai GD sehingga payload tersembunyi & metadata EXIF (lokasi GPS, dll.) terbuang.
    */
    'uploads' => [
        'reencode_images' => env('SECURITY_REENCODE_IMAGES', true),
        'max_pixels' => 40000000, // 40 MP (mencegah image bomb)
    ],

    /*
    | Akun admin awal (weak_password_detection: default credentials).
    | Di luar mode local, seeder TIDAK memakai password "password".
    */
    'admin_seed_password' => env('DESANUR_ADMIN_PASSWORD'),

    /* Log keamanan terpisah (OWASP A09: Security Logging & Alerting). */
    'log_channel' => 'security',
];
