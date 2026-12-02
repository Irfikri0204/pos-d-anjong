<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'phone' => Customer::normalizePhone($this->input('phone')),
        ]);
    }

    /**
     * Dipakai juga oleh form tambah pelanggan cepat di layar kasir.
     */
    public static function rulesFor(?int $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            // unique tanpa filter deleted_at: nomor milik pelanggan terhapus tetap terkunci (index DB unik).
            'phone' => ['required', 'string', 'regex:/^0[0-9]{8,14}$/', Rule::unique('customers', 'phone')->ignore($ignoreId)],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function rules(): array
    {
        return self::rulesFor($this->route('customer')?->id);
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama pelanggan',
            'phone' => 'nomor telepon',
            'address' => 'alamat',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.unique' => 'Nomor telepon sudah terdaftar untuk pelanggan lain.',
            'phone.regex' => 'Nomor telepon harus diawali 0 (atau +62) dan berisi 9–15 digit.',
        ];
    }
}
