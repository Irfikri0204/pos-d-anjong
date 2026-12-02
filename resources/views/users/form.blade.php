@php
    $editing = $user->exists;
    $isSelf = $editing && $user->id === auth()->id();
    $descriptions = [
        'Admin' => 'Semua fitur, termasuk user, pengaturan, dan hapus data.',
        'Manajer' => 'Produk, stok, pembelian, laporan, retur, dan void. Tidak berjualan.',
        'Kasir' => 'Layar kasir, shift, dan transaksinya sendiri.',
    ];
    $currentRole = old('role', $editing ? $user->roleLabel() : 'Kasir');
@endphp

<x-app-layout :title="$editing ? 'Ubah User' : 'Tambah User'">
    <x-slot name="header">
        <x-page-header :title="$editing ? 'Ubah User' : 'Tambah User'" :subtitle="$editing ? $user->email : null" :back="route('users.index')" />
    </x-slot>

    <div class="grid items-start gap-6 xl:grid-cols-3">
        <form method="POST" action="{{ $editing ? route('users.update', $user) : route('users.store') }}" class="card xl:col-span-2">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="card-body grid gap-5 sm:grid-cols-2">
                <x-form.field name="name" label="Nama" required>
                    <input id="name" name="name" type="text" class="form-input" maxlength="100" required autofocus value="{{ old('name', $user->name) }}">
                </x-form.field>

                <x-form.field name="email" label="Email (untuk login)" required>
                    <input id="email" name="email" type="email" class="form-input" maxlength="255" required autocomplete="off" value="{{ old('email', $user->email) }}">
                </x-form.field>

                @unless ($editing)
                    <x-form.field name="password" label="Password" required hint="Minimal 8 karakter.">
                        <input id="password" name="password" type="password" class="form-input" required minlength="8" autocomplete="new-password">
                    </x-form.field>
                    <x-form.field name="password_confirmation" label="Ulangi Password" required>
                        <input id="password_confirmation" name="password_confirmation" type="password" class="form-input" required autocomplete="new-password">
                    </x-form.field>
                @endunless

                <fieldset class="sm:col-span-2" @disabled($isSelf)>
                    <legend class="form-label">Role <span class="text-red-600">*</span></legend>
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach ($roles as $role)
                            <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-slate-200 p-3 has-[:checked]:border-primary-600 has-[:checked]:bg-primary-50">
                                <input type="radio" name="role" value="{{ $role->value }}" @checked($currentRole === $role->value) class="mt-0.5 text-primary-600 focus:ring-primary-500">
                                <span>
                                    <span class="block text-sm font-medium text-slate-800">{{ $role->value }}</span>
                                    <span class="block text-xs text-slate-500">{{ $descriptions[$role->value] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('role') <p class="form-error">{{ $message }}</p> @enderror
                </fieldset>

                <label class="flex items-start gap-3 sm:col-span-2">
                    <input type="checkbox" name="is_active" value="1" @checked(old('_token') ? old('is_active') : $user->is_active) @disabled($isSelf)
                           class="mt-0.5 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    <span>
                        <span class="block text-sm font-medium text-slate-700">Akun aktif</span>
                        <span class="block text-xs text-slate-500">User nonaktif langsung keluar dan tidak bisa login.</span>
                    </span>
                </label>

                @if ($isSelf)
                    {{-- Field yang dinonaktifkan tidak ikut terkirim. --}}
                    <input type="hidden" name="role" value="{{ $user->roleLabel() }}">
                    <input type="hidden" name="is_active" value="1">
                    <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700 sm:col-span-2">Role dan status akun Anda sendiri tidak bisa diubah.</p>
                @endif
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
                <a href="{{ route('users.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary"><x-heroicon-o-check class="h-4 w-4" /> Simpan</button>
            </div>
        </form>

        @if ($editing && ! $isSelf)
            <form method="POST" action="{{ route('users.password', $user) }}" class="card">
                @csrf
                @method('PUT')
                <div class="card-header"><h2 class="card-title">Reset Password</h2></div>
                <div class="card-body space-y-4">
                    <div>
                        <label for="new_password" class="form-label">Password Baru</label>
                        <input id="new_password" name="password" type="password" class="form-input" required minlength="8" autocomplete="new-password">
                        @error('password', 'resetPassword') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="new_password_confirmation" class="form-label">Ulangi Password Baru</label>
                        <input id="new_password_confirmation" name="password_confirmation" type="password" class="form-input" required autocomplete="new-password">
                    </div>
                    <p class="text-xs text-slate-500">{{ $user->name }} akan keluar dari semua perangkat dan harus login dengan password baru.</p>
                    <button type="submit" class="btn-secondary w-full"><x-heroicon-o-key class="h-4 w-4" /> Reset Password</button>
                </div>
            </form>
        @endif
    </div>
</x-app-layout>
