<?php

namespace App\Http\Controllers;

use App\Models\CashShift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    /**
     * Layar kasir. Kasir wajib membuka shift terlebih dahulu.
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        if (! CashShift::where('user_id', $request->user()->id)->open()->exists()) {
            return redirect()->route('shifts.create')->with('info', 'Buka shift terlebih dahulu sebelum mulai bertransaksi.');
        }

        return view('pos.index');
    }
}
