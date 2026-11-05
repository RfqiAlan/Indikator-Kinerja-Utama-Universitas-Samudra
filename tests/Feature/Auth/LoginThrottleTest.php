<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    RateLimiter::clear('hacker@example.com|127.0.0.1');
});

test('failed login attempts log security event and increment session counter', function () {
    $user = User::factory()->create([
        'email' => 'victim@unsam.ac.id',
        'password' => bcrypt('correct-password'),
    ]);

    $response = $this->post('/login', [
        'email' => 'victim@unsam.ac.id',
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrors(['email']);
    expect(session('login_failed_attempts'))->toBe(1);

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'login_failed',
        'email' => 'victim@unsam.ac.id',
    ]);
});

test('captcha becomes required after 3 failed login attempts', function () {
    $user = User::factory()->create([
        'email' => 'target@unsam.ac.id',
        'password' => bcrypt('secret123'),
    ]);

    // Send 3 failed attempts
    for ($i = 0; $i < 3; $i++) {
        $this->post('/login', [
            'email' => 'target@unsam.ac.id',
            'password' => 'wrong-password',
        ]);
    }

    expect(session('login_failed_attempts'))->toBe(3);

    // 4th attempt should require CAPTCHA if configured
    $response = $this->post('/login', [
        'email' => 'target@unsam.ac.id',
        'password' => 'wrong-password',
    ]);

    if (config('services.recaptcha.site_key') && config('services.recaptcha.site_key') !== 'your-recaptcha-site-key') {
        $response->assertSessionHasErrors(['g-recaptcha-response']);
    } else {
        $response->assertSessionHasErrors(['email']);
    }
});

test('rate limiter locks out user when rate limit is exceeded', function () {
    $email = 'locked@unsam.ac.id';
    $throttleKey = Str::transliterate(Str::lower($email) . '|127.0.0.1');

    // Simulate 5 hits directly on RateLimiter
    for ($i = 0; $i < 5; $i++) {
        RateLimiter::hit($throttleKey);
    }

    $response = $this->post('/login', [
        'email' => $email,
        'password' => 'any-password',
    ]);

    $response->assertSessionHasErrors(['email']);
    $this->assertDatabaseHas('activity_logs', [
        'action' => 'lockout',
        'email' => $email,
    ]);
});
