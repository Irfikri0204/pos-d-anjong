<x-guest-layout title="Masuk">
    <h2 class="text-xl font-semibold text-slate-800">Masuk ke akun Anda</h2>
    <p class="mt-1 text-sm text-slate-500">Silakan masukkan email dan password.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center gap-2">
                <input id="remember_me" type="checkbox" name="remember" class="rounded border-slate-300 text-primary-600 shadow-sm focus:ring-primary-500">
                <span class="text-sm text-slate-600">Ingat saya</span>
            </label>

            <a class="text-sm font-medium text-primary-600 hover:text-primary-700" href="{{ route('password.request') }}">
                Lupa password?
            </a>
        </div>

        <x-primary-button class="w-full py-2.5">Masuk</x-primary-button>
    </form>
</x-guest-layout>
