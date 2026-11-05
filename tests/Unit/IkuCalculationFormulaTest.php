<?php

use App\Models\Iku1Aee;
use App\Models\Iku2LulusanBekerja;
use App\Models\Iku3KegiatanMahasiswa;
use App\Models\Iku4RekognisiDosen;
use App\Models\Iku5LuaranKerjasama;
use App\Models\Iku6Publikasi;

uses(Tests\TestCase::class);

test('IKU 1: calculates AEE Realisasi and Tingkat Pencapaian correctly', function () {
    // Skenario: Jenjang S1 (AEE Ideal = 25)
    // Total Mahasiswa Aktif = 200, Jumlah Lulus Tepat Waktu = 50
    $iku1 = new Iku1Aee([
        'jenjang' => 'S1',
        'total_mahasiswa_aktif' => 200,
        'jumlah_lulus_tepat_waktu' => 50,
    ]);

    // Formula: AEE Realisasi = (50 / 200) * 100 = 25%
    $realisasi = $iku1->calculateAeeRealisasi();
    expect($realisasi)->toEqual(25.0);

    // Formula: Tingkat Pencapaian = (AEE Realisasi / AEE Ideal) * 100
    // AEE Ideal S1 = 25
    // Maka: (25.0 / 25.0) * 100 = 100%
    $iku1->aee_ideal = 25.0;
    $iku1->aee_realisasi = $realisasi;
    $pencapaian = $iku1->calculateTingkatPencapaian();
    expect($pencapaian)->toEqual(100.0);

    // Skenario 2: Jenjang S2 (AEE Ideal = 50)
    // Mahasiswa Aktif = 100, Lulus Tepat Waktu = 30
    // Realisasi = 30%
    // Pencapaian = (30 / 50) * 100 = 60%
    $iku1S2 = new Iku1Aee([
        'jenjang' => 'S2',
        'total_mahasiswa_aktif' => 100,
        'jumlah_lulus_tepat_waktu' => 30,
        'aee_ideal' => 50.0,
    ]);
    expect($iku1S2->calculateAeeRealisasi())->toEqual(30.0);
    $iku1S2->aee_realisasi = 30.0;
    expect($iku1S2->calculateTingkatPencapaian())->toEqual(60.0);
});

test('IKU 1: handles zero active students edge case without division by zero', function () {
    $iku1 = new Iku1Aee([
        'total_mahasiswa_aktif' => 0,
        'jumlah_lulus_tepat_waktu' => 0,
    ]);

    expect($iku1->calculateAeeRealisasi())->toEqual(0.0);
    expect($iku1->calculateTingkatPencapaian())->toEqual(0.0);
});

test('IKU 2: calculates weighted employment scores and percentages correctly', function () {
    // Skenario IKU 2:
    // Bekerja Bobot 1.0 = 10 orang -> 10 * 1.0 = 10
    // Bekerja Bobot 0.8 = 10 orang -> 10 * 0.8 = 8
    // Bekerja Bobot 0.6 = 5 orang  -> 5 * 0.6  = 3
    // Total Skor Bekerja = 10 + 8 + 3 = 21.0
    //
    // Studi Lanjut = 10 orang -> 10 * 0.6 = 6.0
    //
    // Wirausaha:
    // Founder 1.2 = 5 orang -> 5 * 1.2 = 6.0
    // Total Skor Wirausaha = 6.0
    //
    // Total ABC = 21.0 + 6.0 + 6.0 = 33.0
    // Total Responden = 50 orang
    // Persentase IKU 2 = (33.0 / 50) * 100 = 66.0%

    $iku2 = new Iku2LulusanBekerja([
        'total_lulusan' => 100,
        'total_responden' => 50,
        'bekerja_bobot_1_0' => 10,
        'bekerja_bobot_0_8' => 10,
        'bekerja_bobot_0_6' => 5,
        'studi_lanjut' => 10,
        'wirausaha_founder_1_2' => 5,
        'wirausaha_founder_1_0' => 0,
        'wirausaha_founder_0_8' => 0,
        'wirausaha_founder_0_6' => 0,
        'wirausaha_freelancer_0_5' => 0,
        'wirausaha_freelancer_0_4' => 0,
        'wirausaha_freelancer_0_3' => 0,
        'wirausaha_freelancer_0_2' => 0,
    ]);

    $iku2->calculateScores();

    expect((float) $iku2->skor_bekerja)->toEqual(21.0);
    expect((float) $iku2->skor_wirausaha)->toEqual(6.0);
    expect((float) $iku2->persentase_iku2)->toEqual(66.0);
});

test('IKU 2: calculates Slovin minimum response rate correctly', function () {
    // Formula Slovin dengan error 2.3%:
    // n = N / (1 + (N * 0.023^2))
    $iku2 = new Iku2LulusanBekerja([
        'total_lulusan' => 100,
        'total_responden' => 95,
    ]);

    $minResponden = $iku2->getMinResponden();
    expect($minResponden)->toBeGreaterThan(0);
    expect($minResponden)->toBeLessThanOrEqual(100);

    // Dengan 95 responden dari 100 lulusan, responden cukup
    expect($iku2->isRespondenCukup())->toBeTrue();
    expect($iku2->getRespondenPersentase())->toEqual(95.0);
});

test('IKU 3: calculates weighted student activity percentage correctly', function () {
    // Skenario:
    // Non-kompetisi:
    // Magang >10 SKS (bobot 1.0) = 10 mhs -> 10 * 1.0 = 10.0
    // Riset 6-10 SKS (bobot 0.6) = 5 mhs   -> 5 * 0.6  = 3.0
    // Total skor non-kompetisi = 13.0
    //
    // Kompetisi:
    // Lomba Internasional Juara 1 (bobot 1.0) = 2 mhs -> 2 * 1.0 = 2.0
    // Total skor lomba = 2.0
    //
    // Total Skor Kegiatan = 13.0 + 2.0 = 15.0
    // Total Mahasiswa = 100
    // Persentase IKU 3 = (15.0 / 100) * 100 = 15.0%

    $iku3 = new Iku3KegiatanMahasiswa([
        'total_mahasiswa' => 100,
        'magang_kurang_5' => 0,
        'magang_6_10' => 0,
        'magang_lebih_10' => 10,
        'riset_kurang_5' => 0,
        'riset_6_10' => 5,
        'riset_lebih_10' => 0,
        'pertukaran_kurang_5' => 0,
        'pertukaran_6_10' => 0,
        'pertukaran_lebih_10' => 0,
        'kkn_kurang_5' => 0,
        'kkn_6_10' => 0,
        'kkn_lebih_10' => 0,
        'lomba_int_juara1' => 2,
    ]);

    $iku3->calculatePercentage();

    expect((float) $iku3->skor_bobot_kegiatan)->toEqual(15.0);
    expect((float) $iku3->persentase_iku3)->toEqual(15.0);
});

test('IKU 4: calculates lecturer recognition and doctoral percentage', function () {
    // Skenario:
    // Total Dosen PT = 100, Dosen Rekognisi = 20 -> 20%
    // Total Dosen Tetap = 80, Dosen S3 = 40       -> 50%
    // Persentase IKU 4 = (20% + 50%) / 2 = 35%
    $iku4 = new Iku4RekognisiDosen([
        'total_dosen_pt' => 100,
        'total_dosen_rekognisi' => 20,
        'total_dosen_tetap_pt' => 80,
        'total_dosen_s3' => 40,
    ]);

    $iku4->calculatePercentage();

    expect((float) $iku4->persentase_rekognisi)->toEqual(20.0);
    expect((float) $iku4->persentase_s3)->toEqual(50.0);
    // Capaian IKU 4 ditentukan dari persentase rekognisi
    expect((float) $iku4->persentase_iku4)->toEqual(20.0);
});

test('IKU 5: calculates collaboration output percentage', function () {
    // Skenario:
    // Total Kerjasama PT = 20
    // Karya Tulis = 5, Karya Terapan = 3, Karya Seni = 2 -> Total Luaran = 10
    // Persentase IKU 5 = (10 / 20) * 100 = 50%
    $iku5 = new Iku5LuaranKerjasama([
        'total_kerjasama_pt' => 20,
        'karya_tulis_ilmiah' => 5,
        'karya_terapan' => 3,
        'karya_seni' => 2,
    ]);

    $iku5->calculatePercentage();

    expect($iku5->total_luaran)->toEqual(10);
    expect((float) $iku5->persentase_iku5)->toEqual(50.0);
});

test('IKU 6: calculates weighted quartile publication score', function () {
    // Skenario:
    // Top Tier (1.2) = 2 -> 2.4
    // Q1 (1.0)       = 3 -> 3.0
    // Q2 (0.75)      = 4 -> 3.0
    // Q3 (0.50)      = 2 -> 1.0
    // Q4 (0.25)      = 4 -> 1.0
    // Total Skor Publikasi = 2.4 + 3.0 + 3.0 + 1.0 + 1.0 = 10.4
    // Total Publikasi = 20
    // Persentase IKU 6 = (10.4 / 20) * 100 = 52.0%

    $iku6 = new Iku6Publikasi([
        'total_publikasi' => 20,
        'publikasi_top_tier' => 2,
        'publikasi_q1' => 3,
        'publikasi_q2' => 4,
        'publikasi_q3' => 2,
        'publikasi_q4' => 4,
        'prosiding_internasional' => 0,
        'publikasi_kolaborasi' => 0,
    ]);

    $iku6->calculateScore();

    expect((float) $iku6->skor_publikasi)->toEqual(10.4);
    expect((float) $iku6->persentase_iku6)->toEqual(52.0);
});

/*
|--------------------------------------------------------------------------
| Parameterized Tests (Mirip @pytest.mark.parametrize di Python Pytest)
|--------------------------------------------------------------------------
| Pest PHP menyediakan fitur Datasets `->with([...])` yang setara persis
| dengan parameterized testing di pytest. Setiap tuple berisi [Input..., Expected Output].
| Terminal akan mencetak setiap variasi input beserta label skenarionya.
*/

test('Parameterized Dataset: IKU 1 formula perhitungan AEE Realisasi (Input -> Expected Output)', function (int $totalMhs, int $lulusTepatWaktu, float $expectedAeeRealisasi) {
    $iku1 = new Iku1Aee([
        'total_mahasiswa_aktif' => $totalMhs,
        'jumlah_lulus_tepat_waktu' => $lulusTepatWaktu,
    ]);

    expect($iku1->calculateAeeRealisasi())->toEqual($expectedAeeRealisasi);
})->with([
    'Input: 200 mhs aktif, 50 lulus tepat waktu -> Expected: 25.0%' => [200, 50, 25.0],
    'Input: 100 mhs aktif, 30 lulus tepat waktu -> Expected: 30.0%' => [100, 30, 30.0],
    'Input: 150 mhs aktif, 75 lulus tepat waktu -> Expected: 50.0%' => [150, 75, 50.0],
    'Input: 80 mhs aktif, 60 lulus tepat waktu -> Expected: 75.0%'  => [80, 60, 75.0],
    'Input: 0 mhs aktif, 0 lulus tepat waktu -> Expected: 0.0% (anti divide-by-zero)' => [0, 0, 0.0],
]);

test('Parameterized Dataset: IKU 1 formula Tingkat Pencapaian berdasarkan Jenjang (Input -> Expected Output)', function (string $jenjang, float $aeeIdeal, float $aeeRealisasi, float $expectedPencapaian) {
    $iku1 = new Iku1Aee([
        'jenjang' => $jenjang,
        'aee_ideal' => $aeeIdeal,
        'aee_realisasi' => $aeeRealisasi,
    ]);

    expect($iku1->calculateTingkatPencapaian())->toEqual($expectedPencapaian);
})->with([
    'S1: Target Ideal 25%, Realisasi 25% -> Expected Capaian: 100.0%' => ['S1', 25.0, 25.0, 100.0],
    'S1: Target Ideal 25%, Realisasi 20% -> Expected Capaian: 80.0%'  => ['S1', 25.0, 20.0, 80.0],
    'S2: Target Ideal 50%, Realisasi 30% -> Expected Capaian: 60.0%'  => ['S2', 50.0, 30.0, 60.0],
    'S2: Target Ideal 50%, Realisasi 50% -> Expected Capaian: 100.0%' => ['S2', 50.0, 50.0, 100.0],
    'D3: Target Ideal 40%, Realisasi 30% -> Expected Capaian: 75.0%'  => ['D3', 40.0, 30.0, 75.0],
]);

test('Parameterized Dataset: IKU 5 formula Luaran Kerjasama PT (Input -> Expected Output)', function (int $totalKerjasama, int $tulis, int $terapan, int $seni, int $expectedLuaran, float $expectedPersen) {
    $iku5 = new Iku5LuaranKerjasama([
        'total_kerjasama_pt' => $totalKerjasama,
        'karya_tulis_ilmiah' => $tulis,
        'karya_terapan' => $terapan,
        'karya_seni' => $seni,
    ]);

    $iku5->calculatePercentage();

    expect($iku5->total_luaran)->toEqual($expectedLuaran);
    expect((float) $iku5->persentase_iku5)->toEqual($expectedPersen);
})->with([
    'Total Kerjasama 20, Luaran 10 (5+3+2) -> Expected: 50.0%' => [20, 5, 3, 2, 10, 50.0],
    'Total Kerjasama 10, Luaran 8 (4+2+2)  -> Expected: 80.0%' => [10, 4, 2, 2, 8, 80.0],
    'Total Kerjasama 25, Luaran 25 (10+10+5) -> Expected: 100.0%' => [25, 10, 10, 5, 25, 100.0],
    'Total Kerjasama 50, Luaran 15 (5+5+5) -> Expected: 30.0%' => [50, 5, 5, 5, 15, 30.0],
    'Total Kerjasama 0, Luaran 0 (0+0+0) -> Expected: 0.0%' => [0, 0, 0, 0, 0, 0.0],
]);

