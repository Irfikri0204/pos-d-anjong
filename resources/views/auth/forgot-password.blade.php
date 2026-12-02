<x-guest-layout title="Lupa Password">
    <h2 class="text-xl font-semibold text-slate-800">Lupa password</h2>
    <p class="mt-1 text-sm text-slate-500">Masukkan email akun Anda. Kami akan mengirimkan tautan untuk membuat password baru.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <x-primary-button class="w-full py-2.5">Kirim Tautan Reset Password</x-primary-button>

        <p class="text-center text-sm">
            <a href="{{ route('login') }}" class="font-medium text-primary-600 hover:text-primary-700">Kembali ke halaman masuk</a>
        </p>
    </form>
</x-guest-layout>
