@php
    $t = $this->totals;
    $shift = $this->shift;
    $canQuickCustomer = auth()->user()->can('customers.quick-create');
    $problemIds = array_column($stockProblems, 'product_id');
@endphp

<div x-data="posTerminal(@js(url('/sales')))" x-on:keydown.window="handleKey($event)" x-on:pos-focus-search.window="focusSearch()"
     class="grid grid-cols-1 gap-4 md:h-[calc(100vh-7rem)] md:grid-cols-[minmax(0,1fr)_360px] lg:grid-cols-[minmax(0,1fr)_400px] xl:grid-cols-[minmax(0,1fr)_440px]">

    {{-- ============================================================ KIRI: cari & produk --}}
    <section class="flex min-h-0 flex-col gap-3">
        <div class="card p-3">
            <div class="relative">
                <x-heroicon-o-qr-code class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-primary-500" />
                <input x-ref="search" type="search" wire:model.live.debounce.200ms="search" wire:keydown.enter.prevent="scan"
                       autocomplete="off" autofocus
                       placeholder="Scan barcode / ketik nama atau SKU, lalu Enter  (F2)"
                       class="form-input h-12 pl-11 text-base">
            </div>
            <div class="mt-3 flex gap-2 overflow-x-auto pb-1">
                <button type="button" wire:click="$set('categoryId', '')"
                        @class(['shrink-0 rounded-full px-3 py-1 text-sm font-medium', 'bg-primary-600 text-white' => $categoryId === '', 'bg-slate-100 text-slate-600 hover:bg-slate-200' => $categoryId !== ''])>
                    Semua
                </button>
                @foreach ($this->categories as $category)
                    <button type="button" wire:click="$set('categoryId', '{{ $category->id }}')" wire:key="cat-{{ $category->id }}"
                            @class(['shrink-0 rounded-full px-3 py-1 text-sm font-medium', 'bg-primary-600 text-white' => $categoryId === (string) $category->id, 'bg-slate-100 text-slate-600 hover:bg-slate-200' => $categoryId !== (string) $category->id])>
                        {{ $category->name }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="card max-h-[50vh] min-h-[300px] flex-1 overflow-y-auto p-3 md:max-h-none">
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-2 xl:grid-cols-4" wire:loading.class="opacity-60" wire:target="search,categoryId">
                @forelse ($products as $product)
                    @php
                        $out = (float) $product->stock <= 0;
                    @endphp
                    <button type="button" wire:click="add({{ $product->id }})" wire:key="grid-{{ $product->id }}"
                            @class(['flex flex-col rounded-lg border p-2.5 text-left transition', 'border-slate-200 hover:border-primary-400 hover:bg-primary-50' => ! $out, 'cursor-not-allowed border-slate-100 bg-slate-50 opacity-60' => $out])>
                        <div class="mb-2 flex h-16 items-center justify-center overflow-hidden rounded-md bg-slate-100">
                            @if ($product->image_url)
                                <img src="{{ $product->image_url }}" alt="" class="h-full w-full object-cover" loading="lazy">
                            @else
                                <span class="text-lg font-semibold text-slate-400">{{ str($product->name)->substr(0, 2)->upper() }}</span>
                            @endif
                        </div>
                        <span class="line-clamp-2 min-h-[2.5rem] text-sm font-medium leading-tight text-slate-800">{{ $product->name }}</span>
                        <span class="mt-1 text-sm font-semibold text-primary-700">{{ rupiah($product->selling_price) }}</span>
                        <span @class(['text-xs', 'text-red-600' => $out, 'text-amber-600' => ! $out && $product->isLowStock(), 'text-slate-500' => ! $out && ! $product->isLowStock()])>
                            {{ $out ? 'Stok habis' : 'Stok '.qty($product->stock).' '.$product->unit->name }}
                        </span>
                    </button>
                @empty
                    <div class="col-span-full py-16 text-center text-sm text-slate-500">
                        <x-heroicon-o-magnifying-glass class="mx-auto mb-2 h-8 w-8 text-slate-300" />
                        Produk tidak ditemukan.
                    </div>
                @endforelse
            </div>
            @if ($products->count() >= \App\Livewire\Pos\Terminal::GRID_LIMIT)
                <p class="mt-3 text-center text-xs text-slate-500">Menampilkan {{ \App\Livewire\Pos\Terminal::GRID_LIMIT }} produk pertama. Ketik nama untuk mempersempit.</p>
            @endif
        </div>

        <div class="hidden flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500 lg:flex">
            @foreach (['F2' => 'Cari produk', 'F4' => 'Pelanggan', 'F8' => 'Tahan', 'F9' => 'Bayar', 'Esc' => 'Batal / tutup'] as $key => $label)
                <span><kbd class="rounded border border-slate-300 bg-white px-1.5 py-0.5 font-mono text-[11px] text-slate-700">{{ $key }}</kbd> {{ $label }}</span>
            @endforeach
            @if ($shift)
                <span class="ml-auto">Shift dibuka {{ tanggal($shift->opened_at) }}</span>
            @endif
        </div>
    </section>

    {{-- ============================================================ KANAN: keranjang --}}
    <section class="card flex min-h-[480px] flex-col">
        {{-- Pelanggan --}}
        <div class="flex items-center gap-2 border-b border-slate-200 px-4 py-3">
            <x-heroicon-o-user class="h-5 w-5 shrink-0 text-slate-400" />
            @if ($customer)
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-slate-800">{{ $customer->name }}</p>
                    <p class="text-xs text-slate-500">{{ $customer->phone }}@if (setting('points_enabled')) · {{ angka($customer->points) }} poin @endif</p>
                </div>
                <button type="button" wire:click="removeCustomer" class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-red-600" title="Hapus pelanggan">
                    <x-heroicon-o-x-mark class="h-4 w-4" />
                </button>
            @else
                <button type="button" wire:click="openCustomer" class="flex-1 text-left text-sm text-slate-500 hover:text-primary-600">
                    Pelanggan umum — pilih pelanggan <kbd class="ml-1 rounded border border-slate-300 px-1 font-mono text-[10px]">F4</kbd>
                </button>
            @endif
        </div>

        @if ($stockProblems)
            <div class="border-b border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-700">
                <p class="font-semibold">Stok tidak cukup, kurangi qty:</p>
                <ul class="mt-1 space-y-0.5">
                    @foreach ($stockProblems as $p)
                        <li>• {{ $p['name'] }}: diminta {{ qty($p['requested']) }}, tersedia {{ qty($p['available']) }} {{ $p['unit'] }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Item --}}
        <div class="min-h-0 flex-1 divide-y divide-slate-100 overflow-y-auto">
            @forelse ($cart as $key => $line)
                @php
                    $calc = $t['lines'][$key];
                    $over = (float) $line['qty'] > (float) $line['stock'] || in_array($line['product_id'], $problemIds, true);
                @endphp
                <div wire:key="cart-{{ $key }}" @class(['px-4 py-2.5', 'bg-red-50' => $over])>
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-slate-800">{{ $line['name'] }}</p>
                            <p class="text-xs text-slate-500">{{ rupiah($line['price']) }} / {{ $line['unit'] }}
                                @if ($over)<span class="font-medium text-red-600"> · stok {{ qty($line['stock']) }}</span>@endif
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-semibold text-slate-800">{{ rupiah($calc['subtotal']) }}</p>
                            @if ($calc['discount'] > 0)
                                <p class="text-xs text-green-600">
                                    -{{ rupiah($calc['discount']) }}{{ $line['discount_type'] === 'percent' ? ' ('.angka($line['discount_value'], 1).'%)' : '' }}
                                </p>
                            @endif
                        </div>
                    </div>
                    <div class="mt-1.5 flex items-center gap-1.5">
                        <button type="button" wire:click="decrement('{{ $key }}')" class="flex h-7 w-7 items-center justify-center rounded-md border border-slate-300 text-slate-600 hover:bg-slate-100" title="Kurangi">
                            <x-heroicon-m-minus class="h-4 w-4" />
                        </button>
                        <input type="number" value="{{ (float) $line['qty'] }}" min="0" step="{{ $line['allow_decimal'] ? '0.01' : '1' }}"
                               wire:change="setQty('{{ $key }}', $event.target.value)" x-on:keydown.enter.prevent="$event.target.blur()"
                               class="h-7 w-16 rounded-md border-slate-300 px-1 text-center text-sm focus:border-primary-500 focus:ring-primary-500">
                        <button type="button" wire:click="increment('{{ $key }}')" class="flex h-7 w-7 items-center justify-center rounded-md border border-slate-300 text-slate-600 hover:bg-slate-100" title="Tambah">
                            <x-heroicon-m-plus class="h-4 w-4" />
                        </button>
                        <button type="button" wire:click="openItemDiscount('{{ $key }}')" class="ml-auto rounded-md px-2 py-1 text-xs font-medium text-primary-600 hover:bg-primary-50">
                            <x-heroicon-o-receipt-percent class="inline h-4 w-4" /> Diskon
                        </button>
                        <button type="button" wire:click="removeItem('{{ $key }}')" class="rounded-md p-1 text-red-500 hover:bg-red-50" title="Hapus item">
                            <x-heroicon-o-trash class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            @empty
                <div class="flex h-full flex-col items-center justify-center py-12 text-center text-slate-400">
                    <x-heroicon-o-shopping-cart class="h-12 w-12" />
                    <p class="mt-2 text-sm">Keranjang kosong. Scan barcode untuk mulai.</p>
                </div>
            @endforelse
        </div>

        {{-- Ringkasan --}}
        <div class="space-y-1.5 border-t border-slate-200 bg-slate-50 px-4 py-3 text-sm">
            <div class="flex justify-between text-slate-600">
                <span>Subtotal ({{ count($cart) }} item)</span>
                <span>{{ rupiah($t['subtotal']) }}</span>
            </div>
            <div class="flex items-center justify-between gap-2 text-slate-600">
                <span>Diskon</span>
                <div class="flex items-center gap-1">
                    <select wire:model.live="discountType" class="h-7 rounded-md border-slate-300 py-0 pl-2 pr-7 text-xs">
                        <option value="">—</option>
                        <option value="nominal">Rp</option>
                        <option value="percent">%</option>
                    </select>
                    <input type="number" min="0" wire:model.live.debounce.500ms="discountValue" @disabled(! $discountType)
                           class="h-7 w-24 rounded-md border-slate-300 px-2 text-right text-xs disabled:bg-slate-100">
                </div>
            </div>
            @if ($t['discount_amount'] > 0)
                <div class="flex justify-between text-green-600"><span>Potongan</span><span>-{{ rupiah($t['discount_amount']) }}</span></div>
            @endif
            @if ($t['tax_rate'] > 0)
                <div class="flex justify-between text-slate-600"><span>PPN {{ angka($t['tax_rate'], 1) }}%</span><span>{{ rupiah($t['tax_amount']) }}</span></div>
            @endif
            <div class="flex items-end justify-between pt-1">
                <span class="font-semibold text-slate-700">TOTAL</span>
                <span class="text-2xl font-bold text-primary-700">{{ rupiah($t['total']) }}</span>
            </div>
        </div>

        <div class="grid grid-cols-4 gap-2 border-t border-slate-200 p-3">
            <button type="button" wire:click="openHold" class="btn-secondary flex-col gap-0 px-1 py-2 text-xs" title="Tahan transaksi (F8)">
                <x-heroicon-o-pause-circle class="h-5 w-5" /> Tahan
            </button>
            <button type="button" wire:click="openHeld" class="btn-secondary relative flex-col gap-0 px-1 py-2 text-xs" title="Transaksi tertunda">
                <x-heroicon-o-queue-list class="h-5 w-5" /> Tertunda
                @if ($heldCarts->count())
                    <span class="absolute -right-1 -top-1 flex h-5 w-5 items-center justify-center rounded-full bg-amber-500 text-[10px] font-bold text-white">{{ $heldCarts->count() }}</span>
                @endif
            </button>
            <button type="button" wire:click="openPayment" wire:loading.attr="disabled" class="btn-success col-span-2 text-base" @disabled($cart === [])>
                <x-heroicon-o-banknotes class="h-5 w-5" /> Bayar <span class="text-xs opacity-80">F9</span>
            </button>
            @if ($cart !== [])
                <button type="button" wire:click="clearCart" wire:confirm="Kosongkan keranjang?" class="col-span-4 text-xs text-red-600 hover:underline">Batalkan transaksi</button>
            @endif
        </div>
    </section>

    {{-- ============================================================ MODAL --}}
    @if ($modal)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 sm:items-center" wire:key="modal-{{ $modal }}">
            <div @class([
                'w-full rounded-xl bg-white shadow-xl',
                'max-w-2xl' => $modal === 'payment',
                'max-w-lg' => in_array($modal, ['customer', 'held', 'quick-customer']),
                'max-w-sm' => in_array($modal, ['item-discount', 'hold', 'success']),
            ]) x-on:click.outside="if (@js($modal) !== 'success') $wire.closeModal()">

                {{-- ---------- Pembayaran --}}
                @if ($modal === 'payment')
                    @php
                        $paid = $this->paidTotal();
                        $change = max(0, $paid - $t['total']);
                        $short = max(0, $t['total'] - $paid);
                    @endphp
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                        <h2 class="text-lg font-semibold text-slate-800">Pembayaran</h2>
                        <span class="text-2xl font-bold text-primary-700">{{ rupiah($t['total']) }}</span>
                    </div>
                    <form wire:submit="pay" class="space-y-4 p-5">
                        <div class="grid grid-cols-5 gap-2">
                            @foreach (['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer', 'debit' => 'Debit', 'split' => 'Split'] as $mode => $label)
                                <button type="button" wire:click="setPayMode('{{ $mode }}')"
                                        @class(['rounded-lg border px-2 py-2.5 text-sm font-medium', 'border-primary-600 bg-primary-600 text-white' => $payMode === $mode, 'border-slate-300 text-slate-700 hover:bg-slate-50' => $payMode !== $mode])>
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>

                        @if ($payMode === 'cash')
                            <div>
                                <label class="form-label" for="cashAmount">Uang Diterima</label>
                                <input id="cashAmount" type="number" min="0" step="any" wire:model.live.debounce.250ms="cashAmount" x-init="$el.focus()"
                                       class="form-input h-14 text-right text-2xl font-semibold" placeholder="0">
                                <div class="mt-2 grid grid-cols-4 gap-2">
                                    <button type="button" wire:click="quickCash({{ $t['total'] }})" class="btn-secondary">Uang Pas</button>
                                    @foreach ([20000, 50000, 100000] as $nominal)
                                        <button type="button" wire:click="quickCash({{ $nominal }})" class="btn-secondary">{{ angka($nominal / 1000) }}rb</button>
                                    @endforeach
                                </div>
                            </div>
                        @elseif ($payMode === 'split')
                            <div class="space-y-2">
                                @foreach ($splits as $i => $split)
                                    <div class="flex items-center gap-2" wire:key="split-{{ $i }}">
                                        <select wire:model.live="splits.{{ $i }}.method" class="form-input w-32">
                                            @foreach ($payMethods as $m)
                                                <option value="{{ $m->value }}">{{ $m->label() }}</option>
                                            @endforeach
                                        </select>
                                        <input type="number" min="0" step="any" wire:model.live.debounce.250ms="splits.{{ $i }}.amount" class="form-input flex-1 text-right" placeholder="Nominal">
                                        @if ($split['method'] !== 'cash')
                                            <input type="text" wire:model="splits.{{ $i }}.reference" maxlength="100" class="form-input w-32" placeholder="No. ref">
                                        @endif
                                        <button type="button" wire:click="fillSplit({{ $i }})" class="btn-secondary btn-sm" title="Isi dengan sisa tagihan">Sisa</button>
                                        @if (count($splits) > 1)
                                            <button type="button" wire:click="removeSplit({{ $i }})" class="rounded p-1 text-red-500 hover:bg-red-50" title="Hapus">
                                                <x-heroicon-o-x-mark class="h-4 w-4" />
                                            </button>
                                        @endif
                                    </div>
                                @endforeach
                                @if (count($splits) < 6)
                                    <button type="button" wire:click="addSplit" class="text-sm text-primary-600 hover:underline">+ Tambah metode</button>
                                @endif
                                <p class="text-xs text-slate-500">Kembalian hanya dari uang tunai. Total non-tunai tidak boleh melebihi tagihan.</p>
                            </div>
                        @else
                            <div class="rounded-lg bg-primary-50 px-4 py-3 text-sm text-primary-800">
                                Tagih <b>{{ rupiah($t['total']) }}</b> via {{ \App\Enums\PaymentMethod::from($payMode)->label() }}, pastikan pembayaran sudah diterima.
                            </div>
                            <div>
                                <label class="form-label" for="payReference">No. Referensi / Approval (opsional)</label>
                                <input id="payReference" type="text" maxlength="100" wire:model="payReference" x-init="$el.focus()" class="form-input">
                            </div>
                        @endif

                        <div class="grid grid-cols-2 gap-3 rounded-lg bg-slate-50 p-4">
                            <div>
                                <p class="text-xs uppercase text-slate-500">Dibayar</p>
                                <p class="text-lg font-semibold text-slate-800">{{ rupiah($paid) }}</p>
                            </div>
                            <div class="text-right">
                                @if ($short > 0)
                                    <p class="text-xs uppercase text-red-600">Kurang</p>
                                    <p class="text-lg font-semibold text-red-600">{{ rupiah($short) }}</p>
                                @else
                                    <p class="text-xs uppercase text-green-700">Kembalian</p>
                                    <p class="text-2xl font-bold text-green-600">{{ rupiah($change) }}</p>
                                @endif
                            </div>
                        </div>

                        <div>
                            <label class="form-label" for="notes">Catatan transaksi</label>
                            <input id="notes" type="text" maxlength="500" wire:model="notes" class="form-input" placeholder="Opsional">
                        </div>

                        @if ($errors->any())
                            <div class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                                @foreach ($errors->all() as $error)
                                    <p>{{ $error }}</p>
                                @endforeach
                            </div>
                        @endif

                        <div class="flex gap-2">
                            <button type="button" wire:click="closeModal" class="btn-secondary flex-1">Batal (Esc)</button>
                            <button type="submit" class="btn-success flex-[2] py-3 text-base" wire:loading.attr="disabled" wire:target="pay" @disabled($short > 0)>
                                <span wire:loading.remove wire:target="pay">Selesaikan Pembayaran (Enter)</span>
                                <span wire:loading wire:target="pay">Memproses...</span>
                            </button>
                        </div>
                    </form>
                @endif

                {{-- ---------- Pilih pelanggan --}}
                @if ($modal === 'customer')
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-lg font-semibold text-slate-800">Pilih Pelanggan</h2>
                    </div>
                    <div class="p-5">
                        <input type="search" wire:model.live.debounce.250ms="customerSearch" x-init="$el.focus()" placeholder="Cari nama atau nomor telepon..." class="form-input">
                        <div class="mt-3 max-h-72 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200">
                            @forelse ($customers as $c)
                                <button type="button" wire:click="selectCustomer({{ $c->id }})" wire:key="cust-{{ $c->id }}"
                                        class="flex w-full items-center justify-between px-4 py-2.5 text-left text-sm hover:bg-primary-50">
                                    <span>
                                        <span class="block font-medium text-slate-800">{{ $c->name }}</span>
                                        <span class="block font-mono text-xs text-slate-500">{{ $c->phone }}</span>
                                    </span>
                                    @if (setting('points_enabled'))
                                        <span class="text-xs text-slate-500">{{ angka($c->points) }} poin</span>
                                    @endif
                                </button>
                            @empty
                                <p class="px-4 py-6 text-center text-sm text-slate-500">Pelanggan tidak ditemukan.</p>
                            @endforelse
                        </div>
                        <div class="mt-4 flex justify-between gap-2">
                            <button type="button" wire:click="closeModal" class="btn-secondary">Tutup</button>
                            @if ($canQuickCustomer)
                                <button type="button" wire:click="openQuickCustomer" class="btn-primary">
                                    <x-heroicon-o-user-plus class="h-4 w-4" /> Pelanggan Baru
                                </button>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- ---------- Tambah pelanggan cepat --}}
                @if ($modal === 'quick-customer')
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-lg font-semibold text-slate-800">Pelanggan Baru</h2>
                    </div>
                    <form wire:submit="saveQuickCustomer" class="space-y-4 p-5">
                        <div>
                            <label class="form-label" for="nc-name">Nama <span class="text-red-600">*</span></label>
                            <input id="nc-name" type="text" wire:model="newCustomer.name" maxlength="100" class="form-input" x-init="$el.focus()">
                            @error('newCustomer.name') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="nc-phone">Nomor Telepon <span class="text-red-600">*</span></label>
                            <input id="nc-phone" type="tel" wire:model="newCustomer.phone" maxlength="20" class="form-input" placeholder="08xxxxxxxxxx">
                            @error('newCustomer.phone') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="nc-address">Alamat</label>
                            <input id="nc-address" type="text" wire:model="newCustomer.address" maxlength="500" class="form-input">
                            @error('newCustomer.address') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" wire:click="openCustomer" class="btn-secondary">Kembali</button>
                            <button type="submit" class="btn-primary">Simpan & Pilih</button>
                        </div>
                    </form>
                @endif

                {{-- ---------- Diskon item --}}
                @if ($modal === 'item-discount' && $editKey && isset($cart[$editKey]))
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-base font-semibold text-slate-800">Diskon Item</h2>
                        <p class="text-sm text-slate-500">{{ $cart[$editKey]['name'] }} · {{ rupiah($t['lines'][$editKey]['gross']) }}</p>
                    </div>
                    <form wire:submit="saveItemDiscount" class="space-y-4 p-5">
                        <div class="flex gap-2">
                            <select wire:model.live="editDiscountType" class="form-input w-24">
                                <option value="nominal">Rp</option>
                                <option value="percent">%</option>
                            </select>
                            <input type="number" min="0" step="any" wire:model="editDiscountValue" x-init="$el.focus(); $el.select()" class="form-input flex-1 text-right" placeholder="0">
                        </div>
                        @error('editDiscountValue') <p class="form-error">{{ $message }}</p> @enderror
                        <div class="flex justify-end gap-2">
                            <button type="button" wire:click="closeModal" class="btn-secondary">Batal</button>
                            <button type="submit" class="btn-primary">Terapkan</button>
                        </div>
                    </form>
                @endif

                {{-- ---------- Tahan transaksi --}}
                @if ($modal === 'hold')
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-base font-semibold text-slate-800">Tahan Transaksi</h2>
                        <p class="text-sm text-slate-500">{{ count($cart) }} item · {{ rupiah($t['total']) }}</p>
                    </div>
                    <form wire:submit="confirmHold" class="space-y-4 p-5">
                        <div>
                            <label class="form-label" for="holdLabel">Keterangan (mis. nama pembeli)</label>
                            <input id="holdLabel" type="text" maxlength="100" wire:model="holdLabel" x-init="$el.focus()" class="form-input" placeholder="Opsional">
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" wire:click="closeModal" class="btn-secondary">Batal</button>
                            <button type="submit" class="btn-primary"><x-heroicon-o-pause-circle class="h-4 w-4" /> Tahan</button>
                        </div>
                    </form>
                @endif

                {{-- ---------- Daftar tertunda --}}
                @if ($modal === 'held')
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-lg font-semibold text-slate-800">Transaksi Tertunda</h2>
                        <p class="text-sm text-slate-500">Maksimal {{ \App\Services\HeldCartService::MAX_PER_USER }} transaksi.</p>
                    </div>
                    <div class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                        @forelse ($heldCarts as $held)
                            <div class="flex items-center gap-3 px-5 py-3" wire:key="held-{{ $held->id }}">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-slate-800">{{ $held->label }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ count($held->payload['items'] ?? []) }} item · {{ rupiah($held->total) }} · {{ tanggal($held->created_at) }}
                                        @if ($held->customer) · {{ $held->customer->name }} @endif
                                    </p>
                                </div>
                                <button type="button" wire:click="resume({{ $held->id }})" class="btn-primary btn-sm">Lanjutkan</button>
                                <button type="button" wire:click="discardHeld({{ $held->id }})" wire:confirm="Hapus transaksi tertunda ini?" class="rounded p-1.5 text-red-500 hover:bg-red-50" title="Hapus">
                                    <x-heroicon-o-trash class="h-4 w-4" />
                                </button>
                            </div>
                        @empty
                            <p class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada transaksi tertunda.</p>
                        @endforelse
                    </div>
                    <div class="flex justify-end border-t border-slate-200 px-5 py-3">
                        <button type="button" wire:click="closeModal" class="btn-secondary">Tutup</button>
                    </div>
                @endif

                {{-- ---------- Sukses --}}
                @if ($modal === 'success' && $lastSale)
                    <div class="p-6 text-center">
                        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-green-100 text-green-600">
                            <x-heroicon-o-check class="h-8 w-8" />
                        </span>
                        <h2 class="mt-3 text-lg font-semibold text-slate-800">Transaksi Berhasil</h2>
                        <p class="font-mono text-sm text-slate-500">{{ $lastSale->invoice_number }}</p>

                        <dl class="mt-4 space-y-1.5 rounded-lg bg-slate-50 p-4 text-sm">
                            <div class="flex justify-between"><dt class="text-slate-500">Total</dt><dd class="font-semibold">{{ rupiah($lastSale->total) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Dibayar ({{ $lastSale->payment_method->label() }})</dt><dd class="font-semibold">{{ rupiah($lastSale->paid_amount) }}</dd></div>
                            <div class="flex items-end justify-between border-t border-slate-200 pt-2">
                                <dt class="font-medium text-green-700">Kembalian</dt>
                                <dd class="text-2xl font-bold text-green-600">{{ rupiah($lastSale->change_amount) }}</dd>
                            </div>
                        </dl>

                        <div class="mt-5 grid grid-cols-2 gap-2">
                            <button type="button" x-on:click="printReceipt(@js(route('sales.receipt', ['sale' => $lastSale, 'print' => 1])))" class="btn-secondary">
                                <x-heroicon-o-printer class="h-4 w-4" /> Cetak Struk (P)
                            </button>
                            <button type="button" wire:click="newTransaction" class="btn-primary" x-init="$el.focus()">
                                Transaksi Baru (Enter)
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
