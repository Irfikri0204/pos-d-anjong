<?php

namespace App\Http\Requests;

use App\Models\Unit;
use App\Support\ProductCode;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'sku' => $this->filled('sku') ? strtoupper(trim((string) $this->input('sku'))) : null,
            'barcode' => $this->filled('barcode') ? trim((string) $this->input('barcode')) : null,
            'name' => trim((string) $this->input('name')),
            'min_stock' => $this->filled('min_stock') ? $this->input('min_stock') : 0,
            'is_active' => $this->boolean('is_active'),
            'remove_image' => $this->boolean('remove_image'),
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('product')?->id;
        $creating = $id === null;

        return [
            'sku' => ['nullable', 'string', 'max:50', 'regex:/^[A-Z0-9\-_.]+$/', Rule::unique('products', 'sku')->ignore($id)],
            'barcode' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9\-]+$/', Rule::unique('products', 'barcode')->ignore($id), self::ean13Rule()],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')],
            'cost_price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'min_stock' => ['required', 'numeric', 'min:0', 'max:9999999999', $this->wholeNumberRule()],
            'initial_stock' => $creating
                ? ['nullable', 'numeric', 'min:0', 'max:9999999999', $this->wholeNumberRule()]
                : ['prohibited'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Barcode 13 digit angka wajib punya checksum EAN-13 yang benar (deteksi salah ketik).
     */
    public static function ean13Rule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (is_string($value) && preg_match('/^\d{13}$/', $value) && ! ProductCode::isValidEan13($value)) {
                $fail('Barcode EAN-13 tidak valid (digit terakhir/checksum salah). Periksa kembali angkanya.');
            }
        };
    }

    /**
     * Satuan non-pecahan (pcs, botol, dll.) hanya menerima bilangan bulat.
     */
    private function wholeNumberRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if ($value === null || $value === '' || ! is_numeric($value)) {
                return;
            }
            $unit = Unit::find($this->input('unit_id'));
            if ($unit && ! $unit->allow_decimal && floor((float) $value) != (float) $value) {
                $fail("Satuan {$unit->name} tidak mendukung angka pecahan.");
            }
        };
    }

    public function attributes(): array
    {
        return [
            'sku' => 'SKU',
            'barcode' => 'barcode',
            'name' => 'nama produk',
            'category_id' => 'kategori',
            'unit_id' => 'satuan',
            'cost_price' => 'harga beli',
            'selling_price' => 'harga jual',
            'min_stock' => 'stok minimum',
            'initial_stock' => 'stok awal',
            'image' => 'foto produk',
            'is_active' => 'status aktif',
        ];
    }

    public function messages(): array
    {
        return [
            'sku.unique' => 'SKU sudah dipakai produk lain (termasuk produk yang sudah dihapus).',
            'sku.regex' => 'SKU hanya boleh berisi huruf, angka, tanda minus, titik, dan garis bawah.',
            'barcode.unique' => 'Barcode sudah dipakai produk lain (termasuk produk yang sudah dihapus).',
            'barcode.regex' => 'Barcode hanya boleh berisi huruf, angka, dan tanda minus.',
            'initial_stock.prohibited' => 'Stok tidak dapat diubah dari form produk. Gunakan Pembelian atau Penyesuaian Stok.',
        ];
    }

    /**
     * Harga jual di bawah harga beli tidak diblokir, hanya diberi peringatan.
     */
    public function priceWarning(): ?string
    {
        $cost = (float) $this->input('cost_price');
        $price = (float) $this->input('selling_price');

        return $price < $cost
            ? 'Perhatian: harga jual ('.rupiah($price).') lebih rendah dari harga beli ('.rupiah($cost).'). Produk akan dijual rugi.'
            : null;
    }
}
