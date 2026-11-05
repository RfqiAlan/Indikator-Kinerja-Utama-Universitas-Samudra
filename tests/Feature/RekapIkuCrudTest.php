<?php

use App\Models\User;
use App\Models\RekapIku;

beforeEach(function () {
    $this->user = User::factory()->create([
        'role' => 'user',
        'fakultas' => 'teknik',
    ]);
});

test('user can filter and view rekap IKU criteria', function () {
    RekapIku::create([
        'jenis_iku' => 'IKU 1',
        'kriteria' => 'Mendapat pekerjaan layak dalam 6 bulan',
        'jumlah' => 120,
        'persentase_capaian' => 85.0,
        'target' => 90.0,
    ]);

    $response = $this->actingAs($this->user)->get(route('user.iku.filter', ['iku' => 'IKU 1']));

    $response->assertStatus(200);
    $response->assertSee('Mendapat pekerjaan layak');
});

test('user can store, update, and delete manual rekap iku entry', function () {
    // 1. Create form
    $this->actingAs($this->user)->get(route('user.iku.create', ['iku' => 'IKU 2']))->assertStatus(200);

    // 2. Store
    $response = $this->actingAs($this->user)->post(route('user.iku.store'), [
        'jenis_iku' => 'IKU 2',
        'kriteria' => 'Magang minimal 20 SKS',
        'jumlah' => 45,
        'persentase_capaian' => 60.0,
        'target' => 70.0,
    ]);

    $response->assertRedirect(route('user.iku.filter', ['iku' => 'IKU 2']));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('rekap_ikus', [
        'jenis_iku' => 'IKU 2',
        'kriteria' => 'Magang minimal 20 SKS',
    ]);

    $iku = RekapIku::where('jenis_iku', 'IKU 2')->first();

    // 3. Edit & Update
    $this->actingAs($this->user)->get(route('user.iku.edit', $iku))->assertStatus(200);
    $this->actingAs($this->user)->put(route('user.iku.update', $iku), [
        'jenis_iku' => 'IKU 2',
        'kriteria' => 'Magang minimal 20 SKS Terakreditasi',
        'jumlah' => 50,
        'persentase_capaian' => 65.0,
        'target' => 70.0,
    ])->assertRedirect(route('user.iku.filter', ['iku' => 'IKU 2']));

    $this->assertDatabaseHas('rekap_ikus', [
        'id' => $iku->id,
        'kriteria' => 'Magang minimal 20 SKS Terakreditasi',
        'jumlah' => 50,
    ]);

    // 4. Delete
    $this->actingAs($this->user)->delete(route('user.iku.destroy', $iku))
        ->assertRedirect(route('user.iku.filter', ['iku' => 'IKU 2']));

    $this->assertDatabaseMissing('rekap_ikus', ['id' => $iku->id]);
});
