@component('layouts.guest', [
    'title' => 'Daftar Kreator — TipPingu',
    'description' => 'Buat akun kreator TipPingu untuk mulai menerima dukungan QRIS, audio, voice note, dan link video.',
])
    <div class="flex min-h-screen flex-col">
        <header class="border-b border-sk-border bg-sk-sidebar/85 backdrop-blur-md">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <x-brand-logo size="sm" :href="url('/')" />
                <x-button variant="secondary" size="sm" :href="url('/login')">Masuk</x-button>
            </div>
        </header>

        <main class="flex flex-1 items-center justify-center px-4 py-12 sm:px-6">
            <div class="w-full max-w-md">
                <div class="sk-card-elevated p-6 sm:p-8">
                    <div class="mb-6 text-center">
                        <div class="mb-3 flex justify-center">
                            <x-brand-logo size="xl" :show-text="false" />
                        </div>
                        <h1 class="text-2xl font-bold tracking-tight text-sk-text">Daftar Akun Kreator</h1>
                        <p class="mt-1.5 text-sm text-sk-secondary">Siapkan halaman donasi unik dan overlay OBS Anda.</p>
                    </div>

                    <div id="registerAlert" role="alert" hidden class="mb-4 rounded-xl border border-sk-danger/50 bg-sk-red/18 px-4 py-3 text-sm text-[#FF8A93]"></div>

                    <form id="pageRegisterForm" class="space-y-3.5">
                        <x-input id="reg_name" name="name" type="text" label="Nama Tampilan" minlength="2" maxlength="60" placeholder="Nama kreator kamu" required />
                        <x-input id="reg_username" name="username" type="text" label="Username (URL Donasi)" minlength="3" maxlength="30" pattern="[a-zA-Z0-9_]+" placeholder="huruf, angka, underscore" hint="Dipakai sebagai tautan publik /u/username" required />
                        <x-input id="reg_email" name="email" type="email" label="Email (@gmail.com)" placeholder="nama@gmail.com" autocomplete="email" hint="Hanya mendukung akun @gmail.com" required />
                        <x-input id="reg_password" name="password" type="password" label="Password" minlength="8" placeholder="Minimal 8 karakter" autocomplete="new-password" hint="Minimal 8 karakter, kombinasi huruf dan angka" required />
                        <x-input id="reg_password_confirmation" name="password_confirmation" type="password" label="Konfirmasi Password" minlength="8" placeholder="Ulangi password" autocomplete="new-password" required />

                        <div class="space-y-3 rounded-xl border border-sk-border bg-sk-bg/70 p-4">
                            <div>
                                <p class="text-xs font-semibold text-sk-text">Rekening Bank / E-Wallet Penarikan</p>
                                <p class="mt-0.5 text-[11px] text-sk-muted">Dipakai untuk pencairan otomatis tanpa menunggu konfirmasi admin.</p>
                            </div>
                            <div class="space-y-1.5">
                                <label for="reg_bank_code" class="block text-sm font-medium text-sk-secondary">Pilih Bank / E-Wallet</label>
                                <select id="reg_bank_code" name="bank_code" required class="sk-input">
                                    <option value="">— Pilih Bank atau E-Wallet —</option>
                                    @foreach (config('donation.banks', []) as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <x-input id="reg_account_number" name="account_number" type="text" inputmode="numeric" label="Nomor Rekening / No. HP E-Wallet" minlength="8" maxlength="20" pattern="[0-9]{8,20}" placeholder="Contoh: 081234567890 atau 1234567890" required />
                            <x-input id="reg_account_holder" name="account_holder" type="text" label="Nama Pemilik Rekening / Akun" minlength="3" maxlength="100" placeholder="Sesuai buku tabungan / akun e-wallet" required />
                        </div>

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
                    const emailVal = String(payload.email || '').trim().toLowerCase();
                    if (!/^[a-z0-9._%+-]+@gmail\.com$/i.test(emailVal)) {
                        throw new Error('Pendaftaran hanya mendukung email @gmail.com.');
                    }
                    payload.email = emailVal;

                    const res = await fetch(@json(url('/api/register')), {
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
                    window.tpNotify?.('Akun kreator berhasil dibuat! Email konfirmasi dikirim.', 'success');
                    setTimeout(() => { window.location.href = @json(url('/dashboard')); }, 300);
                } catch (err) {
                    const errMsg = err.message || 'Registrasi gagal. Silakan periksa kembali data Anda.';
                    showError(errMsg);
                    window.tpNotify?.(errMsg, 'error');
                    if (window.turnstile) {
                        try { window.resetTurnstile('#turnstile-register-page'); } catch (_) {}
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
