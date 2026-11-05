<?php

use App\Models\User;
use App\Models\GoogleDriveToken;

beforeEach(function () {
    $this->user = User::factory()->create([
        'role' => 'user',
        'fakultas' => 'teknik',
    ]);
});

test('user can disconnect google drive token', function () {
    GoogleDriveToken::create([
        'user_id' => $this->user->id,
        'access_token' => 'sample_token',
        'refresh_token' => 'sample_refresh',
        'token_type' => 'Bearer',
        'expires_at' => now()->addHour(),
    ]);

    $this->assertDatabaseHas('google_drive_tokens', ['user_id' => $this->user->id]);

    $response = $this->actingAs($this->user)->post(route('user.drive.disconnect'));

    $response->assertRedirect();
    $response->assertSessionHas('success', 'Koneksi Google Drive telah diputus.');
    $this->assertDatabaseMissing('google_drive_tokens', ['user_id' => $this->user->id]);
});

test('google oauth callback redirects with error when user cancels', function () {
    $response = $this->actingAs($this->user)->get(route('user.drive.callback', [
        'error' => 'access_denied',
    ]));

    $response->assertRedirect(route('dashboard'));
    $response->assertSessionHas('error', 'Login Google dibatalkan.');
});

test('google oauth callback redirects with error when code is missing', function () {
    $response = $this->actingAs($this->user)->get(route('user.drive.callback'));

    $response->assertRedirect(route('dashboard'));
    $response->assertSessionHas('error', 'Kode otorisasi Google tidak ditemukan.');
});
