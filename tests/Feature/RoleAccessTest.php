<?php

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Route;

test('seeder membuat 3 akun default dengan role yang benar', function () {
    $this->seed(UserSeeder::class);

    expect(User::where('email', 'admin@pos.test')->first()->hasRole('Admin'))->toBeTrue()
        ->and(User::where('email', 'manajer@pos.test')->first()->hasRole('Manajer'))->toBeTrue()
        ->and(User::where('email', 'kasir@pos.test')->first()->hasRole('Kasir'))->toBeTrue();
});

test('admin memiliki semua permission', function () {
    $admin = userWithRole(Role::Admin);

    foreach (Permission::values() as $permission) {
        expect($admin->can($permission))->toBeTrue();
    }
});

test('kasir hanya memiliki akses kasir', function () {
    $kasir = userWithRole(Role::Kasir);

    expect($kasir->can('pos.access'))->toBeTrue()
        ->and($kasir->can('shifts.operate'))->toBeTrue()
        ->and($kasir->can('sales.view-own'))->toBeTrue()
        ->and($kasir->can('sales.reprint'))->toBeTrue()
        ->and($kasir->can('products.manage'))->toBeFalse()
        ->and($kasir->can('reports.view'))->toBeFalse()
        ->and($kasir->can('sales.void'))->toBeFalse()
        ->and($kasir->can('users.manage'))->toBeFalse()
        ->and($kasir->can('settings.manage'))->toBeFalse();
});

test('manajer tidak dapat mengelola user dan pengaturan', function () {
    $manajer = userWithRole(Role::Manajer);

    expect($manajer->can('products.manage'))->toBeTrue()
        ->and($manajer->can('sales.void'))->toBeTrue()
        ->and($manajer->can('reports.view'))->toBeTrue()
        ->and($manajer->can('users.manage'))->toBeFalse()
        ->and($manajer->can('settings.manage'))->toBeFalse()
        ->and($manajer->can('master-data.delete'))->toBeFalse();
});

test('middleware permission menolak kasir ke halaman admin dengan 403', function () {
    Route::middleware(['web', 'auth', 'active', 'permission:users.manage'])
        ->get('/_uji/halaman-admin', fn () => 'ok');

    $this->actingAs(userWithRole(Role::Kasir))->get('/_uji/halaman-admin')->assertForbidden();
    $this->actingAs(userWithRole(Role::Admin))->get('/_uji/halaman-admin')->assertOk();
});

test('tamu diarahkan ke halaman login', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

test('dashboard tampil dengan layout sidebar untuk setiap role', function (Role $role) {
    $this->actingAs(userWithRole($role))
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Dashboard')
        ->assertSee($role->value);
})->with(Role::cases());
