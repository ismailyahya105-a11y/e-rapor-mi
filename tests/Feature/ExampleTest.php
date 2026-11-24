<?php

test('the application returns a successful response with theme toggle and school logo', function () {
    $response = $this->get('/');

    $response->assertStatus(200)
        ->assertSee(asset('images/logo-miis-kotaanyar.png'), false)
        ->assertSee('id="theme-toggle"', false)
        ->assertSee('Aktifkan mode gelap', false);
});
