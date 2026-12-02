<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Http\Requests\VoidSaleRequest;
use App\Models\Sale;
use App\Services\VoidService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(): View
    {
        return view('sales.index');
    }

    public function show(Sale $sale): View
    {
        $this->authorize('view', $sale);

        $sale->load([
            'items', 'payments', 'cashier:id,name', 'customer:id,name,phone,deleted_at', 'voidedBy:id,name', 'cashShift',
            'returns' => fn ($q) => $q->with(['user:id,name', 'items.saleItem:id,product_name'])->latest('id'),
        ]);

        return view('sales.show', compact('sale'));
    }

    public function void(VoidSaleRequest $request, Sale $sale, VoidService $service): RedirectResponse
    {
        $this->authorize('void', $sale);

        try {
            $service->void($sale, $request->user(), $request->validated('void_reason'));
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('sales.show', $sale)->with('success', "Transaksi {$sale->invoice_number} berhasil di-void. Stok sudah dikembalikan.");
    }
}
