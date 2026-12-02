<?php

/*
|--------------------------------------------------------------------------
| Menu Sidebar
|--------------------------------------------------------------------------
| - "permission": string atau array (cukup salah satu yang dimiliki user).
| - "active": pola nama route untuk highlight menu aktif.
| - Item hanya ditampilkan bila route-nya terdaftar DAN user punya izin.
*/

return [
    [
        'group' => null,
        'items' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'heroicon-o-home', 'permission' => 'dashboard.view', 'active' => 'dashboard'],
        ],
    ],
    [
        'group' => 'Kasir',
        'items' => [
            ['label' => 'Layar Kasir', 'route' => 'pos.index', 'icon' => 'heroicon-o-shopping-cart', 'permission' => 'pos.access', 'active' => 'pos.*'],
            ['label' => 'Shift Kasir', 'route' => 'shifts.index', 'icon' => 'heroicon-o-clock', 'permission' => ['shifts.operate', 'shifts.view-all'], 'active' => 'shifts.*'],
        ],
    ],
    [
        'group' => 'Transaksi',
        'items' => [
            ['label' => 'Riwayat Penjualan', 'route' => 'sales.index', 'icon' => 'heroicon-o-receipt-percent', 'permission' => ['sales.view-own', 'sales.view-all'], 'active' => 'sales.*'],
            ['label' => 'Retur Penjualan', 'route' => 'returns.index', 'icon' => 'heroicon-o-arrow-uturn-left', 'permission' => 'sales.return', 'active' => 'returns.*'],
        ],
    ],
    [
        'group' => 'Master Data',
        'items' => [
            ['label' => 'Produk', 'route' => 'products.index', 'icon' => 'heroicon-o-cube', 'permission' => 'products.view', 'active' => 'products.*'],
            ['label' => 'Kategori', 'route' => 'categories.index', 'icon' => 'heroicon-o-tag', 'permission' => 'categories.manage', 'active' => 'categories.*'],
            ['label' => 'Satuan', 'route' => 'units.index', 'icon' => 'heroicon-o-scale', 'permission' => 'units.manage', 'active' => 'units.*'],
            ['label' => 'Supplier', 'route' => 'suppliers.index', 'icon' => 'heroicon-o-truck', 'permission' => 'suppliers.manage', 'active' => 'suppliers.*'],
            ['label' => 'Pelanggan', 'route' => 'customers.index', 'icon' => 'heroicon-o-users', 'permission' => 'customers.manage', 'active' => 'customers.*'],
        ],
    ],
    [
        'group' => 'Inventori',
        'items' => [
            ['label' => 'Pembelian', 'route' => 'purchases.index', 'icon' => 'heroicon-o-inbox-arrow-down', 'permission' => 'purchases.manage', 'active' => 'purchases.*'],
            ['label' => 'Penyesuaian Stok', 'route' => 'stock-adjustments.index', 'icon' => 'heroicon-o-adjustments-horizontal', 'permission' => 'stock-adjustments.manage', 'active' => 'stock-adjustments.*'],
            ['label' => 'Kartu Stok', 'route' => 'stock-cards.index', 'icon' => 'heroicon-o-clipboard-document-list', 'permission' => 'stock-card.view', 'active' => 'stock-cards.*'],
        ],
    ],
    [
        'group' => 'Laporan',
        'items' => [
            ['label' => 'Laporan', 'route' => 'reports.index', 'icon' => 'heroicon-o-chart-bar', 'permission' => 'reports.view', 'active' => 'reports.*'],
        ],
    ],
    [
        'group' => 'Administrasi',
        'items' => [
            ['label' => 'Pengaturan Toko', 'route' => 'settings.edit', 'icon' => 'heroicon-o-cog-6-tooth', 'permission' => 'settings.manage', 'active' => 'settings.*'],
            ['label' => 'Manajemen User', 'route' => 'users.index', 'icon' => 'heroicon-o-user-group', 'permission' => 'users.manage', 'active' => 'users.*'],
            ['label' => 'Log Aktivitas', 'route' => 'activity-logs.index', 'icon' => 'heroicon-o-document-text', 'permission' => 'activity-log.view', 'active' => 'activity-logs.*'],
        ],
    ],
];
