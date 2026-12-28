@component('layouts.guest', [
    'title' => 'Daftar Kreator — Supportku',
    'description' => 'Buat akun kreator Supportku untuk mulai menerima dukungan QRIS, audio, voice note, dan link video.',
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
                <x-button variant="secondary" size="sm" :href="url('/login')">Masuk</x-button>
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
                        <h1 class="text-2xl font-bold tracking-tight text-sk-text">Daftar Akun Kreator</h1>
                        <p class="mt-1.5 text-sm text-sk-secondary">Siapkan halaman donasi unik dan overlay OBS Anda.</p>
                    </div>

                    <div id="registerAlert" role="alert" hidden class="mb-4 rounded-xl border border-sk-danger/50 bg-sk-red/18 px-4 py-3 text-sm text-[#FF8A93]"></div>

                    <form id="pageRegisterForm" class="space-y-3.5">
                        <x-input id="reg_name" name="name" type="text" label="Nama Tampilan" minlength="2" maxlength="60" placeholder="Nama kreator kamu" required />
                        <x-input id="reg_username" name="username" type="text" label="Username (URL Donasi)" minlength="3" maxlength="30" pattern="[a-zA-Z0-9_]+" placeholder="huruf, angka, underscore" hint="Dipakai sebagai tautan publik /u/username" required />
                        <x-input id="reg_email" name="email" type="email" label="Email" placeholder="nama@domain.com" autocomplete="email" required />
                        <x-input id="reg_password" name="password" type="password" label="Password" minlength="8" placeholder="Minimal 8 karakter" autocomplete="new-password" hint="Minimal 8 karakter, kombinasi huruf dan angka" required />
                        <x-input id="reg_password_confirmation" name="password_confirmation" type="password" label="Konfirmasi Password" minlength="8" placeholder="Ulangi password" autocomplete="new-password" required />

                        <x-turnstile action="register" id="turnstile-register-page" />

                        <x-button id="registerSubmitBtn" type="submit" class="w-full">
                            Buat Akun Kreator
                        </x-button>
                    </form>

                    <div class="sk-metallic-line my-6"></div>

                    <p class="text-center text-sm text-sk-secondary">
                        Sudah punya akun?
                        <a href="{{ url('/login') }}" class="font-semibold text-[#FF6B77] transition hover:text-sk-text hover:underline">
                            Masuk di sini
                        </a>
                    </p>
                </div>
            </div>
        </main>
    </div>

    @push('scripts')
        <script>
        (() => {
            const form = document.getElementById('pageRegisterForm');
            const alertBox = document.getElementById('registerAlert');
            const submitBtn = document.getElementById('registerSubmitBtn');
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
                submitBtn.textContent = 'Mendaftarkan...';

                try {
                    const fd = new FormData(form);
                    const payload = Object.fromEntries(fd.entries());

                    const res = await fetch('/api/register', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                        },
                        body: JSON.stringify(payload),
                    });

                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Registrasi gagal.');
                        throw new Error(msg);
                    }

                    sessionStorage.setItem(TOKEN_KEY, data.token);
                    sessionStorage.setItem(CREATOR_FLAG_KEY, '1');
                    window.location.href = '/dashboard';
                } catch (err) {
                    showError(err.message || 'Registrasi gagal. Silakan periksa kembali data Anda.');
                    if (window.turnstile) {
                        try { window.turnstile.reset('#turnstile-register-page'); } catch (_) {}
                    }
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Buat Akun Kreator';
                }
            });
        })();
        </script>
    @endpush
@endcomponent
