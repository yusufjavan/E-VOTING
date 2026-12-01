@props([
    'title' => 'Admin',
    'heading' => 'Dashboard',
])

@php
    $navItems = [
        ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'label' => 'Dashboard'],
        ['route' => 'admin.pemilih.index', 'active' => 'admin.pemilih.*', 'label' => 'Pemilih'],
        ['route' => 'admin.kandidat.index', 'active' => 'admin.kandidat.*', 'label' => 'Kandidat'],
        ['route' => 'admin.hasil.index', 'active' => 'admin.hasil.*', 'label' => 'Hasil Suara'],
        ['route' => 'admin.pengumuman.index', 'active' => 'admin.pengumuman.*', 'label' => 'Pengumuman'],
        ['route' => 'admin.pengaturan.index', 'active' => 'admin.pengaturan.*', 'label' => 'Pengaturan'],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ config('app.name', 'CSSMoRA E-Voting') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F4F7FB] font-sans text-slate-800 antialiased" x-data="{ sidebarOpen: false }">
    <div class="flex min-h-screen">
        {{-- Mobile backdrop --}}
        <div
            x-show="sidebarOpen"
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"
            style="display: none;"
        ></div>

        {{-- Sidebar --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-40 flex h-screen w-64 shrink-0 flex-col border-r border-slate-200/80 bg-[#071A42] text-white transition-transform duration-200 lg:sticky lg:top-0"
        >
            <div class="border-b border-white/10 px-6 py-4">
                <div class="flex items-center justify-between">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                        <span class="rounded-md bg-[#A3E635] px-2 py-0.5 text-[10px] font-black tracking-wider text-[#071A42]">CSSMoRA</span>
                        <span class="text-sm font-bold tracking-tight text-white">E-Voting Admin</span>
                    </a>
                    <button type="button" @click="sidebarOpen = false" class="text-slate-300 hover:text-white lg:hidden">&times;</button>
                </div>

                <div class="mt-3 rounded-xl bg-white/5 px-3 py-2 text-xs">
                    <p class="truncate font-semibold text-white">{{ auth()->user()?->name ?? 'Admin' }}</p>
                    <p class="truncate text-[11px] text-blue-200/80">{{ auth()->user()?->nia_pbsb ?? 'ADMIN' }}</p>
                </div>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5" aria-label="Navigasi Admin">
                @foreach ($navItems as $item)
                    @php
                        $isActive = request()->routeIs($item['active']);
                    @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        @class([
                            'flex items-center rounded-xl px-4 py-2.5 text-xs font-semibold transition',
                            'bg-[#0B4CE0] text-white shadow-sm' => $isActive,
                            'text-blue-100/80 hover:bg-white/10 hover:text-white' => ! $isActive,
                        ])
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="border-t border-white/10 p-4 text-xs">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center justify-center rounded-xl bg-white/10 px-3 py-2 text-xs font-semibold text-white transition hover:bg-white/20">
                        Logout
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main content --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-slate-200/80 bg-white/95 px-4 backdrop-blur sm:px-6">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 lg:hidden"
                        aria-label="Buka menu"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="text-base font-bold text-[#071A42] sm:text-lg">{{ $heading }}</h1>
                </div>

                @isset($topbarSearch)
                    <div class="w-full max-w-xs">
                        {{ $topbarSearch }}
                    </div>
                @endisset
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
