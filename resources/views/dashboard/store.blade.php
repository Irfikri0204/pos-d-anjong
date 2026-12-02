@php
    $change = $yesterday['net_sales'] > 0 ? ($today['net_sales'] - $yesterday['net_sales']) / $yesterday['net_sales'] * 100 : null;
    $margin = $today['revenue'] > 0 ? $today['profit'] / $today['revenue'] * 100 : null;
@endphp

<x-app-layout title="Dashboard">
    <x-slot name="header">
        <x-page-header title="Dashboard" :subtitle="'Selamat datang, '.$user->name.'. '.now()->translatedFormat('l, j F Y').'.'">
            <x-slot name="actions">
                <a href="{{ route('reports.index') }}" class="btn-secondary"><x-heroicon-o-chart-bar class="h-4 w-4" /> Laporan</a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Penjualan hari ini" :value="rupiah($today['net_sales'])" icon="heroicon-o-banknotes">
                @if ($change === null)
                    Kemarin {{ rupiah($yesterday['net_sales']) }}
                @else
                    <span @class(['font-medium', 'text-green-600' => $change >= 0, 'text-red-600' => $change < 0])>{{ $change >= 0 ? '▲' : '▼' }} {{ angka(abs($change), 1) }}%</span>
                    dari kemarin <span class="whitespace-nowrap">({{ rupiah($yesterday['net_sales']) }})</span>
                @endif
            </x-stat-card>

            <x-stat-card label="Transaksi hari ini" :value="angka($today['transactions'])" icon="heroicon-o-receipt-percent">
                Rata-rata {{ rupiah($today['transactions'] ? $today['net_sales'] / $today['transactions'] : 0) }} / transaksi
            </x-stat-card>

            <x-stat-card label="Laba kotor hari ini" :value="rupiah($today['profit'])" icon="heroicon-o-arrow-trending-up" tone="success">
                {{ $margin === null ? 'Tanpa PPN, setelah HPP' : 'Margin '.angka($margin, 1).'% dari omzet' }}
            </x-stat-card>

            <x-stat-card label="Produk stok menipis" :value="angka($lowStock)" icon="heroicon-o-exclamation-triangle" :tone="$lowStock ? 'warning' : 'success'"
                         :href="route('products.index', ['stok' => 'menipis'])">
                {{ $lowStock ? 'Termasuk yang habis. Klik untuk melihat.' : 'Semua stok aman' }}
            </x-stat-card>
        </div>

        <div class="grid gap-6 xl:grid-cols-5">
            <div class="card xl:col-span-3" x-data="salesChart(@js($series))">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Penjualan Bersih per Hari</h2>
                        <p class="text-sm text-slate-500">Total <span class="font-semibold text-slate-700" x-text="total"></span></p>
                    </div>
                    <div class="flex rounded-lg border border-slate-300 p-0.5 text-sm">
                        @foreach ([7, 30] as $n)
                            <button type="button" x-on:click="days = {{ $n }}" class="rounded-md px-3 py-1 font-medium"
                                    :class="days === {{ $n }} ? 'bg-primary-600 text-white' : 'text-slate-600 hover:bg-slate-100'">{{ $n }} hari</button>
                        @endforeach
                    </div>
                </div>
                <div class="card-body">
                    <div class="relative h-72" wire:ignore>
                        <canvas x-ref="canvas" role="img" aria-label="Grafik garis penjualan bersih per hari"></canvas>
                    </div>
                    <details class="mt-3 text-sm">
                        <summary class="cursor-pointer text-primary-600">Lihat sebagai tabel</summary>
                        <div class="mt-2 max-h-60 overflow-y-auto">
                            <table class="table">
                                <thead><tr><th>Tanggal</th><th class="text-right">Transaksi</th><th class="text-right">Penjualan Bersih</th></tr></thead>
                                <tbody>
                                    @foreach (array_reverse($series) as $i => $day)
                                        <tr x-show="{{ $i }} < days">
                                            <td>{{ tanggal($day['date'], false) }}</td>
                                            <td class="text-right">{{ angka($day['transactions']) }}</td>
                                            <td class="text-right">{{ rupiah($day['total']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                </div>
            </div>

            <div class="card xl:col-span-2">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">10 Produk Terlaris</h2>
                        <p class="text-sm text-slate-500">Qty terjual, 30 hari terakhir</p>
                    </div>
                </div>
                <div class="card-body">
                    @if ($topProducts->isEmpty())
                        <div class="flex h-72 flex-col items-center justify-center text-sm text-slate-500">
                            <x-heroicon-o-chart-bar class="mb-2 h-10 w-10 text-slate-300" />
                            Belum ada penjualan 30 hari terakhir.
                        </div>
                    @else
                        <div class="relative h-72" x-data="topProductsChart(@js($topProducts))">
                            <canvas x-ref="canvas" role="img" aria-label="Grafik batang 10 produk terlaris"></canvas>
                        </div>
                        <details class="mt-3 text-sm">
                            <summary class="cursor-pointer text-primary-600">Lihat sebagai tabel</summary>
                            <table class="table mt-2">
                                <thead><tr><th>Produk</th><th class="text-right">Qty</th><th class="text-right">Omzet</th></tr></thead>
                                <tbody>
                                    @foreach ($topProducts as $product)
                                        <tr>
                                            <td>{{ $product->name }}</td>
                                            <td class="whitespace-nowrap text-right">{{ qty($product->qty) }} {{ $product->unit }}</td>
                                            <td class="whitespace-nowrap text-right">{{ rupiah($product->revenue) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </details>
                    @endif
                </div>
            </div>
        </div>

        @include('dashboard.partials.latest-sales', ['emptyMessage' => 'Belum ada transaksi.'])
    </div>
</x-app-layout>
