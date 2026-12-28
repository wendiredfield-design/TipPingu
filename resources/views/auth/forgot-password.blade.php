@component('layouts.guest', [
    'title' => 'Lupa Password — Supportku',
    'description' => 'Minta tautan reset password aman untuk akun Supportku Anda.',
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
                <x-button variant="secondary" size="sm" :href="url('/login')">Kembali Masuk</x-button>
            </div>
        </header>

        <main class="flex flex-1 items-center justify-center px-4 py-12 sm:px-6">
            <div class="w-full max-w-md">
                <div class="sk-card-elevated p-6 sm:p-8">
                    <div class="mb-6 text-center">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl border border-sk-red-bright/40 bg-sk-red/18 text-sk-red-bright" aria-hidden="true">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                            </svg>
                        </div>
                        <h1 class="text-2xl font-bold tracking-tight text-sk-text">Lupa Password?</h1>
                        <p class="mt-1.5 text-sm leading-relaxed text-sk-secondary">
                            Masukkan alamat email akun Anda. Jika terdaftar, kami akan mengirimkan tautan aman untuk mengatur ulang password.
                        </p>
                    </div>

                    @if (session('status'))
                        <div role="status" class="mb-4 rounded-xl border border-emerald-500/40 bg-emerald-500/12 px-4 py-3 text-sm leading-relaxed text-emerald-300">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div role="alert" class="mb-4 rounded-xl border border-sk-danger/50 bg-sk-red/18 px-4 py-3 text-sm text-[#FF8A93]">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                        @csrf
                        <x-input
                            id="email"
                            name="email"
                            type="email"
                            label="Alamat Email Terdaftar"
                            :value="old('email')"
                            placeholder="nama@domain.com"
                            autocomplete="email"
                            required
                        />

                        <x-turnstile action="forgot_password" id="turnstile-forgot-password" />

                        <x-button type="submit" class="w-full">
                            Kirim Tautan Reset Password
                        </x-button>
                    </form>

                    <div class="sk-metallic-line my-6"></div>

                    <p class="text-center text-sm text-sk-secondary">
                        Ingat password Anda?
                        <a href="{{ url('/login') }}" class="font-semibold text-[#FF6B77] transition hover:text-sk-text hover:underline">
                            Masuk ke Dashboard
                        </a>
                    </p>
                </div>
            </div>
        </main>
    </div>
@endcomponent
