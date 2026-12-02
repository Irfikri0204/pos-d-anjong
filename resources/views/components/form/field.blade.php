@props(['name', 'label', 'required' => false, 'hint' => null])

<div {{ $attributes }}>
    <label for="{{ $name }}" class="form-label">
        {{ $label }}
        @if ($required)
            <span class="text-red-600">*</span>
        @endif
    </label>

    {{ $slot }}

    @if ($hint)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>
