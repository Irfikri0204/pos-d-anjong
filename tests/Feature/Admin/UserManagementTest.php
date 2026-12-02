<?php

use App\Enums\Role;
use App\Livewire\Tables\UserTable;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\ShiftService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

function userPayload(User $user, array $overrides = []): array
{
    return array_merge(['name' => $user->name, 'email' => $user->email, 'role' => $user->fresh()->roleLabel(), 'is_active' => '1'], $overrides);
}

test('admin menambah kasir yang langsung bisa login', function () {
    loginAs(Role::Admin);

    $this->get(route('users.index'))->assertOk();
    $this->get(route('users.create'))->assertOk();
    $this->post(route('users.store'), ['name' => 'Kasir Dua', 'email' => 'KASIR2@pos.test', 'role' => 'Kasir', 'is_active' => '1', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
        ->assertRedirect(route('users.index'))->assertSessionHas('success');

    $user = User::firstWhere('email', 'kasir2@pos.test');
    expect($user->hasRole('Kasir'))->toBeTrue()->and($user->can('pos.access'))->toBeTrue();

    $this->post(route('logout'));
    $this->post('/login', ['email' => 'kasir2@pos.test', 'password' => 'rahasia123']);
    $this->assertAuthenticatedAs($user);
});

test('validasi user: email unik termasuk yang terhapus, password, role', function () {
    loginAs(Role::Admin);
    userWithRole(Role::Kasir, ['email' => 'lama@pos.test'])->delete();

    $this->post(route('users.store'), ['name' => '', 'email' => 'lama@pos.test', 'role' => 'Bos', 'password' => 'pendek', 'password_confirmation' => 'beda'])
        ->assertSessionHasErrors(['name', 'email', 'role', 'password']);
});

test('admin mengubah data dan role', function () {
    loginAs(Role::Admin);
    $user = userWithRole(Role::Kasir);

    $this->get(route('users.edit', $user))->assertOk()->assertSee('Reset Password');
    $this->put(route('users.update', $user), userPayload($user, ['name' => 'Naik Jabatan', 'role' => 'Manajer']))->assertSessionHas('success');

    $user = User::find($user->id);
    expect($user->name)->toBe('Naik Jabatan')->and($user->getRoleNames()->all())->toBe(['Manajer']);

    // Password tidak bisa diselipkan lewat form ubah.
    $this->put(route('users.update', $user), userPayload($user, ['password' => 'selundupan1']))->assertSessionHasErrors('password');
});

test('reset password dan nonaktif mengakhiri sesi login user', function () {
    config(['session.driver' => 'database']);
    loginAs(Role::Admin);
    $user = userWithRole(Role::Kasir);
    $session = fn () => DB::table('sessions')->insert(['id' => uniqid(), 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

    $session();
    $this->put(route('users.password', $user), ['password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertSessionHas('success');
    expect(Hash::check('baru12345', $user->fresh()->password))->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);

    $session();
    $this->put(route('users.update', $user), Arr::except(userPayload($user), 'is_active'))->assertSessionHas('success');
    expect($user->fresh()->is_active)->toBeFalse()->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);

    $this->put(route('users.password', $user), ['password' => 'x', 'password_confirmation' => 'y'])->assertSessionHasErrorsIn('resetPassword', 'password');
});

test('admin tidak bisa mengunci dirinya sendiri', function () {
    $admin = loginAs(Role::Admin);

    $this->get(route('users.edit', $admin))->assertOk()->assertDontSee('Reset Password');
    $this->put(route('users.update', $admin), userPayload($admin, ['role' => 'Kasir']))->assertSessionHas('error');
    $this->put(route('users.update', $admin), Arr::except(userPayload($admin), 'is_active'))->assertSessionHas('error');
    $this->delete(route('users.destroy', $admin))->assertSessionHas('error');
    $this->put(route('users.password', $admin), ['password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertSessionHas('error');

    $admin = User::find($admin->id);
    expect($admin->is_active)->toBeTrue()->and($admin->hasRole('Admin'))->toBeTrue();

    // Mengubah nama sendiri tetap boleh.
    $this->put(route('users.update', $admin), userPayload($admin, ['name' => 'Bos Besar']))->assertSessionHas('success');
});

test('user dengan shift terbuka tidak bisa dihapus, dinonaktifkan, atau dijadikan manajer', function () {
    loginAs(Role::Admin);
    $kasir = userWithRole(Role::Kasir);
    $shift = app(ShiftService::class)->open($kasir, 0);

    $this->delete(route('users.destroy', $kasir))->assertSessionHas('error');
    $this->put(route('users.update', $kasir), Arr::except(userPayload($kasir), 'is_active'))->assertSessionHas('error');
    $this->put(route('users.update', $kasir), userPayload($kasir, ['role' => 'Manajer']))->assertSessionHas('error');
    expect($kasir->fresh()->is_active)->toBeTrue()->and($kasir->fresh()->trashed())->toBeFalse();

    app(ShiftService::class)->close($shift, 0);
    $this->delete(route('users.destroy', $kasir))->assertSessionHas('success');
});

test('riwayat kasir yang sudah dihapus tetap bisa dibuka, dan akunnya bisa dipulihkan', function () {
    $admin = loginAs(Role::Admin);
    $kasir = userWithRole(Role::Kasir, ['name' => 'Kasir Resign']);
    $shift = app(ShiftService::class)->open($kasir, 0);
    $product = Product::factory()->withStock(5)->create();
    $sale = app(CheckoutService::class)->checkout($kasir, ['items' => [['product_id' => $product->id, 'qty' => 1]], 'payments' => [['method' => 'cash', 'amount' => 9999999]]]);
    app(ShiftService::class)->close($shift, 0);
    $this->delete(route('users.destroy', $kasir));

    foreach ([
        route('dashboard'), route('sales.index'), route('sales.show', $sale), route('sales.receipt', $sale), route('shifts.index'),
        route('shifts.show', $shift), route('stock-cards.show', $product), route('products.show', $product), route('reports.show', 'kasir'),
    ] as $url) {
        $this->get($url)->assertOk()->assertSee('Kasir Resign');
    }
    $this->get(route('shifts.report', $shift))->assertOk();

    Livewire::test(UserTable::class)->assertDontSee('Kasir Resign')->set('filterStatus', 'dihapus')->assertSee('Kasir Resign');
    $this->post(route('users.restore', $kasir->id))->assertSessionHas('success');
    expect($kasir->fresh()->trashed())->toBeFalse();
});
