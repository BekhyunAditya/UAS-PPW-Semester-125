<?php

it('serves the frontend home page at the root URL', function () {
    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('<title>Beranda | BEMP Ilmu Komputer</title>', false)
        ->assertSee('<base href="/frontend/">', false);
});
