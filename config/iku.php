<?php

return [
    /*
     * Judul dan keterangan singkat setiap IKU. Semua halaman mengambil dari sini.
     * Ambil dengan config('iku.daftar')['IKU 1.1'] karena kuncinya bisa mengandung titik.
     */
    'daftar' => [
        'IKU 1' => ['title' => 'Angka Efisiensi Edukasi', 'desc' => 'Kelulusan tepat waktu per jenjang'],
        'IKU 1.1' => ['title' => 'Mahasiswa S2/S3 & Asing', 'desc' => 'Rasio pascasarjana dan internasional'],
        'IKU 2' => ['title' => 'Lulusan Bekerja/Studi/Wirausaha', 'desc' => 'Tracer study lulusan produktif'],
        'IKU 3' => ['title' => 'Mahasiswa Berkegiatan Luar', 'desc' => 'Magang, riset, pertukaran, lomba'],
        'IKU 4' => ['title' => 'Dosen Rekognisi Internasional', 'desc' => 'Publikasi, paten, inovasi global'],
        'IKU 5' => ['title' => 'Rasio Luaran Kerja Sama', 'desc' => 'Kolaborasi industri & mitra'],
        'IKU 6' => ['title' => 'Publikasi Scopus/WoS', 'desc' => 'Proporsi publikasi Q1-Q4'],
        'IKU 7' => ['title' => 'Keterlibatan SDGs', 'desc' => 'Program mendukung SDGs'],
        'IKU 8' => ['title' => 'SDM Penyusun Kebijakan', 'desc' => 'Dosen terlibat kebijakan publik'],
        'IKU 9' => ['title' => 'Pendapatan Non-UKT', 'desc' => 'Hibah, konsultasi, royalti'],
        'IKU 10' => ['title' => 'Zona Integritas', 'desc' => 'Unit WBK/WBBM'],
        'IKU 11' => ['title' => 'Tata Kelola Keuangan', 'desc' => 'WTP, SAKIP, Integritas'],
        'IKU 12' => ['title' => 'Kesejahteraan Dosen', 'desc' => 'Perencanaan strategis'],
        'IKU 13' => ['title' => 'Kinerja Anggaran', 'desc' => 'Kinerja Anggaran RKA-K/L'],
    ],

    /*
     * Dashboard Pimpinan, Manajemen Target, Capaian Kinerja, Verifikasi, dan Arsip Laporan
     * masih berisi angka contoh. Menunya disembunyikan sampai terhubung ke data asli.
     */
    'tampilkan_halaman_contoh' => env('IKU_TAMPILKAN_HALAMAN_CONTOH', false),
    'halaman_contoh' => ['dashboard-eksekutif', 'target', 'capaian', 'capaian-kinerja', 'verifikasi', 'arsip'],

    /*
     * Password awal akun yang dibuat seeder. Bila kosong, dibuat acak dan ditampilkan sekali.
     */
    'password_seeder' => env('SEEDER_PASSWORD'),
];
