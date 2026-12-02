<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(): View
    {
        return view('customers.index');
    }

    public function create(): View
    {
        return view('customers.form', ['customer' => new Customer]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $customer = Customer::create($request->validated());

        return redirect()->route('customers.show', $customer)->with('success', "Pelanggan {$customer->name} berhasil ditambahkan.");
    }

    public function show(Customer $customer): View
    {
        $customer = Customer::withTotalSpent()
            ->withCount(['sales as transactions_count' => fn ($q) => $q->valid()])
            ->findOrFail($customer->id);

        $sales = $customer->sales()
            ->with('user:id,name')
            ->latest()
            ->paginate(10);

        return view('customers.show', compact('customer', 'sales'));
    }

    public function edit(Customer $customer): View
    {
        return view('customers.form', compact('customer'));
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()->route('customers.show', $customer)->with('success', "Data pelanggan {$customer->name} berhasil diperbarui.");
    }

    /**
     * Soft delete: riwayat transaksi pelanggan tetap utuh.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return redirect()->route('customers.index')->with('success', "Pelanggan {$customer->name} berhasil dihapus.");
    }
}
