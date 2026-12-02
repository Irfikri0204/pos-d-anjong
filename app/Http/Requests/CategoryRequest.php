<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dilindungi middleware permission di route
    }

    protected function prepareForValidation(): void
    {
        $name = trim((string) $this->input('name'));
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $this->input('code')));

        // Kode kosong: ambil 3 huruf pertama dari nama.
        if ($code === '' && $name !== '') {
            $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($name)), 0, 3));
        }

        $this->merge(['name' => $name, 'code' => $code]);
    }

    public function rules(): array
    {
        $id = $this->route('category')?->id;

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($id)],
            'code' => ['required', 'alpha_num:ascii', 'min:2', 'max:10', Rule::unique('categories', 'code')->ignore($id)],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama kategori',
            'code' => 'kode kategori',
            'description' => 'deskripsi',
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Nama kategori sudah dipakai.',
            'code.unique' => 'Kode kategori sudah dipakai kategori lain.',
        ];
    }
}
