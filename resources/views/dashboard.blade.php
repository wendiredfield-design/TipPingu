@component('layouts.app', [
    'title' => 'Dashboard Kreator — TipPingu',
    'pageTitle' => 'Dashboard Kreator',
    'active' => $initialTab ?? 'overview',
    'sidebarMode' => 'tabs',
    'dynamicProfile' => true,
])
    @slot('headerActions')
        <div id="headerActions" hidden class="flex items-center gap-2 sm:gap-3">
            <span id="rtBadge" class="inline-flex items-center gap-1.5 rounded-full border border-sk-border bg-sk-card px-2.5 py-1 text-xs font-medium text-sk-secondary sm:px-3">
                <span class="h-2 w-2 rounded-full bg-sk-muted"></span> Offline
            </span>
            <x-button id="logoutBtn" variant="secondary" size="sm">Keluar</x-button>
        </div>
    @endslot

    <div id="toast" role="status" aria-live="polite" hidden class="mb-5 rounded-xl border px-4 py-3 text-sm font-medium"></div>

    <!-- Auth Section -->
    <section id="authSection" class="mx-auto max-w-md py-4 sm:py-10">
        <div class="sk-card-elevated p-6 sm:p-7">
            <div class="mb-6 text-center">
                <div class="mb-3 flex justify-center">
                    <x-brand-logo size="lg" :show-text="false" />
                </div>
                <h2 class="text-xl font-bold tracking-tight text-sk-text">Dashboard Kreator TipPingu</h2>
                <p class="mt-1 text-sm text-sk-secondary">Kelola donasi multimedia, wallet, payout, CS, dan overlay realtime.</p>
            </div>

            <div class="mb-5 grid grid-cols-2 gap-1.5 rounded-xl border border-sk-border bg-sk-bg p-1" role="tablist" aria-label="Pilih autentikasi">
                <button type="button" id="tabLoginBtn" role="tab" aria-selected="true" class="sk-btn sk-btn-primary px-3 py-2 text-sm">Masuk</button>
                <button type="button" id="tabRegisterBtn" role="tab" aria-selected="false" class="sk-btn sk-btn-ghost px-3 py-2 text-sm">Daftar</button>
            </div>

            <form id="loginForm" method="post" class="space-y-4">
                <x-input id="loginEmail" name="email" type="email" label="Email" placeholder="nama@domain.com" autocomplete="email" required />
                <div>
                    <x-input id="loginPassword" name="password" type="password" label="Password" placeholder="Masukkan password" autocomplete="current-password" required />
                    <div class="mt-2 flex justify-end">
                        <a href="{{ route('password.request') }}" class="text-xs font-medium text-[#FF6B77] transition hover:text-sk-text hover:underline">
                            Lupa Password?
                        </a>
                    </div>
                </div>
                <x-turnstile action="login" id="turnstile-dash-login" />
                <x-button type="submit" class="w-full">Masuk ke Dashboard</x-button>
            </form>

            <form id="registerForm" method="post" hidden class="space-y-3.5">
                <x-input id="regName" name="name" type="text" label="Nama Tampilan" minlength="2" maxlength="60" placeholder="Nama kreator kamu" required />
                <x-input id="regUsername" name="username" type="text" label="Username (URL donasi)" minlength="3" maxlength="30" pattern="[a-zA-Z0-9_]+" placeholder="huruf, angka, underscore" hint="Akan dipakai sebagai URL /u/username" required />
                <x-input id="regEmail" name="email" type="email" label="Email" placeholder="nama@domain.com" autocomplete="email" required />
                <x-input id="regPassword" name="password" type="password" label="Password" minlength="8" placeholder="Minimal 8 karakter" autocomplete="new-password" hint="Minimal 8 karakter, kombinasi huruf dan angka" required />
                <x-input id="regPasswordConf" name="password_confirmation" type="password" label="Konfirmasi Password" minlength="8" placeholder="Ulangi password" autocomplete="new-password" required />
                <x-turnstile action="register" id="turnstile-dash-register" />
                <x-button type="submit" class="w-full">Daftar Kreator</x-button>
            </form>
        </div>
    </section>

    <!-- Non-admin without creator profile -->
    <section id="noCreatorSection" hidden class="mx-auto max-w-lg py-10">
        <div class="sk-card border-sk-pending/35 p-6 text-center">
            <x-badge variant="pending" class="mb-3">Profil Belum Tersedia</x-badge>
            <h2 class="text-lg font-semibold text-sk-text">Akun Belum Memiliki Profil Kreator</h2>
            <p class="mt-2 text-sm leading-relaxed text-sk-secondary">
                Akun ini terdaftar tanpa profil kreator dan tidak memiliki akses administrasi. Anda tetap dapat menghubungi tim Customer Service atau mengelola profil.
            </p>
            <div class="mt-4 flex flex-wrap justify-center gap-2">
                <x-button size="sm" data-sk-tab-jump="support">Hubungi CS</x-button>
                <x-button variant="secondary" size="sm" data-sk-tab-jump="profile">Profil</x-button>
            </div>
        </div>
    </section>

    <!-- Main Dashboard -->
    <section id="appSection" hidden class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-2 lg:hidden">
            <h2 id="skMobileTitle" class="text-lg font-semibold tracking-tight text-sk-text">Dashboard Kreator</h2>
        </div>

        <!-- TAB: OVERVIEW -->
        <div id="panel-overview" class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <article class="rounded-2xl border border-sk-red-bright/45 bg-gradient-to-br from-sk-card via-sk-card to-[#280B0D] p-5">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Saldo Wallet Tersedia</p>
                        <x-badge variant="primary" size="xs">Tarik</x-badge>
                    </div>
                    <p id="statBalance" class="mt-2.5 text-2xl font-bold tracking-tight text-[#FF6B77]">Rp0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Dana bersih yang dapat ditarik.</p>
                </article>

                <article class="rounded-2xl border border-sk-pending/35 bg-gradient-to-br from-sk-card via-sk-card to-[#231D0B] p-5">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Liability Kreator</p>
                        <x-badge variant="liability" size="xs">Terpisah</x-badge>
                    </div>
                    <p id="statLiability" class="mt-2.5 text-2xl font-bold tracking-tight text-[#FDE047]">Rp0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Kewajiban refund/chargeback. Tidak dapat ditarik.</p>
                </article>

                <article class="sk-card p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Total Donasi Net</p>
                    <p id="statNet" class="mt-2.5 text-2xl font-bold tracking-tight text-sk-text">Rp0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Akumulasi donasi berhasil setelah biaya.</p>
                </article>

                <article class="rounded-2xl border border-emerald-500/35 bg-gradient-to-br from-sk-card via-sk-card to-[#0D2116] p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Donasi Berhasil</p>
                    <p id="statCount" class="mt-2.5 text-2xl font-bold tracking-tight text-emerald-400">0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Jumlah donasi berhasil.</p>
                </article>

                <article class="sk-card p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Payout Diproses</p>
                    <p id="statPendingPayout" class="mt-2.5 text-2xl font-bold tracking-tight text-[#FDE047]">Rp0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Payout sedang diproses.</p>
                </article>
            </div>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <section class="sk-card flex flex-col p-5 xl:col-span-2">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-semibold text-sk-text">Grafik Pendapatan</h3>
                            <p id="analyticsSummaryText" class="text-xs text-sk-secondary">Ringkasan donasi bersih 7 hari terakhir.</p>
                        </div>
                        <div class="inline-flex gap-1 rounded-xl border border-sk-border bg-sk-bg p-1" role="group" aria-label="Rentang grafik pendapatan">
                            <button type="button" data-analytics-days="7" class="analytics-range-btn sk-btn sk-btn-primary px-3 py-1 text-xs">7 Hari</button>
                            <button type="button" data-analytics-days="30" class="analytics-range-btn sk-btn sk-btn-ghost px-3 py-1 text-xs">30 Hari</button>
                        </div>
                    </div>
                    <div class="relative flex-1 rounded-xl border border-sk-border bg-sk-bg/70 p-4">
                        <div id="analyticsChartTooltip" hidden class="pointer-events-none absolute z-10 rounded-lg border border-sk-red-bright/50 bg-[#140A0B]/95 px-2.5 py-1.5 text-[11px] shadow-lg">
                            <p id="analyticsTipDate" class="font-mono text-sk-muted"></p>
                            <p id="analyticsTipValue" class="font-semibold text-[#FF8A93]"></p>
                            <p id="analyticsTipCount" class="text-[10px] text-sk-secondary"></p>
                        </div>
                        <div id="analyticsChartLoading" hidden class="flex h-48 items-center justify-center text-xs text-sk-secondary">Memuat grafik pendapatan...</div>
                        <svg id="analyticsChartSvg" viewBox="0 0 640 200" class="h-52 w-full" role="img" aria-label="Grafik pendapatan donasi bersih"></svg>
                    </div>
                </section>

                <section class="sk-card flex flex-col justify-between gap-5 p-5">
                    <div class="space-y-4">
                        <div>
                            <h3 class="text-sm font-semibold text-sk-text">Koneksi &amp; Tautan Cepat</h3>
                            <p class="mt-0.5 text-xs text-sk-secondary">Akses cepat ke halaman donasi publik dan status siaran langsung.</p>
                        </div>

                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3.5">
                            <p class="text-[11px] font-medium uppercase tracking-wider text-sk-muted">Status Koneksi</p>
                            <div class="mt-2 flex items-center gap-2 text-sm font-medium text-sk-text">
                                <span id="overviewRtDot" class="h-2.5 w-2.5 rounded-full bg-sk-muted"></span>
                                <span id="overviewRtText">Menunggu koneksi</span>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <p class="text-[11px] font-medium uppercase tracking-wider text-sk-muted">Halaman Donasi Publik</p>
                            <div class="flex items-center gap-2">
                                <p id="overviewDonateUrl" class="min-w-0 flex-1 truncate rounded-xl border border-sk-border bg-sk-bg/70 px-3 py-2 font-mono text-xs text-sk-secondary">-</p>
                                <x-button id="overviewCopyDonateBtn" type="button" variant="secondary" size="sm">Salin</x-button>
                                <a id="overviewOpenDonateBtn" href="#" target="_blank" rel="noopener noreferrer" class="sk-btn sk-btn-primary shrink-0 px-3 py-1.5 text-xs">Buka</a>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <x-button id="overviewRefreshBtn" variant="secondary" size="sm" class="flex-1">Muat Ulang</x-button>
                        <x-button type="button" size="sm" class="flex-1" data-sk-tab-jump="overlay">Kelola Overlay</x-button>
                    </div>
                </section>
            </div>

            <section class="sk-card p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-sk-text">Aktivitas Donasi Terbaru</h3>
                        <p class="text-xs text-sk-secondary">Menampilkan donasi terbaru beserta media langsung dari server.</p>
                    </div>
                    <x-button variant="ghost" size="sm" data-sk-tab-jump="donations">Lihat Semua</x-button>
                </div>

                <div id="recentDonationsList" class="divide-y divide-sk-border"></div>
                <div id="recentDonationsEmpty" hidden>
                    <x-empty-state
                        title="Belum ada aktivitas donasi"
                        description="Donasi masuk akan muncul secara otomatis di sini begitu transaksi tercatat."
                    />
                </div>
            </section>
        </div>

        <!-- TAB: DONATIONS -->
        <div id="panel-donations" hidden class="space-y-4">
            <div class="sk-card flex flex-wrap items-center justify-between gap-3 p-4">
                <div class="flex flex-wrap items-center gap-3">
                    <select id="filterStatus" aria-label="Filter status donasi" class="sk-input w-auto min-w-[160px]">
                        <option value="">Semua status</option>
                        <option value="paid">paid</option>
                        <option value="pending">pending</option>
                        <option value="expired">expired</option>
                        <option value="failed">failed</option>
                        <option value="refunded">refunded</option>
                    </select>
                    <input id="filterDate" type="date" aria-label="Filter tanggal donasi" class="sk-input w-auto">
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-button id="applyDonationFiltersBtn" size="sm">Terapkan Filter</x-button>
                    <x-button id="resetDonationFiltersBtn" variant="secondary" size="sm">Reset Filter</x-button>
                    <x-button id="refreshBtn" variant="secondary" size="sm">Muat Ulang</x-button>
                </div>
            </div>

            <!-- Kontrol Live Overlay (Kompak) -->
            <div class="sk-card flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                <div class="flex items-center gap-2.5">
                    <span class="text-xs font-semibold uppercase tracking-wider text-sk-text">Kontrol Live Overlay</span>
                    <span id="liveCtrlStatusLabel" class="rounded-full border border-sk-border bg-sk-bg px-2.5 py-0.5 text-[11px] text-sk-secondary">Siap</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-button id="liveCtrlPauseBtn" type="button" variant="secondary" size="sm" data-overlay-ctrl="pause">Pause</x-button>
                    <x-button id="liveCtrlResumeBtn" type="button" variant="primary" size="sm" data-overlay-ctrl="resume">Resume</x-button>
                    <x-button id="liveCtrlSkipBtn" type="button" variant="secondary" size="sm" data-overlay-ctrl="skip">Skip</x-button>
                    <x-button id="liveCtrlMuteBtn" type="button" variant="secondary" size="sm" data-overlay-ctrl="mute">Mute</x-button>
                    <x-button id="liveCtrlUnmuteBtn" type="button" variant="secondary" size="sm" data-overlay-ctrl="unmute">Unmute</x-button>
                    <x-button id="liveCtrlStopBtn" type="button" variant="danger" size="sm" data-overlay-ctrl="stop">Stop</x-button>
                </div>
            </div>

            <div class="sk-card overflow-hidden">
                <div id="donationsLoading" hidden class="p-5">
                    <x-loading-state label="Memuat riwayat donasi..." />
                </div>
                <div id="donationsError" role="alert" hidden class="p-5">
                    <p class="text-sm font-semibold text-sk-text">Gagal memuat riwayat donasi</p>
                    <p id="donationsErrorText" class="mt-1 max-w-md text-xs text-[#FF8A93]"></p>
                    <x-button id="donationsRetryBtn" variant="secondary" size="sm" class="mt-4">Coba Lagi</x-button>
                </div>
                <div id="donationsEmpty" hidden class="p-5">
                    <x-empty-state title="Belum ada donasi" description="Donasi yang sesuai dengan filter akan muncul di sini." />
                </div>
                <div class="overflow-x-auto">
                    <table id="donationsTable" class="min-w-full text-left text-sm">
                        <thead class="border-b border-sk-border bg-sk-elevated/60 text-xs uppercase tracking-wider text-sk-secondary">
                            <tr>
                                <th class="px-4 py-3 font-medium">Tanggal</th>
                                <th class="px-4 py-3 font-medium">Donatur</th>
                                <th class="px-4 py-3 font-medium">Pesan &amp; Media</th>
                                <th class="px-4 py-3 font-medium">Nominal</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="donationRows" class="divide-y divide-sk-border"></tbody>
                    </table>
                </div>
                <div id="donationPagination" hidden class="flex flex-wrap items-center justify-between gap-3 border-t border-sk-border bg-sk-elevated/40 px-4 py-3">
                    <p id="donationPageInfo" class="text-xs text-sk-secondary"></p>
                    <div id="donationPageButtons" class="flex flex-wrap items-center gap-1.5" aria-label="Halaman riwayat donasi"></div>
                </div>
            </div>
        </div>

        <!-- TAB: WALLET & LIABILITY -->
        <div id="panel-wallet" hidden class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-sk-text">Wallet &amp; Liability</h2>
                    <p class="mt-0.5 text-xs text-sk-secondary">Saldo wallet tersedia dan kewajiban kreator tercatat pada dua ledger terpisah (append-only).</p>
                </div>
                <x-button id="walletRefreshBtn" variant="secondary" size="sm">Muat Ulang Wallet</x-button>
            </div>

            <div id="walletConsistencyAlert" role="alert" hidden class="rounded-2xl border border-sk-danger/55 bg-sk-red/18 px-4 py-3.5 text-sm text-[#FF8A93]">
                <p class="font-semibold text-sk-text">Peringatan Konsistensi Wallet Ledger: Tidak Konsisten</p>
                <p class="mt-1 text-xs leading-relaxed">Nilai saldo terhitung backend tidak cocok dengan saldo ledger terakhir. Segera hubungi administrator.</p>
            </div>

            <div id="liabilityConsistencyAlert" role="alert" hidden class="rounded-2xl border border-sk-danger/55 bg-sk-red/18 px-4 py-3.5 text-sm text-[#FF8A93]">
                <p class="font-semibold text-sk-text">Peringatan Konsistensi Liability Ledger: Tidak Konsisten</p>
                <p class="mt-1 text-xs leading-relaxed">Nilai kewajiban terhitung backend tidak cocok dengan saldo liability ledger terakhir.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <article class="rounded-2xl border border-sk-red-bright/45 bg-gradient-to-br from-sk-card via-sk-card to-[#280B0D] p-5">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Saldo Wallet Tersedia</p>
                        <x-badge variant="primary" size="xs">Dapat Ditarik</x-badge>
                    </div>
                    <p id="walletBalanceSummary" class="mt-2.5 text-2xl font-bold tracking-tight text-[#FF6B77] sm:text-3xl">Rp0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Satu-satunya saldo yang dapat digunakan untuk pengajuan payout.</p>
                </article>

                <article class="rounded-2xl border border-sk-pending/40 bg-gradient-to-br from-sk-card via-sk-card to-[#231D0B] p-5">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Kewajiban Kreator</p>
                        <x-badge variant="liability" size="xs">Terpisah</x-badge>
                    </div>
                    <p id="walletLiabilitySummary" class="mt-2.5 text-2xl font-bold tracking-tight text-[#FDE047] sm:text-3xl">Rp0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Liability refund/chargeback bukan saldo yang dapat ditarik.</p>
                </article>

                <article class="sk-card p-5">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Payout Diproses</p>
                        <x-badge variant="pending" size="xs">Dalam Proses</x-badge>
                    </div>
                    <p id="walletPendingPayoutSummary" class="mt-2.5 text-2xl font-bold tracking-tight text-[#FDE047] sm:text-3xl">Rp0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Total nominal payout berstatus requested / approved.</p>
                </article>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <article class="sk-card p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sk-border pb-3">
                        <div>
                            <h3 class="text-sm font-semibold text-sk-text">Status Konsistensi Wallet</h3>
                            <p class="text-xs text-sk-muted">Hasil verifikasi backend wallet ledger.</p>
                        </div>
                        <span id="consistencyBadge" class="inline-flex items-center rounded-full border border-sk-border bg-sk-elevated px-3 py-1 text-xs font-semibold text-sk-secondary">-</span>
                    </div>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-xs">
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Total Kredit</dt>
                            <dd id="walletCredits" class="mt-1 text-sm font-semibold text-emerald-400">Rp0</dd>
                        </div>
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Total Debit</dt>
                            <dd id="walletDebits" class="mt-1 text-sm font-semibold text-[#FF8A93]">Rp0</dd>
                        </div>
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Saldo Terhitung</dt>
                            <dd id="walletComputedBalance" class="mt-1 text-sm font-semibold text-sk-text">Rp0</dd>
                        </div>
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Saldo Ledger</dt>
                            <dd id="walletLedgerBalance" class="mt-1 text-sm font-semibold text-sk-text">Rp0</dd>
                        </div>
                    </dl>
                </article>

                <article class="sk-card p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sk-border pb-3">
                        <div>
                            <h3 class="text-sm font-semibold text-sk-text">Status Konsistensi Liability</h3>
                            <p class="text-xs text-sk-muted">Hasil verifikasi backend liability ledger (terpisah).</p>
                        </div>
                        <span id="liabilityConsistencyBadge" class="inline-flex items-center rounded-full border border-sk-border bg-sk-elevated px-3 py-1 text-xs font-semibold text-sk-secondary">-</span>
                    </div>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-xs">
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Total Kenaikan</dt>
                            <dd id="liabilityIncreases" class="mt-1 text-sm font-semibold text-[#FDE047]">Rp0</dd>
                        </div>
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Total Pelunasan</dt>
                            <dd id="liabilityDecreases" class="mt-1 text-sm font-semibold text-emerald-400">Rp0</dd>
                        </div>
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Liability Terhitung</dt>
                            <dd id="liabilityComputedBalance" class="mt-1 text-sm font-semibold text-sk-text">Rp0</dd>
                        </div>
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Liability Ledger</dt>
                            <dd id="liabilityLedgerBalance" class="mt-1 text-sm font-semibold text-sk-text">Rp0</dd>
                        </div>
                    </dl>
                </article>
            </div>

            <section id="walletLedgerSection" class="sk-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sk-border px-5 py-3.5">
                    <div>
                        <h3 class="text-sm font-semibold text-sk-text">Riwayat Wallet Ledger</h3>
                        <p class="text-xs text-sk-muted">Catatan permanen (append-only) seluruh mutasi saldo wallet.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span id="walletLedgerTotal" class="text-xs text-sk-secondary">0 transaksi</span>
                        <x-badge variant="neutral" size="xs">Append-only</x-badge>
                    </div>
                </div>

                <div id="walletLedgerLoading" hidden class="p-5"><x-loading-state label="Memuat riwayat wallet ledger..." /></div>
                <div id="walletLedgerError" role="alert" hidden class="p-5">
                    <div class="flex flex-col items-center justify-center rounded-2xl border border-sk-danger/45 bg-sk-red/12 px-6 py-8 text-center">
                        <p class="text-sm font-semibold text-sk-text">Gagal memuat data wallet ledger</p>
                        <p id="walletLedgerErrorText" class="mt-1 max-w-md text-xs text-[#FF8A93]">Terjadi kesalahan saat menghubungi server.</p>
                        <x-button id="walletRetryBtn" variant="secondary" size="sm" class="mt-4">Coba Lagi</x-button>
                    </div>
                </div>
                <div id="walletLedgerEmpty" hidden class="p-5">
                    <x-empty-state title="Belum ada transaksi wallet ledger" description="Mutasi kredit donasi, penarikan payout, atau penyesuaian saldo akan muncul di sini." />
                </div>

                <div id="walletLedgerTableWrap" class="hidden overflow-x-auto md:block">
                    <table class="min-w-[780px] w-full text-left text-sm">
                        <thead class="border-b border-sk-border bg-sk-elevated/60 text-xs uppercase tracking-wider text-sk-secondary">
                            <tr>
                                <th class="px-4 py-3 font-medium">Tanggal</th>
                                <th class="px-4 py-3 font-medium">Jenis Transaksi</th>
                                <th class="px-4 py-3 font-medium">Referensi / Catatan</th>
                                <th class="px-4 py-3 text-right font-medium">Kredit</th>
                                <th class="px-4 py-3 text-right font-medium">Debit</th>
                                <th class="px-4 py-3 text-right font-medium">Saldo Setelah</th>
                            </tr>
                        </thead>
                        <tbody id="ledgerRows" class="divide-y divide-sk-border"></tbody>
                    </table>
                </div>

                <div id="ledgerCards" class="divide-y divide-sk-border md:hidden"></div>

                <div id="walletPagination" hidden class="flex flex-wrap items-center justify-between gap-3 border-t border-sk-border bg-sk-elevated/40 px-5 py-3.5">
                    <p id="walletPageInfo" class="text-xs text-sk-secondary"></p>
                    <div class="flex items-center gap-2">
                        <x-button id="walletPrevBtn" variant="secondary" size="sm">Sebelumnya</x-button>
                        <x-button id="walletNextBtn" variant="secondary" size="sm">Berikutnya</x-button>
                    </div>
                </div>
            </section>
        </div>

        <!-- TAB: PAYOUT -->
        <div id="panel-payouts" hidden class="grid grid-cols-1 gap-6 lg:grid-cols-5">
            <form id="payoutForm" class="sk-card space-y-4 p-5 lg:col-span-2">
                <div>
                    <h3 class="text-base font-bold text-sk-text">Ajukan Penarikan Saldo</h3>
                    <p id="payoutRuleText" class="mt-1 text-xs text-sk-secondary"></p>
                </div>
                <p id="payoutAvailableBalance" class="rounded-xl border border-sk-red-bright/35 bg-sk-red/12 px-3 py-2 text-sm font-semibold text-[#FF8A93]"></p>

                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-sk-secondary" for="bankCode">Bank / E-Wallet</label>
                    <select id="bankCode" name="bank_code" required class="sk-input"></select>
                </div>

                <x-input id="accountNumber" name="account_number" type="text" inputmode="numeric" pattern="\d{8,20}" label="Nomor Rekening" placeholder="8-20 digit angka" required />
                <x-input id="accountHolder" name="account_holder" type="text" minlength="3" maxlength="100" label="Nama Pemilik Rekening" placeholder="Sesuai buku tabungan" required />
                <x-input id="payoutAmount" name="amount" type="number" inputmode="numeric" label="Nominal Penarikan (Rp)" placeholder="50000" required />

                <p id="payoutCalcText" class="text-xs text-sk-secondary"></p>
                <x-button id="payoutSubmitBtn" type="submit" class="w-full">Ajukan Payout</x-button>
            </form>

            <div class="sk-card overflow-hidden lg:col-span-3">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-sk-border px-4 py-3">
                    <h3 class="text-sm font-semibold text-sk-text">Riwayat Pengajuan Payout</h3>
                    <x-button id="payoutRefreshBtn" variant="secondary" size="sm">Muat Ulang</x-button>
                </div>
                <div id="payoutsLoading" hidden class="p-5"><x-loading-state label="Memuat riwayat payout..." /></div>
                <div id="payoutsError" role="alert" hidden class="p-5">
                    <p class="text-sm font-semibold text-sk-text">Gagal memuat riwayat payout</p>
                    <p id="payoutsErrorText" class="mt-1 max-w-md text-xs text-[#FF8A93]"></p>
                    <x-button id="payoutsRetryBtn" variant="secondary" size="sm" class="mt-4">Coba Lagi</x-button>
                </div>
                <div id="payoutsEmpty" hidden class="p-5">
                    <x-empty-state title="Belum ada pengajuan payout" description="Pengajuan payout yang dibuat akan muncul di sini." />
                </div>
                <div class="overflow-x-auto">
                    <table id="payoutsTable" class="min-w-full text-left text-sm">
                        <thead class="border-b border-sk-border bg-sk-elevated/60 text-xs uppercase tracking-wider text-sk-secondary">
                            <tr>
                                <th class="px-4 py-3 font-medium">Tanggal</th>
                                <th class="px-4 py-3 font-medium">Bank / Rekening</th>
                                <th class="px-4 py-3 font-medium">Nominal</th>
                                <th class="px-4 py-3 font-medium">Admin</th>
                                <th class="px-4 py-3 font-medium">Bersih</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 font-medium">Referensi</th>
                            </tr>
                        </thead>
                        <tbody id="payoutRows" class="divide-y divide-sk-border"></tbody>
                    </table>
                </div>
                <div id="payoutPagination" hidden class="flex flex-wrap items-center justify-between gap-3 border-t border-sk-border bg-sk-elevated/40 px-4 py-3">
                    <p id="payoutPageInfo" class="text-xs text-sk-secondary"></p>
                    <div id="payoutPageButtons" class="flex flex-wrap items-center gap-1.5" aria-label="Halaman riwayat payout"></div>
                </div>
            </div>
        </div>

        <!-- TAB: STREAMING OVERLAY -->
        <div id="panel-overlay" hidden class="space-y-4">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <section class="sk-card space-y-3 p-5">
                    <div>
                        <h3 class="text-sm font-semibold text-sk-text">Halaman Donasi Publik</h3>
                        <p class="mt-0.5 text-xs text-sk-secondary">Bagikan tautan ini kepada pendukung kamu.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <input id="donateUrl" type="text" readonly class="sk-input min-w-0 flex-1 font-mono text-xs">
                        <x-button id="copyDonateBtn" variant="secondary" size="sm">Salin</x-button>
                    </div>
                </section>

                <section class="sk-card space-y-4 p-5">
                    <div>
                        <h3 class="text-sm font-semibold text-sk-text">URL Overlay Browser Source (3 Link Terpisah)</h3>
                        <p class="mt-0.5 text-xs text-sk-secondary">Rahasiakan ketiga URL ini. Pasang sebagai Browser Source terpisah di OBS/aplikasi streaming agar posisi teks, mediashare, dan musik YouTube bisa diatur masing-masing.</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="overlayUrl" class="block text-xs font-medium text-sk-secondary">1. Overlay Donasi Teks / Alert</label>
                        <div class="flex flex-wrap gap-2">
                            <input id="overlayUrl" type="text" readonly class="sk-input min-w-0 flex-1 font-mono text-xs">
                            <x-button id="copyOverlayBtn" variant="secondary" size="sm">Salin</x-button>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label for="overlayMediashareUrl" class="block text-xs font-medium text-sk-secondary">2. Overlay Mediashare (Video, Audio &amp; Voice Note)</label>
                        <div class="flex flex-wrap gap-2">
                            <input id="overlayMediashareUrl" type="text" readonly class="sk-input min-w-0 flex-1 font-mono text-xs">
                            <x-button id="copyOverlayMediashareBtn" variant="secondary" size="sm">Salin</x-button>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label for="overlayMusicUrl" class="block text-xs font-medium text-sk-secondary">3. Overlay Musik YouTube (Langsung Search)</label>
                        <div class="flex flex-wrap gap-2">
                            <input id="overlayMusicUrl" type="text" readonly class="sk-input min-w-0 flex-1 font-mono text-xs">
                            <x-button id="copyOverlayMusicBtn" variant="secondary" size="sm">Salin</x-button>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <x-button id="skipBtn" variant="secondary" size="sm">Skip Alert</x-button>
                        <x-button id="regenBtn" variant="danger" size="sm">Ganti Token</x-button>
                    </div>
                    <p class="text-xs text-sk-muted">Mengganti token langsung menonaktifkan ketiga URL lama. Jangan bagikan URL overlay kepada siapa pun.</p>
                </section>
            </div>

            <!-- DONATION ALERT CONTROL CENTER -->
            <section class="sk-card space-y-5 p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-semibold text-sk-text">Donation Alert Control Center</h3>
                            <span id="ccStatusBadge" class="inline-flex items-center rounded-full border border-emerald-500/40 bg-emerald-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-300">Aktif</span>
                            <span id="ccMuteBadge" hidden class="inline-flex items-center rounded-full border border-sk-danger/50 bg-sk-red/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#FF8A93]">Muted</span>
                        </div>
                        <p class="mt-0.5 text-xs text-sk-secondary">Kendalikan alert OBS secara real-time. Semua aksi hanya memengaruhi overlay, tidak menghapus transaksi atau saldo.</p>
                    </div>
                    <x-button id="ccRefreshQueueBtn" type="button" variant="secondary" size="sm">Refresh Antrean</x-button>
                </div>

                <!-- Main Controls -->
                <div class="flex flex-wrap gap-2">
                    <x-button id="ccPauseBtn" type="button" variant="secondary" size="sm">Pause</x-button>
                    <x-button id="ccResumeBtn" type="button" variant="primary" size="sm">Resume / Play</x-button>
                    <x-button id="ccStopBtn" type="button" variant="danger" size="sm">Stop</x-button>
                    <x-button id="ccReplayLastBtn" type="button" variant="secondary" size="sm">Replay Terakhir</x-button>
                    <x-button id="ccMuteToggleBtn" type="button" variant="secondary" size="sm">Mute</x-button>
                    <x-button id="ccClearQueueBtn" type="button" variant="danger" size="sm">Clear Queue</x-button>
                    <x-button id="ccTestTtsBtn" type="button" variant="secondary" size="sm">Test TTS</x-button>
                    <x-button id="ccTestMediaBtn" type="button" variant="secondary" size="sm">Test Media</x-button>
                </div>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <!-- Currently Playing -->
                    <div class="rounded-xl border border-sk-red-bright/35 bg-sk-bg/80 p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#FF8A93]">Sedang Diputar</p>
                        <div id="ccPlayingBox" class="mt-2 text-xs text-sk-secondary">Belum ada alert aktif.</div>
                    </div>
                    <!-- Upcoming Queue -->
                    <div class="rounded-xl border border-sk-border bg-sk-bg/80 p-4 lg:col-span-2">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-sk-secondary">Antrean Berikutnya</p>
                            <span id="ccQueueCount" class="font-mono text-[11px] text-sk-muted">0 item</span>
                        </div>
                        <div id="ccQueueList" class="mt-2 max-h-56 space-y-2 overflow-y-auto text-xs text-sk-secondary">Antrean kosong.</div>
                    </div>
                </div>

                <!-- Recent Alert History -->
                <div class="rounded-xl border border-sk-border bg-sk-bg/60 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-sk-secondary">Riwayat Notifikasi Terakhir</p>
                    <div id="ccHistoryList" class="mt-2 max-h-40 space-y-1.5 overflow-y-auto text-xs text-sk-muted">Belum ada riwayat alert.</div>
                </div>

                <!-- Neural TTS & Media Filter Settings -->
                <form id="ccPreferencesForm" class="space-y-4 rounded-xl border border-sk-border bg-sk-bg/70 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-semibold text-sk-text">Pengaturan Neural TTS &amp; Filter Media</h4>
                            <p class="text-[11px] text-sk-muted">Provider berbayar (Azure / ElevenLabs / Google Cloud) otomatis aktif jika API key dipasang di server. Tanpa API key, sistem memakai fallback gratis Google Translate id-ID + Browser.</p>
                        </div>
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-sk-text">
                            <input id="ccTtsEnabled" type="checkbox" class="h-4 w-4 accent-[#E32636]" checked>
                            TTS Aktif
                        </label>
                    </div>
                    <div id="ccProviderStatus" class="flex flex-wrap gap-1.5 text-[10px]"></div>
                    <p id="ccTtsActiveSummary" class="text-[11px] text-sk-secondary"></p>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <label class="text-xs text-sk-secondary">Provider TTS
                            <select id="ccTtsProvider" class="sk-input mt-1 text-xs">
                                <option value="auto">Otomatis (Terbaik yang tersedia)</option>
                                <option value="azure">Azure Neural (Gadis / Ardi)</option>
                                <option value="elevenlabs">ElevenLabs Multilingual v2</option>
                                <option value="google_cloud">Google Cloud WaveNet / Neural2</option>
                                <option value="google_translate">Google Translate (Gratis id-ID)</option>
                                <option value="browser">Browser SpeechSynthesis</option>
                            </select>
                        </label>
                        <label class="text-xs text-sk-secondary">Suara (Gender)
                            <select id="ccTtsGender" class="sk-input mt-1 text-xs">
                                <option value="female">Wanita</option>
                                <option value="male">Pria</option>
                            </select>
                        </label>
                        <label class="text-xs text-sk-secondary">Urutan TTS &amp; Media
                            <select id="ccTtsPlayOrder" class="sk-input mt-1 text-xs">
                                <option value="tts_first">TTS dulu, lalu Media</option>
                                <option value="media_first">Media dulu, lalu TTS</option>
                            </select>
                        </label>
                        <label class="text-xs text-sk-secondary">Kecepatan (<span id="ccTtsRateLabel">0.96</span>x)
                            <input id="ccTtsRate" type="range" min="0.6" max="1.6" step="0.02" value="0.96" class="mt-2.5 w-full accent-[#E32636]">
                        </label>
                        <label class="text-xs text-sk-secondary">Volume TTS (<span id="ccTtsVolumeLabel">85</span>%)
                            <input id="ccTtsVolume" type="range" min="0" max="100" step="1" value="85" class="mt-2.5 w-full accent-[#E32636]">
                        </label>
                        <label class="text-xs text-sk-secondary">Maks Panjang Pesan TTS
                            <input id="ccTtsMaxLen" type="number" min="20" max="500" value="200" class="sk-input mt-1 text-xs">
                        </label>
                    </div>
                    <div class="flex flex-wrap gap-4 text-xs text-sk-text">
                        <label class="inline-flex items-center gap-2"><input id="ccVideoEnabled" type="checkbox" class="accent-[#E32636]" checked>Video</label>
                        <label class="inline-flex items-center gap-2"><input id="ccAudioEnabled" type="checkbox" class="accent-[#E32636]" checked>Audio / Voice Note</label>
                        <label class="inline-flex items-center gap-2"><input id="ccImageEnabled" type="checkbox" class="accent-[#E32636]" checked>Gambar / GIF</label>
                        <label class="inline-flex items-center gap-2"><input id="ccSocialEnabled" type="checkbox" class="accent-[#E32636]" checked>Media Sosial</label>
                        <label class="inline-flex items-center gap-2"><input id="ccShowNoMsg" type="checkbox" class="accent-[#E32636]" checked>Alert Tanpa Pesan</label>
                        <label class="inline-flex items-center gap-2"><input id="ccShowWithMsg" type="checkbox" class="accent-[#E32636]" checked>Alert Dengan Pesan</label>
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <x-button id="ccPreviewTtsBtn" type="button" variant="secondary" size="sm">Preview Suara</x-button>
                        <x-button id="ccSavePrefsBtn" type="submit" size="sm">Simpan Pengaturan Control Center</x-button>
                    </div>
                </form>
            </section>

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                <section class="sk-card space-y-4 p-5">
                    <div>
                        <h3 class="text-sm font-semibold text-sk-text">Pengaturan Tampilan</h3>
                        <p class="mt-1 text-xs text-sk-secondary">Perubahan berlaku pada alert berikutnya dan tidak mengubah transaksi donasi.</p>
                    </div>
                    <div id="overlaySettingsLoading" hidden><x-loading-state label="Memuat pengaturan overlay..." /></div>
                    <div id="overlaySettingsError" role="alert" hidden class="rounded-xl border border-sk-danger/40 bg-sk-red/15 p-3 text-sm text-[#FF8A93]"></div>
                    <form id="overlaySettingsForm" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="flex items-center gap-2 text-sm text-sk-text sm:col-span-2">
                            <input id="overlayEnabled" type="checkbox" class="accent-[#E32636]">
                            Aktifkan alert overlay
                        </label>
                        <label class="text-xs text-sk-secondary">Durasi alert (detik)
                            <input id="overlayDuration" type="number" min="5" max="60" required class="sk-input mt-1">
                        </label>
                        <label class="text-xs text-sk-secondary">Nominal minimum (Rp)
                            <input id="overlayMinimum" type="number" min="1000" max="10000000" step="1000" required class="sk-input mt-1">
                        </label>
                        <label class="text-xs text-sk-secondary">Posisi notifikasi
                            <select id="overlayPosition" class="sk-input mt-1">
                                <option value="top-left">Kiri atas</option><option value="top-center">Tengah atas</option><option value="top-right">Kanan atas</option>
                                <option value="center-left">Kiri tengah</option><option value="center">Tengah</option><option value="center-right">Kanan tengah</option>
                                <option value="bottom-left">Kiri bawah</option><option value="bottom-center">Tengah bawah</option><option value="bottom-right">Kanan bawah</option>
                            </select>
                        </label>
                        <label class="text-xs text-sk-secondary">Tema
                            <select id="overlayTheme" class="sk-input mt-1"><option value="metallic">Metallic</option><option value="minimal">Minimal</option></select>
                        </label>
                        <label class="text-xs text-sk-secondary">Font
                            <select id="overlayFont" class="sk-input mt-1"><option value="sans">Sans</option><option value="serif">Serif</option><option value="mono">Monospace</option></select>
                        </label>
                        <label class="text-xs text-sk-secondary">Ukuran teks (px)
                            <input id="overlayTextSize" type="number" min="16" max="48" required class="sk-input mt-1">
                        </label>
                        <label class="text-xs text-sk-secondary">Warna aksen
                            <input id="overlayColor" type="color" class="sk-input mt-1 h-10 p-1">
                        </label>
                        <label class="text-xs text-sk-secondary">Animasi
                            <select id="overlayAnimation" class="sk-input mt-1">
                                <option value="slide">Slide</option><option value="fade">Fade</option><option value="bounce">Bounce</option><option value="none">Tanpa animasi</option>
                            </select>
                        </label>
                        <fieldset class="space-y-2 text-sm text-sk-text sm:col-span-2">
                            <legend class="mb-1 text-xs text-sk-secondary">Informasi yang ditampilkan</legend>
                            <label class="mr-4 inline-flex items-center gap-2"><input id="overlayShowName" type="checkbox" class="accent-[#E32636]">Nama</label>
                            <label class="mr-4 inline-flex items-center gap-2"><input id="overlayShowAmount" type="checkbox" class="accent-[#E32636]">Nominal</label>
                            <label class="inline-flex items-center gap-2"><input id="overlayShowMessage" type="checkbox" class="accent-[#E32636]">Pesan</label>
                        </fieldset>
                        <label class="flex items-center gap-2 text-sm text-sk-text sm:col-span-2">
                            <input id="overlaySoundEnabled" type="checkbox" class="accent-[#E32636]">
                            Efek suara
                        </label>
                        <label class="text-xs text-sk-secondary sm:col-span-2">Volume suara (%)
                            <input id="overlayVolume" type="range" min="0" max="100" class="mt-2 w-full accent-[#E32636]">
                        </label>
                        <div class="flex flex-wrap gap-2 sm:col-span-2">
                            <x-button id="saveOverlaySettingsBtn" type="submit">Simpan Pengaturan</x-button>
                            <x-button id="testOverlayAlertBtn" type="button" variant="secondary">Kirim Test Alert</x-button>
                        </div>
                    </form>
                </section>

                <section class="sk-card space-y-4 p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-semibold text-sk-text">Pratinjau Overlay</h3>
                            <p class="mt-1 text-xs text-sk-secondary">Contoh lokal; bukan transaksi dan tidak memengaruhi pendapatan.</p>
                        </div>
                        <span id="overlayConnectionStatus" role="status" class="rounded-full border border-sk-border px-2.5 py-1 text-xs text-sk-secondary">Memeriksa koneksi...</span>
                    </div>
                    <iframe id="overlayPreview" title="Pratinjau tampilan alert TipPingu" src="about:blank" class="aspect-video w-full rounded-xl border border-sk-border bg-black" loading="lazy"></iframe>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <a href="{{ route('overlay.guide') }}" class="text-sm font-medium text-[#FF8A93] hover:underline">Panduan pemasangan per aplikasi</a>
                        <x-button id="refreshOverlayPreviewBtn" type="button" variant="secondary" size="sm">Muat Ulang Pratinjau</x-button>
                    </div>
                </section>
            </div>
        </div>

        <!-- TAB: CUSTOMER SERVICE -->
        @include('dashboard.partials.support')

        <!-- TAB: PROFILE & SETTINGS -->
        @include('dashboard.partials.profile-settings')

        <!-- TAB: ADMIN PAYOUT -->
        <div id="panel-admin-payouts" hidden class="space-y-4">
            <section class="sk-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-sk-border px-4 py-3">
                    <div>
                        <h3 class="text-sm font-semibold text-sk-text">Admin Payout</h3>
                        <p class="text-xs text-sk-secondary">Tinjau dan proses payout sesuai status serta validasi server.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <label for="adminPayoutStatus" class="sr-only">Filter status payout</label>
                        <select id="adminPayoutStatus" class="sk-input w-auto min-w-[170px]" aria-label="Filter status payout">
                            <option value="">Semua status</option>
                            <option value="requested">Menunggu tinjauan</option>
                            <option value="approved">Disetujui</option>
                            <option value="paid">Dibayar</option>
                            <option value="rejected">Ditolak</option>
                        </select>
                        <x-button id="adminApplyFilterBtn" size="sm">Terapkan</x-button>
                        <x-button id="adminPayoutExportBtn" type="button" variant="secondary" size="sm">Export CSV</x-button>
                        <x-button id="adminRefreshBtn" variant="secondary" size="sm">Muat Ulang</x-button>
                    </div>
                </div>
                <div id="adminPayoutLoading" hidden class="p-5"><x-loading-state label="Memuat daftar payout admin..." /></div>
                <div id="adminPayoutError" role="alert" hidden class="p-5">
                    <p class="text-sm font-semibold text-sk-text">Gagal memuat daftar payout</p>
                    <p id="adminPayoutErrorText" class="mt-1 max-w-md text-xs text-[#FF8A93]"></p>
                    <x-button id="adminPayoutRetryBtn" variant="secondary" size="sm" class="mt-4">Coba Lagi</x-button>
                </div>
                <div id="adminPayoutEmpty" hidden class="p-5">
                    <x-empty-state title="Tidak ada payout" description="Belum ada payout yang sesuai dengan filter status." />
                </div>
                <div class="overflow-x-auto">
                    <table id="adminPayoutTable" class="min-w-full text-left text-sm">
                        <thead class="border-b border-sk-border bg-sk-elevated/60 text-xs uppercase tracking-wider text-sk-secondary">
                            <tr>
                                <th class="px-4 py-3 font-medium">Kreator</th>
                                <th class="px-4 py-3 font-medium">Tanggal</th>
                                <th class="px-4 py-3 font-medium">Bank / Rekening</th>
                                <th class="px-4 py-3 font-medium">Pemilik Rekening</th>
                                <th class="px-4 py-3 font-medium">Nominal</th>
                                <th class="px-4 py-3 font-medium">Biaya Admin</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 font-medium">Referensi</th>
                                <th class="px-4 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="adminPayoutRows" class="divide-y divide-sk-border"></tbody>
                    </table>
                </div>
                <div id="adminPayoutPagination" hidden class="flex flex-wrap items-center justify-between gap-3 border-t border-sk-border bg-sk-elevated/40 px-4 py-3">
                    <p id="adminPayoutPageInfo" class="text-xs text-sk-secondary"></p>
                    <div id="adminPayoutPageButtons" class="flex flex-wrap items-center gap-1.5" aria-label="Halaman daftar payout admin"></div>
                </div>
            </section>
        </div>

        <!-- TAB: ADMIN MONITORING (OVERVIEW, TRANSACTIONS, USERS) -->
        @include('dashboard.partials.admin-monitoring')

        <!-- TAB: ADMIN CS -->
        @include('dashboard.partials.admin-cs')

        <x-modal id="adminPayoutActionModal" title="Konfirmasi payout" max-width="max-w-lg">
            <form id="adminPayoutActionForm" class="space-y-4">
                <p id="adminPayoutActionSummary" class="text-sm leading-relaxed text-sk-secondary"></p>
                <div id="adminTransferReferenceField" hidden class="space-y-1.5">
                    <label for="adminTransferReference" class="block text-sm font-medium text-sk-text">Referensi transfer</label>
                    <input id="adminTransferReference" name="transfer_reference" type="text" minlength="3" maxlength="100" class="sk-input" autocomplete="off">
                    <p class="text-xs text-sk-muted">Wajib, 3–100 karakter.</p>
                </div>
                <div id="adminRejectReasonField" hidden class="space-y-1.5">
                    <label for="adminRejectReason" class="block text-sm font-medium text-sk-text">Alasan penolakan</label>
                    <textarea id="adminRejectReason" name="reason" minlength="3" maxlength="255" rows="3" class="sk-input resize-y"></textarea>
                    <p class="text-xs text-sk-muted">Wajib, 3–255 karakter.</p>
                </div>
            </form>
            <x-slot:footer>
                <x-button id="adminPayoutActionCancel" type="button" variant="secondary" data-sk-modal-close>Batal</x-button>
                <x-button id="adminPayoutActionConfirm" type="submit" form="adminPayoutActionForm">Konfirmasi</x-button>
            </x-slot:footer>
        </x-modal>
    </section>

    @push('scripts')
        @include('dashboard.partials.scripts')
    @endpush
@endcomponent
