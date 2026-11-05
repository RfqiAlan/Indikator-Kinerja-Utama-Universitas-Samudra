<?php

use Database\Seeders\FakultasProdiSeeder;
use Database\Seeders\UserSeeder;
use Database\Seeders\RekapIkuSeeder;
use App\Models\Fakultas;
use App\Models\User;
use App\Models\RekapIku;

test('database seeders run successfully and populate master records', function () {
    // 1. FakultasProdiSeeder
    $this->seed(FakultasProdiSeeder::class);
    expect(Fakultas::count())->toBeGreaterThanOrEqual(4);
    $this->assertDatabaseHas('fakultas', ['kode' => 'feb']);

    // 2. UserSeeder
    $this->seed(UserSeeder::class);
    $this->assertDatabaseHas('users', ['email' => 'admin@unsam.ac.id', 'role' => 'admin']);
    $this->assertDatabaseHas('users', ['email' => 'user@unsam.ac.id', 'role' => 'user']);

    // 3. RekapIkuSeeder
    $this->seed(RekapIkuSeeder::class);
    expect(RekapIku::count())->toBeGreaterThan(0);
});

test('application health check endpoint returns 200 OK', function () {
    $response = $this->get('/up');

    $response->assertStatus(200);
});
