<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title.' — ' : '' }}{{ setting('store_name', config('app.name')) }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>
<body class="bg-surface font-sans antialiased">
<div x-data="{ collapsed: $persist(false).as('sidebar-collapsed'), mobileOpen: false, get mini() { return this.collapsed && !this.mobileOpen } }"
     @keydown.escape.window="mobileOpen = false"
     class="flex min-h-screen">

    @include('layouts.partials.sidebar')

    <div class="flex min-w-0 flex-1 flex-col">
        @include('layouts.partials.topbar')

        <main class="flex-1 p-4 sm:p-6">
            @isset($header)
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    {{ $header }}
                </div>
            @endisset

            {{ $slot }}
        </main>
    </div>
</div>

@include('layouts.partials.toasts')
@include('layouts.partials.confirm-dialog')

@livewireScriptConfig
@stack('scripts')
</body>
</html>
