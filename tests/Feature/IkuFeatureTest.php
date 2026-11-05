<?php

use App\Models\User;
use App\Models\Iku1Aee;
use App\Models\Iku2LulusanBekerja;
use App\Models\Iku5LuaranKerjasama;
use App\Models\Iku9Pendapatan;
use App\Models\Iku11TataKelola;
use App\Models\PeriodeTriwulan;
use App\Models\GoogleDriveToken;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->user = User::factory()->create([
        'role' => 'user',
        'fakultas' => 'teknik',
    ]);

    // Give user connected google drive token by default
    $this->token = GoogleDriveToken::create([
        'user_id' => $this->user->id,
        'access_token' => 'mock_access_token',
        'refresh_token' => 'mock_refresh_token',
        'token_type' => 'Bearer',
        'expires_at' => now()->addHour(),
    ]);
});

test('user can view IKU 1 index page with action buttons', function () {
    $response = $this->actingAs($this->user)->get(route('user.iku1.index'));

    $response->assertStatus(200);
    $response->assertSee('Tambah Data');
});

test('user can view IKU 1 create page with form and submit button', function () {
    $response = $this->actingAs($this->user)->get(route('user.iku1.create'));

    $response->assertStatus(200);
    $response->assertSee('Simpan');
    $response->assertSee('Batal');
});

test('IKU 1 form validation fails when required inputs are missing', function () {
    $response = $this->actingAs($this->user)->post(route('user.iku1.store'), []);

    $response->assertSessionHasErrors([
        'tahun_akademik',
        'triwulan',
        'program_studi',
        'total_mahasiswa_aktif',
        'jumlah_lulus_tepat_waktu',
        'lampiran',
    ]);
});

test('user without google drive token is blocked from uploading files', function () {
    $userWithoutDrive = User::factory()->create([
        'role' => 'user',
        'fakultas' => 'teknik',
    ]);

    $file = UploadedFile::fake()->create('sk_lulusan.pdf', 500);

    $response = $this->actingAs($userWithoutDrive)->post(route('user.iku1.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'program_studi' => 'informatika',
        'total_mahasiswa_aktif' => 100,
        'jumlah_lulus_tepat_waktu' => 80,
        'lampiran' => [$file],
    ]);

    $response->assertSessionHas('error');
    $this->assertDatabaseMissing('iku1_aees', [
        'program_studi' => 'informatika',
    ]);
});

test('user can store IKU 1 record and system auto-calculates AEE metrics', function () {
    $file = UploadedFile::fake()->create('sk_lulusan.pdf', 500);

    $response = $this->actingAs($this->user)->post(route('user.iku1.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'program_studi' => 'informatika',
        'total_mahasiswa_aktif' => 100,
        'jumlah_lulus_tepat_waktu' => 80,
        'lampiran' => [$file],
    ]);

    $response->assertRedirect(route('user.iku1.index', ['tahun' => '2026/2027']));
    $response->assertSessionHas('success', 'Data IKU 1 berhasil ditambahkan!');

    $this->assertDatabaseHas('iku1_aees', [
        'fakultas' => 'teknik',
        'program_studi' => 'informatika',
        'total_mahasiswa_aktif' => 100,
        'jumlah_lulus_tepat_waktu' => 80,
        'aee_realisasi' => 80.0,
    ]);
});

test('user can update existing IKU 1 record', function () {
    $iku1 = Iku1Aee::create([
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'fakultas' => 'teknik',
        'jenjang' => 'S1',
        'program_studi' => 'informatika',
        'total_mahasiswa_aktif' => 100,
        'jumlah_lulus_tepat_waktu' => 80,
    ]);

    $response = $this->actingAs($this->user)->put(route('user.iku1.update', $iku1), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'program_studi' => 'informatika',
        'total_mahasiswa_aktif' => 120,
        'jumlah_lulus_tepat_waktu' => 90,
    ]);

    $response->assertRedirect(route('user.iku1.index', ['tahun' => '2026/2027']));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('iku1_aees', [
        'id' => $iku1->id,
        'total_mahasiswa_aktif' => 120,
        'jumlah_lulus_tepat_waktu' => 90,
    ]);
});

test('user from different faculty cannot edit or view other faculty record', function () {
    $otherFacultyRecord = Iku1Aee::create([
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'fakultas' => 'hukum',
        'jenjang' => 'S1',
        'program_studi' => 'ilmu_hukum',
        'total_mahasiswa_aktif' => 100,
        'jumlah_lulus_tepat_waktu' => 70,
    ]);

    $response = $this->actingAs($this->user)->get(route('user.iku1.edit', $otherFacultyRecord));
    $response->assertStatus(403);
});

test('user can delete their own IKU 1 record', function () {
    $iku1 = Iku1Aee::create([
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'fakultas' => 'teknik',
        'jenjang' => 'S1',
        'program_studi' => 'sipil',
        'total_mahasiswa_aktif' => 50,
        'jumlah_lulus_tepat_waktu' => 40,
    ]);

    $response = $this->actingAs($this->user)->delete(route('user.iku1.destroy', $iku1));

    $response->assertRedirect(route('user.iku1.index', ['tahun' => '2026/2027']));
    $response->assertSessionHas('success');

    $this->assertDatabaseMissing('iku1_aees', ['id' => $iku1->id]);
});

test('user cannot create or modify IKU 1 data when triwulan is locked', function () {
    PeriodeTriwulan::create([
        'tahun_akademik' => '2026/2027',
        'tw' => 1,
        'is_locked' => true,
    ]);

    $file = UploadedFile::fake()->create('sk.pdf', 100);

    $response = $this->actingAs($this->user)->post(route('user.iku1.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'program_studi' => 'mesin',
        'total_mahasiswa_aktif' => 60,
        'jumlah_lulus_tepat_waktu' => 40,
        'lampiran' => [$file],
    ]);

    $response->assertSessionHasErrors(['triwulan']);
    $this->assertDatabaseMissing('iku1_aees', ['program_studi' => 'mesin']);
});

test('IKU 2: user can store and validate graduate employment data', function () {
    $file = UploadedFile::fake()->create('tracer_study.pdf', 300);

    // Logical validation test: total responden > total lulusan should fail
    $invalidResponse = $this->actingAs($this->user)->post(route('user.iku2.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 2,
        'program_studi' => 'informatika',
        'total_lulusan' => 50,
        'total_responden' => 60, // Invalid: exceeds 50
        'bekerja_bobot_1_0' => 0,
        'bekerja_bobot_0_8' => 0,
        'bekerja_bobot_0_6' => 0,
        'studi_lanjut' => 0,
        'wirausaha_founder_1_2' => 0,
        'wirausaha_founder_1_0' => 0,
        'wirausaha_founder_0_8' => 0,
        'wirausaha_founder_0_6' => 0,
        'wirausaha_freelancer_0_5' => 0,
        'wirausaha_freelancer_0_4' => 0,
        'wirausaha_freelancer_0_3' => 0,
        'wirausaha_freelancer_0_2' => 0,
        'lampiran' => [$file],
    ]);
    $invalidResponse->assertSessionHasErrors(['total_responden']);

    // Valid store
    $validResponse = $this->actingAs($this->user)->post(route('user.iku2.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 2,
        'program_studi' => 'informatika',
        'total_lulusan' => 100,
        'total_responden' => 80,
        'bekerja_bobot_1_0' => 50,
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
        'lampiran' => [$file],
    ]);

    $validResponse->assertRedirect();
    $this->assertDatabaseHas('iku2_lulusan_bekerja', [
        'fakultas' => 'teknik',
        'total_lulusan' => 100,
        'total_responden' => 80,
    ]);
});

test('IKU 5: user with TimKerjaSama can store collaboration data', function () {
    $kerjasamaUser = User::factory()->create(['role' => 'TimKerjaSama', 'fakultas' => 'kerjasama']);
    GoogleDriveToken::create([
        'user_id' => $kerjasamaUser->id,
        'access_token' => 'mock_token',
        'refresh_token' => 'mock_refresh',
        'token_type' => 'Bearer',
        'expires_at' => now()->addHour(),
    ]);

    $file = UploadedFile::fake()->create('mou.pdf', 200);

    $response = $this->actingAs($kerjasamaUser)->post(route('user.iku5.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'total_kerjasama_pt' => 10,
        'karya_tulis_ilmiah' => 4,
        'karya_terapan' => 3,
        'karya_seni' => 1,
        'lampiran' => [$file],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('iku5_luaran_kerjasama', [
        'tahun_akademik' => '2026/2027',
        'total_kerjasama_pt' => 10,
    ]);
});

test('IKU 9: user with TimKeuangan can store non-ukt revenue data', function () {
    $keuanganUser = User::factory()->create(['role' => 'TimKeuangan', 'fakultas' => 'keuangan']);
    GoogleDriveToken::create([
        'user_id' => $keuanganUser->id,
        'access_token' => 'mock_token',
        'refresh_token' => 'mock_refresh',
        'token_type' => 'Bearer',
        'expires_at' => now()->addHour(),
    ]);

    $file = UploadedFile::fake()->create('laporan_keuangan.pdf', 200);

    $response = $this->actingAs($keuanganUser)->post(route('user.iku9.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'total_pendapatan' => 1000000000,
        'pendapatan_riset_inovasi' => 200000000,
        'pendapatan_kerjasama_layanan' => 300000000,
        'pendapatan_usaha_bisnis' => 500000000,
        'total_aset' => 5000000000,
        'pendapatan_dipa_apbn' => 2000000000,
        'pendapatan_industri' => 100000000,
        'dana_abadi' => 50000000,
        'dana_masyarakat' => 50000000,
        'alokasi_riset' => 50000000,
        'alokasi_kompetensi_dosen' => 20000000,
        'alokasi_laboratorium' => 30000000,
        'lampiran' => [$file],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('iku9_pendapatan', [
        'tahun_akademik' => '2026/2027',
        'total_pendapatan' => 1000000000,
    ]);
});

test('IKU 11: user with TimPerencanaan can store governance metrics', function () {
    $perencanaanUser = User::factory()->create(['role' => 'TimPerencanaan', 'fakultas' => 'perencanaan']);
    GoogleDriveToken::create([
        'user_id' => $perencanaanUser->id,
        'access_token' => 'mock_token',
        'refresh_token' => 'mock_refresh',
        'token_type' => 'Bearer',
        'expires_at' => now()->addHour(),
    ]);

    $file = UploadedFile::fake()->create('laporan_sakip.pdf', 200);

    $response = $this->actingAs($perencanaanUser)->post(route('user.iku11.store'), [
        'tahun_akademik' => '2026/2027',
        'triwulan' => 1,
        'opini_audit' => 'wtp',
        'nilai_sakip' => 88.5,
        'pelanggaran_plagiarisme' => 0,
        'pelanggaran_fabrikasi' => 0,
        'pelanggaran_falsifikasi' => 0,
        'pelanggaran_penyalahgunaan' => 0,
        'pelanggaran_etika_publikasi' => 0,
        'kegiatan_direncanakan' => 10,
        'kegiatan_terlaksana' => 9,
        'lampiran' => [$file],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('iku11_tata_kelola', [
        'tahun_akademik' => '2026/2027',
        'opini_audit' => 'wtp',
        'nilai_sakip' => 88.5,
    ]);
});
