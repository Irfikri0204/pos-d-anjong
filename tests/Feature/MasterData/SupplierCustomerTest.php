<?php

use App\Enums\Role;
use App\Enums\SaleStatus;
use App\Livewire\Tables\CustomerTable;
use App\Livewire\Tables\SupplierTable;
use App\Models\CashShift;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\Supplier;

// ------------------------------------------------------------------ Supplier

test('CRUD supplier dan validasi email/telepon', function () {
    loginAs(Role::Manajer);

    $this->get(route('suppliers.index'))->assertOk();
    $this->get(route('suppliers.create'))->assertOk();

    $this->post(route('suppliers.store'), ['name' => 'CV Uji', 'email' => 'bukan-email', 'phone' => 'abc'])
        ->assertSessionHasErrors(['email', 'phone']);

    $this->post(route('suppliers.store'), [
        'name' => 'CV Uji Coba', 'contact_person' => 'Pak Budi', 'phone' => '0812-1111-2222',
        'email' => 'SALES@UJI.TEST', 'address' => 'Bandung',
    ])->assertRedirect(route('suppliers.index'));

    $supplier = Supplier::firstWhere('name', 'CV Uji Coba');
    expect($supplier->email)->toBe('sales@uji.test');

    $this->put(route('suppliers.update', $supplier), ['name' => 'CV Uji Baru'])->assertSessionHasNoErrors();
    expect($supplier->fresh()->name)->toBe('CV Uji Baru');
});

test('admin menghapus supplier secara soft delete', function () {
    loginAs(Role::Admin);
    $supplier = Supplier::factory()->create();

    $this->delete(route('suppliers.destroy', $supplier))->assertRedirect(route('suppliers.index'));

    expect(Supplier::find($supplier->id))->toBeNull()
        ->and(Supplier::withTrashed()->find($supplier->id))->not->toBeNull();
});

test('tabel supplier mencari berdasarkan nama kontak', function () {
    loginAs(Role::Admin);
    Supplier::factory()->create(['name' => 'PT Satu', 'contact_person' => 'Ibu Ratna']);
    Supplier::factory()->create(['name' => 'PT Dua', 'contact_person' => 'Pak Asep']);

    Livewire\Livewire::test(SupplierTable::class)->set('search', 'ratna')->assertSee('PT Satu')->assertDontSee('PT Dua');
});

// ------------------------------------------------------------------ Pelanggan

test('nomor telepon pelanggan dinormalisasi dan harus unik', function () {
    loginAs(Role::Manajer);

    $this->post(route('customers.store'), ['name' => 'Budi', 'phone' => '+62 812-3456-7890'])->assertSessionHasNoErrors();
    $customer = Customer::firstWhere('name', 'Budi');
    expect($customer->phone)->toBe('081234567890');

    $this->post(route('customers.store'), ['name' => 'Budi Lain', 'phone' => '0812 3456 7890'])
        ->assertSessionHasErrors(['phone' => 'Nomor telepon sudah terdaftar untuk pelanggan lain.']);

    $this->post(route('customers.store'), ['name' => 'Salah', 'phone' => '12345'])->assertSessionHasErrors('phone');

    $this->put(route('customers.update', $customer), ['name' => 'Budi Santoso', 'phone' => '081234567890'])
        ->assertRedirect(route('customers.show', $customer));
    expect($customer->fresh()->name)->toBe('Budi Santoso');
});

test('detail pelanggan menampilkan total belanja dan riwayat transaksi', function () {
    loginAs(Role::Manajer);
    $customer = Customer::factory()->create(['points' => 7]);
    $kasir = userWithRole(Role::Kasir);
    $shift = CashShift::factory()->for($kasir)->create();

    $base = ['user_id' => $kasir->id, 'cash_shift_id' => $shift->id, 'customer_id' => $customer->id, 'payment_method' => 'cash'];
    Sale::create($base + ['invoice_number' => 'INV-A', 'gross_amount' => 75000, 'subtotal' => 75000, 'total' => 75000, 'paid_amount' => 75000]);
    Sale::create($base + ['invoice_number' => 'INV-B', 'gross_amount' => 50000, 'subtotal' => 50000, 'total' => 50000, 'paid_amount' => 50000, 'status' => SaleStatus::Voided]);

    $this->get(route('customers.show', $customer))
        ->assertOk()
        ->assertSee('Rp 75.000')
        ->assertSee('INV-A')->assertSee('INV-B')
        ->assertSee('1 transaksi');
});

test('tabel pelanggan menampilkan total belanja dan bisa diurutkan', function () {
    loginAs(Role::Admin);
    Customer::factory()->create(['name' => 'Andi']);
    Customer::factory()->create(['name' => 'Zaki']);

    Livewire\Livewire::test(CustomerTable::class)
        ->call('sortBy', 'name')->call('sortBy', 'name')
        ->assertSeeInOrder(['Zaki', 'Andi'])
        ->call('sortBy', 'total_spent')
        ->assertOk()
        ->set('search', 'and')->assertSee('Andi')->assertDontSee('Zaki');
});

test('kasir tidak bisa membuka halaman pelanggan dan supplier', function () {
    loginAs(Role::Kasir);

    $this->get(route('customers.index'))->assertForbidden();
    $this->get(route('suppliers.index'))->assertForbidden();
});
