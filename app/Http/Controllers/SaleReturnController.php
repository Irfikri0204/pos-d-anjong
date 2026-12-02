<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Exceptions\BusinessException;
use App\Http\Requests\SaleReturnRequest;
use App\Models\CashShift;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Services\ReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleReturnController extends Controller
{
    public function index(): View
    {
        return view('returns.index');
    }

    /**
     * Form retur. Transaksi dipilih lewat ?invoice=INV-... (atau tombol "Retur" di detail transaksi).
     */
    public function create(Request $request, ReturnService $service): View
    {
        $invoice = trim((string) $request->query('invoice', ''));
        $sale = null;
        $notice = null;

        if ($invoice !== '') {
            $sale = Sale::with(['items', 'customer:id,name', 'cashier:id,name', 'cashShift', 'payments'])->firstWhere('invoice_number', strtoupper($invoice));

            if (! $sale) {
                $notice = "Transaksi {$invoice} tidak ditemukan.";
            } elseif ($request->user()->cannot('return', $sale)) {
                $notice = $sale->isVoided()
                    ? "Transaksi {$sale->invoice_number} sudah di-void sehingga tidak bisa diretur."
                    : "Semua item transaksi {$sale->invoice_number} sudah diretur.";
                $sale = null;
            }
        }

        $refundShift = $sale ? CashShift::with('user:id,name')->find($service->refundShiftId($request->user(), $sale)) : null;

        return view('returns.create', [
            'invoice' => $invoice,
            'sale' => $sale,
            'notice' => $notice,
            'refundShift' => $refundShift,
            'methods' => PaymentMethod::payable(),
            'ratio' => $sale && (float) $sale->subtotal > 0 ? (float) $sale->total / (float) $sale->subtotal : 0,
        ]);
    }

    public function store(SaleReturnRequest $request, ReturnService $service): RedirectResponse
    {
        $sale = Sale::with('items')->findOrFail($request->validated('sale_id'));
        $this->authorize('return', $sale);

        try {
            $return = $service->create(
                $sale,
                $request->validated('items'),
                PaymentMethod::from($request->validated('refund_method')),
                $request->validated('reason'),
                $request->user(),
            );
        } catch (BusinessException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('returns.show', $return)
            ->with('success', "Retur {$return->return_number} tersimpan. Refund ".rupiah($return->refund_amount).' via '.$return->refund_method->label().'.');
    }

    public function show(SaleReturn $return): View
    {
        $return->load(['sale.cashier:id,name', 'sale.customer:id,name', 'user:id,name', 'cashShift.user:id,name', 'items.saleItem', 'items.product.unit:id,name']);
        $this->authorize('view', $return->sale);

        return view('returns.show', ['return' => $return]);
    }
}
