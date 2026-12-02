<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') — @yield('title')</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-surface p-6 font-sans antialiased">
    <div class="card w-full max-w-md p-8 text-center">
        <p class="text-5xl font-bold text-primary-600">@yield('code')</p>
        <h1 class="mt-3 text-lg font-semibold text-slate-800">@yield('title')</h1>
        <p class="mt-2 text-sm text-slate-500">@yield('message')</p>
        <div class="mt-6 flex justify-center gap-2">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn-secondary">Kembali</a>
            <a href="{{ url('/') }}" class="btn-primary">Ke Dashboard</a>
        </div>
    </div>
</body>
</html>
