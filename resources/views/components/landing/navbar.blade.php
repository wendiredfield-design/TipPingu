<header id="tpNavbar" class="sticky top-0 z-40 w-full border-b border-sk-border/80 bg-sk-bg/90 backdrop-blur-xl transition-colors duration-200">
    <div id="tpScrollProgress" class="tp-scroll-progress" aria-hidden="true"></div>
    <div class="mx-auto flex h-16 w-full max-w-[1440px] items-center justify-between gap-3 px-4 sm:h-20 sm:gap-4 sm:px-8 lg:px-12">
        <div class="shrink-0">
            <x-brand-logo size="md" :href="url('/#beranda')" />
        </div>

        <nav
            aria-label="Navigasi utama"
            class="hidden items-center gap-1 rounded-full border border-white/10 bg-[#121215]/95 px-2.5 py-1.5 text-sm font-medium text-sk-secondary shadow-inner lg:flex"
        >
            <a href="{{ url('/#beranda') }}" data-tp-nav="beranda" class="tp-nav-pill is-active rounded-full px-4 py-2">Beranda</a>
            <a href="{{ url('/#cara-kerja') }}" data-tp-nav="cara-kerja" class="tp-nav-pill rounded-full px-4 py-2">Cara Kerja</a>
            <a href="{{ url('/#fitur') }}" data-tp-nav="fitur" class="tp-nav-pill rounded-full px-4 py-2">Fitur</a>
            <a href="{{ url('/#peran') }}" data-tp-nav="peran" class="tp-nav-pill rounded-full px-4 py-2">Peran Akun</a>
            <a href="{{ url('/panduan-overlay') }}" class="tp-nav-pill rounded-full px-4 py-2 {{ request()->is('panduan-overlay*') ? 'is-active' : '' }}">Streaming Overlay</a>
            <a href="{{ url('/forum') }}" class="tp-nav-pill rounded-full px-4 py-2 {{ request()->is('forum*') ? 'is-active' : '' }}">Forum Bug</a>
        </nav>

        <div class="hidden shrink-0 items-center gap-3 lg:flex">
            <x-button variant="primary" size="md" :href="url('/register')" class="px-5">Daftar</x-button>
            <x-button variant="secondary" size="md" :href="url('/login')" class="px-5">Masuk</x-button>
        </div>

        <button
            id="sk-landing-menu-btn"
            type="button"
            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-sk-border bg-[#181818] text-sk-text transition hover:border-sk-red-bright/50 lg:hidden"
            aria-label="Buka menu navigasi"
            aria-controls="sk-landing-mobile-menu"
            aria-expanded="false"
        >
            <svg id="tp-menu-icon-open" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
            </svg>
            <svg id="tp-menu-icon-close" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <nav id="sk-landing-mobile-menu" aria-label="Menu mobile" hidden class="border-t border-sk-border bg-[#0C0C0E] px-4 py-4 shadow-2xl lg:hidden sm:px-8">
        <div class="flex flex-col gap-1.5 text-sm font-medium text-sk-secondary">
            <a href="{{ url('/#beranda') }}" data-tp-nav-mobile="beranda" class="rounded-xl px-4 py-2.5 transition hover:bg-sk-elevated hover:text-sk-text">Beranda</a>
            <a href="{{ url('/#cara-kerja') }}" data-tp-nav-mobile="cara-kerja" class="rounded-xl px-4 py-2.5 transition hover:bg-sk-elevated hover:text-sk-text">Cara Kerja</a>
            <a href="{{ url('/#fitur') }}" data-tp-nav-mobile="fitur" class="rounded-xl px-4 py-2.5 transition hover:bg-sk-elevated hover:text-sk-text">Fitur</a>
            <a href="{{ url('/#peran') }}" data-tp-nav-mobile="peran" class="rounded-xl px-4 py-2.5 transition hover:bg-sk-elevated hover:text-sk-text">Peran Akun</a>
            <a href="{{ url('/panduan-overlay') }}" class="rounded-xl px-4 py-2.5 transition hover:bg-sk-elevated hover:text-sk-text {{ request()->is('panduan-overlay*') ? 'bg-sk-elevated text-sk-text' : '' }}">Streaming Overlay</a>
            <a href="{{ url('/forum') }}" class="rounded-xl px-4 py-2.5 transition hover:bg-sk-elevated hover:text-sk-text {{ request()->is('forum*') ? 'bg-sk-elevated text-sk-text' : '' }}">Forum Pelaporan Bug</a>
            <a href="{{ url('/#kontak-admin') }}" class="rounded-xl px-4 py-2.5 transition hover:bg-sk-elevated hover:text-sk-text">Hubungi Admin</a>
            <div class="mt-3 grid grid-cols-2 gap-3 border-t border-sk-border pt-4">
                <x-button variant="primary" size="md" :href="url('/register')" class="w-full">Daftar</x-button>
                <x-button variant="secondary" size="md" :href="url('/login')" class="w-full">Masuk</x-button>
            </div>
        </div>
    </nav>
</header>
