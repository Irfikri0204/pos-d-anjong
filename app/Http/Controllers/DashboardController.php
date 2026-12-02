<?php

namespace App\Http\Controllers;

use App\Models\CashShift;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\ReportService;
use App\Services\ShiftService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private ReportService $reports, private ShiftService $shifts) {}

    /**
     * Admin/Manajer melihat ringkasan toko; kasir hanya data shift miliknya.
     */
    public function __invoke(Request $request): View
    {
        return $request->user()->can('reports.view') ? $this->store($request->user()) : $this->cashier($request->user());
    }

    private function store(User $user): View
    {
        $today = $this->reports->summary(now()->startOfDay(), now()->endOfDay());
        $yesterday = $this->reports->summary(now()->subDay()->startOfDay(), now()->subDay()->endOfDay());

        return view('dashboard.store', [
            'user' => $user,
            'today' => $today,
            'yesterday' => $yesterday,
            'lowStock' => Product::active()->lowStock()->count(),
            'series' => $this->reports->dailySeries(30),
            'topProducts' => $this->reports->topProducts(now()->subDays(29)->startOfDay(), now()->endOfDay()),
            'latestSales' => Sale::with(['cashier:id,name', 'customer:id,name,deleted_at'])->latest('id')->limit(5)->get(),
        ]);
    }

    private function cashier(User $user): View
    {
        $shift = CashShift::where('user_id', $user->id)->open()->first();

        return view('dashboard.cashier', [
            'user' => $user,
            'shift' => $shift,
            'summary' => $shift ? $this->shifts->summary($shift) : null,
            'heldCarts' => $user->heldCarts()->count(),
            'latestSales' => $shift
                ? $shift->sales()->with(['cashier:id,name', 'customer:id,name,deleted_at'])->latest('id')->limit(5)->get()
                : collect(),
        ]);
    }
}
