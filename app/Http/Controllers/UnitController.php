<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnitRequest;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function index(): View
    {
        return view('units.index');
    }

    public function create(): View
    {
        return view('units.form', ['unit' => new Unit]);
    }

    public function store(UnitRequest $request): RedirectResponse
    {
        $unit = Unit::create($request->validated());

        return redirect()->route('units.index')->with('success', "Satuan {$unit->name} berhasil ditambahkan.");
    }

    public function edit(Unit $unit): View
    {
        return view('units.form', compact('unit'));
    }

    public function update(UnitRequest $request, Unit $unit): RedirectResponse
    {
        $unit->update($request->validated());

        return redirect()->route('units.index')->with('success', "Satuan {$unit->name} berhasil diperbarui.");
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        if ($unit->products()->withTrashed()->exists()) {
            return back()->with('error', "Satuan {$unit->name} masih dipakai oleh produk sehingga tidak dapat dihapus.");
        }

        $unit->delete();

        return redirect()->route('units.index')->with('success', "Satuan {$unit->name} berhasil dihapus.");
    }
}
