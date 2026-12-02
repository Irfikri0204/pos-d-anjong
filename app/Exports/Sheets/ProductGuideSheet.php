<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProductGuideSheet implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function array(): array
    {
        return [
            ['SKU', 'Tidak', 'Kosongkan untuk dibuat otomatis (KODEKATEGORI-0001). Jika SKU sudah ada, data produk tersebut DIPERBARUI.'],
            ['Barcode', 'Tidak', 'Kosongkan untuk EAN-13 otomatis. Barcode 13 digit harus memiliki checksum EAN-13 yang benar.'],
            ['Nama Produk', 'Ya', 'Maksimal 255 karakter.'],
            ['Kategori', 'Ya', 'Nama atau kode kategori yang sudah terdaftar (lihat sheet "Kategori").'],
            ['Satuan', 'Ya', 'Nama satuan yang sudah terdaftar (lihat sheet "Satuan").'],
            ['Harga Beli', 'Ya', 'Angka tanpa "Rp", mis. 5000 atau 5.000.'],
            ['Harga Jual', 'Ya', 'Angka tanpa "Rp". Boleh lebih rendah dari harga beli (akan diberi peringatan).'],
            ['Stok', 'Tidak', 'Stok awal, HANYA dipakai untuk produk baru. Untuk produk yang sudah ada, kolom ini diabaikan (ubah stok lewat Pembelian / Penyesuaian Stok).'],
            ['Stok Minimum', 'Tidak', 'Default 0. Notifikasi stok menipis muncul bila stok <= angka ini.'],
            ['Aktif', 'Tidak', 'Ya / Tidak. Default Ya.'],
            ['', '', ''],
            ['Catatan', '', 'Jika ada satu baris saja yang salah, tidak ada data yang disimpan. Perbaiki baris yang disebutkan lalu import ulang.'],
        ];
    }

    public function headings(): array
    {
        return ['Kolom', 'Wajib', 'Keterangan'];
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => ['font' => ['bold' => true]],
            'A' => ['font' => ['bold' => true]],
        ];
    }

    public function title(): string
    {
        return 'Panduan';
    }
}
