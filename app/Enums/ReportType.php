<?php

namespace App\Enums;

/**
 * Jenis laporan. Value dipakai di URL: /reports/{value}.
 */
enum ReportType: string
{
    case Sales = 'penjualan';
    case Products = 'produk';
    case Categories = 'kategori';
    case Cashiers = 'kasir';
    case Profit = 'laba-kotor';
    case Stock = 'stok';
    case Purchases = 'pembelian';
    case Shifts = 'shift';

    public function label(): string
    {
        return match ($this) {
            self::Sales => 'Penjualan Harian / Bulanan',
            self::Products => 'Penjualan per Produk',
            self::Categories => 'Penjualan per Kategori',
            self::Cashiers => 'Penjualan per Kasir',
            self::Profit => 'Laba Kotor',
            self::Stock => 'Stok & Nilai Persediaan',
            self::Purchases => 'Pembelian',
            self::Shifts => 'Shift Kasir',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Sales => 'Jumlah transaksi, diskon, PPN, retur, dan penjualan bersih per hari atau bulan.',
            self::Products => 'Qty terjual, omzet, dan laba setiap produk.',
            self::Categories => 'Perbandingan omzet dan laba antar kategori.',
            self::Cashiers => 'Transaksi dan penjualan yang dilayani tiap kasir.',
            self::Profit => 'Penjualan tanpa PPN dikurangi HPP saat transaksi.',
            self::Stock => 'Posisi stok dan nilainya per tanggal tertentu.',
            self::Purchases => 'Daftar pembelian barang dari supplier.',
            self::Shifts => 'Kas seharusnya, kas aktual, dan selisih tiap shift.',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Sales => 'heroicon-o-calendar-days',
            self::Products => 'heroicon-o-cube',
            self::Categories => 'heroicon-o-tag',
            self::Cashiers => 'heroicon-o-user-group',
            self::Profit => 'heroicon-o-arrow-trending-up',
            self::Stock => 'heroicon-o-archive-box',
            self::Purchases => 'heroicon-o-truck',
            self::Shifts => 'heroicon-o-clock',
        };
    }

    /** Bisa dikelompokkan per hari / bulan. */
    public function groupable(): bool
    {
        return in_array($this, [self::Sales, self::Profit], true);
    }

    /** Laporan posisi: hanya memakai satu tanggal ("per tanggal"), bukan rentang. */
    public function isSnapshot(): bool
    {
        return $this === self::Stock;
    }

    public function note(): string
    {
        return match ($this) {
            self::Sales, self::Cashiers => 'Transaksi void tidak dihitung. Retur dikurangkan dari tanggal transaksi asalnya.',
            self::Products, self::Categories, self::Profit => 'Omzet dihitung setelah diskon dan retur, tanpa PPN. HPP memakai harga beli saat transaksi. Transaksi void tidak dihitung.',
            self::Stock => 'Nilai persediaan memakai harga beli saat ini. Produk yang sudah dihapus tidak ditampilkan.',
            self::Purchases => 'Berdasarkan tanggal pembelian.',
            self::Shifts => 'Berdasarkan tanggal shift dibuka. Kas seharusnya dan selisih terisi setelah shift ditutup.',
        };
    }
}
