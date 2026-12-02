<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'allow_decimal' => $this->boolean('allow_decimal'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('units', 'name')->ignore($this->route('unit')?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'allow_decimal' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama satuan',
            'description' => 'deskripsi',
            'allow_decimal' => 'qty pecahan',
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Nama satuan sudah dipakai.'];
    }
}
