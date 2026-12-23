<?php

return [
    'required' => 'Kolom :attribute wajib diisi.',
    'string' => 'Kolom :attribute harus berupa teks.',
    'email' => 'Format :attribute tidak valid.',
    'integer' => 'Kolom :attribute harus berupa angka bulat.',
    'in' => 'Pilihan :attribute tidak valid.',
    'regex' => 'Format :attribute tidak valid.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Kata sandi saat ini tidak sesuai.',
    'unique' => ':attribute sudah terdaftar.',

    'max' => [
        'string' => 'Kolom :attribute maksimal :max karakter.',
        'numeric' => 'Kolom :attribute maksimal :max.',
    ],

    'min' => [
        'string' => 'Kolom :attribute minimal :min karakter.',
        'numeric' => 'Kolom :attribute minimal :min.',
    ],

    'attributes' => [
        'name' => 'nama lengkap',
        'email' => 'email',
        'password' => 'kata sandi',
        'password_confirmation' => 'konfirmasi kata sandi',
        'current_password' => 'kata sandi saat ini',
        'slug' => 'produk',
        'size' => 'ukuran',
        'quantity' => 'jumlah',
        'key' => 'item keranjang',
        'customer_name' => 'nama penerima',
        'customer_phone' => 'nomor WhatsApp / telepon',
        'customer_email' => 'email',
        'shipping_address' => 'alamat lengkap',
        'city' => 'kota / kabupaten',
        'postal_code' => 'kode pos',
        'payment_method' => 'metode pembayaran',
        'notes' => 'catatan',
    ],
];
