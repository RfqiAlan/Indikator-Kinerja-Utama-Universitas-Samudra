<?php

it('redirects root route to login page', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('login'));
});

it('renders renstra flipbook page successfully', function () {
    $response = $this->get('/renstra');

    $response->assertStatus(200);
});
