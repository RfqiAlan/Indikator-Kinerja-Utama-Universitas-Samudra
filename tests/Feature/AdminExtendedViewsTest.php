<?php

use App\Models\User;
use App\Models\Fakultas;
use App\Models\Prodi;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
    ]);

    // Create sample faculty
    $this->fakultas = Fakultas::create([
        'kode' => 'ft',
        'nama' => 'Fakultas Teknik',
        'jenjang' => 'S1',
    ]);

    Prodi::create([
        'fakultas_id' => $this->fakultas->id,
        'kode' => 'ti',
        'nama' => 'Teknik Informatika',
        'jenjang' => 'S1',
    ]);
});

test('admin accessing user dashboard route is redirected to admin dashboard', function () {
    $response = $this->actingAs($this->admin)->get(route('user.dashboard'));

    $response->assertRedirect(route('admin.dashboard'));
});

test('admin can view faculty detail page for valid faculty and receives 404 for invalid', function () {
    // Valid faculty
    $response = $this->actingAs($this->admin)->get(route('admin.fakultas', 'ft'));
    $response->assertStatus(200);
    $response->assertSee('Fakultas Teknik');

    // Invalid faculty
    $invalidResponse = $this->actingAs($this->admin)->get(route('admin.fakultas', 'non_existing_kode'));
    $invalidResponse->assertStatus(404);
});

test('admin can view all executive and planning pages', function () {
    $this->actingAs($this->admin)->get(route('admin.manajemen-target'))->assertStatus(200);
    $this->actingAs($this->admin)->get(route('admin.capaian-kinerja'))->assertStatus(200);
    $this->actingAs($this->admin)->get(route('admin.kelola-capaian'))->assertStatus(200);
    $this->actingAs($this->admin)->get(route('admin.verifikasi'))->assertStatus(200);
    $this->actingAs($this->admin)->get(route('admin.arsip-laporan'))->assertStatus(200);
    $this->actingAs($this->admin)->get(route('admin.iku-academy'))->assertStatus(200);
});
