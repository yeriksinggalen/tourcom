<?php

return [
    'required' => 'Kolom :attribute wajib diisi.', 'string' => ':attribute harus diisi dengan teks.',
    'date_format' => 'Format :attribute harus :format.', 'integer' => ':attribute harus berupa bilangan bulat.',
    'numeric' => ':attribute harus berupa angka.', 'email' => 'Alamat email tidak valid.', 'in' => 'Pilihan :attribute tidak valid.',
    'min' => ['numeric' => ':attribute minimal :min.', 'string' => ':attribute minimal :min karakter.'],
    'max' => ['numeric' => ':attribute maksimal :max.', 'string' => ':attribute maksimal :max karakter.', 'file' => 'Ukuran :attribute maksimal :max KB.'],
    'between' => ['numeric' => ':attribute harus antara :min dan :max.'], 'decimal' => 'Presisi desimal :attribute tidak sesuai.',
    'gt' => ['numeric' => ':attribute harus lebih besar dari :value.'], 'boolean' => 'Pilihan :attribute tidak valid.',
    'file' => ':attribute harus berupa berkas.', 'current_password' => 'Kata sandi sekarang tidak sesuai.', 'confirmed' => 'Konfirmasi :attribute belum sama.',
    'attributes' => ['email' => 'email', 'password' => 'kata sandi', 'current_password' => 'kata sandi sekarang', 'csv' => 'berkas CSV', 'mode' => 'mode workspace'],
];
