<?php

use App\Enums\Role;
use App\Models\Product;
use App\Services\CheckoutService;
use App\Services\ShiftService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

function settingPayload(array $overrides = []): array
{
    return array_merge([
        'store_name' => 'Toko Maju', 'store_address' => 'Jl. Baru 1', 'store_phone' => '0812-0000-1111', 'receipt_footer' => 'Sampai jumpa',
        'receipt_paper' => '58', 'tax_enabled' => '1', 'tax_rate' => '10', 'invoice_prefix' => 'tko',
        'points_enabled' => '1', 'points_per_amount' => '5000',
    ], $overrides);
}

test('pengaturan yang disimpan langsung dipakai di transaksi dan struk', function () {
    $admin = loginAs(Role::Admin);

    $this->get(route('settings.edit'))->assertOk()->assertSee('Profil Toko');
    $this->put(route('settings.update'), settingPayload())->assertRedirect(route('settings.edit'))->assertSessionHas('success');

    app(ShiftService::class)->open($admin, 0);
    $product = Product::factory()->withStock(5)->create(['selling_price' => 10000]);
    $sale = app(CheckoutService::class)->checkout($admin, ['items' => [['product_id' => $product->id, 'qty' => 1]], 'payments' => [['method' => 'cash', 'amount' => 11000]]]);

    expect($sale->invoice_number)->toStartWith('TKO-')->and((float) $sale->tax_amount)->toBe(1000.0);

    $this->get(route('sales.receipt', $sale))->assertSee('Toko Maju')->assertSee('Sampai jumpa')->assertSee('size: 58mm auto', false);
});

test('checkbox yang tidak dicentang mematikan PPN dan poin', function () {
    loginAs(Role::Admin);
    $this->put(route('settings.update'), settingPayload());

    $this->put(route('settings.update'), Arr::except(settingPayload(), ['tax_enabled', 'points_enabled']))->assertSessionHasNoErrors();

    expect(setting('tax_enabled'))->toBeFalse()->and(setting('points_enabled'))->toBeFalse()->and(setting('tax_rate'))->toBe(10.0);
});

test('validasi pengaturan', function () {
    loginAs(Role::Admin);

    $this->put(route('settings.update'), settingPayload(['store_name' => '', 'tax_rate' => 120, 'receipt_paper' => '100', 'invoice_prefix' => 'PO', 'points_per_amount' => 0]))
        ->assertSessionHasErrors(['store_name', 'tax_rate', 'receipt_paper', 'invoice_prefix', 'points_per_amount']);
    $this->put(route('settings.update'), settingPayload(['invoice_prefix' => 'A-%']))->assertSessionHasErrors('invoice_prefix');
});

test('logo diunggah, diganti, dihapus, dan memakai alamat relatif', function () {
    Storage::fake('public');
    loginAs(Role::Admin);

    $this->put(route('settings.update'), settingPayload(['logo' => UploadedFile::fake()->image('a.png')]))->assertSessionHasNoErrors();
    $first = setting('store_logo');
    Storage::disk('public')->assertExists($first);

    $this->put(route('settings.update'), settingPayload(['logo' => UploadedFile::fake()->image('b.png')]));
    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists(setting('store_logo'));

    $this->put(route('settings.update'), settingPayload(['remove_logo' => '1']));
    expect(setting('store_logo'))->toBeNull();

    // Tidak terikat APP_URL, sehingga gambar tampil juga bila dibuka lewat IP LAN.
    expect(config('filesystems.disks.public.url'))->toBe('/storage');
});

test('perubahan pengaturan tercatat di log, hanya yang berubah', function () {
    $admin = loginAs(Role::Admin);
    $this->put(route('settings.update'), settingPayload());
    $this->put(route('settings.update'), settingPayload(['store_name' => 'Toko Makmur']));
    $this->put(route('settings.update'), settingPayload(['store_name' => 'Toko Makmur', 'receipt_footer' => "Sampai jumpa\r\n"])); // tanpa perubahan

    $logs = Activity::where('log_name', 'pengaturan')->get();
    expect($logs)->toHaveCount(2)
        ->and($logs->last()->causer_id)->toBe($admin->id)
        ->and($logs->last()->attribute_changes->toArray())->toEqual(['attributes' => ['store_name' => 'Toko Makmur'], 'old' => ['store_name' => 'Toko Maju']]);
});

test('selain admin tidak bisa membuka pengaturan, user, dan log', function (Role $role) {
    loginAs($role);

    $this->get(route('settings.edit'))->assertForbidden();
    $this->put(route('settings.update'), settingPayload())->assertForbidden();
    $this->get(route('users.index'))->assertForbidden();
    $this->post(route('users.store'), [])->assertForbidden();
    $this->get(route('activity-logs.index'))->assertForbidden();
})->with([Role::Manajer, Role::Kasir]);
