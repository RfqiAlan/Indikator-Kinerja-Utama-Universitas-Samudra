<?php

use App\Models\User;
use App\Models\GoogleDriveToken;
use App\Models\Iku1Sub1;
use App\Models\Iku3KegiatanMahasiswa;
use App\Models\Iku4RekognisiDosen;
use App\Models\Iku6Publikasi;
use App\Models\Iku7Sdgs;
use App\Models\Iku8SdmKebijakan;
use App\Models\Iku10ZonaIntegritas;
use App\Models\Iku12KesejahteraanDosen;
use App\Models\Iku13KinerjaAnggaran;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->user = User::factory()->create([
        'role' => 'user',
        'fakultas' => 'teknik',
    ]);

    GoogleDriveToken::create([
        'user_id' => $this->user->id,
        'access_token' => 'mock_token',
        'refresh_token' => 'mock_refresh',
        'token_type' => 'Bearer',
        'expires_at' => now()->addHour(),
    ]);

    $this->perencanaanUser = User::factory()->create([
        'role' => 'TimPerencanaan',
        'fakultas' => 'perencanaan',
    ]);

    GoogleDriveToken::create([
        'user_id' => $this->perencanaanUser->id,
        'access_token' => 'mock_token_perencanaan',
        'refresh_token' => 'mock_refresh',
        'token_type' => 'Bearer',
        'expires_at' => now()->addHour(),
    ]);
});

test('IKU 1.1: user can view, store, update and delete master/doctoral student metrics', function () {
    $file = UploadedFile::fake()->create('dokumen_s2_s3.pdf', 300);

    // 1. Create page
    $this->actingAs($this->user)->get(route('user.iku1_sub1.create'))->assertStatus(200);

    // 2. Store
    $response = $this->actingAs($this->user)->post(route('user.iku1_sub1.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'total_mahasiswa_aktif' => 200,
        'mahasiswa_aktif_s2' => 20,
        'mahasiswa_aktif_s3' => 5,
        'mahasiswa_internasional' => 2,
        'lampiran' => [$file],
    ]);
    $response->assertRedirect();
    $this->assertDatabaseHas('iku1_sub1s', [
        'fakultas' => 'teknik',
        'total_mahasiswa_aktif' => 200,
    ]);

    $record = Iku1Sub1::where('fakultas', 'teknik')->first();

    // 3. Edit & Update
    $this->actingAs($this->user)->get(route('user.iku1_sub1.edit', $record))->assertStatus(200);
    $this->actingAs($this->user)->put(route('user.iku1_sub1.update', $record), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'total_mahasiswa_aktif' => 250,
        'mahasiswa_aktif_s2' => 25,
        'mahasiswa_aktif_s3' => 5,
        'mahasiswa_internasional' => 3,
    ])->assertRedirect();
    $this->assertDatabaseHas('iku1_sub1s', ['id' => $record->id, 'total_mahasiswa_aktif' => 250]);

    // 4. Delete
    $this->actingAs($this->user)->delete(route('user.iku1_sub1.destroy', $record))->assertRedirect();
    $this->assertDatabaseMissing('iku1_sub1s', ['id' => $record->id]);
});

test('IKU 3: user can view, store, and delete off-campus student activities (MBKM)', function () {
    $file = UploadedFile::fake()->create('sertifikat_mbkm.pdf', 200);

    $response = $this->actingAs($this->user)->post(route('user.iku3.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'program_studi' => 'informatika',
        'total_mahasiswa' => 500,
        'magang_lebih_10' => 30,
        'riset_6_10' => 10,
        'pertukaran_kurang_5' => 5,
        'kkn_lebih_10' => 20,
        'lomba_int_juara1' => 2,
        'lomba_nas_juara1' => 3,
        'lampiran' => [$file],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('iku3_kegiatan_mahasiswa', [
        'fakultas' => 'teknik',
        'total_mahasiswa' => 500,
    ]);

    $record = Iku3KegiatanMahasiswa::where('fakultas', 'teknik')->first();
    $this->actingAs($this->user)->delete(route('user.iku3.destroy', $record))->assertRedirect();
    $this->assertDatabaseMissing('iku3_kegiatan_mahasiswa', ['id' => $record->id]);
});

test('IKU 4: user can store and validate international lecturer recognition', function () {
    $file = UploadedFile::fake()->create('sk_dosen.pdf', 200);

    // Validation check: dosen rekognisi cannot exceed total dosen pt
    $invalid = $this->actingAs($this->user)->post(route('user.iku4.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'total_dosen_pt' => 50,
        'total_dosen_rekognisi' => 60, // Exceeds 50
        'karya_tulis_ilmiah' => 10,
        'karya_terapan' => 0,
        'karya_seni' => 0,
        'total_dosen_tetap_pt' => 40,
        'total_dosen_s3' => 15,
        'lampiran' => [$file],
    ]);
    $invalid->assertSessionHasErrors(['total_dosen_rekognisi']);

    // Valid store
    $response = $this->actingAs($this->user)->post(route('user.iku4.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'total_dosen_pt' => 50,
        'total_dosen_rekognisi' => 20,
        'karya_tulis_ilmiah' => 10,
        'karya_terapan' => 5,
        'karya_seni' => 5,
        'total_dosen_tetap_pt' => 40,
        'total_dosen_s3' => 15,
        'lampiran' => [$file],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('iku4_rekognisi_dosen', [
        'fakultas' => 'teknik',
        'total_dosen_rekognisi' => 20,
    ]);
});

test('IKU 6: user can store and validate scientific publication data', function () {
    $file = UploadedFile::fake()->create('bukti_scopus.pdf', 300);

    // Quartile sum validation
    $invalid = $this->actingAs($this->user)->post(route('user.iku6.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'total_publikasi' => 5,
        'publikasi_top_tier' => 2,
        'publikasi_q1' => 3,
        'publikasi_q2' => 2, // Total 7 > 5
        'publikasi_q3' => 0,
        'publikasi_q4' => 0,
        'prosiding_internasional' => 0,
        'publikasi_kolaborasi' => 0,
        'lampiran' => [$file],
    ]);
    $invalid->assertSessionHasErrors(['total_publikasi']);

    // Valid store
    $response = $this->actingAs($this->user)->post(route('user.iku6.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'total_publikasi' => 10,
        'publikasi_top_tier' => 2,
        'publikasi_q1' => 3,
        'publikasi_q2' => 2,
        'publikasi_q3' => 1,
        'publikasi_q4' => 1,
        'prosiding_internasional' => 1,
        'publikasi_kolaborasi' => 2,
        'lampiran' => [$file],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('iku6_publikasi', [
        'fakultas' => 'teknik',
        'total_publikasi' => 10,
    ]);
});

test('IKU 7: user can store and validate SDGs engagement program', function () {
    $file = UploadedFile::fake()->create('laporan_sdgs.pdf', 300);

    $response = $this->actingAs($this->user)->post(route('user.iku7.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'total_program' => 20,
        'sdg_1' => 3,
        'sdg_4' => 5,
        'sdg_5' => 2,
        'sdg_13' => 2,
        'sdg_17' => 3,
        'pendidikan' => 5,
        'penelitian' => 5,
        'pkm' => 3,
        'kerjasama' => 1,
        'kebijakan' => 1,
        'lampiran' => [$file],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('iku7_sdgs', [
        'fakultas' => 'teknik',
        'total_program' => 20,
    ]);
});

test('IKU 8: user can store and validate policy makers and regulators', function () {
    $file = UploadedFile::fake()->create('sk_regulator.pdf', 200);

    $response = $this->actingAs($this->user)->post(route('user.iku8.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'total_sdm' => 50,
        'tim_penyusun' => 10,
        'narasumber' => 15,
        'kontributor_regulasi' => 5,
        'lampiran' => [$file],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('iku8_sdm_kebijakan', [
        'fakultas' => 'teknik',
        'total_sdm' => 50,
        'total_terlibat' => 30,
    ]);
});

test('IKU 10: restricted to fp and feb faculties, user can store and manage unit', function () {
    $file = UploadedFile::fake()->create('sk_zi.pdf', 200);

    // 1. User from unauthorized faculty (teknik) is redirected with error
    $unauthResponse = $this->actingAs($this->user)->get(route('user.iku10.index'));
    $unauthResponse->assertRedirect(route('dashboard'));
    $unauthResponse->assertSessionHas('error');

    // 2. User from authorized faculty (fp) can access and store
    $fpUser = User::factory()->create([
        'role' => 'user',
        'fakultas' => 'fp',
    ]);
    GoogleDriveToken::create([
        'user_id' => $fpUser->id,
        'access_token' => 'mock_token_fp',
        'refresh_token' => 'mock_refresh',
        'token_type' => 'Bearer',
        'expires_at' => now()->addHour(),
    ]);

    $response = $this->actingAs($fpUser)->post(route('user.iku10.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'nama_unit' => 'Laboratorium Agroteknologi FP',
        'status' => 'wbk',
        'dokumen_lengkap' => 1,
        'terdaftar_kemenpan' => 1,
        'lampiran' => [$file],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('iku10_zona_integritas', [
        'fakultas' => 'fp',
        'nama_unit' => 'Laboratorium Agroteknologi FP',
        'status' => 'wbk',
    ]);
});

test('IKU 12: TimPerencanaan can store and manage lecturer welfare indicators', function () {
    $file = UploadedFile::fake()->create('renstra_kesejahteraan.pdf', 300);

    $response = $this->actingAs($this->perencanaanUser)->post(route('user.iku12.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'ada_dokumen_perencanaan' => 1,
        'memuat_kesejahteraan_finansial' => 1,
        'memuat_kesejahteraan_non_finansial' => 1,
        'memenuhi_standar_penghasilan' => 1,
        'ada_indikator_kinerja' => 1,
        'ditetapkan_pimpinan' => 1,
        'terintegrasi_renstra' => 1,
        'lampiran' => [$file],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('iku12_kesejahteraan_dosen', [
        'tahun_akademik' => '2026/2027',
        'ditetapkan_pimpinan' => 1,
    ]);
});

test('IKU 13: TimPerencanaan can store financial performance metrics', function () {
    $file = UploadedFile::fake()->create('laporan_anggaran.xlsx', 300);

    $response = $this->actingAs($this->perencanaanUser)->post(route('user.iku13.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'keterangan' => 'Realisasi anggaran triwulan 1',
        'lampiran' => [$file],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('iku13_kinerja_anggaran', [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
    ]);
});
