<?php

namespace App\Services;

use App\Enums\ReportType;
use App\Enums\SaleStatus;
use App\Enums\ShiftStatus;
use App\Support\Report;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sumber tunggal angka dashboard & laporan.
 *
 * Definisi:
 * - Transaksi void tidak pernah dihitung.
 * - Retur dikurangkan dari tanggal transaksi asalnya (sales.returned_amount, sale_items.returned_qty).
 * - Penjualan bersih = total - retur (termasuk PPN, sesuai uang yang diterima).
 * - Omzet (dasar laba) = penjualan bersih TANPA PPN.
 * - Laba kotor = omzet - HPP (harga beli saat transaksi x qty yang tidak diretur).
 */
class ReportService
{
    /** Omzet per transaksi: porsi tanpa PPN dari (total - retur). */
    private const SALE_REVENUE = 'COALESCE((s.total - s.returned_amount) * (s.subtotal - s.discount_amount) / NULLIF(s.total, 0), 0)';

    /** Omzet per item: diskon transaksi dibagi proporsional, qty yang diretur dikeluarkan. */
    private const ITEM_REVENUE = 'COALESCE(si.subtotal * (s.subtotal - s.discount_amount) / NULLIF(s.subtotal, 0) * (si.qty - si.returned_qty) / si.qty, 0)';

    private const ITEM_COST = 'si.cost_price * (si.qty - si.returned_qty)';

    public function build(ReportType $type, Carbon $from, Carbon $to, string $group = 'hari'): Report
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();

        [$columns, $rows, $totals] = match ($type) {
            ReportType::Sales => $this->sales($from, $to, $group),
            ReportType::Products => $this->products($from, $to),
            ReportType::Categories => $this->categories($from, $to),
            ReportType::Cashiers => $this->cashiers($from, $to),
            ReportType::Profit => $this->profit($from, $to, $group),
            ReportType::Stock => $this->stock($to),
            ReportType::Purchases => $this->purchases($from, $to),
            ReportType::Shifts => $this->shifts($from, $to),
        };

        return new Report($type, $from, $to, $columns, $rows, $totals);
    }

    // =================================================================== Dashboard

    /**
     * @return array{transactions: int, net_sales: float, revenue: float, cost: float, profit: float}
     */
    public function summary(Carbon $from, Carbon $to): array
    {
        $row = $this->salesWithCost($from, $to)
            ->selectRaw('COUNT(*) as transactions, COALESCE(SUM(s.total - s.returned_amount), 0) as net_sales')
            ->selectRaw('COALESCE(SUM('.self::SALE_REVENUE.'), 0) as revenue, COALESCE(SUM(c.cost), 0) as cost')
            ->first();

        return [
            'transactions' => (int) $row->transactions,
            'net_sales' => (float) $row->net_sales,
            'revenue' => round((float) $row->revenue, 2),
            'cost' => round((float) $row->cost, 2),
            'profit' => round((float) $row->revenue - (float) $row->cost, 2),
        ];
    }

    /**
     * Penjualan bersih per hari untuk N hari terakhir (hari tanpa transaksi = 0).
     *
     * @return list<array{date: string, label: string, total: float, transactions: int}>
     */
    public function dailySeries(int $days): array
    {
        $start = now()->subDays($days - 1)->startOfDay();

        $rows = $this->validSales($start, now()->endOfDay())
            ->selectRaw('DATE(s.created_at) as day, SUM(s.total - s.returned_amount) as total, COUNT(*) as transactions')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        return collect(range(0, $days - 1))->map(function (int $i) use ($start, $rows) {
            $date = $start->copy()->addDays($i);
            $row = $rows[$date->toDateString()] ?? null;

            return [
                'date' => $date->toDateString(),
                'label' => $date->translatedFormat('j M'),
                'total' => (float) ($row->total ?? 0),
                'transactions' => (int) ($row->transactions ?? 0),
            ];
        })->all();
    }

    /**
     * @return Collection<int, object{name: string, unit: string, qty: float, revenue: float}>
     */
    public function topProducts(Carbon $from, Carbon $to, int $limit = 10): Collection
    {
        return $this->validItems($from, $to)
            ->selectRaw('si.product_id, MAX(si.product_name) as name, MAX(si.unit_name) as unit')
            ->selectRaw('SUM(si.qty - si.returned_qty) as qty, SUM('.self::ITEM_REVENUE.') as revenue')
            ->groupBy('si.product_id')
            ->having('qty', '>', 0)
            ->orderByDesc('qty')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get()
            ->map(fn (object $r) => (object) ['name' => $r->name, 'unit' => $r->unit, 'qty' => (float) $r->qty, 'revenue' => round((float) $r->revenue)]);
    }

    // =================================================================== Laporan

    private function sales(Carbon $from, Carbon $to, string $group): array
    {
        $rows = $this->validSales($from, $to)
            ->selectRaw($this->periodExpression($group).' as period, COUNT(*) as transactions')
            ->selectRaw('SUM(s.gross_amount) as gross, SUM(s.item_discount_total + s.discount_amount) as discount')
            ->selectRaw('SUM(s.tax_amount) as tax, SUM(s.total) as total, SUM(s.returned_amount) as returned')
            ->selectRaw('SUM(s.total - s.returned_amount) as net')
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return $this->result([
            $this->periodColumn($group),
            ['transactions', 'Transaksi', 'int', true],
            ['gross', 'Penjualan Kotor', 'money', true],
            ['discount', 'Diskon', 'money', true],
            ['tax', 'PPN', 'money', true],
            ['total', 'Total', 'money', true],
            ['returned', 'Retur', 'money', true],
            ['net', 'Penjualan Bersih', 'money', true],
        ], $rows);
    }

    private function products(Carbon $from, Carbon $to): array
    {
        $rows = $this->validItems($from, $to)
            ->join('products as p', 'p.id', '=', 'si.product_id')
            ->join('categories as cat', 'cat.id', '=', 'p.category_id')
            ->selectRaw('si.product_id, MAX(p.sku) as sku, MAX(p.name) as name, MAX(cat.name) as category, MAX(si.unit_name) as unit')
            ->selectRaw('SUM(si.qty - si.returned_qty) as qty, SUM('.self::ITEM_REVENUE.') as revenue, SUM('.self::ITEM_COST.') as cost')
            ->groupBy('si.product_id')
            ->orderByDesc('revenue')
            ->get();

        return $this->withProfit([
            ['sku', 'SKU', 'text', false],
            ['name', 'Produk', 'text', false],
            ['category', 'Kategori', 'text', false],
            ['qty', 'Qty Terjual', 'qty', false], // satuan berbeda-beda, tidak dijumlahkan
            ['unit', 'Satuan', 'text', false],
        ], $rows);
    }

    private function categories(Carbon $from, Carbon $to): array
    {
        $rows = $this->validItems($from, $to)
            ->join('products as p', 'p.id', '=', 'si.product_id')
            ->join('categories as cat', 'cat.id', '=', 'p.category_id')
            ->selectRaw('cat.id, MAX(cat.name) as name, COUNT(DISTINCT si.product_id) as products, COUNT(DISTINCT si.sale_id) as transactions')
            ->selectRaw('SUM('.self::ITEM_REVENUE.') as revenue, SUM('.self::ITEM_COST.') as cost')
            ->groupBy('cat.id')
            ->orderByDesc('revenue')
            ->get();

        return $this->withProfit([
            ['name', 'Kategori', 'text', false],
            ['products', 'Produk Terjual', 'int', true],
            ['transactions', 'Transaksi', 'int', false], // satu transaksi bisa berisi beberapa kategori
        ], $rows);
    }

    private function cashiers(Carbon $from, Carbon $to): array
    {
        $rows = $this->validSales($from, $to)
            ->join('users as u', 'u.id', '=', 's.user_id')
            ->selectRaw('s.user_id, MAX(u.name) as name, COUNT(*) as transactions, SUM(s.total) as total')
            ->selectRaw('SUM(s.returned_amount) as returned, SUM(s.total - s.returned_amount) as net')
            ->selectRaw('SUM(s.total - s.returned_amount) / COUNT(*) as average')
            ->groupBy('s.user_id')
            ->orderByDesc('net')
            ->get();

        [$columns, $data, $totals] = $this->result([
            ['name', 'Kasir', 'text', false],
            ['transactions', 'Transaksi', 'int', true],
            ['total', 'Total', 'money', true],
            ['returned', 'Retur', 'money', true],
            ['net', 'Penjualan Bersih', 'money', true],
            ['average', 'Rata-rata / Transaksi', 'money', false],
        ], $rows);

        $totals['average'] = $totals['transactions'] > 0 ? $totals['net'] / $totals['transactions'] : null;

        return [$columns, $data, $totals];
    }

    private function profit(Carbon $from, Carbon $to, string $group): array
    {
        $rows = $this->salesWithCost($from, $to)
            ->selectRaw($this->periodExpression($group).' as period, COUNT(*) as transactions')
            ->selectRaw('SUM('.self::SALE_REVENUE.') as revenue, SUM(COALESCE(c.cost, 0)) as cost')
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return $this->withProfit([
            $this->periodColumn($group),
            ['transactions', 'Transaksi', 'int', true],
        ], $rows);
    }

    /**
     * Posisi stok per akhir tanggal = stok sekarang dikurangi semua pergerakan sesudah tanggal itu.
     */
    private function stock(Carbon $to): array
    {
        $later = DB::table('stock_movements')
            ->where('created_at', '>', $to)
            ->groupBy('product_id')
            ->selectRaw('product_id, SUM(qty) as qty');

        $rows = DB::table('products as p')
            ->join('categories as cat', 'cat.id', '=', 'p.category_id')
            ->join('units as u', 'u.id', '=', 'p.unit_id')
            ->leftJoinSub($later, 'later', 'later.product_id', '=', 'p.id')
            ->whereNull('p.deleted_at')
            ->where('p.created_at', '<=', $to)
            ->selectRaw('p.sku, p.name, cat.name as category, u.name as unit, p.min_stock, p.cost_price, p.selling_price')
            ->selectRaw('p.stock - COALESCE(later.qty, 0) as stock')
            ->selectRaw('(p.stock - COALESCE(later.qty, 0)) * p.cost_price as stock_value')
            ->selectRaw('(p.stock - COALESCE(later.qty, 0)) * p.selling_price as retail_value')
            ->orderBy('cat.name')
            ->orderBy('p.name')
            ->get();

        return $this->result([
            ['sku', 'SKU', 'text', false],
            ['name', 'Produk', 'text', false],
            ['category', 'Kategori', 'text', false],
            ['stock', 'Stok', 'qty', false],
            ['unit', 'Satuan', 'text', false],
            ['min_stock', 'Stok Min.', 'qty', false],
            ['cost_price', 'Harga Beli', 'money', false],
            ['stock_value', 'Nilai Persediaan', 'money', true],
            ['retail_value', 'Nilai Jual', 'money', true],
        ], $rows);
    }

    private function purchases(Carbon $from, Carbon $to): array
    {
        $rows = DB::table('purchases as pu')
            ->join('suppliers as sup', 'sup.id', '=', 'pu.supplier_id')
            ->join('users as u', 'u.id', '=', 'pu.user_id')
            ->whereBetween('pu.purchase_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('pu.purchase_date, pu.purchase_number, sup.name as supplier, pu.reference_number, u.name as user, pu.total')
            ->selectRaw('(SELECT COUNT(*) FROM purchase_items pi WHERE pi.purchase_id = pu.id) as items')
            ->orderBy('pu.purchase_date')
            ->orderBy('pu.id')
            ->get();

        return $this->result([
            ['purchase_date', 'Tanggal', 'date', false],
            ['purchase_number', 'No. Pembelian', 'text', false],
            ['supplier', 'Supplier', 'text', false],
            ['reference_number', 'No. Faktur', 'text', false],
            ['user', 'Dicatat Oleh', 'text', false],
            ['items', 'Item', 'int', true],
            ['total', 'Total', 'money', true],
        ], $rows);
    }

    private function shifts(Carbon $from, Carbon $to): array
    {
        $sales = DB::table('sales')
            ->where('status', '!=', SaleStatus::Voided->value)
            ->groupBy('cash_shift_id')
            ->selectRaw('cash_shift_id, COUNT(*) as transactions, SUM(total) as total');

        $rows = DB::table('cash_shifts as cs')
            ->join('users as u', 'u.id', '=', 'cs.user_id')
            ->leftJoinSub($sales, 'sl', 'sl.cash_shift_id', '=', 'cs.id')
            ->whereBetween('cs.opened_at', [$from, $to])
            ->selectRaw('cs.opened_at, cs.closed_at, cs.status, u.name, cs.opening_cash, cs.expected_cash, cs.actual_cash, cs.difference')
            ->selectRaw('COALESCE(sl.transactions, 0) as transactions, COALESCE(sl.total, 0) as total')
            ->orderBy('cs.opened_at')
            ->get()
            ->each(fn (object $r) => $r->status = $r->status === ShiftStatus::Open->value ? 'Terbuka' : 'Ditutup');

        return $this->result([
            ['opened_at', 'Dibuka', 'datetime', false],
            ['closed_at', 'Ditutup', 'datetime', false],
            ['name', 'Kasir', 'text', false],
            ['status', 'Status', 'text', false],
            ['transactions', 'Transaksi', 'int', true],
            ['total', 'Penjualan', 'money', true],
            ['opening_cash', 'Modal', 'money', false],
            ['expected_cash', 'Kas Seharusnya', 'money', true],
            ['actual_cash', 'Kas Aktual', 'money', true],
            ['difference', 'Selisih', 'money', true],
        ], $rows);
    }

    // =================================================================== Helper

    private function validSales(Carbon $from, Carbon $to): Builder
    {
        return DB::table('sales as s')
            ->where('s.status', '!=', SaleStatus::Voided->value)
            ->whereBetween('s.created_at', [$from, $to]);
    }

    private function validItems(Carbon $from, Carbon $to): Builder
    {
        return $this->validSales($from, $to)->join('sale_items as si', 'si.sale_id', '=', 's.id');
    }

    private function salesWithCost(Carbon $from, Carbon $to): Builder
    {
        $costs = $this->validItems($from, $to)->groupBy('si.sale_id')->selectRaw('si.sale_id, SUM('.self::ITEM_COST.') as cost');

        return $this->validSales($from, $to)->leftJoinSub($costs, 'c', 'c.sale_id', '=', 's.id');
    }

    private function periodExpression(string $group): string
    {
        return $group === 'bulan' ? "DATE_FORMAT(s.created_at, '%Y-%m')" : 'DATE(s.created_at)';
    }

    private function periodColumn(string $group): array
    {
        return ['period', $group === 'bulan' ? 'Bulan' : 'Tanggal', $group === 'bulan' ? 'month' : 'date', false];
    }

    /**
     * Tambahkan kolom omzet, HPP, laba kotor, dan margin.
     */
    private function withProfit(array $columns, Collection $rows): array
    {
        $margin = fn (float $revenue, float $profit) => $revenue > 0 ? $profit / $revenue * 100 : null;

        $rows->each(function (object $r) use ($margin) {
            $r->profit = (float) $r->revenue - (float) $r->cost;
            $r->margin = $margin((float) $r->revenue, $r->profit);
        });

        [$cols, $data, $totals] = $this->result([
            ...$columns,
            ['revenue', 'Omzet', 'money', true],
            ['cost', 'HPP', 'money', true],
            ['profit', 'Laba Kotor', 'money', true],
            ['margin', 'Margin', 'percent', false],
        ], $rows);

        $totals['margin'] = $margin((float) $totals['revenue'], (float) $totals['profit']);

        return [$cols, $data, $totals];
    }

    /**
     * @param  list<array{0: string, 1: string, 2: string, 3: bool}>  $columns  key, label, tipe, dijumlahkan?
     */
    private function result(array $columns, Collection $rows): array
    {
        $data = $rows->map(function (object $row) use ($columns) {
            $line = [];
            foreach ($columns as [$key, , $type]) {
                $value = $row->{$key};
                $line[$key] = $value !== null && Report::isNumeric($type) ? round((float) $value, 2) : $value;
            }

            return $line;
        })->values()->all();

        $totals = [];
        foreach ($columns as [$key, , , $summed]) {
            if ($summed) {
                $totals[$key] = round(array_sum(array_column($data, $key)), 2);
            }
        }

        return [
            array_map(fn (array $c) => ['key' => $c[0], 'label' => $c[1], 'type' => $c[2]], $columns),
            $data,
            $totals,
        ];
    }
}
