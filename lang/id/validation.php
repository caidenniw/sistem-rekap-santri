<?php

return [
    'array' => ':attribute harus berupa daftar.',
    'after_or_equal' => ':attribute tidak boleh sebelum :date.',
    'before_or_equal' => ':attribute tidak boleh setelah :date.',
    'boolean' => ':attribute harus bernilai ya atau tidak.',
    'confirmed' => 'Konfirmasi :attribute tidak sama.',
    'current_password' => 'Kata sandi saat ini tidak sesuai.',
    'date_format' => ':attribute harus berupa tanggal yang sah.',
    'distinct' => 'Nilai :attribute tidak boleh berulang.',
    'email' => 'Masukkan alamat email yang sah.',
    'enum' => 'Pilihan :attribute tidak sah.',
    'exists' => 'Pilihan :attribute tidak tersedia.',
    'in' => 'Pilihan :attribute tidak sah.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'max' => [
        'array' => ':attribute tidak boleh lebih dari :max pilihan.',
        'string' => ':attribute tidak boleh lebih dari :max karakter.',
    ],
    'min' => [
        'numeric' => ':attribute minimal :min.',
        'string' => ':attribute minimal :min karakter.',
    ],
    'present' => ':attribute harus dikirim.',
    'prohibited' => ':attribute tidak boleh diubah.',
    'regex' => 'Format :attribute tidak sah.',
    'required' => ':attribute wajib diisi.',
    'required_with' => ':attribute wajib diisi bersama :values.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah digunakan.',
    'attributes' => [
        'name' => 'Nama', 'email' => 'Email', 'password' => 'Kata sandi',
        'password_confirmation' => 'Konfirmasi kata sandi', 'current_password' => 'Kata sandi saat ini',
        'student_number' => 'Kode santri', 'category' => 'Petugas', 'group' => 'Jenis kegiatan', 'code' => 'Kode status',
        'label' => 'Nama status', 'student_id' => 'Santri',
        'activity_id' => 'Kegiatan', 'from' => 'Dari tanggal', 'to' => 'Sampai tanggal',
    ],
];
