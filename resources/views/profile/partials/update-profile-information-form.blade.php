<section>
    <h2 class="card-title">Informasi Profil</h2>
    <p class="mt-1 text-sm text-slate-500">Perbarui nama dan alamat email akun Anda.</p>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" value="Nama" />
            <x-text-input id="name" name="name" type="text" :value="old('name', $user->name)" required autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <div>
            <x-input-label value="Role" />
            <p class="text-sm text-slate-600">{{ $user->roleLabel() }}</p>
        </div>

        <x-primary-button>Simpan</x-primary-button>
    </form>
</section>
