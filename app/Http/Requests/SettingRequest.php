<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dilindungi middleware permission:settings.manage
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'store_name' => trim((string) $this->input('store_name')),
            // Browser mengirim baris baru sebagai CRLF; samakan agar tidak terbaca sebagai perubahan.
            'receipt_footer' => trim(str_replace("\r\n", "\n", (string) $this->input('receipt_footer'))) ?: null,
            'invoice_prefix' => strtoupper(trim((string) $this->input('invoice_prefix'))),
            'tax_enabled' => $this->boolean('tax_enabled'),
            'points_enabled' => $this->boolean('points_enabled'),
            'remove_logo' => $this->boolean('remove_logo'),
        ]);
    }

    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:100'],
            'store_address' => ['nullable', 'string', 'max:255'],
            'store_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s().]+$/'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'remove_logo' => ['boolean'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
            'receipt_paper' => ['required', 'in:58,80'],
            'tax_enabled' => ['boolean'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            // PO, ADJ, dan RTN dipakai dokumen lain.
            'invoice_prefix' => ['required', 'alpha_num:ascii', 'min:2', 'max:10', 'not_in:PO,ADJ,RTN'],
            'points_enabled' => ['boolean'],
            'points_per_amount' => ['required', 'integer', 'min:100', 'max:100000000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'store_name' => 'nama toko',
            'store_address' => 'alamat',
            'store_phone' => 'telepon',
            'logo' => 'logo',
            'receipt_footer' => 'footer struk',
            'receipt_paper' => 'ukuran kertas struk',
            'tax_rate' => 'persentase PPN',
            'invoice_prefix' => 'prefix invoice',
            'points_per_amount' => 'kelipatan belanja per poin',
        ];
    }

    public function messages(): array
    {
        return [
            'store_phone.regex' => 'Format telepon tidak valid.',
            'invoice_prefix.alpha_num' => 'Prefix invoice hanya boleh berisi huruf dan angka.',
            'invoice_prefix.not_in' => 'Prefix PO, ADJ, dan RTN sudah dipakai dokumen lain.',
        ];
    }
}
