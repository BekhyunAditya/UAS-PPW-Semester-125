<?php

use App\Models\User;

function webUser(string $role, array $attributes = []): User
{
    return User::factory()->make(array_merge([
        'role' => $role,
        'status' => 'AKTIF',
        'must_change_password' => false,
    ], $attributes));
}

it('shows the login page to guests', function () {
    $this->get('/login')->assertOk();
});

it('redirects signed-in users away from the login page to the dashboard', function () {
    $this->actingAs(webUser('STAFF'), 'web')
        ->get('/login')
        ->assertRedirect('/dashboard/staf');
});

it('redirects guests from dashboard pages to login', function (string $path) {
    $this->get($path)->assertRedirect(route('login'));
})->with([
    '/dashboard/staf',
    '/dashboard/sekretaris/rapat',
    '/dashboard/admin/akun',
    '/dashboard/bendahara',
]);

it('forbids staff from secretary and admin pages', function (string $path) {
    $this->actingAs(webUser('STAFF'), 'web')
        ->get($path)
        ->assertForbidden();
})->with([
    '/dashboard/sekretaris/rapat',
    '/dashboard/admin/akun',
    '/dashboard/bendahara',
    '/dashboard/staf/laporan-keuangan',
]);

it('allows secretaries into secretary pages and the shared announcement form', function () {
    $this->actingAs(webUser('SEKRETARIS'), 'web');

    $this->get('/dashboard/sekretaris/rapat')->assertOk();
    $this->get('/dashboard/sekretaris/pengumuman')->assertOk();
    $this->get('/dashboard/admin/pengumuman/buat')->assertOk();
    $this->get('/dashboard/admin/akun')->assertForbidden();
});

it('allows treasurers and admins into treasurer pages and the finance report', function () {
    $this->actingAs(webUser('BENDAHARA'), 'web');

    $this->get('/dashboard/bendahara')->assertOk();
    $this->get('/dashboard/staf/laporan-keuangan')->assertOk();
    $this->get('/dashboard/admin/akun')->assertForbidden();
});

it('forbids inactive users from dashboard pages', function () {
    $this->actingAs(webUser('ADMIN', ['status' => 'NONAKTIF']), 'web')
        ->get('/dashboard/staf')
        ->assertForbidden();
});

it('redirects users who must change their password to the change-password page', function () {
    $this->actingAs(webUser('STAFF', ['must_change_password' => true]), 'web');

    $this->get('/dashboard/staf')
        ->assertRedirect(route('password.change'));

    $this->get('/dashboard/admin/akun')
        ->assertRedirect(route('password.change'));

    $this->get('/ganti-password')->assertOk();
});

it('requires authentication for the change-password page', function () {
    $this->get('/ganti-password')->assertRedirect(route('login'));
});

it('shows login and recruitment buttons to guests but only dashboard to signed-in users', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('btn-recruitment', false)
        ->assertDontSee('>Dashboard</a>', false);

    $this->actingAs(webUser('STAFF'), 'web');

    $this->get('/')
        ->assertOk()
        ->assertDontSee('btn-recruitment', false)
        ->assertSee('>Dashboard</a>', false);
});
