<?php

// Pesan validasi Bahasa Indonesia (validasi sisi server, KNF-01).
return [
    'accepted' => ':attribute harus diterima.',
    'array' => ':attribute harus berupa daftar.',
    'between' => ['numeric' => ':attribute harus di antara :min dan :max.', 'string' => ':attribute harus :min sampai :max karakter.', 'array' => ':attribute harus memiliki :min sampai :max item.', 'file' => ':attribute harus berukuran :min sampai :max kilobita.'],
    'boolean' => ':attribute harus bernilai benar atau salah.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Password saat ini salah.',
    'date_format' => ':attribute tidak sesuai format :format.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'gte' => ['numeric' => ':attribute harus lebih besar atau sama dengan :value.', 'string' => ':attribute minimal :value karakter.', 'array' => ':attribute minimal :value item.', 'file' => ':attribute minimal :value kilobita.'],
    'image' => ':attribute harus berupa gambar.',
    'in' => ':attribute yang dipilih tidak valid.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'max' => ['numeric' => ':attribute maksimal :max.', 'string' => ':attribute maksimal :max karakter.', 'array' => ':attribute maksimal :max item.', 'file' => ':attribute maksimal :max kilobita.'],
    'min' => ['numeric' => ':attribute minimal :min.', 'string' => ':attribute minimal :min karakter.', 'array' => ':attribute minimal :min item.', 'file' => ':attribute minimal :min kilobita.'],
    'numeric' => ':attribute harus berupa angka.',
    'required' => ':attribute wajib diisi.',
    'required_with' => ':attribute wajib diisi bila :values diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah digunakan.',
    'url' => ':attribute harus berupa URL yang valid.',

    'attributes' => [
        'name' => 'nama', 'email' => 'email', 'password' => 'password', 'title' => 'judul', 'rating' => 'rating',
        'comment' => 'komentar', 'budget' => 'budget', 'duration' => 'durasi', 'zone' => 'lokasi', 'interests' => 'minat',
        'category_id' => 'kategori', 'slug' => 'slug', 'latitude' => 'latitude', 'longitude' => 'longitude',
        'price_min' => 'harga minimum', 'price_max' => 'harga maksimum', 'opening_hours' => 'jam operasional',
        'estimated_visit_minutes' => 'estimasi waktu kunjungan', 'source_url' => 'sumber informasi', 'status' => 'status',
        'images.*' => 'gambar', 'start' => 'jam mulai', 'priceMin' => 'harga minimum', 'priceMax' => 'harga maksimum',
        'current_password' => 'password saat ini', 'description' => 'deskripsi', 'address' => 'alamat',
    ],
];
