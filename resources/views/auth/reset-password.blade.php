@component('layouts.guest', [
    'title' => 'Reset Password — Supportku',
    'description' => 'Buat password baru yang aman untuk akun Supportku Anda.',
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
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl border border-sk-red-bright/40 bg-sk-red/18 text-sk-red-bright" aria-hidden="true">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" />
                            </svg>
                        </div>
                        <h1 class="text-2xl font-bold tracking-tight text-sk-text">Buat Password Baru</h1>
                        <p class="mt-1.5 text-sm text-sk-secondary">Pastikan password baru kuat dan berbeda dari sebelumnya.</p>
                    </div>

                    @if ($errors->any())
                        <div role="alert" class="mb-4 rounded-xl border border-sk-danger/50 bg-sk-red/18 px-4 py-3 text-sm text-[#FF8A93]">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">

                        <x-input
                            id="email"
                            name="email"
                            type="email"
                            label="Alamat Email"
                            :value="old('email', $email)"
                            placeholder="nama@domain.com"
                            autocomplete="email"
                            required
                        />

                        <x-input
                            id="password"
                            name="password"
                            type="password"
                            label="Password Baru"
                            minlength="8"
                            placeholder="Minimal 8 karakter"
                            autocomplete="new-password"
                            hint="Minimal 8 karakter, kombinasi huruf dan angka"
                            required
                        />

                        <x-input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            label="Konfirmasi Password Baru"
                            minlength="8"
                            placeholder="Ulangi password baru"
                            autocomplete="new-password"
                            required
                        />

                        <x-button type="submit" class="w-full">
                            Simpan Password Baru
                        </x-button>
                    </form>

                    <div class="sk-metallic-line my-6"></div>

                    <p class="text-center text-sm text-sk-secondary">
                        Tautan kedaluwarsa?
                        <a href="{{ route('password.request') }}" class="font-semibold text-[#FF6B77] transition hover:text-sk-text hover:underline">
                            Minta tautan baru
                        </a>
                    </p>
                </div>
            </div>
        </main>
    </div>
@endcomponent
