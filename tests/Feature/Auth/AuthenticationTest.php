<?php

use App\Enums\Role;
use Illuminate\Support\Facades\RateLimiter;

test('halaman login dapat ditampilkan', function () {
    $this->get('/login')->assertOk()->assertSee('Masuk ke akun Anda');
});

test('halaman registrasi publik tidak tersedia', function () {
    $this->get('/register')->assertNotFound();
});

test('user dapat login dan diarahkan ke dashboard', function () {
    $user = userWithRole(Role::Kasir);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
    expect($user->fresh()->last_login_at)->not->toBeNull();
});

test('user tidak dapat login dengan password salah', function () {
    $user = userWithRole(Role::Kasir);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'salah',
    ])->assertSessionHasErrors(['email' => 'Email atau password salah.']);

    $this->assertGuest();
});

test('user nonaktif tidak dapat login', function () {
    $user = userWithRole(Role::Kasir, ['is_active' => false]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('user yang dinonaktifkan saat sesi berjalan langsung dikeluarkan', function () {
    $user = userWithRole(Role::Kasir);
    $user->update(['is_active' => false]);

    $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
    $this->assertGuest();
});

test('login dibatasi setelah 5 kali gagal', function () {
    $user = userWithRole(Role::Kasir);

    foreach (range(1, 5) as $i) {
        $this->post('/login', ['email' => $user->email, 'password' => 'salah']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    RateLimiter::clear(strtolower($user->email).'|127.0.0.1');
});

test('user dapat logout', function () {
    $user = userWithRole(Role::Kasir);

    $this->actingAs($user)->post('/logout')->assertRedirect('/login');

    $this->assertGuest();
});
