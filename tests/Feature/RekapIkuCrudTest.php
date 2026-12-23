<?php

use App\Models\User;
use App\Models\RekapIku;

beforeEach(function () {
    $this->user = User::factory()->create([
        'role' => 'user',
        'fakultas' => 'teknik',
    ]);
    $this->admin = User::factory()->create(['role' => 'admin']);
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

test('admin can store, update, and delete manual rekap iku entry', function () {
    // 1. Create form
    $this->actingAs($this->admin)->get(route('user.iku.create', ['iku' => 'IKU 2']))->assertStatus(200);

    // 2. Store
    $response = $this->actingAs($this->admin)->post(route('user.iku.store'), [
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
    $this->actingAs($this->admin)->get(route('user.iku.edit', $iku))->assertStatus(200);
    $this->actingAs($this->admin)->put(route('user.iku.update', $iku), [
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
    $this->actingAs($this->admin)->delete(route('user.iku.destroy', $iku))
        ->assertRedirect(route('user.iku.filter', ['iku' => 'IKU 2']));

    $this->assertDatabaseMissing('rekap_ikus', ['id' => $iku->id]);
});

test('selain admin hanya bisa melihat rekap iku manual', function (string $role) {
    $iku = RekapIku::create(['jenis_iku' => 'IKU 1', 'kriteria' => 'Data asli', 'jumlah' => 1]);
    $user = User::factory()->create(['role' => $role, 'fakultas' => 'fh']);
    $data = ['jenis_iku' => 'IKU 1', 'kriteria' => 'Diubah', 'jumlah' => 9];

    $this->actingAs($user)->get(route('user.iku.create'))->assertRedirect();
    $this->actingAs($user)->post(route('user.iku.store'), $data)->assertRedirect();
    $this->actingAs($user)->put(route('user.iku.update', $iku), $data)->assertRedirect();
    $this->actingAs($user)->delete(route('user.iku.destroy', $iku))->assertRedirect();

    expect(RekapIku::pluck('kriteria')->all())->toBe(['Data asli']);

    $this->actingAs($user)->get(route('user.iku.filter', ['iku' => 'IKU 1']))
        ->assertOk()
        ->assertSee('Data asli')
        ->assertDontSee(route('user.iku.create'))
        ->assertDontSee('Yakin hapus');
    $this->actingAs($this->admin)->get(route('user.iku.filter', ['iku' => 'IKU 1']))->assertSee(route('user.iku.create'));
})->with(['user', 'TimKerjaSama', 'TimKeuangan', 'TimPerencanaan']);
