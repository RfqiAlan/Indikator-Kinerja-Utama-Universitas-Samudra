<?php

use App\Models\User;
use App\Models\Iku1Aee;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\RekapIkuExport;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->user = User::factory()->create(['role' => 'user', 'fakultas' => 'teknik']);
});

test('user dashboard renders successfully with greeting and navigation', function () {
    $response = $this->actingAs($this->user)->get(route('user.dashboard'));

    $response->assertStatus(200);
});

test('user can view general rekap IKU table and filter data', function () {
    // Seed sample IKU 1 data
    Iku1Aee::create([
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'fakultas' => 'teknik',
        'jenjang' => 'S1',
        'program_studi' => 'informatika',
        'total_mahasiswa_aktif' => 100,
        'jumlah_lulus_tepat_waktu' => 80,
    ]);

    $response = $this->actingAs($this->user)->get(route('user.iku.index', [
        'tahun' => '2026/2027',
        'triwulan' => 1,
    ]));

    $response->assertStatus(200);
});

test('admin can view executive dashboard and rekap universitas', function () {
    $this->actingAs($this->admin)->get(route('admin.dashboard-eksekutif'))->assertStatus(200);
    $this->actingAs($this->admin)->get(route('admin.rekap-universitas'))->assertStatus(200);
    $this->actingAs($this->admin)->get(route('admin.capaian-kinerja'))->assertStatus(200);
    $this->actingAs($this->admin)->get(route('admin.kelola-capaian'))->assertStatus(200);
    $this->actingAs($this->admin)->get(route('admin.verifikasi'))->assertStatus(200);
    $this->actingAs($this->admin)->get(route('admin.iku-academy'))->assertStatus(200);
    $this->actingAs($this->admin)->get(route('admin.arsip-laporan'))->assertStatus(200);
});

test('admin can export rekap data to excel', function () {
    Excel::fake();

    $response = $this->actingAs($this->admin)->get(route('admin.export', [
        'tahun' => '2026/2027',
        'triwulan' => 'Semua',
    ]));

    $response->assertStatus(200);
    Excel::assertDownloaded('Rekap_IKU_Semua_Fakultas_Semua_IKU_2026_2027_Semua_TW.xlsx');
});
