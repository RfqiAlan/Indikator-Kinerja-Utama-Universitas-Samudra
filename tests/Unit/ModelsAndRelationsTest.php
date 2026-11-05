<?php

use App\Models\User;
use App\Models\Fakultas;
use App\Models\Prodi;
use App\Models\PeriodeTriwulan;
use App\Models\RekapIku;
use App\Models\GoogleDriveToken;
use App\Exports\SingleRekapIkuExport;
use App\Exports\RekapIkuExport;

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

test('user model role helper methods identify roles accurately', function () {
    $admin = new User(['role' => 'admin']);
    expect($admin->isAdmin())->toBeTrue();
    expect($admin->isUser())->toBeFalse();

    $user = new User(['role' => 'user']);
    expect($user->isUser())->toBeTrue();
    expect($user->isAdmin())->toBeFalse();

    $kerjasama = new User(['role' => 'TimKerjaSama']);
    expect($kerjasama->isTimKerjaSama())->toBeTrue();

    $keuangan = new User(['role' => 'TimKeuangan']);
    expect($keuangan->isTimKeuangan())->toBeTrue();

    $perencanaan = new User(['role' => 'TimPerencanaan']);
    expect($perencanaan->isTimPerencanaan())->toBeTrue();
});

test('user fakultas accessors return structured faculty and prodi details', function () {
    $fakultas = Fakultas::create([
        'kode' => 'ft',
        'nama' => 'Fakultas Teknik',
        'jenjang' => 'S1',
    ]);

    Prodi::create([
        'fakultas_id' => $fakultas->id,
        'kode' => 'ti',
        'nama' => 'Teknik Informatika',
        'jenjang' => 'S1',
    ]);

    $user = User::factory()->create([
        'fakultas' => 'ft',
    ]);

    expect($user->fakultas_nama)->toBe('Fakultas Teknik');
    expect($user->fakultas_data)->toBeArray();
    expect($user->prodi_list)->toHaveKey('ti');
    expect($user->prodi_list['ti']['nama'])->toBe('Teknik Informatika');
});

test('fakultas model getAllAsConfig formats database records to config structure', function () {
    $fakultas = Fakultas::create([
        'kode' => 'feb',
        'nama' => 'Fakultas Ekonomi dan Bisnis',
        'jenjang' => 'S1',
    ]);

    Prodi::create([
        'fakultas_id' => $fakultas->id,
        'kode' => 'akt',
        'nama' => 'Akuntansi',
        'jenjang' => 'S1',
    ]);

    $config = Fakultas::getAllAsConfig();
    expect($config)->toHaveKey('feb');
    expect($config['feb']['nama'])->toBe('Fakultas Ekonomi dan Bisnis');
    expect($config['feb']['prodi'])->toHaveKey('akt');

    $found = Fakultas::findByKode('feb');
    expect($found)->not->toBeNull();
    expect($found->kode)->toBe('feb');
});

test('periode triwulan isOpen method validates locking and deadline rules', function () {
    $tahun = '2026/2027';

    // 1. If not setup in database, it is open by default
    expect(PeriodeTriwulan::isOpen($tahun, 1))->toBeTrue();

    // 2. If locked, it is closed
    PeriodeTriwulan::create([
        'tahun_akademik' => $tahun,
        'tw' => 2,
        'is_locked' => true,
    ]);
    expect(PeriodeTriwulan::isOpen($tahun, 2))->toBeFalse();

    // 3. If deadline is in the past, it is closed
    PeriodeTriwulan::create([
        'tahun_akademik' => $tahun,
        'tw' => 3,
        'is_locked' => false,
        'lock_deadline' => now()->subDay(),
    ]);
    expect(PeriodeTriwulan::isOpen($tahun, 3))->toBeFalse();

    // 4. If deadline is in the future and not locked, it is open
    PeriodeTriwulan::create([
        'tahun_akademik' => $tahun,
        'tw' => 4,
        'is_locked' => false,
        'lock_deadline' => now()->addDays(5),
    ]);
    expect(PeriodeTriwulan::isOpen($tahun, 4))->toBeTrue();
});

test('single rekap iku export generates valid headings and row mapping', function () {
    RekapIku::create([
        'jenis_iku' => 'IKU 1',
        'kriteria' => 'Lulusan Bekerja Layak',
        'jumlah' => 150.0,
        'persentase_capaian' => 75.5,
        'target' => 80.0,
    ]);

    $export = new SingleRekapIkuExport('IKU 1');
    $headings = $export->headings();
    expect($headings)->toContain('Jenis IKU');
    expect($headings)->toContain('Persentase Capaian (%)');

    $collection = $export->collection();
    expect($collection->count())->toBe(1);

    $mapped = $export->map($collection->first());
    expect($mapped[1])->toBe('IKU 1');
    expect($mapped[2])->toBe('Lulusan Bekerja Layak');
    expect($mapped[3])->toBe('150.00');
    expect($mapped[4])->toBe('75.50%');
});

test('rekap iku export generates role-specific or multi-sheet workbook', function () {
    // Role TimKerjaSama returns Iku5Sheet
    $exportKerjasama = new RekapIkuExport('teknik', '2026/2027', 'TimKerjaSama', '1');
    $sheetsKerjasama = $exportKerjasama->sheets();
    expect($sheetsKerjasama)->toHaveCount(1);

    // General export returns multiple sheets for all IKUs
    $exportGeneral = new RekapIkuExport(null, '2026/2027', null, 'Semua');
    $sheetsGeneral = $exportGeneral->sheets();
    expect(count($sheetsGeneral))->toBeGreaterThan(5);
});
