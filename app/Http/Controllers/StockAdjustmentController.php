<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Http\Requests\StockAdjustmentRequest;
use App\Models\StockAdjustment;
use App\Services\StockAdjustmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockAdjustmentController extends Controller
{
    public function index(): View
    {
        return view('stock-adjustments.index');
    }

    public function create(Request $request): View
    {
        $preselected = collect((array) $request->query('produk', []))->filter(fn ($id) => is_numeric($id))->map(fn ($id) => (int) $id)->all();

        return view('stock-adjustments.create', compact('preselected'));
    }

    public function store(StockAdjustmentRequest $request, StockAdjustmentService $service): RedirectResponse
    {
        try {
            $adjustments = $service->create($request->validated('items'), $request->user(), $request->validated('notes'));
        } catch (BusinessException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $number = $adjustments->first()->adjustment_number;
        $changed = $adjustments->filter(fn ($a) => (float) $a->difference != 0)->count();

        return redirect()->route('stock-adjustments.show', $number)
            ->with('success', "Penyesuaian {$number} tersimpan: {$changed} dari {$adjustments->count()} produk berubah stoknya.");
    }

    public function show(string $number): View
    {
        $adjustments = StockAdjustment::with(['product.unit:id,name', 'user:id,name'])
            ->where('adjustment_number', $number)
            ->orderBy('id')
            ->get();

        abort_if($adjustments->isEmpty(), 404);

        $first = $adjustments->first();

        // Nilai selisih dihitung dengan harga beli saat ini (perkiraan nilai kerugian/kelebihan).
        $valueDifference = $adjustments->sum(fn ($a) => (float) $a->difference * (float) $a->product->cost_price);

        return view('stock-adjustments.show', compact('adjustments', 'first', 'number', 'valueDifference'));
    }
}
