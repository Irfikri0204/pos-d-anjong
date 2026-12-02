<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingRequest;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(SettingService $settings): View
    {
        return view('settings.edit', ['settings' => $settings->all()]);
    }

    public function update(SettingRequest $request, SettingService $settings): RedirectResponse
    {
        $old = $settings->all();
        $values = Arr::except($request->validated(), ['logo', 'remove_logo']);

        if ($request->hasFile('logo')) {
            $values['store_logo'] = $request->file('logo')->store('settings', 'public');
        } elseif ($request->boolean('remove_logo')) {
            $values['store_logo'] = null;
        }

        $settings->set($values);

        if ($old['store_logo'] && array_key_exists('store_logo', $values)) {
            Storage::disk('public')->delete($old['store_logo']);
        }

        // Catat hanya pengaturan yang benar-benar berubah.
        $new = $settings->all();
        $changed = array_keys(array_filter($new, fn ($value, $key) => $value !== $old[$key], ARRAY_FILTER_USE_BOTH));

        if ($changed) {
            activity('pengaturan')->causedBy($request->user())
                ->withChanges(['attributes' => Arr::only($new, $changed), 'old' => Arr::only($old, $changed)])
                ->log('Ubah pengaturan toko');
        }

        return redirect()->route('settings.edit')->with('success', 'Pengaturan berhasil disimpan.');
    }
}
