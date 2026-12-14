@props(['title' => null])
@php
    $user = auth()->user();
    $unread = $user->unreadNotifications()->count();
    $links = array_filter([
        ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard'],
        ['label' => $user->isAdmin() ? 'Semua Tiket' : 'Tiket Saya', 'route' => 'tickets.index', 'active' => 'tickets.index|tickets.show'],
        $user->isAdmin() ? ['label' => 'Pengguna', 'route' => 'admin.users.index', 'active' => 'admin.users.*'] : null,
        $user->isAdmin() ? ['label' => 'Kategori', 'route' => 'admin.categories.index', 'active' => 'admin.categories.*'] : null,
    ]);
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans text-slate-800 antialiased">
    <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center gap-6 px-4 py-3 sm:px-6">
            <a href="{{ route('dashboard') }}" class="flex shrink-0 items-center gap-2 font-bold text-slate-900">
                <span class="grid size-8 place-items-center rounded-lg bg-indigo-600 text-white">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 0 1 0 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 0 1 0-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375Z" /></svg>
                </span>
                <span class="hidden sm:inline">Helpdesk IT</span>
            </a>

            <nav class="hidden items-center gap-1 text-sm md:flex">
                @foreach ($links as $link)
                    <a href="{{ route($link['route']) }}" @class([
                        'rounded-lg px-3 py-2 font-medium transition',
                        'bg-indigo-50 text-indigo-700' => request()->routeIs(...explode('|', $link['active'])),
                        'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs(...explode('|', $link['active'])),
                    ])>{{ $link['label'] }}</a>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <a href="{{ route('tickets.create') }}" class="btn btn-primary px-3 sm:px-4">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                    <span class="hidden sm:inline">Buat Tiket</span>
                </a>

                <a href="{{ route('notifications.index') }}" class="relative rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800" title="Notifikasi">
                    <span class="sr-only">Notifikasi</span>
                    <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" /></svg>
                    @if ($unread > 0)
                        <span class="absolute -top-0.5 -right-0.5 grid min-w-5 place-items-center rounded-full bg-red-600 px-1 text-[11px] font-bold text-white">{{ $unread > 99 ? '99+' : $unread }}</span>
                    @endif
                </a>

                <details class="group relative">
                    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-lg p-1 hover:bg-slate-100">
                        <x-avatar :user="$user" />
                        <span class="hidden text-left leading-tight lg:block">
                            <span class="block text-sm font-semibold text-slate-900">{{ $user->name }}</span>
                            <span class="block text-xs text-slate-500">{{ $user->role->label() }}</span>
                        </span>
                    </summary>
                    <div class="absolute right-0 z-30 mt-2 w-56 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-lg">
                        <div class="border-b border-slate-100 px-4 py-2 text-xs text-slate-500">{{ $user->email }}</div>
                        <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Profil &amp; kata sandi</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-left text-sm text-red-600 hover:bg-red-50">Keluar</button>
                        </form>
                    </div>
                </details>
            </div>
        </div>

        <nav class="flex gap-1 overflow-x-auto border-t border-slate-100 px-4 py-2 text-sm md:hidden">
            @foreach ($links as $link)
                <a href="{{ route($link['route']) }}" @class([
                    'shrink-0 rounded-lg px-3 py-1.5 font-medium',
                    'bg-indigo-50 text-indigo-700' => request()->routeIs(...explode('|', $link['active'])),
                    'text-slate-600' => ! request()->routeIs(...explode('|', $link['active'])),
                ])>{{ $link['label'] }}</a>
            @endforeach
        </nav>
    </header>

    @if (config('app.demo'))
        <div class="border-b border-amber-200 bg-amber-50 px-4 py-2 text-center text-xs text-amber-900 sm:text-sm">
            <span class="font-semibold">Mode demo.</span> Data contoh dikembalikan otomatis setiap 2 jam, dan email tidak benar-benar dikirim.
        </div>
    @endif

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8">
        @if (session('error'))
            <div class="mb-6 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <svg class="mt-0.5 size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if (session('success'))
            <div class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                <svg class="mt-0.5 size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-7xl px-4 pb-8 text-xs text-slate-400 sm:px-6">
        Helpdesk IT · Waktu ditampilkan dalam WIB ({{ config('app.timezone') }})
    </footer>
</body>
</html>
