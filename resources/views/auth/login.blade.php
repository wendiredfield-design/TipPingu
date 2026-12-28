@component('layouts.guest', [
    'title' => 'Masuk — Supportku',
    'description' => 'Masuk ke dashboard kreator Supportku untuk mengelola donasi, wallet, payout, multimedia, dan customer service.',
])
    <div class="flex min-h-screen flex-col">
        <header class="border-b border-sk-border bg-sk-sidebar/85 backdrop-blur-md">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                    <span class="sk-gradient-bg flex h-8 w-8 items-center justify-center rounded-xl" aria-hidden="true">
                        <svg class="h-4.5 w-4.5 text-sk-text" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M13.2 2 4.5 13.4h6.1L10.8 22l8.7-11.4h-6.1L13.2 2Z" />
                        </svg>
                    </span>
                    <span class="text-sm font-bold tracking-[0.14em] text-sk-text sm:text-base">SUPPORTKU</span>
                </a>
                <x-button variant="secondary" size="sm" :href="url('/register')">Daftar Kreator</x-button>
            </div>
        </header>

        <main class="flex flex-1 items-center justify-center px-4 py-12 sm:px-6">
            <div class="w-full max-w-md">
                <div class="sk-card-elevated p-6 sm:p-8">
                    <div class="mb-6 text-center">
                        <span class="sk-gradient-bg mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl" aria-hidden="true">
                            <svg class="h-6 w-6 text-sk-text" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M13.2 2 4.5 13.4h6.1L10.8 22l8.7-11.4h-6.1L13.2 2Z" />
                            </svg>
                        </span>
                        <h1 class="text-2xl font-bold tracking-tight text-sk-text">Masuk ke Supportku</h1>
                        <p class="mt-1.5 text-sm text-sk-secondary">Akses dashboard donasi, wallet, dan customer service Anda.</p>
                    </div>

                    @if (session('status'))
                        <div role="status" class="mb-4 rounded-xl border border-emerald-500/40 bg-emerald-500/12 px-4 py-3 text-sm text-emerald-300">
                            {{ session('status') }}
                        </div>
                    @endif

                    <div id="loginAlert" role="alert" hidden class="mb-4 rounded-xl border border-sk-danger/50 bg-sk-red/18 px-4 py-3 text-sm text-[#FF8A93]"></div>

                    <form id="pageLoginForm" class="space-y-4">
                        <x-input id="email" name="email" type="email" label="Email" placeholder="nama@domain.com" autocomplete="email" required />

                        <div>
                            <x-input id="password" name="password" type="password" label="Password" placeholder="Masukkan password" autocomplete="current-password" required />
                            <div class="mt-2 flex justify-end">
                                <a href="{{ route('password.request') }}" class="text-xs font-medium text-[#FF6B77] transition hover:text-sk-text hover:underline">
                                    Lupa Password?
                                </a>
                            </div>
                        </div>

                        <x-turnstile action="login" id="turnstile-login-page" />

                        <x-button id="loginSubmitBtn" type="submit" class="w-full">
                            Masuk ke Dashboard
                        </x-button>
                    </form>

                    <div class="sk-metallic-line my-6"></div>

                    <p class="text-center text-sm text-sk-secondary">
                        Belum punya akun kreator?
                        <a href="{{ url('/register') }}" class="font-semibold text-[#FF6B77] transition hover:text-sk-text hover:underline">
                            Daftar sekarang
                        </a>
                    </p>
                </div>
            </div>
        </main>
    </div>

    @push('scripts')
        <script>
        (() => {
            const form = document.getElementById('pageLoginForm');
            const alertBox = document.getElementById('loginAlert');
            const submitBtn = document.getElementById('loginSubmitBtn');
            const TOKEN_KEY = 'donasi_sanctum_token';
            const CREATOR_FLAG_KEY = 'donasi_has_creator';

            function showError(msg) {
                alertBox.textContent = msg;
                alertBox.hidden = false;
            }

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                alertBox.hidden = true;
                submitBtn.disabled = true;
                submitBtn.textContent = 'Memverifikasi...';

                try {
                    const fd = new FormData(form);
                    const payload = {
                        email: String(fd.get('email') || '').trim(),
                        password: String(fd.get('password') || ''),
                        'cf-turnstile-response': String(fd.get('cf-turnstile-response') || ''),
                    };

                    const res = await fetch('/api/login', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                        },
                        body: JSON.stringify(payload),
                    });

                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Email atau password salah.');
                        throw new Error(msg);
                    }

                    sessionStorage.setItem(TOKEN_KEY, data.token);
                    sessionStorage.setItem(CREATOR_FLAG_KEY, data.creator ? '1' : '0');
                    window.location.href = '/dashboard';
                } catch (err) {
                    showError(err.message || 'Gagal masuk. Silakan coba lagi.');
                    if (window.turnstile) {
                        try { window.turnstile.reset('#turnstile-login-page'); } catch (_) {}
                    }
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Masuk ke Dashboard';
                }
            });
        })();
        </script>
    @endpush
@endcomponent
