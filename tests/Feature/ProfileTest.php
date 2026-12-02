<?php

use App\Enums\Role;

test('halaman profil dapat ditampilkan', function () {
    $user = userWithRole(Role::Kasir);

    $this->actingAs($user)
        ->get('/profile')
        ->assertOk()
        ->assertSee('Profil Saya');
});

test('informasi profil dapat diperbarui', function () {
    $user = userWithRole(Role::Kasir);

    $this->actingAs($user)
        ->patch('/profile', [
            'name' => 'Budi Santoso',
            'email' => 'budi@pos.test',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    expect($user->name)->toBe('Budi Santoso')
        ->and($user->email)->toBe('budi@pos.test');
});

test('email profil harus unik', function () {
    userWithRole(Role::Admin, ['email' => 'dipakai@pos.test']);
    $user = userWithRole(Role::Kasir);

    $this->actingAs($user)
        ->from('/profile')
        ->patch('/profile', ['name' => 'Kasir', 'email' => 'dipakai@pos.test'])
        ->assertSessionHasErrors(['email' => 'email sudah digunakan.']);
});
