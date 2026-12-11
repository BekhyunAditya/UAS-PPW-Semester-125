<?php

use Illuminate\Support\Facades\Route;

Route::get('/login', function () {
    return response(
        file_get_contents(public_path('frontend/login.html')),
        200,
        ['Content-Type' => 'text/html; charset=UTF-8'],
    );
})->name('login');

Route::get('/', function () {
    return response(
        file_get_contents(public_path('frontend/index.html')),
        200,
        ['Content-Type' => 'text/html; charset=UTF-8'],
    );
});
