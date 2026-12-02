<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Struk thermal 58/80 mm, dicetak lewat window.print().
 */
class ReceiptController extends Controller
{
    public function show(Request $request, Sale $sale): View
    {
        $this->authorize('reprint', $sale);

        $sale->load(['items', 'payments', 'cashier:id,name', 'customer:id,name,points']);

        $paper = in_array($request->query('kertas'), ['58', '80'], true) ? $request->query('kertas') : (string) setting('receipt_paper', '80');

        return view('sales.receipt', [
            'sale' => $sale,
            'paper' => $paper,
            'autoPrint' => $request->boolean('print'),
            'store' => app(SettingService::class)->all(),
        ]);
    }
}
