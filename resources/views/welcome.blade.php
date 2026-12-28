@component('layouts.guest', [
    'title' => 'Supportku — Platform Dukungan Kreator Multimedia & QRIS',
    'description' => 'Terima dukungan penonton melalui QRIS, pesan teks, link video, voice note, dan audio/musik dengan keamanan Turnstile dan ledger append-only.',
])
    <!-- Landing Navbar -->
    <header class="sticky top-0 z-30 border-b border-sk-border bg-sk-sidebar/90 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sk-red-bright">
                <span class="sk-gradient-bg flex h-8 w-8 shrink-0 items-center justify-center rounded-xl" aria-hidden="true">
                    <svg class="h-4.5 w-4.5 text-sk-text" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M13.2 2 4.5 13.4h6.1L10.8 22l8.7-11.4h-6.1L13.2 2Z" />
                    </svg>
                </span>
                <span class="text-sm font-bold tracking-[0.16em] text-sk-text sm:text-base">SUPPORTKU</span>
            </a>

            <nav aria-label="Navigasi utama" class="hidden items-center gap-6 text-sm text-sk-secondary md:flex">
                <a href="#tentang" class="transition hover:text-sk-text">Tentang</a>
                <a href="#cara-kerja" class="transition hover:text-sk-text">Cara Kerja</a>
                <a href="#fitur" class="transition hover:text-sk-text">Fitur</a>
                <a href="#multimedia" class="transition hover:text-sk-text">Multimedia</a>
                <a href="#qris" class="transition hover:text-sk-text">QRIS</a>
            </nav>

            <div class="hidden items-center gap-2.5 md:flex">
                <x-button variant="secondary" size="sm" :href="url('/login')">Masuk</x-button>
                <x-button variant="primary" size="sm" :href="url('/register')">Daftar Kreator</x-button>
            </div>

            <button
                id="sk-landing-menu-btn"
                type="button"
                class="sk-btn sk-btn-secondary p-2 md:hidden"
                aria-label="Buka menu navigasi"
                aria-controls="sk-landing-mobile-menu"
                aria-expanded="false"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                </svg>
            </button>
        </div>

        <nav id="sk-landing-mobile-menu" aria-label="Menu mobile" hidden class="border-t border-sk-border bg-sk-sidebar px-4 py-4 md:hidden">
            <div class="flex flex-col gap-3 text-sm text-sk-secondary">
                <a href="#tentang" class="rounded-lg px-2 py-1.5 transition hover:bg-sk-elevated hover:text-sk-text">Tentang</a>
                <a href="#cara-kerja" class="rounded-lg px-2 py-1.5 transition hover:bg-sk-elevated hover:text-sk-text">Cara Kerja</a>
                <a href="#fitur" class="rounded-lg px-2 py-1.5 transition hover:bg-sk-elevated hover:text-sk-text">Fitur</a>
                <a href="#multimedia" class="rounded-lg px-2 py-1.5 transition hover:bg-sk-elevated hover:text-sk-text">Multimedia</a>
                <a href="#qris" class="rounded-lg px-2 py-1.5 transition hover:bg-sk-elevated hover:text-sk-text">QRIS</a>
                <div class="mt-2 grid grid-cols-2 gap-2 border-t border-sk-border pt-3">
                    <x-button variant="secondary" size="sm" :href="url('/login')">Masuk</x-button>
                    <x-button variant="primary" size="sm" :href="url('/register')">Daftar</x-button>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <!-- Hero Section -->
        <section class="relative overflow-hidden border-b border-sk-border/80">
            <div class="mx-auto grid max-w-6xl grid-cols-1 items-center gap-10 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-12 lg:px-8">
                <div class="lg:col-span-7">
                    <x-badge variant="primary">Platform Dukungan Kreator Premium</x-badge>

                    <h1 class="mt-5 text-3xl font-bold leading-tight tracking-tight text-sk-text sm:text-5xl">
                        Terima Dukungan <span class="sk-gradient-text">QRIS &amp; Multimedia</span> untuk Setiap Siaranmu
                    </h1>

                    <p class="mt-5 max-w-xl text-base leading-relaxed text-sk-secondary sm:text-lg">
                        Supportku menghadirkan donasi QRIS instan dengan pesan teks, link video, voice note, dan audio/musik,
                        Customer Service multimedia, proteksi Cloudflare Turnstile, serta pencatatan wallet append-only.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <x-button variant="primary" size="lg" :href="url('/register')">
                            Mulai Sekarang
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </x-button>
                        <x-button variant="secondary" size="lg" :href="url('/dashboard')">
                            Buka Dashboard
                        </x-button>
                    </div>

                    <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-sk-secondary">
                        <span class="inline-flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-full bg-sk-red-bright" aria-hidden="true"></span>
                            Proteksi Cloudflare Turnstile
                        </span>
                        <span class="inline-flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-full bg-sk-red" aria-hidden="true"></span>
                            Ledger append-only di database
                        </span>
                        <span class="inline-flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-full bg-sk-red-bright" aria-hidden="true"></span>
                            Voice note, audio &amp; link video
                        </span>
                    </div>
                </div>

                <!-- Structural workflow preview -->
                <div class="lg:col-span-5">
                    <div class="sk-card-elevated p-5 sm:p-6">
                        <div class="flex items-center justify-between border-b border-sk-border pb-4">
                            <div class="flex items-center gap-2.5">
                                <span class="sk-gradient-bg flex h-8 w-8 items-center justify-center rounded-lg" aria-hidden="true">
                                    <svg class="h-4 w-4 text-sk-text" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M13.2 2 4.5 13.4h6.1L10.8 22l8.7-11.4h-6.1L13.2 2Z" />
                                    </svg>
                                </span>
                                <div>
                                    <p class="text-sm font-semibold text-sk-text">Alur Transaksi Aman</p>
                                    <p class="text-xs text-sk-muted">Arsitektur inti Supportku</p>
                                </div>
                            </div>
                            <x-badge variant="primary" size="xs">QRIS</x-badge>
                        </div>

                        <ol class="mt-5 space-y-3.5 text-sm">
                            <li class="flex items-start gap-3 rounded-xl border border-sk-border bg-sk-bg/70 p-3.5">
                                <span class="sk-gradient-bg flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold text-sk-text">1</span>
                                <div>
                                    <p class="font-semibold text-sk-text">Donatur Kirim Dukungan &amp; Media</p>
                                    <p class="mt-0.5 text-xs text-sk-secondary">Pilih teks, link video, rekam voice note, atau unggah musik/audio lalu scan QRIS.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3 rounded-xl border border-sk-border bg-sk-bg/70 p-3.5">
                                <span class="sk-gradient-bg flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold text-sk-text">2</span>
                                <div>
                                    <p class="font-semibold text-sk-text">Verifikasi Server &amp; Ledger</p>
                                    <p class="mt-0.5 text-xs text-sk-secondary">Webhook SHA-512 &amp; Turnstile diverifikasi di backend sebelum saldo dikredit.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3 rounded-xl border border-sk-border bg-sk-bg/70 p-3.5">
                                <span class="sk-gradient-bg flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold text-sk-text">3</span>
                                <div>
                                    <p class="font-semibold text-sk-text">Alert OBS &amp; Siap Payout</p>
                                    <p class="mt-0.5 text-xs text-sk-secondary">Notifikasi multimedia terkirim realtime; saldo tersedia terpisah dari liability.</p>
                                </div>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <!-- About Supportku -->
        <section id="tentang" class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#FF6B77]">Tentang Supportku</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-sk-text sm:text-3xl">
                    Dirancang untuk Transparansi, Keamanan &amp; Interaksi Kreator
                </h2>
                <p class="mt-4 text-sm leading-relaxed text-sk-secondary sm:text-base">
                    Supportku menggabungkan pengalaman dukungan penonton yang ekspresif dengan fondasi keamanan dan akuntansi yang ketat.
                    Setiap mutasi saldo dicatat secara append-only, setiap unggahan media dilindungi penyimpanan privat dan signed URL,
                    serta seluruh formulir rawan spam dijaga Cloudflare Turnstile.
                </p>
            </div>

            <div class="mt-10 grid grid-cols-1 gap-4 md:grid-cols-3">
                <article class="sk-card-interactive p-6">
                    <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl border border-sk-red-bright/40 bg-sk-red/18 text-sk-red-bright" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-sk-text">Keamanan Berlapis</h3>
                    <p class="mt-2 text-sm leading-relaxed text-sk-secondary">
                        Cloudflare Turnstile backend, rate limiting login &amp; form, token reset password aman, dan ledger append-only.
                    </p>
                </article>

                <article class="sk-card-interactive p-6">
                    <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl border border-sk-red-bright/40 bg-sk-red/18 text-sk-red-bright" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m3.75 13.5 10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z" />
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-sk-text">Pengiriman Realtime</h3>
                    <p class="mt-2 text-sm leading-relaxed text-sk-secondary">
                        Ditenagai Laravel Echo dan Reverb dengan antrean persisten sehingga alert tetap muncul setelah koneksi pulih.
                    </p>
                </article>

                <article class="sk-card-interactive p-6">
                    <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl border border-sk-pending/40 bg-sk-pending/12 text-[#FDE047]" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.007v.008H12v-.008ZM3.697 16.126c-.866 1.5.217 3.374 1.948 3.374h12.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L3.697 16.126Z" />
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-sk-text">Liability Terpisah</h3>
                    <p class="mt-2 text-sm leading-relaxed text-sk-secondary">
                        Kekurangan dana akibat refund atau chargeback pasca-payout dicatat terpisah dan dilunasi otomatis dari pendapatan berikutnya.
                    </p>
                </article>
            </div>
        </section>

        <!-- Multimedia Showcase -->
        <section id="multimedia" class="border-y border-sk-border/80 bg-sk-sidebar/60">
            <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#FF6B77]">Dukungan &amp; CS Multimedia</p>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-sk-text sm:text-3xl">
                        Lebih dari Sekadar Pesan Teks
                    </h2>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @php
                        $mediaTypes = [
                            ['title' => 'Pesan Teks', 'desc' => 'Kirim dukungan atau keluhan lengkap dengan timestamp, filter moderasi, dan status baca.'],
                            ['title' => 'Link Video', 'desc' => 'Bagikan YouTube, Vimeo, TikTok, atau Twitch dengan preview aman dan tautan siap klik.'],
                            ['title' => 'Voice Note', 'desc' => 'Rekam suara langsung lewat browser atau unggah rekaman suara dengan player audio instan.'],
                            ['title' => 'Musik & Audio', 'desc' => 'Dukung format MP3, WAV, OGG, M4A, AAC, FLAC, dan WEBM dengan penyimpanan privat aman.'],
                        ];
                    @endphp
                    @foreach ($mediaTypes as $m)
                        <article class="sk-card-interactive p-5">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-sk-red-bright/35 bg-sk-red/18 text-xs font-bold text-[#FF8A93]">{{ $loop->iteration }}</span>
                            <h3 class="mt-4 text-base font-semibold text-sk-text">{{ $m['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-sk-secondary">{{ $m['desc'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- How It Works -->
        <section id="cara-kerja" class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#FF6B77]">Cara Kerja</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-sk-text sm:text-3xl">
                    Mulai Menerima Dukungan dalam Tiga Langkah
                </h2>
            </div>

            <div class="mt-10 grid grid-cols-1 gap-5 md:grid-cols-3">
                <article class="sk-card-interactive p-6">
                    <span class="sk-gradient-bg inline-flex h-8 w-8 items-center justify-center rounded-lg text-sm font-bold text-sk-text">01</span>
                    <h3 class="mt-4 text-base font-semibold text-sk-text">Buat Akun Kreator</h3>
                    <p class="mt-2 text-sm leading-relaxed text-sk-secondary">
                        Daftar dengan perlindungan Cloudflare Turnstile untuk mendapatkan URL donasi unik dan overlay OBS pribadi.
                    </p>
                </article>

                <article class="sk-card-interactive p-6">
                    <span class="sk-gradient-bg inline-flex h-8 w-8 items-center justify-center rounded-lg text-sm font-bold text-sk-text">02</span>
                    <h3 class="mt-4 text-base font-semibold text-sk-text">Bagikan &amp; Pasang Overlay</h3>
                    <p class="mt-2 text-sm leading-relaxed text-sk-secondary">
                        Bagikan tautan halaman donasi ke penonton dan tempel URL overlay ke OBS atau TikTok LIVE Studio.
                    </p>
                </article>

                <article class="sk-card-interactive p-6">
                    <span class="sk-gradient-bg inline-flex h-8 w-8 items-center justify-center rounded-lg text-sm font-bold text-sk-text">03</span>
                    <h3 class="mt-4 text-base font-semibold text-sk-text">Pantau &amp; Ajukan Payout</h3>
                    <p class="mt-2 text-sm leading-relaxed text-sk-secondary">
                        Lacak riwayat donasi multimedia, audit wallet ledger, hubungi CS, dan tarik saldo kapan saja.
                    </p>
                </article>
            </div>
        </section>

        <!-- Creator Features -->
        <section id="fitur" class="border-t border-sk-border/80 bg-sk-sidebar/50">
            <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#FF6B77]">Fitur Kreator</p>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-sk-text sm:text-3xl">
                        Semua Kebutuhan Streaming &amp; Pencatatan Saldo dalam Satu Platform
                    </h2>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @php
                        $features = [
                            ['title' => 'Dashboard & Riwayat Donasi', 'desc' => 'Filter donasi berdasarkan status & tanggal, putar voice note/musik, dan buka link video langsung.'],
                            ['title' => 'OBS Overlay & TTS Indonesia', 'desc' => 'Tampilan transparan Black & Metallic Red, chime audio, TTS id-ID, skip, replay, dan rotasi token.'],
                            ['title' => 'Customer Service Multimedia', 'desc' => 'Tiket bantuan dua arah mendukung teks, link video, rekaman voice note, dan lampiran audio aman.'],
                            ['title' => 'Wallet & Liability Transparan', 'desc' => 'Saldo tersedia terpisah dari kewajiban refund atau chargeback, lengkap dengan cek konsistensi.'],
                            ['title' => 'Payout Aman & Idempoten', 'desc' => 'Validasi bank/e-wallet dan nomor rekening, reservasi saldo atomik, anti pencairan ganda.'],
                            ['title' => 'Lupa Password & Turnstile', 'desc' => 'Reset password lewat email dengan token terbatas, pesan anti-enumerasi, dan CAPTCHA backend.'],
                        ];
                    @endphp

                    @foreach ($features as $feature)
                        <article class="sk-card p-5">
                            <h3 class="text-sm font-semibold text-sk-text">{{ $feature['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-sk-secondary">{{ $feature['desc'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- QRIS Payment Section -->
        <section id="qris" class="border-t border-sk-border/80">
            <div class="mx-auto grid max-w-6xl grid-cols-1 items-center gap-8 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-12 lg:px-8">
                <div class="lg:col-span-7">
                    <x-badge variant="primary">Pembayaran QRIS</x-badge>
                    <h2 class="mt-4 text-2xl font-bold tracking-tight text-sk-text sm:text-3xl">
                        Mudah bagi Penonton, Terverifikasi di Sisi Server
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-sk-secondary sm:text-base">
                        Penonton memindai kode QRIS dari mobile banking maupun e-wallet. Nominal, batas waktu pembayaran,
                        dan tarif MDR dihitung serta disimpan sebagai snapshot oleh server saat transaksi dibuat.
                    </p>
                </div>

                <div class="lg:col-span-5">
                    <div class="sk-card p-6">
                        <ul class="space-y-3 text-sm text-sk-secondary">
                            <li class="flex items-center gap-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-sk-red-bright/45 bg-sk-red/18 text-xs text-[#FF8A93]" aria-hidden="true">✓</span>
                                Transparansi penanggung biaya (donatur atau kreator)
                            </li>
                            <li class="flex items-center gap-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-sk-red-bright/45 bg-sk-red/18 text-xs text-[#FF8A93]" aria-hidden="true">✓</span>
                                Perlindungan idempotency untuk mencegah tagihan ganda
                            </li>
                            <li class="flex items-center gap-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-sk-red-bright/45 bg-sk-red/18 text-xs text-[#FF8A93]" aria-hidden="true">✓</span>
                                Rekonsiliasi status langsung ke payment gateway
                            </li>
                            <li class="flex items-center gap-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-sk-pending/40 bg-sk-pending/12 text-xs text-[#FDE047]" aria-hidden="true">✓</span>
                                Validasi keamanan media privat dengan signed URL
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- Final CTA -->
        <section class="mx-auto max-w-6xl px-4 pb-16 sm:px-6 sm:pb-20 lg:px-8">
            <div class="overflow-hidden rounded-3xl border border-sk-red-bright/40 bg-gradient-to-br from-[#1A1A1A] via-[#1C0B0C] to-[#2B0A0D] px-6 py-12 text-center shadow-2xl sm:px-12">
                <h2 class="text-2xl font-bold tracking-tight text-sk-text sm:text-3xl">
                    Siap Menyiapkan Halaman Dukunganmu?
                </h2>
                <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-sk-secondary sm:text-base">
                    Masuk atau daftar akun kreator Supportku untuk mengelola donasi multimedia, wallet, payout, CS, dan overlay OBS.
                </p>
                <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                    <x-button variant="primary" size="lg" :href="url('/register')">Daftar Kreator Sekarang</x-button>
                    <x-button variant="secondary" size="lg" :href="url('/login')">Masuk Akun</x-button>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="border-t border-sk-border bg-sk-sidebar/90">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-4 py-8 text-xs text-sk-muted sm:flex-row sm:px-6 lg:px-8">
            <div class="flex items-center gap-2.5">
                <span class="sk-gradient-bg flex h-6 w-6 items-center justify-center rounded-lg" aria-hidden="true">
                    <svg class="h-3.5 w-3.5 text-sk-text" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M13.2 2 4.5 13.4h6.1L10.8 22l8.7-11.4h-6.1L13.2 2Z" />
                    </svg>
                </span>
                <span class="font-semibold tracking-[0.12em] text-sk-text">SUPPORTKU</span>
                <span>• Platform Dukungan Kreator</span>
            </div>

            <div class="flex items-center gap-5">
                <a href="{{ url('/') }}" class="transition hover:text-sk-text">Beranda</a>
                <a href="{{ url('/login') }}" class="transition hover:text-sk-text">Masuk</a>
                <a href="{{ url('/dashboard') }}" class="transition hover:text-sk-text">Dashboard</a>
            </div>
        </div>
    </footer>

    @push('scripts')
        <script>
            (() => {
                const btn = document.getElementById('sk-landing-menu-btn');
                const menu = document.getElementById('sk-landing-mobile-menu');
                if (!btn || !menu) return;

                btn.addEventListener('click', () => {
                    const willOpen = menu.hidden;
                    menu.hidden = !willOpen;
                    btn.setAttribute('aria-expanded', String(willOpen));
                });

                menu.querySelectorAll('a').forEach((link) => {
                    link.addEventListener('click', () => {
                        menu.hidden = true;
                        btn.setAttribute('aria-expanded', 'false');
                    });
                });
            })();
        </script>
    @endpush
@endcomponent
