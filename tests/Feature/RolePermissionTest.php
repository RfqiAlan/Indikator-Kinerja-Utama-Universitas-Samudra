<?php

use App\Models\User;

test('unauthenticated user is redirected to login when accessing dashboard', function () {
    $response = $this->get(route('user.dashboard'));

    $response->assertRedirect(route('login'));
});

test('unauthenticated user is redirected to login when accessing admin dashboard', function () {
    $response = $this->get(route('admin.dashboard'));

    $response->assertRedirect(route('login'));
});

test('user with role user can access user dashboard', function () {
    $user = User::factory()->create([
        'role' => 'user',
        'fakultas' => 'teknik',
    ]);

    $response = $this->actingAs($user)->get(route('user.dashboard'));

    $response->assertStatus(200);
});

test('user with role user is redirected away when accessing admin area', function () {
    $user = User::factory()->create([
        'role' => 'user',
        'fakultas' => 'teknik',
    ]);

    $response = $this->actingAs($user)->get(route('admin.dashboard'));

    $response->assertRedirect(route('home'));
    $response->assertSessionHas('error', 'Anda tidak memiliki akses ke halaman tersebut.');
});

test('admin can access admin dashboard and activities', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));
    $response->assertStatus(200);

    $activities = $this->actingAs($admin)->get(route('admin.activities'));
    $activities->assertStatus(200);
});

test('role based access for special IKU modules', function () {
    $userFakultas = User::factory()->create(['role' => 'user', 'fakultas' => 'teknik']);
    $userKerjasama = User::factory()->create(['role' => 'TimKerjaSama']);
    $userKeuangan = User::factory()->create(['role' => 'TimKeuangan']);
    $userPerencanaan = User::factory()->create(['role' => 'TimPerencanaan']);

    // IKU 1 is restricted to role:user
    $this->actingAs($userFakultas)->get(route('user.iku1.index'))->assertStatus(200);
    $this->actingAs($userKeuangan)->get(route('user.iku1.index'))->assertRedirect(route('home'));
    $this->actingAs($userPerencanaan)->get(route('user.iku1.index'))->assertRedirect(route('home'));

    // IKU 5 is accessible to role:user and role:TimKerjaSama
    $this->actingAs($userFakultas)->get(route('user.iku5.index'))->assertStatus(200);
    $this->actingAs($userKerjasama)->get(route('user.iku5.index'))->assertStatus(200);
    $this->actingAs($userKeuangan)->get(route('user.iku5.index'))->assertRedirect(route('home'));

    // IKU 9 is restricted to role:TimKeuangan
    $this->actingAs($userKeuangan)->get(route('user.iku9.index'))->assertStatus(200);
    $this->actingAs($userFakultas)->get(route('user.iku9.index'))->assertRedirect(route('home'));

    // IKU 11, 12, 13 are restricted to role:TimPerencanaan
    $this->actingAs($userPerencanaan)->get(route('user.iku11.index'))->assertStatus(200);
    $this->actingAs($userPerencanaan)->get(route('user.iku12.index'))->assertStatus(200);
    $this->actingAs($userPerencanaan)->get(route('user.iku13.index'))->assertStatus(200);
    $this->actingAs($userFakultas)->get(route('user.iku11.index'))->assertRedirect(route('home'));
});
