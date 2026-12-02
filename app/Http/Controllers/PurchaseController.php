<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Http\Requests\PurchaseRequest;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pembelian bersifat final (tidak bisa diubah/dihapus) karena stok sudah bergerak.
 * Koreksi dilakukan lewat Penyesuaian Stok agar jejaknya tetap tercatat.
 */
class PurchaseController extends Controller
{
    public function index(): View
    {
        return view('purchases.index');
    }

    public function create(): View
    {
        return view('purchases.create', [
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(PurchaseRequest $request, PurchaseService $service): RedirectResponse
    {
        try {
            $purchase = $service->create($request->validated(), $request->user());
        } catch (BusinessException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('purchases.show', $purchase)
            ->with('success', "Pembelian {$purchase->purchase_number} tersimpan. Stok ".count($request->validated('items')).' produk bertambah.');
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load(['supplier', 'user:id,name', 'items.product.unit:id,name']);

        return view('purchases.show', compact('purchase'));
    }
}
