<?php

use App\Models\User;
use App\Models\Fakultas;
use App\Models\Prodi;
use App\Models\PeriodeTriwulan;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
    ]);
});

test('admin can view user management page with action buttons', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.users'));

    $response->assertStatus(200);
    $response->assertSee('Tambah User');
});

test('admin can create a new operator user via form submit', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
        'name' => 'Operator Teknik',
        'email' => 'operator.teknik@unsam.ac.id',
        'password' => 'secret123',
        'role' => 'user',
        'fakultas' => 'teknik',
    ]);

    $response->assertRedirect(route('admin.users'));
    $response->assertSessionHas('success', 'User berhasil ditambahkan!');

    $this->assertDatabaseHas('users', [
        'email' => 'operator.teknik@unsam.ac.id',
        'role' => 'user',
        'fakultas' => 'teknik',
    ]);
});

test('admin fails to create user with invalid or duplicate email', function () {
    User::factory()->create(['email' => 'existing@unsam.ac.id']);

    $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
        'name' => 'Duplicate User',
        'email' => 'existing@unsam.ac.id',
        'password' => 'secret123',
        'role' => 'user',
    ]);

    $response->assertSessionHasErrors(['email']);
});

test('admin can update user details', function () {
    $user = User::factory()->create([
        'name' => 'Old Name',
        'role' => 'user',
    ]);

    $response = $this->actingAs($this->admin)->put(route('admin.users.update', $user), [
        'name' => 'Updated Name',
        'email' => $user->email,
        'role' => 'TimKeuangan',
    ]);

    $response->assertRedirect(route('admin.users'));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Updated Name',
        'role' => 'TimKeuangan',
    ]);
});

test('admin cannot delete own account but can delete other user', function () {
    // Delete self
    $deleteSelf = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin));
    $deleteSelf->assertSessionHas('error', 'Tidak dapat menghapus akun sendiri!');
    $this->assertDatabaseHas('users', ['id' => $this->admin->id]);

    // Delete other user
    $other = User::factory()->create();
    $deleteOther = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $other));
    $deleteOther->assertRedirect(route('admin.users'));
    $deleteOther->assertSessionHas('success', 'User berhasil dihapus!');
    $this->assertDatabaseMissing('users', ['id' => $other->id]);
});

test('admin can manage fakultas and program studi', function () {
    // 1. Store Fakultas
    $responseFakultas = $this->actingAs($this->admin)->post(route('admin.fakultas.store'), [
        'kode' => 'ft',
        'nama' => 'Fakultas Teknik',
    ]);
    $responseFakultas->assertRedirect(route('admin.fakultas.manage'));
    $this->assertDatabaseHas('fakultas', ['kode' => 'ft', 'nama' => 'Fakultas Teknik']);

    $fakultas = Fakultas::where('kode', 'ft')->first();

    // 2. Store Prodi under this Fakultas
    $responseProdi = $this->actingAs($this->admin)->post(route('admin.prodi.store'), [
        'fakultas_id' => $fakultas->id,
        'kode' => 'ti',
        'nama' => 'Teknik Informatika',
        'jenjang' => 'S1',
    ]);
    $responseProdi->assertRedirect(route('admin.fakultas.manage'));
    $this->assertDatabaseHas('prodi', [
        'kode' => 'ti',
        'nama' => 'Teknik Informatika',
        'jenjang' => 'S1',
        'fakultas_id' => $fakultas->id,
    ]);

    $prodi = Prodi::where('kode', 'ti')->first();

    // 3. Update Fakultas
    $this->actingAs($this->admin)->put(route('admin.fakultas.update', $fakultas), [
        'nama' => 'Fakultas Teknik Terpadu',
    ])->assertRedirect(route('admin.fakultas.manage'));
    $this->assertDatabaseHas('fakultas', ['id' => $fakultas->id, 'nama' => 'Fakultas Teknik Terpadu']);

    // 4. Update Prodi
    $this->actingAs($this->admin)->put(route('admin.prodi.update', $prodi), [
        'nama' => 'Teknologi Informasi',
        'jenjang' => 'S1',
    ])->assertRedirect(route('admin.fakultas.manage'));
    $this->assertDatabaseHas('prodi', ['id' => $prodi->id, 'nama' => 'Teknologi Informasi']);

    // 5. Delete Prodi
    $this->actingAs($this->admin)->delete(route('admin.prodi.destroy', $prodi))
        ->assertRedirect(route('admin.fakultas.manage'));
    $this->assertDatabaseMissing('prodi', ['id' => $prodi->id]);

    // 6. Delete Fakultas
    $this->actingAs($this->admin)->delete(route('admin.fakultas.destroy', $fakultas))
        ->assertRedirect(route('admin.fakultas.manage'));
    $this->assertDatabaseMissing('fakultas', ['id' => $fakultas->id]);
});

test('admin can configure periode triwulan locking settings', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.pengelolaan-periode.store'), [
        'tahun_akademik' => '2026/2027',
        'tw' => [
            1 => ['is_locked' => 1, 'lock_deadline' => '2026-03-31'],
            2 => ['lock_deadline' => null],
        ],
    ]);

    $this->assertDatabaseHas('periode_triwulans', [
        'tahun_akademik' => '2026/2027',
        'tw' => 1,
        'is_locked' => 1,
    ]);
});

test('admin can view and clear system logs', function () {
    $logPath = storage_path('logs/laravel.log');
    File::put($logPath, "[2026-11-05 12:00:00] local.ERROR: Sample error message\n");

    // View logs
    $response = $this->actingAs($this->admin)->get(route('admin.logs.index'));
    $response->assertStatus(200);
    $response->assertSee('Sample error message');

    // Clear logs button/action
    $clearResponse = $this->actingAs($this->admin)->post(route('admin.logs.clear'));
    $clearResponse->assertSessionHas('success', 'File log berhasil dibersihkan!');
    expect(file_get_contents($logPath))->toBeEmpty();
});
