<?php

use App\Exports\RekapIkuExport;
use App\Models\ActivityLog;
use App\Models\GoogleDriveToken;
use App\Models\Iku10ZonaIntegritas;
use App\Models\Iku11TataKelola;
use App\Models\Iku12KesejahteraanDosen;
use App\Models\Iku13KinerjaAnggaran;
use App\Models\Iku1Aee;
use App\Models\Iku1Sub1;
use App\Models\Iku2LulusanBekerja;
use App\Models\Iku3KegiatanMahasiswa;
use App\Models\Iku4RekognisiDosen;
use App\Models\Iku5LuaranKerjasama;
use App\Models\Iku6Publikasi;
use App\Models\Iku7Sdgs;
use App\Models\Iku8SdmKebijakan;
use App\Models\Iku9Pendapatan;
use App\Models\PeriodeTriwulan;
use App\Models\User;
use App\Services\GoogleDriveService;
use Database\Seeders\FakultasUserSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** Isian minimal yang valid untuk setiap IKU. */
function isianIku(string $iku): array
{
    $nol = fn (string ...$kolom) => array_fill_keys($kolom, 0);

    return match ($iku) {
        'iku1' => ['program_studi' => 'akuntansi', 'jenjang' => 'S1', 'total_mahasiswa_aktif' => 10, 'jumlah_lulus_tepat_waktu' => 1],
        'iku1_sub1' => ['total_mahasiswa_aktif' => 10, 'mahasiswa_aktif_s2' => 1, 'mahasiswa_aktif_s3' => 1, 'mahasiswa_internasional' => 0],
        'iku2' => ['program_studi' => 'akuntansi', 'total_lulusan' => 10, 'total_responden' => 5, 'bekerja_bobot_1_0' => 1]
            + $nol('bekerja_bobot_0_8', 'bekerja_bobot_0_6', 'studi_lanjut', 'wirausaha_founder_1_2', 'wirausaha_founder_1_0', 'wirausaha_founder_0_8', 'wirausaha_founder_0_6', 'wirausaha_freelancer_0_5', 'wirausaha_freelancer_0_4', 'wirausaha_freelancer_0_3', 'wirausaha_freelancer_0_2'),
        'iku3' => ['program_studi' => 'akuntansi', 'total_mahasiswa' => 100, 'magang_kurang_5' => 2, 'magang_lebih_10' => 3, 'kkn_6_10' => 4, 'lomba_int_juara1' => 1],
        'iku4' => ['total_dosen_pt' => 10, 'total_dosen_rekognisi' => 5, 'total_dosen_tetap_pt' => 10, 'total_dosen_s3' => 2] + $nol('karya_tulis_ilmiah', 'karya_terapan', 'karya_seni'),
        'iku5' => ['total_kerjasama_pt' => 10, 'karya_tulis_ilmiah' => 1] + $nol('karya_terapan', 'karya_seni'),
        'iku6' => ['total_publikasi' => 10, 'publikasi_top_tier' => 7] + $nol('publikasi_q1', 'publikasi_q2', 'publikasi_q3', 'publikasi_q4', 'prosiding_internasional', 'publikasi_kolaborasi'),
        'iku7' => ['total_program' => 10, 'sdg_1' => 1] + $nol('sdg_4', 'sdg_5', 'sdg_13', 'sdg_17', 'pendidikan', 'penelitian', 'pkm', 'kerjasama', 'kebijakan'),
        'iku8' => ['total_sdm' => 10, 'tim_penyusun' => 3, 'narasumber' => 1, 'kontributor_regulasi' => 1],
        'iku9' => ['total_pendapatan' => 1000] + $nol('pendapatan_riset_inovasi', 'pendapatan_kerjasama_layanan', 'pendapatan_usaha_bisnis', 'total_aset', 'pendapatan_dipa_apbn', 'pendapatan_industri', 'dana_abadi', 'dana_masyarakat', 'alokasi_riset', 'alokasi_kompetensi_dosen', 'alokasi_laboratorium'),
        'iku10' => ['nama_unit' => 'Lab Terpadu', 'status' => 'wbk'],
        'iku11' => ['nilai_sakip' => 85] + $nol('pelanggaran_plagiarisme', 'pelanggaran_fabrikasi', 'pelanggaran_falsifikasi', 'pelanggaran_penyalahgunaan', 'pelanggaran_etika_publikasi', 'kegiatan_direncanakan', 'kegiatan_terlaksana'),
        'iku12' => ['ada_dokumen_perencanaan' => 1],
        'iku13' => ['keterangan' => 'Realisasi'],
    };
}

function dataIku(string $iku, int $tw = 1, array $ubah = []): array
{
    return $ubah + ['tahun_akademik' => '2026', 'triwulan' => $tw] + isianIku($iku);
}

function akunIku(string $role = 'user', ?string $fakultas = 'feb'): User
{
    $user = User::factory()->create(['role' => $role, 'fakultas' => $fakultas]);
    GoogleDriveToken::create([
        'user_id' => $user->id,
        'access_token' => 'mock',
        'refresh_token' => 'mock',
        'token_type' => 'Bearer',
        'expires_at' => now()->addHour(),
    ]);

    return $user;
}

function kunciTriwulan(int $tw): void
{
    PeriodeTriwulan::create(['tahun_akademik' => '2026', 'tw' => $tw, 'is_locked' => true]);
}

function buktiIku(string $nama = 'bukti.pdf'): UploadedFile
{
    return UploadedFile::fake()->create($nama, 10);
}

dataset('semua iku', [
    'IKU 1' => ['iku1', Iku1Aee::class, 'user', 'feb'],
    'IKU 1.1' => ['iku1_sub1', Iku1Sub1::class, 'user', 'feb'],
    'IKU 2' => ['iku2', Iku2LulusanBekerja::class, 'user', 'feb'],
    'IKU 3' => ['iku3', Iku3KegiatanMahasiswa::class, 'user', 'feb'],
    'IKU 4' => ['iku4', Iku4RekognisiDosen::class, 'user', 'feb'],
    'IKU 5' => ['iku5', Iku5LuaranKerjasama::class, 'TimKerjaSama', null],
    'IKU 6' => ['iku6', Iku6Publikasi::class, 'user', 'feb'],
    'IKU 7' => ['iku7', Iku7Sdgs::class, 'user', 'feb'],
    'IKU 8' => ['iku8', Iku8SdmKebijakan::class, 'user', 'feb'],
    'IKU 9' => ['iku9', Iku9Pendapatan::class, 'TimKeuangan', null],
    'IKU 10' => ['iku10', Iku10ZonaIntegritas::class, 'user', 'feb'],
    'IKU 11' => ['iku11', Iku11TataKelola::class, 'TimPerencanaan', null],
    'IKU 12' => ['iku12', Iku12KesejahteraanDosen::class, 'TimPerencanaan', null],
    'IKU 13' => ['iku13', Iku13KinerjaAnggaran::class, 'TimPerencanaan', null],
]);

// Poin 1
test('triwulan berikutnya bisa ditambah walau triwulan 1 sudah ada', function (string $iku, string $model, string $role, ?string $fakultas) {
    $user = akunIku($role, $fakultas);

    foreach ([1, 2] as $tw) {
        $this->actingAs($user)->get(route("user.{$iku}.create"))->assertOk();
        $this->actingAs($user)->post(route("user.{$iku}.store"), dataIku($iku, $tw, ['lampiran' => [buktiIku()]]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
    }

    expect($model::orderBy('triwulan')->pluck('triwulan')->map(fn ($t) => (int) $t)->all())->toBe([1, 2])
        ->and($model::pluck('fakultas')->unique()->all())->toBe([$fakultas ?? 'universitas']);
})->with('semua iku');

// Poin 2
test('data di triwulan terkunci tidak bisa ditambah, diubah, dipindah, atau dihapus', function (string $iku, string $model, string $role, ?string $fakultas) {
    $user = akunIku($role, $fakultas);
    $data = $model::create(dataIku($iku) + ['fakultas' => $fakultas ?? 'universitas']);
    kunciTriwulan(1);
    $this->mock(GoogleDriveService::class)->shouldNotReceive('upload');

    $lampiran = ['lampiran' => [buktiIku()], 'keterangan' => 'diubah'];
    $this->actingAs($user)->post(route("user.{$iku}.store"), dataIku($iku, 1, $lampiran))->assertSessionHasErrors('triwulan');
    $this->actingAs($user)->put(route("user.{$iku}.update", $data), dataIku($iku, 1, $lampiran))->assertSessionHasErrors('triwulan');
    $this->actingAs($user)->put(route("user.{$iku}.update", $data), dataIku($iku, 2, $lampiran))->assertSessionHasErrors('triwulan');
    $this->actingAs($user)->delete(route("user.{$iku}.destroy", $data))->assertSessionHasErrors('triwulan');

    expect($model::count())->toBe(1)
        ->and((int) $data->fresh()->triwulan)->toBe(1)
        ->and($data->fresh()->keterangan)->not->toBe('diubah');
})->with('semua iku');

test('model menolak data terkunci walau disimpan tanpa lewat form', function () {
    $data = Iku12KesejahteraanDosen::create(dataIku('iku12') + ['fakultas' => 'universitas']);
    kunciTriwulan(1);

    expect(fn () => $data->update(['triwulan' => 2]))->toThrow(ValidationException::class);
});

// Poin 5
test('lampiran yang gagal diunggah membatalkan penyimpanan', function (string $iku, string $model, string $role, ?string $fakultas) {
    $user = akunIku($role, $fakultas);
    $drive = $this->mock(GoogleDriveService::class);
    $drive->shouldReceive('upload')->andReturn('https://drive.google.com/file/d/satu/view', null);
    $drive->shouldReceive('deleteByLink')->once()->with('https://drive.google.com/file/d/satu/view');

    $this->actingAs($user)->from(route("user.{$iku}.create"))
        ->post(route("user.{$iku}.store"), dataIku($iku, 3, ['lampiran' => [buktiIku('satu.pdf'), buktiIku('dua.pdf')]]))
        ->assertRedirect(route("user.{$iku}.create"))
        ->assertSessionHasErrors('lampiran')
        ->assertSessionMissing('success');

    expect(session('errors')->first('lampiran'))->toContain('dua.pdf')
        ->and(session()->getOldInput('triwulan'))->toEqual(3)
        ->and($model::count())->toBe(0);
})->with('semua iku');

test('lampiran gagal saat mengubah data tidak mengubah data lama', function () {
    $lama = ['https://drive.google.com/file/d/lama/view'];
    $data = Iku4RekognisiDosen::create(dataIku('iku4') + ['fakultas' => 'feb', 'lampiran_link' => $lama]);
    $this->mock(GoogleDriveService::class)->shouldReceive('upload')->andReturn(null);

    $this->actingAs(akunIku())
        ->put(route('user.iku4.update', $data), dataIku('iku4', 1, ['total_dosen_rekognisi' => 9, 'lampiran' => [buktiIku()]]))
        ->assertSessionHasErrors('lampiran');

    expect($data->fresh()->total_dosen_rekognisi)->toEqual(5)
        ->and($data->fresh()->lampiran_link)->toBe($lama);
});

test('lampiran baru ditambahkan ke lampiran lama', function () {
    $data = Iku4RekognisiDosen::create(dataIku('iku4') + ['fakultas' => 'feb', 'lampiran_link' => ['lama']]);
    $this->mock(GoogleDriveService::class)->shouldReceive('upload')->once()->andReturn('baru');

    $this->actingAs(akunIku())
        ->put(route('user.iku4.update', $data), dataIku('iku4', 1, ['lampiran' => [buktiIku()]]))
        ->assertSessionHas('success');

    expect($data->fresh()->lampiran_link)->toBe(['lama', 'baru']);
});

// Poin 6
test('daftar tahun mengikuti tahun berjalan', function () {
    $this->travelTo('2027-01-05');

    expect(get_tahun_akademik_list())->toBe(['2027', '2026', '2025', '2024', '2023']);
});

// Poin 7
test('validasi saat mengubah sama dengan saat menambah', function (string $iku, string $model, array $salah, string $kolom) {
    $user = akunIku();
    $data = $model::create(dataIku($iku) + ['fakultas' => 'feb']);

    $this->actingAs($user)->post(route("user.{$iku}.store"), dataIku($iku, 2, $salah + ['lampiran' => [buktiIku()]]))->assertSessionHasErrors($kolom);
    $this->actingAs($user)->put(route("user.{$iku}.update", $data), dataIku($iku, 1, $salah))->assertSessionHasErrors($kolom);

    foreach ($salah as $k => $nilai) {
        expect($data->fresh()->{$k})->not->toEqual($nilai);
    }
})->with([
    'IKU 1' => ['iku1', Iku1Aee::class, ['jumlah_lulus_tepat_waktu' => 50], 'jumlah_lulus_tepat_waktu'],
    'IKU 2' => ['iku2', Iku2LulusanBekerja::class, ['bekerja_bobot_1_0' => 6], 'total_responden'],
    'IKU 3' => ['iku3', Iku3KegiatanMahasiswa::class, ['magang_kurang_5' => 500], 'total_mahasiswa'],
    'IKU 4' => ['iku4', Iku4RekognisiDosen::class, ['total_dosen_rekognisi' => 11], 'total_dosen_rekognisi'],
    'IKU 6' => ['iku6', Iku6Publikasi::class, ['publikasi_q1' => 11], 'total_publikasi'],
    'IKU 7' => ['iku7', Iku7Sdgs::class, ['sdg_4' => 11], 'total_program'],
    'IKU 8' => ['iku8', Iku8SdmKebijakan::class, ['tim_penyusun' => 30], 'total_sdm'],
]);

test('data fakultas lain tidak bisa diubah', function (string $iku, string $model, string $role, ?string $fakultas) {
    $data = $model::create(dataIku($iku) + ['fakultas' => 'fh']);

    $this->actingAs(akunIku($role, $fakultas))->put(route("user.{$iku}.update", $data), dataIku($iku))->assertForbidden();
})->with('semua iku');

// Poin 8
test('data tidak bisa dipindah ke triwulan yang sudah terisi', function (string $iku, string $model, string $role, ?string $fakultas) {
    $pemilik = ['fakultas' => $fakultas ?? 'universitas'];
    $tw1 = $model::create(dataIku($iku, 1) + $pemilik);
    $model::create(dataIku($iku, 2) + $pemilik);
    $user = akunIku($role, $fakultas);

    $this->actingAs($user)->put(route("user.{$iku}.update", $tw1), dataIku($iku, 2))->assertSessionHasErrors('triwulan');
    expect((int) $tw1->fresh()->triwulan)->toBe(1);

    // Menyimpan ulang di triwulan sendiri tetap boleh
    $this->actingAs($user)->put(route("user.{$iku}.update", $tw1), dataIku($iku, 1))->assertSessionHas('success');
})->with('semua iku');

test('database menolak data ganda', function (string $iku, string $model, string $role, ?string $fakultas) {
    $data = dataIku($iku) + ['fakultas' => $fakultas ?? 'universitas'];
    $model::create($data);

    expect(fn () => $model::create($data))->toThrow(UniqueConstraintViolationException::class);
})->with('semua iku');

test('prodi berbeda di triwulan yang sama bukan data ganda', function () {
    foreach (['akuntansi', 'manajemen'] as $prodi) {
        Iku1Aee::create(dataIku('iku1', 1, ['program_studi' => $prodi]) + ['fakultas' => 'feb']);
    }

    expect(Iku1Aee::count())->toBe(2);
});

test('migration index berhenti tanpa mengubah apa pun bila ada data ganda', function () {
    $migration = require database_path('migrations/2026_12_23_000002_add_unique_index_to_iku_tables.php');
    $migration->down();
    $data = dataIku('iku8') + ['fakultas' => 'feb'];
    Iku8SdmKebijakan::create($data);
    Iku8SdmKebijakan::create($data);

    expect(fn () => $migration->up())->toThrow(RuntimeException::class, 'iku8_sdm_kebijakan')
        ->and(Iku8SdmKebijakan::count())->toBe(2)
        ->and(Schema::hasIndex('iku1_aees', 'iku1_aees_periode_unique'))->toBeFalse();

    $this->artisan('iku:cek-data')->expectsOutputToContain('Data ganda: 1')->assertSuccessful();

    Iku8SdmKebijakan::latest('id')->first()->delete();
    $migration->up();
    expect(Schema::hasIndex('iku8_sdm_kebijakan', 'iku8_sdm_kebijakan_periode_unique'))->toBeTrue();
});

test('data tim tanpa fakultas menjadi milik universitas dan tetap terlihat', function () {
    DB::table('iku9_pendapatan')->insert(dataIku('iku9') + ['fakultas' => null]);
    (require database_path('migrations/2026_12_23_000001_isi_fakultas_kosong_dengan_universitas.php'))->up();
    $user = akunIku('TimKeuangan', null);

    $this->actingAs($user)->get(route('user.iku9.edit', Iku9Pendapatan::first()))->assertOk();
    expect($this->actingAs($user)->get(route('user.iku.index', ['tahun' => '2026']))->assertOk()->viewData('ikuStats')['IKU 9'])->not->toBeNull();
});

test('perintah cek data menampilkan data tanpa lampiran', function () {
    Iku4RekognisiDosen::create(dataIku('iku4', 1) + ['fakultas' => 'feb', 'lampiran_link' => []]);
    Iku4RekognisiDosen::create(dataIku('iku4', 2) + ['fakultas' => 'feb', 'lampiran_link' => ['ada']]);

    $this->artisan('iku:cek-data')
        ->expectsOutputToContain('Data ganda: 0')
        ->expectsOutputToContain('Data tanpa lampiran: 1')
        ->assertSuccessful();
});

// Poin 9
test('jenjang profesi masuk rekap universitas', function () {
    Iku1Aee::create(['tahun_akademik' => '2026', 'triwulan' => 1, 'fakultas' => 'fkip', 'jenjang' => 'Profesi', 'program_studi' => 'ppg', 'total_mahasiswa_aktif' => 50, 'jumlah_lulus_tepat_waktu' => 40]);

    $halaman = $this->actingAs(akunIku('admin', null))->get(route('admin.rekap-universitas', ['tahun' => '2026']));

    $halaman->assertOk()->assertSee('Jenjang Profesi');
    expect($halaman->viewData('iku1Rekap')['Profesi']['total'])->toEqual(50);
});

// Poin 11
test('judul dan isi kolom export excel sesuai', function (string $iku, string $model, string $role, ?string $fakultas) {
    $model::create(dataIku($iku, 2) + ['fakultas' => $fakultas ?? 'universitas']);
    $kelas = 'Iku' . str_replace(['iku', '_sub'], ['', 'Sub'], $iku) . 'Sheet';
    $sheet = collect((new RekapIkuExport(null, '2026', null, 'Semua'))->sheets())->first(fn ($s) => class_basename($s) === $kelas);
    $baris = array_combine($sheet->headings(), $sheet->collection()->first());

    expect($baris['Triwulan'])->toBe('TW 2');
    foreach (match ($iku) {
        'iku1_sub1' => ['Total Mahasiswa Aktif' => 10, 'Mahasiswa S2' => 1, 'Mahasiswa S3' => 1, '% S2' => '10.00', '% S2 & S3' => '20.00', '% Internasional' => '0.00'],
        'iku3' => ['Total Mahasiswa' => 100, 'Magang' => 5, 'Riset' => 0, 'KKN' => 4, 'Lomba' => 1, 'Total Berkegiatan' => 10],
        'iku6' => ['Top Tier' => 7, 'Q1' => 0],
        'iku8' => ['Total SDM' => 10, 'Tim Penyusun' => 3, 'Total Terlibat' => 5, 'Capaian (%)' => '50.00'],
        'iku10' => ['Nama Unit' => 'Lab Terpadu'],
        default => [],
    } as $kolom => $nilai) {
        expect($baris[$kolom])->toEqual($nilai);
    }
})->with('semua iku');

test('file excel yang diunduh memuat sheet IKU 1.1 sesuai filter', function () {
    foreach ([['feb', 1], ['feb', 2], ['fh', 1]] as [$fakultas, $tw]) {
        Iku1Sub1::create(dataIku('iku1_sub1', $tw) + ['fakultas' => $fakultas]);
    }
    $admin = akunIku('admin', null);
    $barisSheet = function (array $filter) use ($admin) {
        $file = $this->actingAs($admin)->get(route('admin.export', ['tahun' => '2026'] + $filter))->assertOk()->baseResponse->getFile();
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getPathname())->getSheetByName('IKU 1.1 - Mahasiswa S2 S3 Asing');

        unlink($file->getPathname());

        return $sheet->getHighestRow() - 1; // tanpa baris judul
    };

    expect($barisSheet([]))->toBe(3)
        ->and($barisSheet(['fakultas' => 'feb']))->toBe(2)
        ->and($barisSheet(['fakultas' => 'feb', 'triwulan' => 2]))->toBe(1);
});

// Poin 12
test('halaman berisi angka contoh disembunyikan dan diberi peringatan', function () {
    $admin = akunIku('admin', null);

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertDontSee(route('admin.dashboard-eksekutif'))
        ->assertDontSee(route('admin.verifikasi'))
        ->assertDontSee('Menunggu TTE')
        ->assertDontSee('4 perlu tindak lanjut')
        ->assertDontSee('masih berisi angka contoh');

    foreach (['dashboard-eksekutif', 'manajemen-target', 'capaian-kinerja', 'kelola-capaian', 'verifikasi', 'arsip-laporan'] as $halaman) {
        $this->actingAs($admin)->get(route("admin.{$halaman}"))->assertOk()->assertSee('masih berisi angka contoh');
    }

    config(['iku.tampilkan_halaman_contoh' => true]);
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee(route('admin.dashboard-eksekutif'));
});

// Poin 13
test('SAKIP tanpa data tidak diberi predikat', function () {
    $admin = akunIku('admin', null);
    $rekap = fn () => $this->actingAs($admin)->get(route('admin.rekap-universitas', ['tahun' => '2026']))->assertOk()->viewData('iku11Rekap');

    expect($rekap()['predikat_sakip'])->toBe('Belum ada data');

    $data = Iku11TataKelola::create(dataIku('iku11') + ['fakultas' => 'universitas']);
    expect($rekap()['predikat_sakip'])->toBe(Iku11TataKelola::PREDIKAT_SAKIP['a']['label'])
        ->and($data->fresh()->predikat_sakip)->toBe('a');

    $data->update(['nilai_sakip' => null]);
    expect($data->fresh()->predikat_sakip)->toBeNull();
});

test('predikat SAKIP tidak punya celah di antara batas nilai', function (mixed $nilai, ?string $predikat) {
    expect(Iku11TataKelola::predikatUntuk($nilai))->toBe($predikat);
})->with([[null, null], [0, 'd'], [59.995, 'cc'], [89.995, 'a'], [90, 'aa'], [100, 'aa'], ['85.00', 'a']]);

// Poin 14
test('IKU 12 menampilkan status tingkat universitas', function () {
    $admin = akunIku('admin', null);
    $status = fn (string $tw = 'Semua') => $this->actingAs($admin)
        ->get(route('admin.rekap-universitas', ['tahun' => '2026', 'triwulan' => $tw]))->assertOk()->viewData('iku12Rekap')['status'];

    expect($status())->toBe('Belum ada data');

    $lengkap = array_fill_keys(['ada_dokumen_perencanaan', 'memuat_kesejahteraan_finansial', 'memuat_kesejahteraan_non_finansial', 'memenuhi_standar_penghasilan', 'ada_indikator_kinerja', 'ditetapkan_pimpinan', 'terintegrasi_renstra'], 1) + ['lampiran_link' => ['bukti']];
    Iku12KesejahteraanDosen::create(dataIku('iku12', 1) + ['fakultas' => 'universitas']);
    Iku12KesejahteraanDosen::create(dataIku('iku12', 2, $lengkap) + ['fakultas' => 'universitas']);

    expect($status())->toBe('Terpenuhi')
        ->and($status('1'))->toBe('Belum Terpenuhi');
});

// Poin 15
test('judul IKU sama di semua halaman', function () {
    $user = akunIku();

    foreach (config('iku.daftar') as $kode => $info) {
        $this->actingAs($user)->get(route('user.iku.filter', ['iku' => $kode]))->assertOk()->assertSee($info['title']);
    }
    $this->actingAs($user)->get(route('user.iku.filter', ['iku' => 'IKU 1']))->assertDontSee('Lulusan Mendapat Pekerjaan Layak');
});

// Poin 16
test('seeder tidak memakai password bawaan dan tidak mereset akun lama', function () {
    $this->seed([UserSeeder::class, FakultasUserSeeder::class]);

    foreach (User::all() as $user) {
        foreach (['admin123', 'user123', 'password123'] as $lemah) {
            expect(Hash::check($lemah, $user->password))->toBeFalse();
        }
    }

    $sebelum = User::pluck('password', 'email')->all();
    $this->seed([UserSeeder::class, FakultasUserSeeder::class]);
    expect(User::pluck('password', 'email')->all())->toBe($sebelum);
});

test('password seeder bisa ditentukan dari env', function () {
    config(['iku.password_seeder' => 'Rahasia-Sementara-1']);
    $this->seed(UserSeeder::class);

    expect(Hash::check('Rahasia-Sementara-1', User::where('email', 'admin@unsam.ac.id')->value('password')))->toBeTrue()
        ->and(User::where('email', 'admin@unsam.ac.id')->value('role'))->toBe('admin');
});

// Poin 17
test('tambah, ubah, dan hapus data IKU tercatat sekali di log', function (string $iku, string $model, string $role, ?string $fakultas) {
    $user = akunIku($role, $fakultas);
    $this->actingAs($user)->post(route("user.{$iku}.store"), dataIku($iku, 1, ['lampiran' => [buktiIku()]]))->assertSessionHas('success');
    $data = $model::first();
    $this->actingAs($user)->put(route("user.{$iku}.update", $data), dataIku($iku, 1, ['keterangan' => 'catatan baru']))->assertSessionHas('success');
    $this->actingAs($user)->delete(route("user.{$iku}.destroy", $data))->assertSessionHasNoErrors();

    $log = ActivityLog::where('model', class_basename($model))->orderBy('id')->get();
    $label = 'IKU ' . str_replace(['iku', '_sub'], ['', '.'], $iku);

    expect($log->pluck('action')->all())->toBe(['create', 'update', 'delete'])
        ->and($log->pluck('user_id')->unique()->all())->toBe([$user->id])
        ->and($log[0]->description)->toContain("{$label} TW 1 tahun 2026")
        ->and($log[1]->description)->toContain('keterangan')->toContain('catatan baru');
})->with('semua iku');
