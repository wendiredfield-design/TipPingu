@props([
    'pageTitle' => 'Overview',
    'dynamicProfile' => false,
])

<header class="sticky top-0 z-30 border-b border-sk-border bg-sk-sidebar/90 backdrop-blur-md">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-3">
            <button
                id="sk-drawer-toggle"
                type="button"
                class="sk-btn sk-btn-secondary p-2 lg:hidden"
                aria-label="Buka menu navigasi"
                aria-controls="sk-mobile-drawer"
                aria-expanded="false"
                data-sk-drawer-open
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                </svg>
            </button>

            <div class="flex min-w-0 items-center lg:hidden">
                <x-brand-logo size="sm" :href="url('/')" />
            </div>

            <h1 id="skNavbarTitle" class="hidden truncate text-lg font-semibold tracking-tight text-sk-text lg:block">{{ $pageTitle }}</h1>
        </div>

        <div class="flex shrink-0 items-center gap-2.5 sm:gap-3">
            @isset($actions)
                {{ $actions }}
            @endisset

            @if ($dynamicProfile)
                <div id="skNavProfile" hidden class="flex items-center gap-2.5 rounded-xl border border-sk-border bg-sk-card px-2.5 py-1.5 sm:px-3">
                    <span id="skNavAvatar" class="flex h-7 w-7 shrink-0 items-center justify-center overflow-hidden rounded-full border border-sk-red-bright/40 bg-sk-red/20 text-xs font-bold text-[#FF8A93]" aria-hidden="true">?</span>
                    <img id="skNavAvatarImg" src="" alt="" hidden class="h-7 w-7 shrink-0 rounded-full object-cover ring-1 ring-sk-red-bright/50">
                    <div class="hidden min-w-0 sm:block">
                        <div class="flex items-center gap-2">
                            <span id="skNavName" class="max-w-[140px] truncate text-xs font-semibold text-sk-text"></span>
                            <span id="skNavRole" class="inline-flex items-center rounded-full border border-sk-red-bright/40 bg-sk-red/18 px-2 py-0.5 text-[10px] font-semibold leading-none text-[#FF8A93]"></span>
                        </div>
                        <p id="skNavEmail" class="max-w-[180px] truncate text-[11px] text-sk-muted"></p>
                    </div>
                </div>
            @else
                @auth
                    <div class="flex items-center gap-2.5 rounded-xl border border-sk-border bg-sk-card px-3 py-1.5">
                        @if (auth()->user()->profile_photo_url)
                            <img src="{{ auth()->user()->profile_photo_url }}" alt="{{ auth()->user()->name }}" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';" class="h-7 w-7 shrink-0 rounded-full object-cover ring-1 ring-sk-red-bright/50">
                            <span style="display:none" class="h-7 w-7 items-center justify-center rounded-full border border-sk-red-bright/40 bg-sk-red/20 text-xs font-bold text-[#FF8A93]" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                            </span>
                        @else
                            <span class="flex h-7 w-7 items-center justify-center rounded-full border border-sk-red-bright/40 bg-sk-red/20 text-xs font-bold text-[#FF8A93]" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                            </span>
                        @endif
                        <span class="hidden max-w-[140px] truncate text-sm font-medium text-sk-text sm:block">
                            {{ auth()->user()->name }}
                        </span>
                    </div>
                @endauth
            @endif
        </div>
    </div>
</header>
