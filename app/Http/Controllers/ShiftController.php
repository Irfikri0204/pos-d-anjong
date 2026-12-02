<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Http\Requests\CloseShiftRequest;
use App\Http\Requests\OpenShiftRequest;
use App\Models\CashShift;
use App\Services\SettingService;
use App\Services\ShiftService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ShiftController extends Controller
{
    public function __construct(private ShiftService $shifts) {}

    public function index(): View
    {
        return view('shifts.index');
    }

    public function create(Request $request): View|RedirectResponse
    {
        $open = CashShift::where('user_id', $request->user()->id)->open()->first();

        if ($open) {
            return redirect()->route('shifts.show', $open)->with('info', 'Anda sudah memiliki shift yang terbuka.');
        }

        $lastClosing = CashShift::where('user_id', $request->user()->id)->whereNotNull('actual_cash')->latest('closed_at')->value('actual_cash');

        return view('shifts.create', compact('lastClosing'));
    }

    public function store(OpenShiftRequest $request): RedirectResponse
    {
        try {
            $this->shifts->open($request->user(), (float) $request->validated('opening_cash'), $request->validated('opening_note'));
        } catch (BusinessException $e) {
            return redirect()->route('shifts.index')->with('error', $e->getMessage());
        }

        $target = $request->user()->can('pos.access') ? route('pos.index') : route('shifts.index');

        return redirect($target)->with('success', 'Shift dibuka dengan modal '.rupiah($request->validated('opening_cash')).'. Selamat bertugas!');
    }

    public function show(CashShift $shift): View
    {
        $this->authorize('view', $shift);

        $shift->load('user:id,name');

        $sales = $shift->sales()->with(['customer:id,name', 'payments'])->latest('id')->paginate(20);

        return view('shifts.show', [
            'shift' => $shift,
            'summary' => $this->shifts->summary($shift),
            'sales' => $sales,
        ]);
    }

    public function edit(CashShift $shift): View
    {
        $this->authorize('close', $shift);

        $shift->load('user:id,name');

        return view('shifts.close', [
            'shift' => $shift,
            'summary' => $this->shifts->summary($shift),
            'heldCarts' => $shift->user->heldCarts()->count(),
        ]);
    }

    public function update(CloseShiftRequest $request, CashShift $shift): RedirectResponse
    {
        $this->authorize('close', $shift);

        try {
            $shift = $this->shifts->close($shift, (float) $request->validated('actual_cash'), $request->validated('closing_note'));
        } catch (BusinessException $e) {
            return redirect()->route('shifts.show', $shift)->with('error', $e->getMessage());
        }

        $diff = (float) $shift->difference;
        $message = 'Shift ditutup. '.($diff == 0 ? 'Kas sesuai.' : ($diff > 0 ? 'Kas lebih '.rupiah($diff).'.' : 'Kas kurang '.rupiah(abs($diff)).'.'));

        return redirect()->route('shifts.show', $shift)->with($diff == 0 ? 'success' : 'warning', $message);
    }

    public function report(CashShift $shift): Response
    {
        $this->authorize('view', $shift);

        $shift->load('user:id,name');

        $pdf = Pdf::loadView('shifts.report-pdf', [
            'shift' => $shift,
            'summary' => $this->shifts->summary($shift),
            'sales' => $shift->sales()->with('payments')->orderBy('id')->get(),
            'store' => app(SettingService::class)->all(),
        ])->setPaper('a4');

        return $pdf->stream('laporan-shift-'.$shift->id.'.pdf');
    }
}
