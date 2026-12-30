@php
    $features = [
        [
            'title' => 'Pembayaran via Midtrans',
            'desc' => 'Dukungan diproses melalui Midtrans (QRIS, Virtual Account, dan e-wallet sesuai aktivasi merchant). Setiap notifikasi pembayaran diverifikasi menggunakan signature SHA-512 dan perlindungan anti tagihan ganda.',
        ],
        [
            'title' => 'Pesan Teks, Voice Note & Audio',
            'desc' => 'Pendukung bisa mengirim pesan dukungan, merekam suara langsung dari browser, atau mengunggah file audio (MP3, WAV, OGG, M4A, AAC, FLAC, WEBM). File disimpan privat dan hanya diakses lewat signed URL.',
        ],
        [
            'title' => 'Request Lagu & Video YouTube',
            'desc' => 'Cari judul lagu atau video YouTube langsung dari halaman donasi tanpa perlu bolak-balik menyalin link. Penempelan tautan manual dari YouTube, Vimeo, TikTok, dan Twitch tetap didukung.',
        ],
        [
            'title' => 'Dua Link Overlay Terpisah',
            'desc' => 'Overlay donasi teks (/overlay/{token}) dan overlay mediashare (/overlay/{token}/mediashare) punya URL masing-masing sehingga posisi alert teks dan pemutar video/lagu di OBS bisa diatur terpisah.',
        ],
        [
            'title' => 'Catatan Saldo & Penarikan Dana',
            'desc' => 'Setiap mutasi saldo dicatat dengan model ledger append-only. Kekurangan akibat refund atau chargeback dipisahkan ke catatan liability, dan pengajuan penarikan dana memakai reservasi saldo atomik.',
        ],
        [
            'title' => 'Dukungan Pengguna & Forum Bug',
            'desc' => 'Ada tiga jalur bantuan: form Hubungi Admin di halaman ini untuk laporan privat, tiket Customer Service di dashboard untuk kendala akun/transaksi, dan Forum Bug publik untuk laporan terbuka.',
        ],
    ];

    $steps = [
        [
            'num' => '1',
            'title' => 'Daftar akun',
            'desc' => 'Buat akun TipPingu untuk mendapatkan halaman donasi pribadi (/u/username) dan akses dashboard.',
        ],
        [
            'num' => '2',
            'title' => 'Atur profil & overlay',
            'desc' => 'Tentukan batas minimal donasi, penanggung biaya gateway, lalu salin dua link overlay terpisah ke OBS atau aplikasi streaming Anda.',
        ],
        [
            'num' => '3',
            'title' => 'Pendukung mengirim dukungan',
            'desc' => 'Pendukung memilih nominal, menulis pesan atau memilih lagu YouTube/voice note, lalu menyelesaikan pembayaran lewat Midtrans.',
        ],
        [
            'num' => '4',
            'title' => 'Verifikasi & tampil di siaran',
            'desc' => 'Setelah Midtrans mengonfirmasi pembayaran, saldo masuk ke catatan ledger dan alert otomatis tampil di overlay sesuai jenisnya.',
        ],
    ];

    $faqs = [
        [
            'q' => 'Apa itu TipPingu?',
            'a' => 'TipPingu adalah aplikasi web untuk menerima dukungan dari penonton ke kreator di Indonesia. Pendukung bisa mengirim donasi teks, voice note, audio, atau lagu/video YouTube yang terhubung ke overlay streaming.',
        ],
        [
            'q' => 'Apakah link overlay donasi teks dan mediashare dipisah?',
            'a' => 'Ya. Di tab Streaming Overlay pada dashboard tersedia dua tautan terpisah: satu untuk alert donasi teks (/overlay/{token}) dan satu untuk mediashare seperti video YouTube, audio, dan voice note (/overlay/{token}/mediashare).',
        ],
        [
            'q' => 'Bagaimana cara kerja pencarian lagu YouTube?',
            'a' => 'Di tab Link Video pada halaman donasi, pendukung cukup mengetik judul lagu atau video lalu memilih hasil dari daftar YouTube. Fitur pencarian aktif selama YOUTUBE_API_KEY diatur di server; penempelan link YouTube manual tetap selalu tersedia.',
        ],
        [
            'q' => 'Metode pembayaran apa saja yang didukung?',
            'a' => 'Transaksi diproses melalui Midtrans dengan verifikasi webhook SHA-512. Metode yang muncul mengikuti konfigurasi dan aktivasi akun merchant Midtrans (seperti QRIS, Virtual Account Bank, GoPay, ShopeePay, dan DANA/OVO via Snap jika diaktifkan).',
        ],
        [
            'q' => 'Bagaimana cara melaporkan kendala atau bug?',
            'a' => 'Anda bisa mengirim laporan privat melalui form Hubungi Admin di halaman ini, membuka tiket Customer Service di dashboard (/support), atau menulis laporan terbuka di Forum Bug (/forum).',
        ],
    ];
@endphp

@component('layouts.guest', [
    'title' => 'TipPingu — Platform Dukungan Kreator',
    'description' => 'Informasi resmi TipPingu: platform dukungan kreator berbasis Midtrans dengan donasi teks, voice note, lagu YouTube, overlay terpisah, dan pencatatan saldo transparan.',
])
    <x-landing.navbar />

    <main class="w-full overflow-x-hidden">
        <!-- HERO: Lugas & informatif, tanpa simulasi -->
        <section id="beranda" class="border-b border-sk-border/80 bg-sk-bg">
            <div class="mx-auto max-w-5xl px-4 py-16 sm:px-8 sm:py-24">
                <p class="text-xs font-medium tracking-wider text-sk-secondary uppercase">Platform Dukungan Kreator</p>
                <h1 class="mt-3 max-w-3xl text-3xl font-bold leading-tight tracking-tight text-sk-text sm:text-5xl">
                    Dukungan penonton untuk kreator, langsung ke siaran.
                </h1>
                <p class="mt-5 max-w-2xl text-base leading-relaxed text-sk-secondary sm:text-lg">
                    TipPingu adalah platform web yang membantu kreator Indonesia menerima donasi teks, voice note, audio, dan lagu YouTube melalui pembayaran Midtrans—lengkap dengan overlay terpisah untuk alert teks dan mediashare serta catatan saldo yang bisa diaudit.
                </p>
                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <x-button variant="primary" size="lg" :href="url('/register')">Daftar Akun</x-button>
                    <x-button variant="secondary" size="lg" :href="url('/login')">Masuk Dashboard</x-button>
                    <a href="#tentang" class="px-3 py-2 text-sm font-medium text-sk-secondary transition hover:text-sk-text">Pelajari cara kerjanya ↓</a>
                </div>
            </div>
        </section>

        <!-- APA ITU TIPPINGU -->
        <section id="tentang" class="border-b border-sk-border/80 bg-sk-sidebar/40">
            <div class="mx-auto grid max-w-5xl grid-cols-1 gap-10 px-4 py-14 sm:px-8 sm:py-20 md:grid-cols-12">
                <div class="md:col-span-5">
                    <h2 class="text-2xl font-bold tracking-tight text-sk-text">Apa itu TipPingu?</h2>
                    <p class="mt-3 text-sm leading-relaxed text-sk-secondary">
                        TipPingu dibangun sebagai penghubung sederhana antara pendukung, kreator, dan pengelola platform tanpa angka simulasi atau tampilan yang membingungkan.
                    </p>
                </div>
                <div class="space-y-4 text-sm leading-relaxed text-sk-secondary md:col-span-7">
                    <p>
                        Setiap kreator mendapatkan satu tautan donasi publik berbentuk <span class="font-mono text-xs text-sk-text">/u/username</span>. Penonton tidak perlu memasang aplikasi tambahan—cukup buka tautan, pilih nominal dan jenis dukungan, lalu bayar menggunakan metode Midtrans yang aktif.
                    </p>
                    <p>
                        Untuk kebutuhan siaran, TipPingu memisahkan <strong class="font-semibold text-sk-text">link overlay donasi teks</strong> dan <strong class="font-semibold text-sk-text">link overlay mediashare</strong>. Dengan begitu, alert pesan biasa tidak bertabrakan dengan pemutaran lagu atau video YouTube di layar.
                    </p>
                    <p>
                        Di sisi pencatatan, seluruh transaksi terkonfirmasi disimpan dalam <strong class="font-semibold text-sk-text">ledger append-only</strong> sehingga riwayat saldo dan pengajuan penarikan dana tetap jelas.
                    </p>
                </div>
            </div>
        </section>

        <!-- FITUR YANG TERSEDIA -->
        <section id="fitur" class="border-b border-sk-border/80">
            <div class="mx-auto max-w-5xl px-4 py-14 sm:px-8 sm:py-20">
                <div class="max-w-2xl">
                    <h2 class="text-2xl font-bold tracking-tight text-sk-text">Yang tersedia di TipPingu</h2>
                    <p class="mt-2 text-sm text-sk-secondary">Ringkasan fitur yang benar-benar berjalan di dalam aplikasi saat ini.</p>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-x-8 gap-y-8 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($features as $feature)
                        <div class="border-t border-sk-border pt-5">
                            <h3 class="text-base font-semibold text-sk-text">{{ $feature['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-sk-secondary">{{ $feature['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- CARA KERJA -->
        <section id="cara-kerja" class="border-b border-sk-border/80 bg-sk-sidebar/40">
            <div class="mx-auto max-w-5xl px-4 py-14 sm:px-8 sm:py-20">
                <h2 class="text-2xl font-bold tracking-tight text-sk-text">Alur singkat</h2>
                <ol class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($steps as $step)
                        <li class="rounded-xl border border-sk-border bg-sk-card p-5">
                            <span class="font-mono text-xs font-semibold text-[#FF8A93]">{{ $step['num'] }}</span>
                            <h3 class="mt-2 text-sm font-semibold text-sk-text">{{ $step['title'] }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-sk-secondary">{{ $step['desc'] }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <!-- PERAN PENGGUNA -->
        <section id="peran" class="border-b border-sk-border/80">
            <div class="mx-auto max-w-5xl px-4 py-14 sm:px-8 sm:py-20">
                <h2 class="text-2xl font-bold tracking-tight text-sk-text">Peran di dalam platform</h2>
                <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">
                    <article class="rounded-xl border border-sk-border bg-sk-card p-6">
                        <h3 class="text-base font-semibold text-sk-text">Pendukung</h3>
                        <p class="mt-2 text-sm leading-relaxed text-sk-secondary">Mengirim donasi teks, voice note, audio, atau request lagu YouTube, menghubungi CS, dan berdiskusi di forum bug.</p>
                    </article>
                    <article class="rounded-xl border border-sk-red-bright/45 bg-sk-card p-6">
                        <h3 class="text-base font-semibold text-sk-text">Kreator</h3>
                        <p class="mt-2 text-sm leading-relaxed text-sk-secondary">Mengelola halaman <span class="font-mono text-xs text-sk-text">/u/username</span>, menyalin dua link overlay terpisah, melihat riwayat donasi &amp; ledger, dan mengajukan penarikan dana.</p>
                    </article>
                    <article class="rounded-xl border border-sk-border bg-sk-card p-6">
                        <h3 class="text-base font-semibold text-sk-text">Admin</h3>
                        <p class="mt-2 text-sm leading-relaxed text-sk-secondary">Menangani tiket Customer Service, memverifikasi permintaan penarikan dana, dan memoderasi laporan di forum bug.</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- HUBUNGI ADMIN & FORUM BUG -->
        <section id="kontak-admin" class="border-b border-sk-border/80 bg-sk-sidebar/40">
            <div class="mx-auto max-w-5xl px-4 py-14 sm:px-8 sm:py-20">
                <h2 class="text-2xl font-bold tracking-tight text-sk-text">Hubungi Admin &amp; Forum Bug</h2>
                <p class="mt-2 max-w-2xl text-sm text-sk-secondary">
                    Kirim laporan privat ke Admin TipPingu atau laporkan kendala secara terbuka di Forum Bug.
                </p>

                @if (session('status'))
                    <div role="status" class="mt-5 rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
                        {{ session('status') }}
                    </div>
                @endif
                @if (session('error'))
                    <div role="alert" class="mt-5 rounded-lg border border-sk-danger/45 bg-sk-red/15 px-4 py-3 text-sm text-[#FF8A93]">
                        {{ session('error') }}
                    </div>
                @endif

                <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div class="rounded-xl border border-sk-border bg-sk-card p-6 lg:col-span-7">
                        <h3 class="text-base font-semibold text-sk-text">Laporan Privat ke Admin</h3>
                        <form method="POST" action="{{ route('contact.admin') }}" class="mt-4 space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <x-input name="reporter_name" type="text" label="Nama" :value="old('reporter_name')" placeholder="Nama panggilan" required />
                                <x-input name="reporter_email" type="email" label="Email" :value="old('reporter_email')" placeholder="email@contoh.com" required />
                            </div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <x-input name="title" type="text" label="Subjek" :value="old('title')" placeholder="Ringkasan kendala" required />
                                <div class="space-y-1.5">
                                    <label for="caCat" class="block text-sm font-medium text-sk-secondary">Kategori</label>
                                    <select id="caCat" name="category" class="sk-input">
                                        <option value="laporan_admin">Laporan ke Admin</option>
                                        <option value="midtrans">Pembayaran Midtrans</option>
                                        <option value="akun">Akun &amp; Keamanan</option>
                                        <option value="bug">Laporan Bug</option>
                                        <option value="saran">Saran</option>
                                    </select>
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label for="caDesc" class="block text-sm font-medium text-sk-secondary">Detail</label>
                                <textarea id="caDesc" name="description" rows="4" required minlength="10" maxlength="3000" placeholder="Jelaskan kendala atau cantumkan Order ID jika terkait transaksi..." class="sk-input resize-none">{{ old('description') }}</textarea>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                <a href="{{ url('/support') }}" class="text-xs font-medium text-sk-secondary underline hover:text-sk-text">Sudah login? Buka tiket CS</a>
                                <x-button type="submit" variant="primary" size="md">Kirim</x-button>
                            </div>
                        </form>
                    </div>

                    <div class="flex flex-col justify-between rounded-xl border border-sk-border bg-sk-card p-6 lg:col-span-5">
                        <div>
                            <h3 class="text-base font-semibold text-sk-text">Forum Pelaporan Bug</h3>
                            <p class="mt-2 text-sm leading-relaxed text-sk-secondary">
                                Lihat kendala yang sudah dilaporkan pengguna lain, pantau status perbaikan, atau kirim laporan bug dan usulan fitur baru.
                            </p>
                            <div class="mt-6 space-y-2 text-sm text-sk-secondary">
                                <p>• Panduan pemasangan overlay: <a href="{{ url('/panduan-overlay') }}" class="text-sk-text underline">/panduan-overlay</a></p>
                                <p>• Tiket CS privat di dashboard: <a href="{{ url('/support') }}" class="text-sk-text underline">/support</a></p>
                            </div>
                        </div>
                        <div class="mt-6">
                            <x-button variant="secondary" size="md" :href="url('/forum')" class="w-full">Buka Forum Bug</x-button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ -->
        <section id="faq" class="mx-auto max-w-5xl px-4 py-14 sm:px-8 sm:py-20">
            <h2 class="text-2xl font-bold tracking-tight text-sk-text">Pertanyaan umum</h2>
            <div class="mt-6 divide-y divide-sk-border rounded-xl border border-sk-border bg-sk-card">
                @foreach ($faqs as $faq)
                    <details class="group p-5" @if ($loop->first) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-semibold text-sk-text sm:text-base">
                            <span>{{ $faq['q'] }}</span>
                            <span class="shrink-0 text-sk-muted transition group-open:rotate-45">+</span>
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-sk-secondary">{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    </main>

    <footer class="border-t border-sk-border bg-sk-bg">
        <div class="mx-auto flex max-w-5xl flex-col items-start justify-between gap-6 px-4 py-10 text-xs text-sk-secondary sm:flex-row sm:items-center sm:px-8">
            <div class="space-y-1">
                <p class="font-semibold text-sk-text">TipPingu</p>
                <p>&copy; {{ date('Y') }} TipPingu. Platform dukungan kreator.</p>
            </div>
            <div class="flex flex-wrap gap-5">
                <a href="#tentang" class="hover:text-sk-text">Tentang</a>
                <a href="#fitur" class="hover:text-sk-text">Fitur</a>
                <a href="{{ url('/panduan-overlay') }}" class="hover:text-sk-text">Panduan Overlay</a>
                <a href="{{ url('/forum') }}" class="hover:text-sk-text">Forum Bug</a>
                <a href="#kontak-admin" class="hover:text-sk-text">Hubungi Admin</a>
                <a href="{{ url('/login') }}" class="hover:text-sk-text">Masuk</a>
            </div>
        </div>
    </footer>

    @push('scripts')
        <script>
            (() => {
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
            })();
        </script>
    @endpush
@endcomponent
