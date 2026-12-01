<nav x-data="{ open: false }" class="sticky top-0 z-50 bg-primary-dark text-white shadow-md">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between">
            {{-- Logo --}}
            <a href="{{ route('home') }}" aria-label="CSSMoRA E-Voting Portal" class="flex min-w-0 items-center gap-2">
                <img src="{{ asset('images/cssmora-logo.png') }}" alt="CSSMoRA" class="h-[22px] w-auto max-w-[42vw] shrink-0 object-contain sm:h-6">
                <span class="text-[9px] uppercase tracking-wider text-blue-300 sm:text-[10px]">E-Voting Portal</span>
            </a>

            {{-- Navigation Links --}}
            <div class="hidden lg:flex items-center space-x-1">
                <a href="{{ route('home') }}"
                   class="px-4 py-2 rounded-full text-sm font-medium transition
                          {{ request()->routeIs('home') ? 'bg-accent-lime text-primary-dark' : 'text-white hover:bg-white/10' }}">
                    <span class="flex items-center space-x-1">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955a1.126 1.126 0 011.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" /></svg>
                        <span>Beranda</span>
                    </span>
                </a>
                <a href="{{ route('daftar-kandidat') }}"
                   class="px-4 py-2 rounded-full text-sm font-medium transition
                          {{ request()->routeIs('daftar-kandidat') ? 'bg-accent-lime text-primary-dark' : 'text-white hover:bg-white/10' }}">
                    <span class="flex items-center space-x-1">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" /></svg>
                        <span>Daftar Kandidat</span>
                    </span>
                </a>
                <a href="{{ route('pilih.index') }}"
                   class="px-4 py-2 rounded-full text-sm font-medium transition
                          {{ request()->routeIs('pilih.*') ? 'bg-accent-lime text-primary-dark' : 'text-white hover:bg-white/10' }}">
                    <span class="flex items-center space-x-1">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span>Pilih Kandidat</span>
                    </span>
                </a>
            </div>

            {{-- User Menu --}}
            <div class="hidden lg:flex items-center space-x-3">
                @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="flex items-center space-x-1 rounded-full bg-white/20 px-4 py-2 text-sm font-medium transition hover:bg-white/30">
                        <span>Logout</span>
                    </button>
                </form>
                @else
                    <a href="{{ route('login') }}" class="rounded-full bg-white/10 px-4 py-2 text-sm font-semibold hover:bg-white/20">Login</a>
                @endauth
            </div>

            {{-- Mobile menu button --}}
            <div class="lg:hidden">
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" :aria-label="open ? 'Tutup menu navigasi' : 'Buka menu navigasi'" aria-controls="mobile-menu" class="inline-flex items-center justify-center rounded-lg p-2 text-white hover:bg-white/10 hover:text-accent-lime focus:outline-none focus:ring-2 focus:ring-accent-lime">
                    <svg x-show="!open" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                    <svg x-show="open" x-cloak class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Mobile menu --}}
    <div id="mobile-menu" x-show="open" x-cloak class="border-t border-white/10 px-4 pb-4 pt-2 space-y-2 lg:hidden">
        <a @click="open = false" href="{{ route('home') }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('home') ? 'bg-accent-lime text-primary-dark font-semibold' : 'text-white hover:bg-white/10' }}">Beranda</a>
        <a @click="open = false" href="{{ route('daftar-kandidat') }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('daftar-kandidat') ? 'bg-accent-lime text-primary-dark font-semibold' : 'text-white hover:bg-white/10' }}">Daftar Kandidat</a>
        <a @click="open = false" href="{{ route('pilih.index') }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('pilih.*') ? 'bg-accent-lime text-primary-dark font-semibold' : 'text-white hover:bg-white/10' }}">Pilih Kandidat</a>
        @auth
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="block w-full rounded-lg px-3 py-2 text-left text-sm text-white hover:bg-white/10">Logout</button>
            </form>
        @else
            <a href="{{ route('login') }}" class="block rounded-lg px-3 py-2 text-sm text-white hover:bg-white/10">Login</a>
        @endauth
    </div>
</nav>
