@props([
    'title' => 'TipPingu',
    'pageTitle' => 'Overview',
    'active' => 'overview',
    'sidebarMode' => 'links',
    'dynamicProfile' => false,
])

<!doctype html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#080808">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/favicon-16x16.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/tippingu-icon-192.png') }}">
    <title>{{ $title }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="sk-ambient min-h-screen text-sk-text antialiased">
    <div class="flex min-h-screen">
        <!-- Desktop sidebar -->
        <aside class="hidden w-64 shrink-0 border-r border-sk-border bg-sk-sidebar lg:block">
            <div class="sticky top-0 flex h-screen flex-col">
                <x-sidebar :active="$active" :mode="$sidebarMode" />
            </div>
        </aside>

        <!-- Mobile drawer backdrop -->
        <div
            id="sk-drawer-backdrop"
            class="fixed inset-0 z-40 hidden bg-black/75 backdrop-blur-xs lg:hidden"
            aria-hidden="true"
            data-sk-drawer-close
        ></div>

        <!-- Mobile drawer -->
        <aside
            id="sk-mobile-drawer"
            role="dialog"
            aria-modal="true"
            aria-label="Navigasi utama"
            aria-hidden="true"
            inert
            class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] -translate-x-full border-r border-sk-border bg-sk-sidebar transition-transform duration-200 lg:hidden"
        >
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-end border-b border-sk-border px-4 py-3">
                    <button
                        type="button"
                        class="sk-btn sk-btn-ghost p-2 text-sk-secondary hover:text-sk-text"
                        aria-label="Tutup menu navigasi"
                        data-sk-drawer-close
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <x-sidebar :active="$active" :mode="$sidebarMode" />
            </div>
        </aside>

        <!-- Main content area -->
        <div class="flex min-w-0 flex-1 flex-col">
            <x-navbar :page-title="$pageTitle" :dynamic-profile="$dynamicProfile">
                @isset($headerActions)
                    <x-slot:actions>{{ $headerActions }}</x-slot:actions>
                @endisset
            </x-navbar>

            <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
                @if (session('status'))
                    <div role="status" class="mb-5 rounded-xl border border-emerald-500/40 bg-emerald-500/12 px-4 py-3 text-sm text-emerald-300">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="mb-5 rounded-xl border border-sk-danger/45 bg-sk-red/18 px-4 py-3 text-sm text-[#FF8A93]">
                        {{ session('error') }}
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    <x-toast />

    <script>
        // Minimal accessible UI helpers (isolated namespace; never touches window.Echo)
        window.TipPinguUI = window.TipPinguUI || (() => {
            let lastFocus = null;

            const drawer = () => document.getElementById('sk-mobile-drawer');
            const backdrop = () => document.getElementById('sk-drawer-backdrop');
            const toggleBtn = () => document.getElementById('sk-drawer-toggle');

            function openDrawer() {
                const d = drawer();
                const b = backdrop();
                if (!d || !b) return;
                lastFocus = document.activeElement;
                b.classList.remove('hidden');
                d.removeAttribute('inert');
                d.setAttribute('aria-hidden', 'false');
                d.classList.remove('-translate-x-full');
                toggleBtn()?.setAttribute('aria-expanded', 'true');
                document.body.classList.add('overflow-hidden');
                d.querySelector('[data-sk-drawer-close], a[href], button:not([disabled])')?.focus();
            }

            function closeDrawer() {
                const d = drawer();
                const b = backdrop();
                if (!d || !b) return;
                d.setAttribute('inert', '');
                d.setAttribute('aria-hidden', 'true');
                d.classList.add('-translate-x-full');
                b.classList.add('hidden');
                toggleBtn()?.setAttribute('aria-expanded', 'false');
                document.body.classList.remove('overflow-hidden');
                if (lastFocus && typeof lastFocus.focus === 'function') {
                    lastFocus.focus();
                }
            }

            function trapDrawerFocus(event) {
                const d = drawer();
                const openModal = document.querySelector('[role="dialog"]:not([hidden]):not(#sk-mobile-drawer)');
                if (!d || d.hasAttribute('inert') || openModal) return;

                const focusable = Array.from(d.querySelectorAll(
                    'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
                )).filter((element) => element.getClientRects().length > 0);
                if (focusable.length === 0) return;

                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (!d.contains(document.activeElement)) {
                    event.preventDefault();
                    (event.shiftKey ? last : first).focus();
                } else if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }

            function openModal(id) {
                const modal = document.getElementById(id);
                if (!modal) return;
                lastFocus = document.activeElement;
                modal.hidden = false;
                document.body.classList.add('overflow-hidden');
                const focusTarget = modal.querySelector('[data-sk-modal-focus], button, [href], input, select, textarea');
                focusTarget?.focus();
            }

            function closeModal(id) {
                const modal = typeof id === 'string' ? document.getElementById(id) : id;
                if (!modal) return;
                modal.hidden = true;
                document.body.classList.remove('overflow-hidden');
                if (lastFocus && typeof lastFocus.focus === 'function') {
                    lastFocus.focus();
                }
            }

            function toast(message, variant = 'primary') {
                const container = document.getElementById('sk-toast-container');
                if (!container) return;
                const el = document.createElement('div');
                el.setAttribute('role', variant === 'danger' ? 'alert' : 'status');
                const styles = {
                    primary: 'border-[#E32636]/45 bg-[#1B1212] text-[#F5F5F5]',
                    success: 'border-emerald-500/40 bg-[#0D1E14] text-emerald-300',
                    pending: 'border-[#EAB308]/40 bg-[#211C0A] text-[#FDE047]',
                    danger: 'border-[#E32636]/55 bg-[#260D0F] text-[#FF8A93]',
                };
                el.className = 'pointer-events-auto rounded-xl border px-4 py-3 text-sm font-medium shadow-xl transition-opacity duration-200 ' + (styles[variant] || styles.primary);
                el.textContent = String(message ?? '');
                container.appendChild(el);
                setTimeout(() => {
                    el.style.opacity = '0';
                    setTimeout(() => el.remove(), 220);
                }, 4200);
            }

            document.addEventListener('click', (e) => {
                if (e.target.closest('[data-sk-drawer-open]')) openDrawer();
                if (e.target.closest('[data-sk-drawer-close]')) closeDrawer();
                const openTrigger = e.target.closest('[data-sk-modal-open]');
                if (openTrigger) openModal(openTrigger.getAttribute('data-sk-modal-open'));
                const closeTrigger = e.target.closest('[data-sk-modal-close]');
                if (closeTrigger) closeModal(closeTrigger.closest('[role="dialog"]'));
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Tab') {
                    trapDrawerFocus(e);
                    return;
                }
                if (e.key !== 'Escape') return;
                const openDialog = document.querySelector('[role="dialog"]:not([hidden]):not(#sk-mobile-drawer)');
                if (openDialog) {
                    closeModal(openDialog);
                    return;
                }
                const d = drawer();
                if (d && !d.classList.contains('-translate-x-full')) {
                    closeDrawer();
                }
            });

            return { openDrawer, closeDrawer, openModal, closeModal, toast };
        })();
    </script>

    @stack('scripts')
</body>
</html>
