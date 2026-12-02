<?php

namespace App\Enums;

/**
 * Daftar seluruh permission aplikasi.
 * Route dilindungi dengan middleware "permission:<value>".
 */
enum Permission: string
{
    // Umum
    case DashboardView = 'dashboard.view';

    // Master data
    case CategoriesManage = 'categories.manage';
    case UnitsManage = 'units.manage';
    case ProductsView = 'products.view';
    case ProductsManage = 'products.manage';
    case SuppliersManage = 'suppliers.manage';
    case CustomersManage = 'customers.manage';
    case CustomersQuickCreate = 'customers.quick-create';
    case MasterDataDelete = 'master-data.delete';

    // Inventori
    case PurchasesManage = 'purchases.manage';
    case StockAdjustmentsManage = 'stock-adjustments.manage';
    case StockCardView = 'stock-card.view';

    // Kasir & shift
    case PosAccess = 'pos.access';
    case ShiftsOperate = 'shifts.operate';
    case ShiftsViewAll = 'shifts.view-all';

    // Transaksi penjualan
    case SalesViewOwn = 'sales.view-own';
    case SalesViewAll = 'sales.view-all';
    case SalesReprint = 'sales.reprint';
    case SalesVoid = 'sales.void';
    case SalesReturn = 'sales.return';

    // Laporan
    case ReportsView = 'reports.view';

    // Administrasi
    case SettingsManage = 'settings.manage';
    case UsersManage = 'users.manage';
    case ActivityLogView = 'activity-log.view';

    public function label(): string
    {
        return match ($this) {
            self::DashboardView => 'Lihat dashboard',
            self::CategoriesManage => 'Kelola kategori',
            self::UnitsManage => 'Kelola satuan',
            self::ProductsView => 'Lihat produk',
            self::ProductsManage => 'Kelola produk',
            self::SuppliersManage => 'Kelola supplier',
            self::CustomersManage => 'Kelola pelanggan',
            self::CustomersQuickCreate => 'Tambah pelanggan cepat (POS)',
            self::MasterDataDelete => 'Hapus data master',
            self::PurchasesManage => 'Kelola pembelian',
            self::StockAdjustmentsManage => 'Kelola penyesuaian stok',
            self::StockCardView => 'Lihat kartu stok',
            self::PosAccess => 'Akses layar kasir',
            self::ShiftsOperate => 'Buka/tutup shift',
            self::ShiftsViewAll => 'Lihat semua shift',
            self::SalesViewOwn => 'Lihat transaksi sendiri',
            self::SalesViewAll => 'Lihat semua transaksi',
            self::SalesReprint => 'Cetak ulang struk',
            self::SalesVoid => 'Void transaksi',
            self::SalesReturn => 'Retur penjualan',
            self::ReportsView => 'Lihat laporan',
            self::SettingsManage => 'Kelola pengaturan',
            self::UsersManage => 'Kelola user',
            self::ActivityLogView => 'Lihat log aktivitas',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
