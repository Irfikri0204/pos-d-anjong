<x-app-layout title="Profil Saya">
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Profil Saya</h1>
            <p class="text-sm text-slate-500">Perbarui informasi akun dan password Anda.</p>
        </div>
    </x-slot>

    <div class="grid max-w-5xl gap-6 lg:grid-cols-2">
        <div class="card card-body">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="card card-body">
            @include('profile.partials.update-password-form')
        </div>
    </div>
</x-app-layout>
