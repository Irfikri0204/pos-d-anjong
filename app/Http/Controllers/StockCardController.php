<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kartu stok: riwayat pergerakan per produk dengan saldo berjalan.
 */
class StockCardController extends Controller
{
    public function index(): View
    {
        return view('stock-cards.index');
    }

    public function show(Request $request, int $product): View
    {
        $product = Product::withTrashed()->with(['category:id,name', 'unit:id,name'])->findOrFail($product);

        $validated = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'jenis' => ['nullable', Rule::enum(StockMovementType::class)],
        ], [], ['dari' => 'tanggal awal', 'sampai' => 'tanggal akhir', 'jenis' => 'jenis pergerakan']);

        $from = Carbon::parse($validated['dari'] ?? now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($validated['sampai'] ?? now())->endOfDay();
        $type = $validated['jenis'] ?? null;

        $inRange = $product->stockMovements()->whereBetween('created_at', [$from, $to]);

        // Saldo awal = stok setelah pergerakan terakhir sebelum periode.
        $opening = (float) ($product->stockMovements()->where('created_at', '<', $from)->latest('id')->value('stock_after') ?? 0);
        $totalIn = (float) (clone $inRange)->where('qty', '>', 0)->sum('qty');
        $totalOut = (float) abs((clone $inRange)->where('qty', '<', 0)->sum('qty'));
        $closing = round($opening + $totalIn - $totalOut, 2);

        $movements = (clone $inRange)
            ->with(['user:id,name', 'reference'])
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        return view('stock-cards.show', [
            'product' => $product,
            'movements' => $movements,
            'from' => $from,
            'to' => $to,
            'type' => $type,
            'opening' => $opening,
            'totalIn' => $totalIn,
            'totalOut' => $totalOut,
            'closing' => $closing,
            'types' => StockMovementType::cases(),
        ]);
    }
}
