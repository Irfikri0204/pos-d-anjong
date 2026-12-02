<x-guest-layout title="Konfirmasi Password">
    <h2 class="text-xl font-semibold text-slate-800">Konfirmasi password</h2>
    <p class="mt-1 text-sm text-slate-500">Ini area aman. Masukkan password Anda untuk melanjutkan.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <x-primary-button class="w-full py-2.5">Konfirmasi</x-primary-button>
    </form>
</x-guest-layout>
