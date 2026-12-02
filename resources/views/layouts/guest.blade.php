<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title.' — ' : '' }}{{ setting('store_name', config('app.name')) }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="font-sans antialiased">
<div class="flex min-h-screen">
    {{-- Panel kiri (desktop) --}}
    <div class="hidden w-1/2 flex-col justify-between bg-primary-800 p-12 text-white lg:flex">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-primary-800">
                <x-application-logo class="h-6 w-6" />
            </div>
            <span class="text-lg font-semibold">{{ setting('store_name', config('app.name')) }}</span>
        </div>
        <div>
            <h1 class="text-3xl font-bold leading-tight">Sistem Kasir yang<br>cepat dan akurat.</h1>
            <p class="mt-4 max-w-md text-primary-100">Kelola penjualan, stok, dan laporan toko Anda dalam satu aplikasi.</p>
        </div>
        <p class="text-sm text-primary-200">&copy; {{ date('Y') }} {{ setting('store_name', config('app.name')) }}</p>
    </div>

    {{-- Form --}}
    <div class="flex flex-1 items-center justify-center bg-surface p-6">
        <div class="w-full max-w-md">
            <div class="mb-8 flex items-center justify-center gap-3 lg:hidden">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary-600 text-white">
                    <x-application-logo class="h-6 w-6" />
                </div>
                <span class="text-lg font-semibold text-slate-800">{{ setting('store_name', config('app.name')) }}</span>
            </div>

            <div class="card p-8">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
@livewireScriptConfig
</body>
</html>
