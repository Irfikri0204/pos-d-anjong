<?php

use App\Enums\Role;
use App\Livewire\Tables\CategoryTable;
use App\Livewire\Tables\UnitTable;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Livewire\Livewire;

// ------------------------------------------------------------------ Kategori

test('manajer bisa melihat, menambah, dan mengubah kategori', function () {
    loginAs(Role::Manajer);

    $this->get(route('categories.index'))->assertOk()->assertSee('Tambah Kategori');
    $this->get(route('categories.create'))->assertOk();

    $this->post(route('categories.store'), ['name' => 'Frozen Food', 'code' => 'frz', 'description' => 'Makanan beku'])
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('success');

    $category = Category::firstWhere('name', 'Frozen Food');
    expect($category->code)->toBe('FRZ');

    $this->get(route('categories.edit', $category))->assertOk()->assertSee('Frozen Food');
    $this->put(route('categories.update', $category), ['name' => 'Makanan Beku', 'code' => 'FRZ'])
        ->assertRedirect(route('categories.index'));

    expect($category->fresh()->name)->toBe('Makanan Beku');
});

test('kode kategori dibuat otomatis dari nama bila dikosongkan', function () {
    loginAs(Role::Admin);

    $this->post(route('categories.store'), ['name' => 'Alat Tulis', 'code' => ''])->assertSessionHasNoErrors();

    expect(Category::firstWhere('name', 'Alat Tulis')->code)->toBe('ALA');
});

test('nama dan kode kategori harus unik dengan pesan bahasa Indonesia', function () {
    loginAs(Role::Admin);
    $existing = Category::factory()->create(['name' => 'Minuman', 'code' => 'MNM']);

    $this->post(route('categories.store'), ['name' => 'minuman', 'code' => 'mnm'])
        ->assertSessionHasErrors([
            'name' => 'Nama kategori sudah dipakai.',
            'code' => 'Kode kategori sudah dipakai kategori lain.',
        ]);

    // Update dirinya sendiri tidak dianggap duplikat.
    $this->put(route('categories.update', $existing), ['name' => 'Minuman', 'code' => 'MNM'])->assertSessionHasNoErrors();
});

test('kategori yang masih dipakai produk (termasuk yang terhapus) tidak bisa dihapus', function () {
    loginAs(Role::Admin);
    $category = Category::factory()->create();
    Product::factory()->for($category)->create()->delete();

    $this->delete(route('categories.destroy', $category))->assertSessionHas('error');
    expect(Category::find($category->id))->not->toBeNull();

    $empty = Category::factory()->create();
    $this->delete(route('categories.destroy', $empty))->assertSessionHas('success');
    expect(Category::find($empty->id))->toBeNull();
});

test('manajer tidak bisa menghapus data master, kasir tidak bisa membuka kategori', function () {
    $category = Category::factory()->create();

    loginAs(Role::Manajer);
    $this->delete(route('categories.destroy', $category))->assertForbidden();
    $this->get(route('categories.index'))->assertDontSee('Hapus kategori?');

    loginAs(Role::Kasir);
    $this->get(route('categories.index'))->assertForbidden();
    $this->post(route('categories.store'), ['name' => 'X'])->assertForbidden();
});

test('tabel kategori mendukung pencarian dan sorting', function () {
    loginAs(Role::Admin);
    Category::factory()->create(['name' => 'Minuman', 'code' => 'MNM']);
    Category::factory()->create(['name' => 'Sembako', 'code' => 'SMB']);

    Livewire::test(CategoryTable::class)
        ->assertSee('Minuman')->assertSee('Sembako')
        ->set('search', 'smb')
        ->assertSee('Sembako')->assertDontSee('Minuman')
        ->set('search', '')
        ->call('sortBy', 'name')->call('sortBy', 'name')
        ->assertSet('sortDirection', 'desc')
        ->assertSeeInOrder(['Sembako', 'Minuman'])
        ->call('sortBy', 'password') // kolom di luar whitelist diabaikan
        ->assertSet('sortField', 'name');
});

// ------------------------------------------------------------------ Satuan

test('CRUD satuan beserta opsi qty pecahan', function () {
    loginAs(Role::Manajer);

    $this->get(route('units.index'))->assertOk();
    $this->post(route('units.store'), ['name' => 'Ons', 'allow_decimal' => '1'])->assertRedirect(route('units.index'));

    $unit = Unit::firstWhere('name', 'Ons');
    expect($unit->allow_decimal)->toBeTrue();

    $this->put(route('units.update', $unit), ['name' => 'Ons', 'allow_decimal' => '0'])->assertSessionHasNoErrors();
    expect($unit->fresh()->allow_decimal)->toBeFalse();

    $this->post(route('units.store'), ['name' => 'Ons'])->assertSessionHasErrors(['name' => 'Nama satuan sudah dipakai.']);
});

test('satuan yang dipakai produk tidak bisa dihapus', function () {
    loginAs(Role::Admin);
    $unit = Unit::factory()->create();
    Product::factory()->for($unit)->create();

    $this->delete(route('units.destroy', $unit))->assertSessionHas('error');
    expect(Unit::find($unit->id))->not->toBeNull();
});

test('tabel satuan bisa dicari', function () {
    loginAs(Role::Admin);
    Unit::factory()->create(['name' => 'Lusin']);
    Unit::factory()->create(['name' => 'Karton']);

    Livewire::test(UnitTable::class)->set('search', 'lus')->assertSee('Lusin')->assertDontSee('Karton');
});
