<?php

use App\Models\User;
use App\Models\ActivityLog;

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

test('activity_log creates a log entry when user is authenticated', function () {
    $user = User::factory()->create(['email' => 'test_operator@unsam.ac.id']);
    $this->actingAs($user);

    $log = activity_log('create', 'Iku1Aee', 99, 'Test create activity log');

    expect($log)->toBeInstanceOf(ActivityLog::class);
    expect($log->user_id)->toBe($user->id);
    expect($log->action)->toBe('create');
    expect($log->model)->toBe('Iku1Aee');
    expect($log->model_id)->toBe(99);
    expect($log->description)->toBe('Test create activity log');
    expect($log->email)->toBe('test_operator@unsam.ac.id');
});

test('activity_log returns null when called by unauthenticated guest', function () {
    $log = activity_log('create', 'Iku1Aee', 1, 'Guest attempt');

    expect($log)->toBeNull();
});

test('security_log logs security events even for unauthenticated users', function () {
    $log = security_log('failed_login', 'intruder@example.com', 'Percobaan login dengan password salah');

    expect($log)->toBeInstanceOf(ActivityLog::class);
    expect($log->action)->toBe('failed_login');
    expect($log->model)->toBe('Auth');
    expect($log->email)->toBe('intruder@example.com');
    expect($log->description)->toBe('Percobaan login dengan password salah');
});

test('academic year helpers return valid current year and array of years', function () {
    $tahun = get_tahun_akademik();
    expect($tahun)->toBe((string) date('Y'));

    $yearsList = get_tahun_akademik_list();
    expect($yearsList)->toBeArray();
    expect($yearsList)->toContain((string) date('Y'));
    expect($yearsList)->toContain('2025');

    $hiddenYears = get_hidden_tahun_list();
    expect($hiddenYears)->toBeArray();
});

test('get_iku_drive_links returns all drive links or link for specific IKU', function () {
    $allLinks = get_iku_drive_links();
    expect($allLinks)->toBeArray();
    expect($allLinks)->toHaveKeys([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11]);

    // Test specific IKU link
    $iku1Link = get_iku_drive_links(1);
    expect($iku1Link)->toBeString();
    expect($iku1Link)->toStartWith('https://drive.google.com/drive/folders/');

    // Test non-existing IKU
    $invalidLink = get_iku_drive_links(999);
    expect($invalidLink)->toBeNull();
});
