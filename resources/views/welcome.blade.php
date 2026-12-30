@php
    $stats = $stats ?? [
        'has_real_stats' => false,
        'creators_count' => 0,
        'paid_donations_count' => 0,
        'total_donations_amount' => 0.0,
    ];

    $features = [
        [
            'key' => 'midtrans',
            'title' => 'Pembayaran Midtrans',
            'short' => 'Diproses oleh payment gateway Midtrans (QRIS aktif + siap multi-channel E-Wallet, VA Bank, & Kartu sesuai aktivasi merchant).',
            'badge' => 'Midtrans',
            'icon' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z',
            'detail' => 'Seluruh transaksi TipPingu diintegrasikan melalui Midtrans Core API. Alur aktif saat ini mendukung QRIS lintas mobile banking & e-wallet Indonesia, sekaligus dirancang di ekosistem Midtrans yang siap diperluas ke E-Wallet, Virtual Account Bank, dan Kartu sesuai aktivasi merchant.',
            'points' => [
                'Verifikasi webhook SHA-512 & perlindungan idempotency anti tagihan ganda',
                'Tarif biaya MDR dihitung otomatis sebagai snapshot di sisi server',
                'Opsi penanggung biaya fleksibel: Kreator atau Pendukung',
            ],
            'ctaLabel' => 'Coba Simulasi Midtrans',
            'ctaHref' => '#obs-overlay',
        ],
        [
            'key' => 'voicenote',
            'title' => 'Voice Note',
            'short' => 'Pendukung dapat merekam pesan suara langsung dari browser atau mengunggah rekaman dukungan.',
            'badge' => 'Multimedia',
            'icon' => 'M12 18.75a6 6 0 0 0 6-6v-1.5m-6 7.5a6 6 0 0 1-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 0 1-3-3V4.5a3 3 0 1 1 6 0v8.25a3 3 0 0 1-3 3Z',
            'detail' => 'Biarkan penonton menyapa langsung menggunakan suara asli mereka. File rekaman disimpan di penyimpanan privat server dan hanya dapat diputar melalui signed URL aman.',
            'points' => [
                'Rekam suara instan dari mikrofon browser tanpa aplikasi tambahan',
                'Pemutar audio terintegrasi langsung di dashboard kreator',
                'Validasi format & batas ukuran file di backend',
            ],
            'ctaLabel' => 'Dengar Chime Demo',
            'ctaHref' => '#obs-overlay',
        ],
        [
            'key' => 'audio',
            'title' => 'Donasi Musik & Audio',
            'short' => 'Dukung unggahan klip audio atau musik dalam format MP3, WAV, OGG, M4A, AAC, FLAC, hingga WEBM.',
            'badge' => 'Multimedia',
            'icon' => 'm9 9 10.5-3m0 6.553v3.75a2.25 2.25 0 0 1-1.632 2.163l-1.32.377a1.803 1.803 0 1 1-.99-3.467l2.31-.66a2.25 2.25 0 0 0 1.632-2.163Zm0 0V2.25L9 5.25v10.303m0 0v3.75a2.25 2.25 0 0 1-1.632 2.163l-1.32.377a1.803 1.803 0 0 1-.99-3.467l2.31-.66A2.25 2.25 0 0 0 9 15.553Z',
            'detail' => 'Cocok untuk sesi request musik, sound effect lucu, atau apresiasi karya audio. File privat dilindungi otorisasi sehingga tidak dapat diunduh bebas tanpa tautan sah.',
            'points' => [
                'Kompatibel dengan berbagai format audio populer',
                'Kontrol moderasi sebelum diputar saat siaran',
                'Penyimpanan privat dengan signed URL berbatas waktu',
            ],
            'ctaLabel' => 'Lihat Preview Audio',
            'ctaHref' => '#obs-overlay',
        ],
        [
            'key' => 'video',
            'title' => 'Link Video',
            'short' => 'Bagikan tautan video YouTube, Vimeo, TikTok, atau Twitch lengkap dengan preview aman.',
            'badge' => 'Multimedia',
            'icon' => 'm15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z',
            'detail' => 'TipPingu memvalidasi host video yang dikirimkan pendukung sehingga aman dari tautan berbahaya. Kreator dapat membuka atau meninjau klip langsung dari riwayat donasi.',
            'points' => [
                'Mendukung tautan platform video utama',
                'Sanitasi URL & filter kata terlarang otomatis',
                'Tampil rapi pada kartu pesan & antrean overlay',
            ],
            'ctaLabel' => 'Coba Preview Pesan',
            'ctaHref' => '#obs-overlay',
        ],
        [
            'key' => 'cs',
            'title' => 'Customer Service & Forum',
            'short' => 'Tiket bantuan privat dua arah (teks, video, voice note, audio) plus Forum Pelaporan Bug publik.',
            'badge' => 'Bantuan',
            'icon' => 'M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z',
            'detail' => 'Kendala pembayaran Midtrans, payout, atau overlay dapat langsung dilaporkan lewat Customer Service privat di dashboard, atau dibagikan di Forum Pelaporan Bug agar cepat ditindaklanjuti.',
            'points' => [
                'Percakapan dua arah dengan Admin TipPingu mendukung multimedia',
                'Form Hubungi Admin langsung dari landing page & footer',
                'Forum Pelaporan Bug dengan kategori, status, dan diskusi komunitas',
            ],
            'ctaLabel' => 'Buka Forum Bug',
            'ctaHref' => url('/forum'),
        ],
        [
            'key' => 'obs',
            'title' => 'Streaming Overlay',
            'short' => 'Alert transparan bertema Black & Metallic Red, lengkap dengan chime dan TTS Indonesia.',
            'badge' => 'Streaming',
            'icon' => 'M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25',
            'detail' => 'Gunakan URL overlay pada aplikasi yang menyediakan sumber browser atau halaman web. Periksa panduan per aplikasi; kompatibilitas overlay belum diuji pada semua aplikasi streaming.',
            'points' => [
                'Token overlay unik yang dapat dirotasi kapan saja',
                'Fitur Skip, Replay, Chime Audio, dan Text-to-Speech (id-ID)',
                'Header privasi no-store & tampilan transparan bebas watermark',
            ],
            'ctaLabel' => 'Panduan Overlay',
            'ctaHref' => url('/panduan-overlay'),
        ],
        [
            'key' => 'history',
            'title' => 'Riwayat Donasi & Ledger',
            'short' => 'Pantau seluruh dukungan masuk, filter status & tanggal, putar media, dan audit mutasi wallet.',
            'badge' => 'Analitik',
            'icon' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
            'detail' => 'Semua transaksi Midtrans terverifikasi dan mutasi wallet tercatat dengan ledger append-only. Saldo tersedia dipisahkan dengan rapi dari kewajiban (liability) akibat refund atau chargeback.',
            'points' => [
                'Filter status pembayaran (paid, pending, expired, failed, refunded)',
                'Pencatatan wallet ledger append-only yang dapat diaudit',
                'Pengajuan payout aman dengan reservasi saldo atomik',
            ],
            'ctaLabel' => 'Lihat Dashboard',
            'ctaHref' => url('/dashboard'),
        ],
        [
            'key' => 'security',
            'title' => 'Keamanan Akun',
            'short' => 'Proteksi Cloudflare Turnstile, rate limiting, reset password email aman, dan verifikasi server.',
            'badge' => 'Keamanan',
            'icon' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
            'detail' => 'Keamanan dibangun di setiap lapisan aplikasi mulai dari autentikasi, form donasi publik, upload file, hingga callback pembayaran Midtrans dan penarikan dana.',
            'points' => [
                'Cloudflare Turnstile diverifikasi langsung di server backend',
                'Reset password anti-enumerasi dengan token sekali pakai',
                'Rate limiting ketat untuk mencegah spam & brute-force',
            ],
            'ctaLabel' => 'Daftar Akun Aman',
            'ctaHref' => url('/register'),
        ],
    ];

    $steps = [
        [
            'num' => '01',
            'title' => 'Buat Akun',
            'desc' => 'Daftar akun TipPingu (User atau Kreator) dengan perlindungan Cloudflare Turnstile.',
            'icon' => 'M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z',
        ],
        [
            'num' => '02',
            'title' => 'Atur Halaman & Profil',
            'desc' => 'Kreator mengatur nama tampilan, batas donasi, penanggung biaya Midtrans, dan tautan Streaming Overlay.',
            'icon' => 'M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75',
        ],
        [
            'num' => '03',
            'title' => 'Pilih Nominal & Media',
            'desc' => 'Pendukung memilih nominal serta menambahkan pesan, voice note, musik/audio, atau link video.',
            'icon' => 'M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z',
        ],
        [
            'num' => '04',
            'title' => 'Bayar via Midtrans',
            'desc' => 'Pembayaran diproses melalui Midtrans dan diverifikasi otomatis dengan signature SHA-512.',
            'icon' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z',
        ],
        [
            'num' => '05',
            'title' => 'Alert & Ledger Realtime',
            'desc' => 'Kreator menerima notifikasi pembayaran, saldo tercatat di ledger, dan alert tampil melalui overlay web.',
            'icon' => 'M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0',
        ],
    ];

    $faqs = [
        [
            'q' => 'Apa metode pembayaran yang digunakan di TipPingu?',
            'a' => 'TipPingu menggunakan payment gateway Midtrans dengan verifikasi webhook SHA-512. Saat ini alur pembayaran aktif mendukung QRIS via Midtrans Core API (mobile banking & e-wallet Indonesia), dan arsitektur Midtrans dirancang siap diperluas ke E-Wallet, Virtual Account Bank, maupun Kartu sesuai konfigurasi merchant Midtrans.',
        ],
        [
            'q' => 'Apa perbedaan peran User (Pendukung), Kreator, dan Admin?',
            'a' => 'User/Pendukung dapat mengirim dukungan multimedia, mengelola profil/password, menghubungi CS, dan berdiskusi di Forum Bug. Kreator memiliki seluruh fitur User ditambah halaman donasi pribadi (/u/username), riwayat donasi, Wallet & Liability Ledger, pengajuan Payout, serta Streaming Overlay + TTS. Admin bertugas menangani tiket CS, memproses persetujuan/pencairan/penolakan Payout, memoderasi Forum Bug, dan menjaga operasional platform.',
        ],
        [
            'q' => 'Bagaimana cara menghubungi Admin atau melaporkan bug?',
            'a' => 'Anda memiliki 3 jalur resmi: (1) Form Hubungi Admin langsung pada bagian bawah halaman ini untuk laporan privat, (2) Customer Service multimedia di dalam dashboard (/support) untuk kendala akun/pembayaran/payout, dan (3) Forum Pelaporan Bug publik (/forum) untuk melaporkan bug tampilan, fitur, atau memberi saran.',
        ],
        [
            'q' => 'Jenis media apa saja yang bisa dikirim pendukung?',
            'a' => 'Pendukung dapat mengirim pesan teks, merekam voice note langsung dari browser, mengunggah file audio/musik (MP3, WAV, OGG, M4A, AAC, FLAC, WEBM), maupun menyertakan tautan video dari platform populer yang telah tervalidasi.',
        ],
        [
            'q' => 'Apakah saldo kreator dan data transaksi aman?',
            'a' => 'Ya. Setiap pembayaran diverifikasi dengan signature webhook Midtrans SHA-512, mutasi saldo dicatat dengan model ledger append-only, kekurangan dana akibat refund/chargeback dicatat terpisah pada liability, dan file media disimpan privat menggunakan signed URL.',
        ],
        [
            'q' => 'Bagaimana cara memasang Streaming Overlay TipPingu?',
            'a' => 'Setelah mendaftar sebagai kreator, buka tab Streaming Overlay di dashboard untuk menyalin URL dan mencoba Test Alert. Lihat panduan per aplikasi di /panduan-overlay; dukungan halaman browser dan kompatibilitas overlay berbeda pada setiap aplikasi.',
        ],
    ];

    $featureModalData = collect($features)->mapWithKeys(fn ($item) => [
        $item['key'] => [
            'title' => $item['title'],
            'badge' => $item['badge'],
            'detail' => $item['detail'],
            'points' => $item['points'],
            'ctaLabel' => $item['ctaLabel'],
            'ctaHref' => $item['ctaHref'],
        ],
    ]);
@endphp

@component('layouts.guest', [
    'title' => 'TipPingu — Platform Dukungan Kreator',
    'description' => 'TipPingu adalah platform dukungan kreator Indonesia berbasis Midtrans dengan voice note, donasi musik & audio, link video, streaming overlay, forum pelaporan bug, dan keamanan ledger append-only.',
])
    <!-- Sticky Landing Navbar -->
    <x-landing.navbar />

    <main class="w-full overflow-x-hidden">
        <!-- 1. HERO SECTION -->
        <section id="beranda" class="relative overflow-hidden border-b border-sk-border/75">
            <div class="tp-hero-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
            <div class="tp-hero-vignette pointer-events-none absolute inset-0" aria-hidden="true"></div>

            <div class="relative z-10 mx-auto grid w-full max-w-[1440px] grid-cols-1 items-center gap-10 px-4 py-12 sm:px-8 sm:py-16 lg:grid-cols-12 lg:gap-8 lg:px-12 lg:py-20">
                <!-- Left Column -->
                <div class="lg:col-span-5">
                    <div class="inline-flex items-center gap-2 rounded-full border border-sk-red-bright/40 bg-sk-red/16 px-4 py-1.5 text-xs font-semibold tracking-[0.1em] text-[#FF8A93] uppercase">
                        <span class="h-2 w-2 rounded-full bg-sk-red-bright shadow-[0_0_8px_#E32636]" aria-hidden="true"></span>
                        Platform Dukungan Kreator Indonesia
                    </div>

                    <h1 class="mt-6 text-4xl font-extrabold leading-[1.08] tracking-tight text-sk-text sm:text-5xl xl:text-[3.75rem]">
                        Satu Platform,<br>
                        <span class="tp-animated-gradient">Segala Dukungan</span><br>
                        Kreator.
                    </h1>

                    <p class="mt-5 max-w-xl text-base leading-relaxed text-sk-secondary sm:text-lg">
                        <strong class="font-semibold text-sk-text">TipPingu</strong> menghubungkan User, Kreator, dan Admin dalam satu ekosistem donasi terintegrasi <strong class="font-semibold text-sk-text">Midtrans</strong> yang cepat, aman, ekspresif, dan transparan.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3.5">
                        <x-button variant="primary" size="lg" :href="url('/register')" class="tp-btn-shine px-7 py-3.5 text-sm sm:text-base">
                            Mulai Sekarang
                            <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </x-button>
                        <x-button variant="secondary" size="lg" href="#fitur" class="px-7 py-3.5 text-sm sm:text-base">
                            Lihat Fitur
                        </x-button>
                    </div>

                    <!-- Highlight Feature Chips -->
                    <div class="mt-8 flex flex-wrap items-center gap-2 rounded-2xl border border-sk-border/80 bg-[#111114]/90 px-4 py-3">
                        <span class="mr-1 text-[11px] font-semibold tracking-wider text-sk-muted uppercase">Fitur Utama:</span>
                        <span class="rounded-full border border-sk-red-bright/40 bg-sk-red/18 px-3 py-1 text-xs font-medium text-[#FF8A93]">Midtrans</span>
                        <span class="rounded-full border border-white/10 bg-[#1A1A1F] px-3 py-1 text-xs font-medium text-sk-text">Voice Note</span>
                        <span class="rounded-full border border-white/10 bg-[#1A1A1F] px-3 py-1 text-xs font-medium text-sk-text">Donasi Multimedia</span>
                        <span class="rounded-full border border-white/10 bg-[#1A1A1F] px-3 py-1 text-xs font-medium text-sk-text">OBS Alert</span>
                    </div>
                </div>

                <!-- Right Column: Stationary Rock-Solid Interactive Phone Mockup -->
                <div class="lg:col-span-7">
                    <x-landing.hero-phone-mockup />
                </div>
            </div>
        </section>

        <!-- 2. SECTION STATISTIK -->
        <section id="statistik" class="border-b border-sk-border/75 bg-[#0C0C0E]/95">
            <div class="mx-auto w-full max-w-[1440px] px-4 py-12 sm:px-8 sm:py-14 lg:px-12">
                @if ($stats['has_real_stats'])
                    <div class="tp-reveal grid grid-cols-1 gap-5 sm:grid-cols-3">
                        <div class="sk-card p-6">
                            <p class="text-xs font-semibold tracking-wider text-sk-muted uppercase">Kreator Terdaftar</p>
                            <p class="mt-2 text-3xl font-extrabold tracking-tight text-sk-text sm:text-4xl">
                                <span data-tp-counter="{{ $stats['creators_count'] }}" data-tp-format="int">0</span>
                            </p>
                            <p class="mt-1 text-xs text-sk-secondary">Diambil langsung dari database TipPingu</p>
                        </div>
                        <div class="sk-card p-6">
                            <p class="text-xs font-semibold tracking-wider text-sk-muted uppercase">Dukungan Terkirim</p>
                            <p class="mt-2 text-3xl font-extrabold tracking-tight text-sk-text sm:text-4xl">
                                <span data-tp-counter="{{ $stats['paid_donations_count'] }}" data-tp-format="int">0</span>
                            </p>
                            <p class="mt-1 text-xs text-sk-secondary">Transaksi Midtrans berstatus lunas</p>
                        </div>
                        <div class="sk-card p-6">
                            <p class="text-xs font-semibold tracking-wider text-sk-muted uppercase">Total Donasi Terverifikasi</p>
                            <p class="mt-2 text-3xl font-extrabold tracking-tight text-[#FF8A93] sm:text-4xl">
                                <span data-tp-counter="{{ (int) round($stats['total_donations_amount']) }}" data-tp-format="idr">Rp0</span>
                            </p>
                            <p class="mt-1 text-xs text-sk-secondary">Nilai bruto dukungan lunas di sistem</p>
                        </div>
                    </div>
                @else
                    <div class="tp-reveal grid grid-cols-1 gap-5 sm:grid-cols-3">
                        <div class="sk-card p-6">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-semibold tracking-wider text-sk-muted uppercase">Jumlah Kreator</p>
                                <x-badge variant="default" size="xs">Data Langsung</x-badge>
                            </div>
                            <p class="mt-2 text-2xl font-bold text-sk-text">Terhubung ke Database</p>
                            <p class="mt-1.5 text-xs leading-relaxed text-sk-secondary">
                                Statistik jumlah kreator otomatis tampil dengan counter begitu akun kreator aktif tercatat.
                            </p>
                        </div>
                        <div class="sk-card p-6">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-semibold tracking-wider text-sk-muted uppercase">Payment Gateway</p>
                                <x-badge variant="primary" size="xs">Midtrans</x-badge>
                            </div>
                            <p class="mt-2 text-2xl font-bold text-sk-text">QRIS Aktif &amp; Multi-Channel Ready</p>
                            <p class="mt-1.5 text-xs leading-relaxed text-sk-secondary">
                                Menggunakan Midtrans Core API dengan verifikasi signature webhook SHA-512 otomatis.
                            </p>
                        </div>
                        <div class="sk-card p-6">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-semibold tracking-wider text-sk-muted uppercase">Transparansi Total Donasi</p>
                                <x-badge variant="success" size="xs">Append-Only</x-badge>
                            </div>
                            <p class="mt-2 text-2xl font-bold text-sk-text">Ledger Terverifikasi</p>
                            <p class="mt-1.5 text-xs leading-relaxed text-sk-secondary">
                                Total donasi dihitung murni dari transaksi lunas tanpa angka simulasi palsu.
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <!-- 3. SECTION FITUR UTAMA (8 Kartu) -->
        <section id="fitur" class="mx-auto w-full max-w-[1440px] px-4 py-16 sm:px-8 sm:py-22 lg:px-12">
            <div class="tp-reveal max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#FF6B77]">Fitur Utama</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-sk-text sm:text-4xl">
                    Dirancang Lengkap untuk <span class="sk-gradient-text">Kreator Modern</span>
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-sk-secondary sm:text-base">
                    Klik setiap kartu untuk mempelajari detail teknis, integrasi Midtrans, keamanan, dan alur kerja di balik fitur TipPingu.
                </p>
            </div>

            <div class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($features as $feature)
                    <article class="tp-reveal sk-card-interactive group flex flex-col justify-between p-6">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-sk-red-bright/40 bg-sk-red/16 text-[#FF8A93] transition duration-200 group-hover:border-sk-red-bright/70 group-hover:bg-sk-red/28 group-hover:text-sk-text">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $feature['icon'] }}" />
                                    </svg>
                                </span>
                                <span class="rounded-full border border-sk-border bg-[#111114] px-2.5 py-0.5 text-[10px] font-semibold text-sk-muted">
                                    {{ $feature['badge'] }}
                                </span>
                            </div>
                            <h3 class="mt-4 text-base font-bold text-sk-text">{{ $feature['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-sk-secondary">{{ $feature['short'] }}</p>
                        </div>

                        <button
                            type="button"
                            data-tp-feature-open="{{ $feature['key'] }}"
                            class="mt-5 inline-flex items-center gap-1.5 text-xs font-semibold text-[#FF8A93] transition hover:text-sk-text"
                        >
                            Pelajari Selengkapnya →
                        </button>
                    </article>
                @endforeach
            </div>
        </section>

        <!-- 4. SECTION CARA KERJA (5 Langkah) -->
        <section id="cara-kerja" class="border-y border-sk-border/80 bg-sk-sidebar/55">
            <div class="mx-auto w-full max-w-[1440px] px-4 py-16 sm:px-8 sm:py-22 lg:px-12">
                <div class="tp-reveal max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#FF6B77]">Cara Kerja</p>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-sk-text sm:text-4xl">
                        Lima Langkah Mudah Menggunakan TipPingu
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-sk-secondary sm:text-base">
                        Dari pendaftaran akun hingga verifikasi pembayaran Midtrans dan alert OBS secara realtime.
                    </p>
                </div>

                <div class="relative mt-12">
                    <div class="tp-step-line pointer-events-none absolute top-7 right-10 left-10 hidden h-[2px] lg:block" aria-hidden="true"></div>
                    <ol class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-5">
                        @foreach ($steps as $step)
                            <li class="tp-reveal relative flex flex-col">
                                <div class="relative z-10 mb-4 flex items-center gap-3 lg:flex-col lg:items-start">
                                    <span class="sk-gradient-bg flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-white/15 text-sk-text shadow-lg">
                                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $step['icon'] }}" />
                                        </svg>
                                    </span>
                                    <span class="rounded-full border border-sk-red-bright/40 bg-sk-bg px-2.5 py-0.5 text-[11px] font-bold tracking-wider text-[#FF8A93]">
                                        Langkah {{ $step['num'] }}
                                    </span>
                                </div>
                                <div class="sk-card flex-1 p-5">
                                    <h3 class="text-sm font-bold text-sk-text">{{ $step['title'] }}</h3>
                                    <p class="mt-1.5 text-xs leading-relaxed text-sk-secondary">{{ $step['desc'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </section>

        <!-- 5. SECTION PERAN AKUN: USER, KREATOR, ADMIN -->
        <section id="peran" class="mx-auto w-full max-w-[1440px] px-4 py-16 sm:px-8 sm:py-22 lg:px-12">
            <div class="tp-reveal mx-auto max-w-2xl text-center">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#FF6B77]">Struktur Peran &amp; Hak Akses</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-sk-text sm:text-4xl">
                    Peran Jelas untuk <span class="sk-gradient-text">User, Kreator &amp; Admin</span>
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-sk-secondary sm:text-base">
                    Setiap akun memiliki ruang kerja dan batas hak akses yang terpisah demi transparansi keuangan dan keamanan komunitas.
                </p>
            </div>

            <div class="mt-12 grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Role 1: User / Pendukung -->
                <article class="tp-reveal sk-card-elevated flex flex-col justify-between p-7">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <x-badge variant="success">Role 01</x-badge>
                            <span class="text-xs font-semibold text-emerald-400">Pendukung</span>
                        </div>
                        <h3 class="mt-4 text-xl font-bold text-sk-text">User / Pendukung</h3>
                        <p class="mt-2 text-sm leading-relaxed text-sk-secondary">
                            Penonton dan anggota komunitas yang mendukung kreator favorit secara mudah dan aman.
                        </p>
                        <ul class="mt-5 space-y-2.5 text-sm text-sk-secondary">
                            <li class="flex gap-2.5"><span class="text-emerald-400">✓</span> Mengirim dukungan melalui Midtrans</li>
                            <li class="flex gap-2.5"><span class="text-emerald-400">✓</span> Mengirim pesan teks, voice note, audio/musik &amp; link video</li>
                            <li class="flex gap-2.5"><span class="text-emerald-400">✓</span> Mengelola profil pribadi &amp; ganti password</li>
                            <li class="flex gap-2.5"><span class="text-emerald-400">✓</span> Membuat tiket Customer Service privat</li>
                            <li class="flex gap-2.5"><span class="text-emerald-400">✓</span> Melapor bug &amp; berdiskusi di Forum Publik</li>
                        </ul>
                    </div>
                    <div class="mt-7 flex gap-2.5">
                        <x-button variant="secondary" size="sm" href="#obs-overlay" class="w-full">Coba Simulasi Dukungan</x-button>
                    </div>
                </article>

                <!-- Role 2: Kreator -->
                <article class="tp-reveal sk-card-elevated relative flex flex-col justify-between border-sk-red-bright/55 bg-gradient-to-b from-[#210D0F] to-[#141416] p-7">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <x-badge variant="primary">Role 02</x-badge>
                            <span class="text-xs font-semibold text-[#FF8A93]">Paling Populer</span>
                        </div>
                        <h3 class="mt-4 text-xl font-bold text-sk-text">Kreator</h3>
                        <p class="mt-2 text-sm leading-relaxed text-sk-secondary">
                            Streamer &amp; content creator yang menerima donasi, mengelola siaran, dan mencairkan dana.
                        </p>
                        <ul class="mt-5 space-y-2.5 text-sm text-sk-secondary">
                            <li class="flex gap-2.5"><span class="text-[#FF8A93]">✓</span> Semua hak akses milik User / Pendukung</li>
                            <li class="flex gap-2.5"><span class="text-[#FF8A93]">✓</span> Halaman donasi publik unik (<span class="font-mono text-xs text-sk-text">/u/username</span>)</li>
                            <li class="flex gap-2.5"><span class="text-[#FF8A93]">✓</span> Pengaturan minimal donasi, biaya Midtrans &amp; TTS</li>
                            <li class="flex gap-2.5"><span class="text-[#FF8A93]">✓</span> Riwayat donasi, Wallet &amp; Liability Ledger append-only</li>
                            <li class="flex gap-2.5"><span class="text-[#FF8A93]">✓</span> Pengajuan Payout &amp; Streaming Overlay (skip/replay/rotasi token)</li>
                        </ul>
                    </div>
                    <div class="mt-7">
                        <x-button variant="primary" size="sm" :href="url('/register')" class="w-full">Daftar sebagai Kreator</x-button>
                    </div>
                </article>

                <!-- Role 3: Admin -->
                <article class="tp-reveal sk-card-elevated flex flex-col justify-between p-7">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <x-badge variant="pending">Role 03</x-badge>
                            <span class="text-xs font-semibold text-[#FDE047]">Pengelola</span>
                        </div>
                        <h3 class="mt-4 text-xl font-bold text-sk-text">Admin TipPingu</h3>
                        <p class="mt-2 text-sm leading-relaxed text-sk-secondary">
                            Tim operasional yang menjaga kelancaran pembayaran, bantuan pengguna, dan moderasi platform.
                        </p>
                        <ul class="mt-5 space-y-2.5 text-sm text-sk-secondary">
                            <li class="flex gap-2.5"><span class="text-[#FDE047]">✓</span> Meninjau, menyetujui, mencairkan &amp; menolak Payout</li>
                            <li class="flex gap-2.5"><span class="text-[#FDE047]">✓</span> Mengelola &amp; membalas tiket CS multimedia</li>
                            <li class="flex gap-2.5"><span class="text-[#FDE047]">✓</span> Menangani laporan privat dari form Hubungi Admin</li>
                            <li class="flex gap-2.5"><span class="text-[#FDE047]">✓</span> Memoderasi &amp; menanggapi laporan di Forum Bug</li>
                            <li class="flex gap-2.5"><span class="text-[#FDE047]">✓</span> Akses terisolasi melalui kemampuan Sanctum <span class="font-mono text-xs text-sk-text">admin:payout</span></li>
                        </ul>
                    </div>
                    <div class="mt-7">
                        <x-button variant="secondary" size="sm" href="#kontak-admin" class="w-full">Hubungi Tim Admin</x-button>
                    </div>
                </article>
            </div>
        </section>

        <!-- 6. SECTION PREVIEW FITUR INTERAKTIF -->
        <x-landing.interactive-preview />

        <!-- 7. SECTION HUBUNGI ADMIN & FORUM PELAPORAN BUG -->
        <section id="kontak-admin" class="border-b border-sk-border/80 bg-[#0B0B0E]">
            <div class="mx-auto w-full max-w-[1440px] px-4 py-16 sm:px-8 sm:py-22 lg:px-12">
                <div class="tp-reveal max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#FF6B77]">Dukungan &amp; Pelaporan</p>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-sk-text sm:text-4xl">
                        Hubungi Admin <span class="text-sk-muted">&amp;</span> Forum Pelaporan Bug
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-sk-secondary sm:text-base">
                        Kirim laporan privat langsung ke Admin TipPingu atau laporkan bug secara terbuka melalui Forum Komunitas.
                    </p>
                </div>

                @if (session('status'))
                    <div role="status" class="mt-6 rounded-xl border border-emerald-500/40 bg-emerald-500/12 px-4 py-3 text-sm text-emerald-300">
                        {{ session('status') }}
                    </div>
                @endif
                @if (session('error'))
                    <div role="alert" class="mt-6 rounded-xl border border-sk-danger/45 bg-sk-red/18 px-4 py-3 text-sm text-[#FF8A93]">
                        {{ session('error') }}
                    </div>
                @endif

                <div class="mt-10 grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <!-- Private Contact Admin Form -->
                    <div class="tp-reveal sk-card-elevated p-6 sm:p-8 lg:col-span-7">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sk-border pb-4">
                            <div>
                                <h3 class="text-lg font-bold text-sk-text">Kirim Laporan Privat ke Admin</h3>
                                <p class="text-xs text-sk-secondary">Pesan ini bersifat privat dan tidak tampil pada forum publik.</p>
                            </div>
                            <x-badge variant="primary" size="xs">Privat</x-badge>
                        </div>

                        <form method="POST" action="{{ route('contact.admin') }}" class="mt-5 space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <x-input name="reporter_name" type="text" label="Nama Anda" :value="old('reporter_name')" placeholder="Nama lengkap / panggilan" required />
                                <x-input name="reporter_email" type="email" label="Email Aktif" :value="old('reporter_email')" placeholder="email@contoh.com" required />
                            </div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <x-input name="title" type="text" label="Subjek Laporan" :value="old('title')" placeholder="Contoh: Laporan transaksi / penyalahgunaan" required />
                                <div class="space-y-1.5">
                                    <label for="caCat" class="block text-sm font-medium text-sk-secondary">Kategori</label>
                                    <select id="caCat" name="category" class="sk-input">
                                        <option value="laporan_admin">Laporan ke Admin</option>
                                        <option value="midtrans">Kendala Pembayaran Midtrans</option>
                                        <option value="akun">Akun &amp; Keamanan</option>
                                        <option value="bug">Laporan Bug Privat</option>
                                        <option value="saran">Kerja Sama / Saran</option>
                                    </select>
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label for="caDesc" class="block text-sm font-medium text-sk-secondary">Detail Laporan</label>
                                <textarea id="caDesc" name="description" rows="4" required minlength="10" maxlength="3000" placeholder="Jelaskan kendala, order ID (jika terkait Midtrans), atau laporan Anda..." class="sk-input resize-none">{{ old('description') }}</textarea>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                <a href="{{ url('/support') }}" class="text-xs font-medium text-[#FF8A93] hover:underline">Sudah login? Gunakan Customer Service multimedia →</a>
                                <x-button type="submit" variant="primary" size="md">Kirim Laporan ke Admin</x-button>
                            </div>
                        </form>
                    </div>

                    <!-- Community Bug Forum Card -->
                    <div class="tp-reveal sk-card-elevated flex flex-col justify-between p-6 sm:p-8 lg:col-span-5">
                        <div>
                            <div class="flex items-center justify-between gap-2 border-b border-sk-border pb-4">
                                <h3 class="text-lg font-bold text-sk-text">Forum Pelaporan Bug &amp; Saran</h3>
                                <x-badge variant="success" size="xs">Publik</x-badge>
                            </div>
                            <p class="mt-4 text-sm leading-relaxed text-sk-secondary">
                                Lihat daftar bug yang sudah dilaporkan, diskusikan solusi bersama kreator &amp; pengguna lain, pantau status perbaikan (`Terbuka`, `Ditinjau`, `Selesai`), atau ajukan ide fitur baru untuk TipPingu.
                            </p>
                            <ul class="mt-5 space-y-2.5 text-sm text-sk-secondary">
                                <li class="flex items-center gap-2.5"><span class="h-2 w-2 rounded-full bg-sk-pending"></span> Filter berdasarkan kategori &amp; status perbaikan</li>
                                <li class="flex items-center gap-2.5"><span class="h-2 w-2 rounded-full bg-sk-red-bright"></span> Diskusi terbuka dengan badge resmi Admin TipPingu</li>
                                <li class="flex items-center gap-2.5"><span class="h-2 w-2 rounded-full bg-emerald-400"></span> Kode tiket unik untuk setiap laporan bug</li>
                            </ul>
                        </div>

                        <div class="mt-7 flex flex-col gap-2.5 sm:flex-row">
                            <x-button variant="primary" size="md" :href="url('/forum')" class="w-full">Buka Forum Bug</x-button>
                            <x-button variant="secondary" size="md" :href="url('/support')" class="w-full">Tiket CS Privat</x-button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 8. SECTION FAQ ACCORDION -->
        <section id="faq" class="mx-auto w-full max-w-5xl px-4 py-16 sm:px-8 sm:py-22 lg:px-12">
            <div class="tp-reveal text-center">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#FF6B77]">Pertanyaan Umum</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-sk-text sm:text-3xl">
                    Hal yang Sering Ditanyakan tentang TipPingu
                </h2>
            </div>

            <div class="mt-10 space-y-3">
                @foreach ($faqs as $faq)
                    <div class="tp-reveal tp-faq-item rounded-2xl border border-sk-border bg-sk-card transition-colors duration-200" data-open="{{ $loop->first ? 'true' : 'false' }}">
                        <button
                            type="button"
                            class="tp-faq-trigger flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-sm font-semibold text-sk-text transition hover:text-[#FF8A93] sm:px-6 sm:py-5 sm:text-base"
                            aria-expanded="{{ $loop->first ? 'true' : 'false' }}"
                            aria-controls="tp-faq-panel-{{ $loop->index }}"
                        >
                            <span>{{ $faq['q'] }}</span>
                            <svg class="tp-faq-chevron h-5 w-5 shrink-0 text-sk-secondary transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>
                        <div id="tp-faq-panel-{{ $loop->index }}" class="tp-faq-panel">
                            <div class="overflow-hidden">
                                <p class="border-t border-sk-border/60 px-5 pt-3 pb-5 text-sm leading-relaxed text-sk-secondary sm:px-6">
                                    {{ $faq['a'] }}
                                </p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- 9. FINAL CTA -->
        <section class="mx-auto w-full max-w-[1440px] px-4 pb-16 sm:px-8 sm:pb-22 lg:px-12">
            <div class="tp-reveal relative overflow-hidden rounded-3xl border border-sk-red-bright/45 bg-gradient-to-br from-[#17171A] via-[#1C0B0D] to-[#2B080C] px-6 py-14 text-center shadow-2xl sm:px-12 sm:py-16">
                <div class="tp-glow-orb absolute -top-24 left-1/2 h-64 w-96 -translate-x-1/2" aria-hidden="true"></div>
                <div class="relative z-10 flex justify-center">
                    <x-brand-logo size="xl" :show-text="false" />
                </div>
                <h2 class="relative z-10 mt-5 text-2xl font-extrabold tracking-tight text-sk-text sm:text-4xl">
                    Siap Mulai Bersama <span class="tp-animated-gradient">TipPingu</span>?
                </h2>
                <p class="relative z-10 mx-auto mt-3 max-w-2xl text-sm leading-relaxed text-sk-secondary sm:text-base">
                    Nikmati integrasi pembayaran Midtrans, donasi multimedia, Streaming Overlay, pusat Customer Service, dan Forum Pelaporan Bug dalam satu platform.
                </p>
                <div class="relative z-10 mt-8 flex flex-wrap items-center justify-center gap-3.5">
                    <x-button variant="primary" size="lg" :href="url('/register')" class="tp-btn-shine px-8 py-3.5">Daftar Gratis →</x-button>
                    <x-button variant="secondary" size="lg" :href="url('/forum')" class="px-8 py-3.5">Kunjungi Forum Bug</x-button>
                </div>
            </div>
        </section>
    </main>

    <!-- FULL SPACIOUS 4-COLUMN FOOTER -->
    <footer class="w-full border-t border-sk-border bg-[#0A0A0D]">
        <div class="mx-auto w-full max-w-[1440px] px-4 py-14 sm:px-8 lg:px-12 lg:py-16">
            <div class="grid grid-cols-1 gap-10 md:grid-cols-2 lg:grid-cols-12">
                <!-- Col 1: Brand -->
                <div class="space-y-4 lg:col-span-4">
                    <x-brand-logo size="lg" :href="url('/#beranda')" :show-tagline="true" />
                    <p class="max-w-sm text-sm leading-relaxed text-sk-secondary">
                        Platform dukungan kreator Indonesia dengan pembayaran terintegrasi <strong class="text-sk-text">Midtrans</strong>, pesan multimedia, Streaming Overlay, serta keamanan ledger append-only.
                    </p>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <span class="rounded-full border border-emerald-500/35 bg-emerald-500/12 px-3 py-1 text-[11px] font-semibold text-emerald-300">Midtrans Gateway</span>
                        <span class="rounded-full border border-sk-red-bright/40 bg-sk-red/18 px-3 py-1 text-[11px] font-semibold text-[#FF8A93]">Turnstile Protected</span>
                        <span class="rounded-full border border-sk-border bg-sk-card px-3 py-1 text-[11px] font-semibold text-sk-secondary">Append-Only Ledger</span>
                    </div>
                </div>

                <!-- Col 2: Navigasi -->
                <div class="lg:col-span-2">
                    <h3 class="text-xs font-bold tracking-[0.16em] text-sk-text uppercase">Platform</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-sk-secondary">
                        <li><a href="#beranda" class="transition hover:text-sk-text">Beranda</a></li>
                        <li><a href="#statistik" class="transition hover:text-sk-text">Statistik</a></li>
                        <li><a href="#fitur" class="transition hover:text-sk-text">Fitur Utama</a></li>
                        <li><a href="#cara-kerja" class="transition hover:text-sk-text">Cara Kerja</a></li>
                        <li><a href="#obs-overlay" class="transition hover:text-sk-text">Preview &amp; Streaming Overlay</a></li>
                        <li><a href="#faq" class="transition hover:text-sk-text">FAQ</a></li>
                    </ul>
                </div>

                <!-- Col 3: Peran & Akun -->
                <div class="lg:col-span-3">
                    <h3 class="text-xs font-bold tracking-[0.16em] text-sk-text uppercase">Peran &amp; Akun</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-sk-secondary">
                        <li><a href="#peran" class="transition hover:text-sk-text">Panduan User / Pendukung</a></li>
                        <li><a href="#peran" class="transition hover:text-sk-text">Panduan Kreator &amp; Payout</a></li>
                        <li><a href="#peran" class="transition hover:text-sk-text">Tugas &amp; Akses Admin</a></li>
                        <li><a href="{{ url('/login') }}" class="transition hover:text-sk-text">Masuk ke Dashboard</a></li>
                        <li><a href="{{ url('/register') }}" class="transition hover:text-sk-text">Daftar Akun Baru</a></li>
                        <li><a href="{{ url('/profile') }}" class="transition hover:text-sk-text">Profil &amp; Pengaturan</a></li>
                    </ul>
                </div>

                <!-- Col 4: Hubungi Admin & Pelaporan -->
                <div class="lg:col-span-3">
                    <h3 class="text-xs font-bold tracking-[0.16em] text-sk-text uppercase">Hubungi Admin &amp; Laporan</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-sk-secondary">
                        <li><a href="#kontak-admin" class="transition hover:text-[#FF8A93]">Kirim Laporan Privat ke Admin</a></li>
                        <li><a href="{{ url('/forum') }}" class="transition hover:text-[#FF8A93]">Forum Pelaporan Bug &amp; Saran</a></li>
                        <li><a href="{{ url('/support') }}" class="transition hover:text-[#FF8A93]">Customer Service Multimedia</a></li>
                        <li><a href="{{ url('/forum?category=midtrans') }}" class="transition hover:text-[#FF8A93]">Laporan Pembayaran Midtrans</a></li>
                    </ul>
                    <a href="{{ url('/forum') }}" class="sk-btn sk-btn-secondary mt-5 w-full py-2.5 text-xs">
                        Laporkan Bug Sekarang →
                    </a>
                </div>
            </div>

            <div class="sk-metallic-line my-10"></div>

            <div class="flex flex-col items-center justify-between gap-3 text-xs text-sk-muted sm:flex-row">
                <p>&copy; {{ date('Y') }} TipPingu. Platform Dukungan Kreator. Hak cipta dilindungi.</p>
                <div class="flex flex-wrap items-center gap-5">
                    <span>Black &amp; Metallic Red Edition</span>
                    <span>•</span>
                    <a href="#kontak-admin" class="transition hover:text-sk-text">Hubungi Admin</a>
                    <span>•</span>
                    <a href="{{ url('/forum') }}" class="transition hover:text-sk-text">Forum Bug</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Reusable Feature Detail Modal -->
    <x-modal id="tpFeatureModal" title="Detail Fitur TipPingu" max-width="max-w-lg">
        <div class="space-y-4">
            <div class="flex items-center gap-2">
                <span id="tpModalBadge" class="inline-flex items-center rounded-full border border-sk-red-bright/45 bg-sk-red/18 px-2.5 py-0.5 text-[11px] font-semibold text-[#FF8A93]"></span>
            </div>
            <p id="tpModalDetail" class="text-sm leading-relaxed text-sk-secondary"></p>
            <ul id="tpModalPoints" class="space-y-2 rounded-xl border border-sk-border bg-sk-bg/80 p-4 text-xs text-sk-text"></ul>
        </div>
        <x-slot:footer>
            <button type="button" class="sk-btn sk-btn-secondary px-4 py-2 text-xs sm:text-sm" data-tp-modal-close>Tutup</button>
            <a id="tpModalCta" href="#obs-overlay" class="sk-btn sk-btn-primary px-4 py-2 text-xs sm:text-sm">Coba Sekarang</a>
        </x-slot:footer>
    </x-modal>

    @push('scripts')
        <script>
            (() => {
                const MDR_RATE = {{ json_encode((float) config('donation.mdr_rate', '0.007')) }};
                const FEATURE_DATA = @json($featureModalData);

                const formatIDR = (val) => 'Rp' + Math.round(Number(val) || 0).toLocaleString('id-ID');

                const TIPPINGU_LOGO = @json(asset('assets/tippingu-logo.png'));
                const TIPPINGU_ICON = @json(asset('assets/tippingu-icon-192.png'));

                // Branded TipPingu Notification Toast (with mascot logo, countdown bar, close btn, & optional Browser Notification)
                const notify = (msg, variant = 'primary', title = null) => {
                    const container = document.getElementById('sk-toast-container');
                    if (!container) return;

                    const el = document.createElement('div');
                    el.setAttribute('role', variant === 'danger' ? 'alert' : 'status');
                    el.className = 'pointer-events-auto tp-toast-card p-3.5 ' + (variant === 'success' ? 'is-success' : '');

                    const row = document.createElement('div');
                    row.className = 'flex items-start gap-3';

                    const img = document.createElement('img');
                    img.src = TIPPINGU_LOGO;
                    img.alt = 'TipPingu';
                    img.className = 'h-9 w-9 shrink-0 object-contain drop-shadow-[0_2px_8px_rgba(227,38,54,0.45)]';

                    const body = document.createElement('div');
                    body.className = 'min-w-0 flex-1';

                    const header = document.createElement('div');
                    header.className = 'flex items-center justify-between gap-2';

                    const brand = document.createElement('span');
                    brand.className = 'inline-flex items-center gap-1.5 text-xs font-extrabold tracking-tight text-sk-text';
                    const tipPart = document.createElement('span');
                    tipPart.className = 'tp-wordmark-accent';
                    tipPart.textContent = 'Tip';
                    brand.append(tipPart, document.createTextNode('Pingu'));
                    if (title) {
                        const sep = document.createElement('span');
                        sep.className = 'font-medium text-sk-muted';
                        sep.textContent = '• ' + title;
                        brand.append(sep);
                    }

                    const closeBtn = document.createElement('button');
                    closeBtn.type = 'button';
                    closeBtn.className = 'text-xs leading-none text-sk-muted transition hover:text-sk-text';
                    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
                    closeBtn.textContent = '×';

                    header.append(brand, closeBtn);

                    const text = document.createElement('p');
                    text.className = 'mt-1 text-xs leading-relaxed text-sk-secondary';
                    text.textContent = String(msg ?? '');

                    body.append(header, text);
                    row.append(img, body);

                    const bar = document.createElement('span');
                    bar.className = 'tp-toast-bar';

                    el.append(row, bar);
                    container.appendChild(el);

                    // Keep max 3 stacked TipPingu notifications
                    while (container.children.length > 3) container.firstElementChild?.remove();

                    const dismiss = () => {
                        el.style.transition = 'opacity 200ms ease, transform 200ms ease';
                        el.style.opacity = '0';
                        el.style.transform = 'translateX(16px)';
                        setTimeout(() => el.remove(), 220);
                    };

                    const timer = setTimeout(dismiss, 4200);
                    closeBtn.addEventListener('click', () => { clearTimeout(timer); dismiss(); });
                };

                // Optional Native Browser Notification helper (branded TipPingu)
                const sendTipPinguBrowserNotif = (msg) => {
                    if (!('Notification' in window)) return;
                    if (Notification.permission === 'granted') {
                        try {
                            new Notification('TipPingu — Notifikasi Dukungan', { body: msg, icon: TIPPINGU_ICON });
                        } catch {}
                    } else if (Notification.permission === 'default') {
                        Notification.requestPermission().then((perm) => {
                            if (perm === 'granted') {
                                try {
                                    new Notification('TipPingu — Notifikasi Dukungan', { body: msg, icon: TIPPINGU_ICON });
                                } catch {}
                            }
                        }).catch(() => {});
                    }
                };

                // Global Left-Click Metallic Red Ripple Animation (works everywhere on left mouse click!)
                if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    document.addEventListener('mousedown', (e) => {
                        if (e.button !== 0) return; // left click only
                        const x = e.clientX;
                        const y = e.clientY;
                        const ring = document.createElement('span');
                        ring.className = 'tp-click-ripple';
                        ring.style.left = x + 'px';
                        ring.style.top = y + 'px';
                        const dot = document.createElement('span');
                        dot.className = 'tp-click-dot';
                        dot.style.left = x + 'px';
                        dot.style.top = y + 'px';
                        document.body.append(ring, dot);
                        setTimeout(() => { ring.remove(); dot.remove(); }, 540);
                    }, { passive: true });
                }

                // 1. Navbar scroll, progress bar & mobile menu
                const navbar = document.getElementById('tpNavbar');
                const progressBar = document.getElementById('tpScrollProgress');
                const menuBtn = document.getElementById('sk-landing-menu-btn');
                const mobileMenu = document.getElementById('sk-landing-mobile-menu');
                const iconOpen = document.getElementById('tp-menu-icon-open');
                const iconClose = document.getElementById('tp-menu-icon-close');

                const setMenuOpen = (open) => {
                    if (!mobileMenu || !menuBtn) return;
                    mobileMenu.hidden = !open;
                    menuBtn.setAttribute('aria-expanded', String(open));
                    iconOpen?.classList.toggle('hidden', open);
                    iconClose?.classList.toggle('hidden', !open);
                };

                menuBtn?.addEventListener('click', () => setMenuOpen(mobileMenu.hidden));
                mobileMenu?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setMenuOpen(false)));

                const onScroll = () => {
                    navbar?.classList.toggle('is-scrolled', window.scrollY > 16);
                    if (progressBar) {
                        const docH = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
                        const pct = Math.min(100, Math.max(0, (window.scrollY / docH) * 100));
                        progressBar.style.width = pct.toFixed(1) + '%';
                    }
                };
                window.addEventListener('scroll', onScroll, { passive: true });
                onScroll();

                // 2. Scroll Reveal & Active Nav
                const reveals = document.querySelectorAll('.tp-reveal');
                if ('IntersectionObserver' in window) {
                    const revealObs = new IntersectionObserver((entries, obs) => {
                        entries.forEach((entry) => {
                            if (entry.isIntersecting) {
                                entry.target.classList.add('is-visible');
                                obs.unobserve(entry.target);
                            }
                        });
                    }, { threshold: 0.08 });
                    reveals.forEach((el) => revealObs.observe(el));

                    const sectionIds = ['beranda', 'cara-kerja', 'fitur', 'peran', 'obs-overlay'];
                    const navLinks = document.querySelectorAll('[data-tp-nav]');
                    const mobileNavLinks = document.querySelectorAll('[data-tp-nav-mobile]');
                    const setActiveNav = (id) => {
                        navLinks.forEach((a) => a.classList.toggle('is-active', a.getAttribute('data-tp-nav') === id));
                        mobileNavLinks.forEach((a) => {
                            const active = a.getAttribute('data-tp-nav-mobile') === id;
                            a.classList.toggle('text-sk-text', active);
                            a.classList.toggle('bg-sk-elevated', active);
                        });
                    };
                    const navObs = new IntersectionObserver((entries) => {
                        const visible = entries.filter((e) => e.isIntersecting).sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
                        if (visible?.target?.id) setActiveNav(visible.target.id);
                    }, { threshold: [0.2, 0.45], rootMargin: '-18% 0px -55% 0px' });
                    sectionIds.forEach((id) => {
                        const sec = document.getElementById(id);
                        if (sec) navObs.observe(sec);
                    });

                    // Real DB Counters
                    const counters = document.querySelectorAll('[data-tp-counter]');
                    if (counters.length > 0) {
                        const counterObs = new IntersectionObserver((entries, obs) => {
                            entries.forEach((entry) => {
                                if (!entry.isIntersecting) return;
                                const el = entry.target;
                                obs.unobserve(el);
                                const target = Number(el.getAttribute('data-tp-counter')) || 0;
                                const fmt = el.getAttribute('data-tp-format') || 'int';
                                const start = performance.now();
                                const tick = (now) => {
                                    const progress = Math.min((now - start) / 1000, 1);
                                    const eased = 1 - Math.pow(1 - progress, 3);
                                    const current = Math.round(target * eased);
                                    el.textContent = fmt === 'idr' ? formatIDR(current) : current.toLocaleString('id-ID');
                                    if (progress < 1) requestAnimationFrame(tick);
                                };
                                requestAnimationFrame(tick);
                            });
                        }, { threshold: 0.35 });
                        counters.forEach((c) => counterObs.observe(c));
                    }
                } else {
                    reveals.forEach((el) => el.classList.add('is-visible'));
                }

                // 3. Web Audio API Chime Synthesizer
                let audioCtx = null;
                const playChime = (variant = 'default') => {
                    try {
                        const Ctx = window.AudioContext || window.webkitAudioContext;
                        if (!Ctx) return false;
                        audioCtx = audioCtx || new Ctx();
                        if (audioCtx.state === 'suspended') audioCtx.resume();
                        const notes = variant === 'cheerful' ? [523.25, 659.25, 783.99, 1046.5] : [587.33, 880.0, 1174.66];
                        const start = audioCtx.currentTime;
                        notes.forEach((freq, idx) => {
                            const osc = audioCtx.createOscillator();
                            const gain = audioCtx.createGain();
                            osc.type = 'triangle';
                            osc.frequency.setValueAtTime(freq, start + idx * 0.09);
                            gain.gain.setValueAtTime(0.0001, start + idx * 0.09);
                            gain.gain.exponentialRampToValueAtTime(0.11, start + idx * 0.09 + 0.02);
                            gain.gain.exponentialRampToValueAtTime(0.0001, start + idx * 0.09 + 0.42);
                            osc.connect(gain);
                            gain.connect(audioCtx.destination);
                            osc.start(start + idx * 0.09);
                            osc.stop(start + idx * 0.09 + 0.45);
                        });
                        return true;
                    } catch {
                        return false;
                    }
                };

                // 4. UNIFIED TALL INTERACTIVE PHONE MOCKUP (Smooth Scroll + Pulse + Expandable Inline Simulator!)
                const clockEl = document.getElementById('tpPhoneClock');
                const updateClock = () => {
                    if (!clockEl) return;
                    clockEl.textContent = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false });
                };
                updateClock();

                const phoneScroll = document.getElementById('tpPhoneScroll');
                const simDrawer = document.getElementById('tpPhoneSimDrawer');
                const toggleSimBtn = document.getElementById('tpPhoneToggleSimBtn');
                const phoneSectionMap = {
                    home: 'tpPhoneSecHome',
                    send: 'tpPhoneSecSend',
                    history: 'tpPhoneSecHistory',
                    alert: 'tpPhoneSecAlert',
                    profile: 'tpPhoneSecProfile',
                };

                const highlightPhoneSection = (key) => {
                    const sec = document.getElementById(phoneSectionMap[key]);
                    if (sec && phoneScroll) {
                        const targetTop = Math.max(0, sec.offsetTop - phoneScroll.offsetTop - 8);
                        phoneScroll.scrollTo({ top: targetTop, behavior: 'smooth' });
                        sec.classList.remove('tp-section-pulse');
                        void sec.offsetWidth;
                        sec.classList.add('tp-section-pulse');
                    }
                };

                document.querySelectorAll('[data-tp-phone-jump]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const target = btn.getAttribute('data-tp-phone-jump');
                        if (target === 'send' && simDrawer) {
                            simDrawer.hidden = false;
                            toggleSimBtn?.setAttribute('aria-expanded', 'true');
                            if (toggleSimBtn) toggleSimBtn.textContent = 'Tutup Simulasi ↑';
                        }
                        highlightPhoneSection(target);
                    });
                });

                toggleSimBtn?.addEventListener('click', () => {
                    if (!simDrawer) return;
                    const willOpen = simDrawer.hidden;
                    simDrawer.hidden = !willOpen;
                    toggleSimBtn.setAttribute('aria-expanded', String(willOpen));
                    toggleSimBtn.textContent = willOpen ? 'Tutup Simulasi ↑' : 'Kirim Simulasi ↓';
                    if (willOpen) highlightPhoneSection('send');
                });

                // Expand inline detail when clicking any donation item in phone
                document.getElementById('tpPhoneDonationList')?.addEventListener('click', (e) => {
                    const card = e.target.closest('[data-tp-demo-item]');
                    if (!card) return;
                    const extra = card.querySelector('.tp-item-extra');
                    if (extra) {
                        const expanded = card.getAttribute('aria-expanded') === 'true';
                        card.setAttribute('aria-expanded', String(!expanded));
                        extra.classList.toggle('is-expanded', !expanded);
                    }
                    card.classList.remove('tp-section-pulse');
                    void card.offsetWidth;
                    card.classList.add('tp-section-pulse');
                });

                document.getElementById('tpPhoneAlertBanner')?.addEventListener('click', () => highlightPhoneSection('alert'));
                document.getElementById('tpPhoneBellBtn')?.addEventListener('click', () => {
                    const badge = document.getElementById('tpPhoneBellBadge');
                    if (badge) badge.textContent = '0';
                    highlightPhoneSection('history');
                    notify('Notifikasi dukungan masuk terbaru ditampilkan.', 'primary', 'Alert');
                });

                document.getElementById('tpPhoneMiniObsBtn')?.addEventListener('click', () => {
                    playChime('cheerful');
                    const msg = 'Simulasi alert OBS TipPingu aktif dengan suara chime!';
                    notify(msg, 'success', 'OBS Alert');
                    sendTipPinguBrowserNotif(msg);
                });

                // Inline Simulator State
                let simAmt = 25000;
                let simMethod = 'QRIS';
                let unreadCount = 1;

                const highlightGroup = (selector, activeEl) => {
                    document.querySelectorAll(selector).forEach((b) => {
                        const isActive = b === activeEl;
                        b.classList.toggle('border-sk-red-bright', isActive);
                        b.classList.toggle('bg-sk-red/25', isActive);
                        b.classList.toggle('text-sk-text', isActive);
                        b.classList.toggle('border-white/10', !isActive);
                        b.classList.toggle('bg-[#16161A]', !isActive);
                        b.classList.toggle('text-sk-secondary', !isActive);
                    });
                };

                document.querySelectorAll('[data-tp-sim-amt]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        simAmt = Number(btn.getAttribute('data-tp-sim-amt')) || 25000;
                        highlightGroup('[data-tp-sim-amt]', btn);
                    });
                });
                document.querySelectorAll('[data-tp-sim-method]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        simMethod = btn.getAttribute('data-tp-sim-method') || 'QRIS';
                        highlightGroup('[data-tp-sim-method]', btn);
                    });
                });

                document.getElementById('tpPhoneSupportBtn')?.addEventListener('click', () => {
                    const msgText = (document.getElementById('tpSimMsgInput')?.value || '').trim() || 'Mantap banget kontennya!';
                    const amtStr = formatIDR(simAmt);
                    const methodFull = `Midtrans ${simMethod}`;

                    const bannerTxt = document.getElementById('tpPhoneAlertText');
                    if (bannerTxt) bannerTxt.textContent = `Anda (Demo) • ${methodFull} • "${msgText}"`;

                    const obsName = document.getElementById('tpPhoneObsName');
                    const obsMsg = document.getElementById('tpPhoneObsMsg');
                    if (obsName) obsName.textContent = `Anda (Demo) • ${methodFull} • ${amtStr}`;
                    if (obsMsg) obsMsg.textContent = `"${msgText}"`;

                    unreadCount++;
                    const badge = document.getElementById('tpPhoneBellBadge');
                    if (badge) badge.textContent = String(unreadCount);

                    const list = document.getElementById('tpPhoneDonationList');
                    if (list) {
                        const row = document.createElement('button');
                        row.type = 'button';
                        row.setAttribute('data-tp-demo-item', '');
                        row.setAttribute('aria-expanded', 'true');
                        row.className = 'tp-phone-item tp-section-pulse flex w-full flex-col rounded-xl border border-sk-red-bright/50 bg-[#210C0E] px-3 py-2 text-left transition hover:border-sk-red-bright';
                        const top = document.createElement('div');
                        top.className = 'flex w-full items-center justify-between gap-2';
                        const np = document.createElement('p');
                        np.className = 'truncate text-[10.5px] font-semibold text-sk-text';
                        np.textContent = `Anda (Demo) • ${simMethod}`;
                        const bd = document.createElement('span');
                        bd.className = 'shrink-0 rounded-full border border-sk-red-bright/45 bg-sk-red/25 px-2 py-0.5 text-[8px] font-semibold text-[#FF8A93]';
                        bd.textContent = amtStr;
                        top.append(np, bd);

                        const mp = document.createElement('p');
                        mp.className = 'mt-0.5 truncate text-[9.5px] text-sk-secondary';
                        mp.textContent = `"${msgText}"`;

                        const extra = document.createElement('p');
                        extra.className = 'tp-item-extra is-expanded border-t border-white/10 text-[9px] text-emerald-300';
                        extra.textContent = `✓ Simulasi ${methodFull} • ${amtStr}`;

                        row.append(top, mp, extra);
                        list.prepend(row);
                        while (list.children.length > 4) list.lastElementChild?.remove();
                    }

                    playChime('default');
                    const notifMsg = `Dukungan simulasi ${methodFull} (${amtStr}): "${msgText}"`;
                    notify(notifMsg, 'success', 'Dukungan Masuk');
                    sendTipPinguBrowserNotif(notifMsg);
                    highlightPhoneSection('history');
                });

                // 5. Interactive Preview Section Tabs
                const previewTabs = document.querySelectorAll('[data-tp-preview-tab]');
                const previewPanels = document.querySelectorAll('[data-tp-preview-panel]');
                const switchPreviewTab = (target) => {
                    previewTabs.forEach((btn) => {
                        const active = btn.getAttribute('data-tp-preview-tab') === target;
                        btn.setAttribute('aria-selected', String(active));
                        btn.classList.toggle('sk-btn-primary', active);
                        btn.classList.toggle('sk-btn-secondary', !active);
                    });
                    previewPanels.forEach((panel) => {
                        panel.hidden = panel.getAttribute('data-tp-preview-panel') !== target;
                    });
                };

                previewTabs.forEach((btn) => btn.addEventListener('click', () => switchPreviewTab(btn.getAttribute('data-tp-preview-tab'))));
                document.querySelectorAll('[data-tp-trigger-obs]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        switchPreviewTab('obs');
                        document.getElementById('obs-overlay')?.scrollIntoView({ behavior: 'smooth' });
                    });
                });

                // Preview 1: Midtrans Fee Calculator
                let selectedAmount = 25000;
                let feeBearer = 'creator';
                const updateFeePreview = () => {
                    const fee = Math.round(selectedAmount * MDR_RATE);
                    const gross = feeBearer === 'donor' ? selectedAmount + fee : selectedAmount;
                    const net = feeBearer === 'donor' ? selectedAmount : Math.max(0, selectedAmount - fee);
                    const setEl = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = formatIDR(val); };
                    setEl('tpDemoNominal', selectedAmount);
                    setEl('tpDemoFee', fee);
                    setEl('tpDemoGross', gross);
                    setEl('tpDemoNet', net);
                };
                document.querySelectorAll('[data-tp-demo-amount]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        selectedAmount = Number(btn.getAttribute('data-tp-demo-amount')) || 25000;
                        document.querySelectorAll('[data-tp-demo-amount]').forEach((b) => {
                            b.classList.toggle('sk-btn-primary', b === btn);
                            b.classList.toggle('sk-btn-secondary', b !== btn);
                        });
                        updateFeePreview();
                    });
                });
                document.querySelectorAll('[data-tp-fee-bearer]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        feeBearer = btn.getAttribute('data-tp-fee-bearer') === 'donor' ? 'donor' : 'creator';
                        document.querySelectorAll('[data-tp-fee-bearer]').forEach((b) => {
                            b.classList.toggle('sk-btn-primary', b === btn);
                            b.classList.toggle('sk-btn-secondary', b !== btn);
                        });
                        updateFeePreview();
                    });
                });
                updateFeePreview();

                // Preview 2: Live Message Card
                const msgName = document.getElementById('tpDemoMsgName');
                const msgBody = document.getElementById('tpDemoMsgBody');
                const msgNameOut = document.getElementById('tpDemoMsgNameOut');
                const msgBodyOut = document.getElementById('tpDemoMsgBodyOut');
                const msgAvatar = document.getElementById('tpDemoMsgAvatar');
                const msgBadge = document.getElementById('tpDemoMsgBadge');
                const msgExtra = document.getElementById('tpDemoMsgExtra');
                const mediaExtras = {
                    'Teks': 'Filter kata terlarang & moderasi otomatis berjalan sebelum alert tampil.',
                    'Link Video': 'Host YouTube, Vimeo, TikTok, atau Twitch divalidasi di sisi server.',
                    'Voice Note': 'Rekaman suara disimpan privat dan diputar via signed URL aman.',
                    'Musik / Audio': 'Format MP3, WAV, OGG, M4A, AAC, FLAC, dan WEBM didukung penuh.',
                };
                msgName?.addEventListener('input', () => {
                    const val = msgName.value.trim() || 'Pendukung Anonim';
                    if (msgNameOut) msgNameOut.textContent = val;
                    if (msgAvatar) msgAvatar.textContent = val.charAt(0).toUpperCase();
                });
                msgBody?.addEventListener('input', () => {
                    if (msgBodyOut) msgBodyOut.textContent = msgBody.value.trim() || 'Semangat berkarya!';
                });
                document.querySelectorAll('[data-tp-msg-type]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const type = btn.getAttribute('data-tp-msg-type') || 'Teks';
                        document.querySelectorAll('[data-tp-msg-type]').forEach((b) => {
                            b.classList.toggle('sk-btn-primary', b === btn);
                            b.classList.toggle('sk-btn-secondary', b !== btn);
                        });
                        if (msgBadge) msgBadge.textContent = type;
                        if (msgExtra) msgExtra.textContent = mediaExtras[type] || '';
                    });
                });

                // Preview 3: Audio Chime
                const audioCard = document.getElementById('tpAudioCard');
                const audioStatus = document.getElementById('tpAudioStatus');
                const audioBadge = document.getElementById('tpAudioBadge');
                const audioTrackName = document.getElementById('tpAudioTrackName');
                let audioTimer = null;
                const triggerAudioDemo = (variant, label) => {
                    const played = playChime(variant);
                    if (audioTrackName) audioTrackName.textContent = label;
                    audioCard?.classList.add('is-playing');
                    if (audioStatus) audioStatus.textContent = played ? 'Memutar simulasi chime...' : 'Visualisasi aktif (audio diblokir browser)';
                    if (audioBadge) audioBadge.textContent = 'Playing';
                    clearTimeout(audioTimer);
                    audioTimer = setTimeout(() => {
                        audioCard?.classList.remove('is-playing');
                        if (audioStatus) audioStatus.textContent = 'Siap diputar dengan Web Audio API';
                        if (audioBadge) audioBadge.textContent = 'Idle';
                    }, 1200);
                };
                document.getElementById('tpAudioPlayBtn')?.addEventListener('click', () => triggerAudioDemo('default', 'TipPingu Alert Chime (Simulasi)'));
                document.getElementById('tpAudioChimeAltBtn')?.addEventListener('click', () => triggerAudioDemo('cheerful', 'Nada Alert Ceria (Simulasi)'));

                // Preview 4: Toast demo
                document.querySelectorAll('[data-tp-toast-demo]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const kind = btn.getAttribute('data-tp-toast-demo');
                        notify(kind === 'media' ? 'Simulasi: Dukungan Voice Note masuk dan siap diputar di OBS!' : 'Simulasi: Pembayaran Midtrans terverifikasi oleh server TipPingu.', kind === 'media' ? 'primary' : 'success');
                    });
                });

                // Preview 5: Streaming Overlay Demo
                const obsBox = document.getElementById('tpObsAlertBox');
                const obsIdle = document.getElementById('tpObsIdleText');
                const obsMsg = document.getElementById('tpObsAlertMessage');
                const obsTag = document.getElementById('tpObsAlertMediaTag');
                const obsSound = document.getElementById('tpObsSoundToggle');
                const obsMessages = [
                    { msg: '"Sukses selalu untuk live streaming hari ini!"', tag: 'Simulasi Voice Note' },
                    { msg: '"Request lagu santai buat nemenin ngoding!"', tag: 'Simulasi Audio / Musik' },
                    { msg: '"Keren banget kontennya, lanjut terus!"', tag: 'Simulasi Link Video' },
                ];
                let obsIdx = 0;
                document.getElementById('tpObsTestBtn')?.addEventListener('click', () => {
                    const next = obsMessages[obsIdx % obsMessages.length];
                    obsIdx++;
                    if (obsMsg) obsMsg.textContent = next.msg;
                    if (obsTag) obsTag.textContent = next.tag;
                    if (obsIdle) obsIdle.hidden = true;
                    if (obsBox) obsBox.hidden = false;
                    if (obsSound?.checked) playChime('cheerful');
                    notify('Alert OBS simulasi berhasil ditampilkan.', 'primary');
                });
                document.getElementById('tpObsSkipBtn')?.addEventListener('click', () => {
                    if (obsBox) obsBox.hidden = true;
                    if (obsIdle) obsIdle.hidden = false;
                });

                // 6. Feature Detail Modal
                const modal = document.getElementById('tpFeatureModal');
                const modalTitle = document.getElementById('tpFeatureModal-title');
                const modalBadge = document.getElementById('tpModalBadge');
                const modalDetail = document.getElementById('tpModalDetail');
                const modalPoints = document.getElementById('tpModalPoints');
                const modalCta = document.getElementById('tpModalCta');
                let lastTrigger = null;

                const closeFeatureModal = () => {
                    if (!modal) return;
                    modal.hidden = true;
                    document.body.classList.remove('overflow-hidden');
                    lastTrigger?.focus();
                };
                document.querySelectorAll('[data-tp-feature-open]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const info = FEATURE_DATA[btn.getAttribute('data-tp-feature-open')];
                        if (!info || !modal) return;
                        lastTrigger = btn;
                        if (modalTitle) modalTitle.textContent = info.title;
                        if (modalBadge) modalBadge.textContent = info.badge;
                        if (modalDetail) modalDetail.textContent = info.detail;
                        if (modalPoints) {
                            modalPoints.textContent = '';
                            (info.points || []).forEach((pt) => {
                                const li = document.createElement('li');
                                li.className = 'flex items-start gap-2.5';
                                const dot = document.createElement('span');
                                dot.className = 'mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-sk-red-bright';
                                const txt = document.createElement('span');
                                txt.textContent = pt;
                                li.append(dot, txt);
                                modalPoints.appendChild(li);
                            });
                        }
                        if (modalCta) {
                            modalCta.textContent = info.ctaLabel || 'Selengkapnya';
                            modalCta.setAttribute('href', info.ctaHref || '#obs-overlay');
                        }
                        modal.hidden = false;
                        document.body.classList.add('overflow-hidden');
                        modal.querySelector('[data-sk-modal-close]')?.focus();
                    });
                });
                modalCta?.addEventListener('click', () => {
                    if ((modalCta.getAttribute('href') || '').startsWith('#')) closeFeatureModal();
                });
                modal?.querySelectorAll('[data-sk-modal-close], [data-tp-modal-close]').forEach((el) => el.addEventListener('click', closeFeatureModal));

                document.addEventListener('keydown', (e) => {
                    if (e.key !== 'Escape') return;
                    if (modal && !modal.hidden) return closeFeatureModal();
                    if (mobileMenu && !mobileMenu.hidden) setMenuOpen(false);
                });

                // 7. FAQ Accordion
                const faqItems = document.querySelectorAll('.tp-faq-item');
                faqItems.forEach((item) => {
                    item.querySelector('.tp-faq-trigger')?.addEventListener('click', () => {
                        const isOpen = item.getAttribute('data-open') === 'true';
                        faqItems.forEach((other) => {
                            const open = other === item && !isOpen;
                            other.setAttribute('data-open', String(open));
                            other.querySelector('.tp-faq-trigger')?.setAttribute('aria-expanded', String(open));
                        });
                    });
                });
            })();
        </script>
    @endpush
@endcomponent
