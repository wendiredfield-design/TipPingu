@props([
    'active' => 'overview',
    'mode' => 'links',
])

@php
    $isTabs = $mode === 'tabs';

    $items = [
        [
            'key' => 'overview',
            'label' => 'Overview',
            'href' => url('/dashboard'),
            'enabled' => true,
            'scope' => 'creator',
            'icon' => 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z',
        ],
        [
            'key' => 'donations',
            'label' => 'Riwayat Donasi',
            'href' => url('/history'),
            'enabled' => true,
            'scope' => 'creator',
            'icon' => 'M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z',
        ],
        [
            'key' => 'wallet',
            'label' => 'Wallet & Liability',
            'href' => url('/dashboard'),
            'enabled' => $isTabs,
            'scope' => 'creator',
            'icon' => 'M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3',
        ],
        [
            'key' => 'payouts',
            'label' => 'Payout',
            'href' => url('/dashboard'),
            'enabled' => $isTabs,
            'scope' => 'creator',
            'icon' => 'M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75',
        ],
        [
            'key' => 'overlay',
            'label' => 'Streaming Overlay',
            'href' => url('/dashboard'),
            'enabled' => $isTabs,
            'scope' => 'creator',
            'icon' => 'M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25',
        ],
        [
            'key' => 'support',
            'label' => 'Customer Service',
            'href' => url('/support'),
            'enabled' => true,
            'scope' => 'all',
            'icon' => 'M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z',
        ],
        [
            'key' => 'profile',
            'label' => 'Profil Pengguna',
            'href' => url('/profile'),
            'enabled' => true,
            'scope' => 'all',
            'icon' => 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z',
        ],
        [
            'key' => 'settings',
            'label' => 'Pengaturan Akun',
            'href' => url('/settings'),
            'enabled' => true,
            'scope' => 'all',
            'icon' => 'M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z',
        ],
    ];
@endphp

<div class="flex h-full flex-col">
    <!-- Brand -->
    <div class="border-b border-sk-border px-5 py-4">
        <x-brand-logo size="md" :href="url('/')" :show-tagline="true" />
    </div>

    <!-- Navigation -->
    <nav aria-label="Menu navigasi kreator" class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        @foreach ($items as $item)
            @if ($isTabs && $item['enabled'])
                <button
                    type="button"
                    data-sk-tab="{{ $item['key'] }}"
                    @if ($item['scope'] === 'creator') data-sk-creator-nav @endif
                    @if ($active === $item['key']) aria-current="page" @endif
                    class="sk-nav-item w-full text-left {{ $active === $item['key'] ? 'sk-nav-item-active' : '' }}"
                >
                    <svg class="sk-nav-icon h-5 w-5 shrink-0 {{ $active === $item['key'] ? 'text-sk-red-bright' : 'text-sk-muted' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                    </svg>
                    <span class="truncate">{{ $item['label'] }}</span>
                </button>
            @elseif ($item['enabled'] && $item['href'])
                <a
                    href="{{ $item['href'] }}"
                    @if ($active === $item['key']) aria-current="page" @endif
                    class="sk-nav-item {{ $active === $item['key'] ? 'sk-nav-item-active' : '' }}"
                >
                    <svg class="h-5 w-5 shrink-0 {{ $active === $item['key'] ? 'text-sk-red-bright' : 'text-sk-muted' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                    </svg>
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @endif
        @endforeach

        @if ($isTabs)
            <div data-sk-admin-nav hidden class="mt-4 space-y-1 border-t border-sk-border pt-4">
                <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-sk-muted">Administrasi</p>
                <button
                    type="button"
                    data-sk-tab="admin-overview"
                    class="sk-nav-item w-full text-left"
                >
                    <svg class="sk-nav-icon h-5 w-5 shrink-0 text-sk-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                    </svg>
                    <span class="flex-1 truncate">Ringkasan Platform</span>
                    <x-badge variant="primary" size="xs">Admin</x-badge>
                </button>
                <button
                    type="button"
                    data-sk-tab="admin-transactions"
                    class="sk-nav-item w-full text-left"
                >
                    <svg class="sk-nav-icon h-5 w-5 shrink-0 text-sk-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 5.25h16.5m-16.5 4.5h16.5m-16.5 4.5h16.5m-16.5 4.5h16.5" />
                    </svg>
                    <span class="flex-1 truncate">Transaksi Global</span>
                    <x-badge variant="primary" size="xs">Admin</x-badge>
                </button>
                <button
                    type="button"
                    data-sk-tab="admin-users"
                    class="sk-nav-item w-full text-left"
                >
                    <svg class="sk-nav-icon h-5 w-5 shrink-0 text-sk-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                    </svg>
                    <span class="flex-1 truncate">Daftar Kreator / User</span>
                    <x-badge variant="primary" size="xs">Admin</x-badge>
                </button>
                <button
                    type="button"
                    data-sk-tab="admin-payouts"
                    class="sk-nav-item w-full text-left"
                >
                    <svg class="sk-nav-icon h-5 w-5 shrink-0 text-sk-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                    </svg>
                    <span class="flex-1 truncate">Admin Payout</span>
                    <x-badge variant="primary" size="xs">Admin</x-badge>
                </button>
                <button
                    type="button"
                    data-sk-tab="admin-cs"
                    class="sk-nav-item w-full text-left"
                >
                    <svg class="sk-nav-icon h-5 w-5 shrink-0 text-sk-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                    </svg>
                    <span class="flex-1 truncate">Admin CS</span>
                    <x-badge variant="primary" size="xs">Admin</x-badge>
                </button>
            </div>
        @endif
    </nav>

    <!-- Bottom info -->
    <div class="space-y-2 border-t border-sk-border px-4 py-4">
        <a href="{{ url('/forum') }}" class="flex items-center gap-2 text-xs font-medium text-sk-secondary transition hover:text-sk-text">
            <svg class="h-4 w-4 text-[#FF8A93]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 12.75c1.148 0 2.278.08 3.383.237 1.037.146 1.866.966 1.866 2.013 0 3.728-2.35 6.75-5.25 6.75S6.75 18.728 6.75 15c0-1.046.83-1.867 1.866-2.013A24.204 24.204 0 0 1 12 12.75Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 12.75v9M9.75 9.75a2.25 2.25 0 1 1 4.5 0M4.5 12h3m9 0h3" />
            </svg>
            Forum &amp; Laporan Bug
        </a>
        <a href="{{ url('/') }}" class="flex items-center gap-2 text-xs font-medium text-sk-secondary transition hover:text-sk-text">
            <svg class="h-4 w-4 text-sk-red-bright" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Beranda
        </a>
    </div>
</div>
