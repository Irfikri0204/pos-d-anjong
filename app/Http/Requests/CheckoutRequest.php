<?php

namespace App\Http\Requests;

use App\Enums\DiscountType;
use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Aturan validasi checkout. Dipakai CheckoutService (dipanggil dari layar kasir Livewire),
 * sehingga validasi tetap berlaku dari pintu mana pun checkout dilakukan.
 */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return self::rulesFor();
    }

    public static function rulesFor(): array
    {
        $methods = array_map(fn (PaymentMethod $m) => $m->value, PaymentMethod::payable());

        return [
            'items' => ['required', 'array', 'min:1', 'max:300'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'items.*.discount_type' => ['nullable', Rule::enum(DiscountType::class)],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'discount_type' => ['nullable', Rule::enum(DiscountType::class)],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'payments' => ['present', 'array', 'max:6'],
            'payments.*.method' => ['required', Rule::in($methods)],
            'payments.*.amount' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'payments.*.reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'held_cart_id' => ['nullable', 'integer'],
        ];
    }

    public static function messagesFor(): array
    {
        return [
            'items.required' => 'Keranjang masih kosong.',
            'items.*.qty.gt' => 'Qty harus lebih dari 0.',
            'payments.*.method.in' => 'Metode pembayaran tidak valid.',
        ];
    }

    public static function attributesFor(): array
    {
        return [
            'items' => 'keranjang',
            'items.*.qty' => 'qty',
            'items.*.discount_value' => 'diskon item',
            'customer_id' => 'pelanggan',
            'discount_value' => 'diskon transaksi',
            'payments' => 'pembayaran',
            'payments.*.method' => 'metode pembayaran',
            'payments.*.amount' => 'nominal pembayaran',
            'payments.*.reference' => 'no. referensi',
            'notes' => 'catatan',
        ];
    }

    public function messages(): array
    {
        return self::messagesFor();
    }

    public function attributes(): array
    {
        return self::attributesFor();
    }
}
