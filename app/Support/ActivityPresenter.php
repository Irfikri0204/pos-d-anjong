<?php

namespace App\Support;

use App\Enums\PaymentMethod;
use App\Models\Category;
use App\Models\Unit;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

/**
 * Ubah baris activity_log menjadi kalimat & tabel perubahan berbahasa Indonesia.
 */
class ActivityPresenter
{
    /** log_name => label modul */
    public const MODULES = [
        'autentikasi' => 'Login & Logout',
        'produk' => 'Produk',
        'kategori' => 'Kategori',
        'satuan' => 'Satuan',
        'supplier' => 'Supplier',
        'pelanggan' => 'Pelanggan',
        'pembelian' => 'Pembelian',
        'stok' => 'Penyesuaian Stok',
        'shift' => 'Shift Kasir',
        'penjualan' => 'Void & Retur',
        'user' => 'User',
        'pengaturan' => 'Pengaturan',
    ];

    private const EVENTS = ['created' => 'Tambah', 'updated' => 'Ubah', 'deleted' => 'Hapus', 'restored' => 'Pulihkan'];

    private const FIELDS = [
        'name' => 'Nama', 'code' => 'Kode', 'description' => 'Deskripsi', 'allow_decimal' => 'Qty pecahan',
        'sku' => 'SKU', 'barcode' => 'Barcode', 'category_id' => 'Kategori', 'unit_id' => 'Satuan',
        'cost_price' => 'Harga beli', 'selling_price' => 'Harga jual', 'min_stock' => 'Stok minimum', 'is_active' => 'Aktif',
        'contact_person' => 'Kontak', 'phone' => 'Telepon', 'email' => 'Email', 'address' => 'Alamat', 'role' => 'Role',
        'store_name' => 'Nama toko', 'store_address' => 'Alamat toko', 'store_phone' => 'Telepon toko', 'store_logo' => 'Logo',
        'receipt_footer' => 'Footer struk', 'receipt_paper' => 'Kertas struk (mm)', 'tax_enabled' => 'PPN aktif', 'tax_rate' => 'PPN (%)',
        'invoice_prefix' => 'Prefix invoice', 'points_enabled' => 'Poin aktif', 'points_per_amount' => 'Belanja per poin',
        // Properti tambahan
        'ip' => 'Alamat IP', 'alasan' => 'Alasan', 'total' => 'Total', 'invoice' => 'Invoice', 'refund' => 'Refund', 'metode' => 'Metode',
        'item' => 'Jumlah item', 'produk' => 'Produk dihitung', 'berselisih' => 'Produk berselisih', 'modal' => 'Modal awal',
        'kas_seharusnya' => 'Kas seharusnya', 'kas_aktual' => 'Kas aktual', 'selisih' => 'Selisih', 'baru' => 'Produk baru', 'diperbarui' => 'Produk diperbarui',
    ];

    private const MONEY = ['cost_price', 'selling_price', 'points_per_amount', 'total', 'refund', 'modal', 'kas_seharusnya', 'kas_aktual', 'selisih'];

    private const BOOLEANS = ['allow_decimal', 'is_active', 'tax_enabled', 'points_enabled'];

    private ?Collection $categories = null;

    private ?Collection $units = null;

    public function module(Activity $activity): string
    {
        return self::MODULES[$activity->log_name] ?? (string) $activity->log_name;
    }

    /**
     * "Ubah produk Teh Botol", atau deskripsi apa adanya untuk log manual (mis. "Void transaksi INV-...").
     */
    public function title(Activity $activity): string
    {
        $event = self::EVENTS[$activity->event] ?? null;

        if (! $event) {
            return $activity->description;
        }

        $name = $activity->subject?->name
            ?? data_get($activity->attribute_changes, 'attributes.name')
            ?? data_get($activity->attribute_changes, 'old.name')
            ?? '#'.$activity->subject_id;

        return "{$event} {$activity->log_name} {$name}";
    }

    /**
     * @return list<array{label: string, old: ?string, new: ?string}>
     */
    public function changes(Activity $activity): array
    {
        $new = (array) data_get($activity->attribute_changes, 'attributes', []);
        $old = (array) data_get($activity->attribute_changes, 'old', []);
        $rows = [];

        foreach (array_unique([...array_keys($old), ...array_keys($new)]) as $key) {
            $rows[] = [
                'label' => self::FIELDS[$key] ?? $key,
                'old' => array_key_exists($key, $old) ? $this->value($key, $old[$key]) : null,
                'new' => array_key_exists($key, $new) ? $this->value($key, $new[$key]) : null,
            ];
        }

        foreach ($activity->properties ?? [] as $key => $value) {
            if (is_scalar($value)) {
                $rows[] = ['label' => self::FIELDS[$key] ?? $key, 'old' => null, 'new' => $this->value($key, $value)];
            }
        }

        return $rows;
    }

    private function value(string $key, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return match (true) {
            in_array($key, self::BOOLEANS, true) => $value ? 'Ya' : 'Tidak',
            in_array($key, self::MONEY, true) => rupiah($value),
            $key === 'category_id' => ($this->categories ??= Category::pluck('name', 'id'))[$value] ?? "#{$value}",
            $key === 'unit_id' => ($this->units ??= Unit::pluck('name', 'id'))[$value] ?? "#{$value}",
            $key === 'store_logo' => basename((string) $value),
            $key === 'metode' => PaymentMethod::tryFrom((string) $value)?->label() ?? (string) $value,
            default => (string) $value,
        };
    }
}
