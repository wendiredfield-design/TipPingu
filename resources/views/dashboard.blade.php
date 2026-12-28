@component('layouts.app', [
    'title' => 'Dashboard Kreator — Supportku',
    'pageTitle' => 'Dashboard Kreator',
    'active' => 'overview',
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
        <div class="sk-card-elevated p-6 shadow-2xl sm:p-7">
            <div class="mb-6 text-center">
                <span class="sk-gradient-bg mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-2xl shadow-[0_8px_24px_-8px_rgba(224,0,200,0.6)]" aria-hidden="true">
                    <svg class="h-6 w-6 text-white" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M13.2 2 4.5 13.4h6.1L10.8 22l8.7-11.4h-6.1L13.2 2Z" />
                    </svg>
                </span>
                <h2 class="text-xl font-bold tracking-tight text-white">Dashboard Kreator</h2>
                <p class="mt-1 text-sm text-sk-secondary">Kelola donasi, wallet, payout, dan overlay realtime Supportku.</p>
            </div>

            <div class="mb-5 grid grid-cols-2 gap-1.5 rounded-xl border border-sk-border bg-sk-bg p-1" role="tablist" aria-label="Pilih autentikasi">
                <button type="button" id="tabLoginBtn" role="tab" aria-selected="true" class="sk-btn sk-btn-primary px-3 py-2 text-sm">Masuk</button>
                <button type="button" id="tabRegisterBtn" role="tab" aria-selected="false" class="sk-btn sk-btn-ghost px-3 py-2 text-sm">Daftar</button>
            </div>

            <form id="loginForm" class="space-y-4">
                <x-input id="loginEmail" name="email" type="email" label="Email" placeholder="nama@domain.com" autocomplete="email" required />
                <x-input id="loginPassword" name="password" type="password" label="Password" placeholder="Masukkan password" autocomplete="current-password" required />
                <x-button type="submit" class="w-full">Masuk ke Dashboard</x-button>
            </form>

            <form id="registerForm" hidden class="space-y-3.5">
                <x-input id="regName" name="name" type="text" label="Nama Tampilan" minlength="2" maxlength="60" placeholder="Nama kreator kamu" required />
                <x-input id="regUsername" name="username" type="text" label="Username (URL donasi)" minlength="3" maxlength="30" pattern="[a-zA-Z0-9_]+" placeholder="huruf, angka, underscore" hint="Akan dipakai sebagai URL /u/username" required />
                <x-input id="regEmail" name="email" type="email" label="Email" placeholder="nama@domain.com" autocomplete="email" required />
                <x-input id="regPassword" name="password" type="password" label="Password" minlength="8" placeholder="Minimal 8 karakter" autocomplete="new-password" hint="Minimal 8 karakter, kombinasi huruf dan angka" required />
                <x-input id="regPasswordConf" name="password_confirmation" type="password" label="Konfirmasi Password" minlength="8" placeholder="Ulangi password" autocomplete="new-password" required />
                <x-button type="submit" class="w-full">Daftar Kreator</x-button>
            </form>
        </div>
    </section>

    <!-- Non-admin without creator profile -->
    <section id="noCreatorSection" hidden class="mx-auto max-w-lg py-10">
        <div class="sk-card border-sk-pending/35 p-6 text-center">
            <x-badge variant="pending" class="mb-3">Profil Belum Tersedia</x-badge>
            <h2 class="text-lg font-semibold text-white">Akun Belum Memiliki Profil Kreator</h2>
            <p class="mt-2 text-sm leading-relaxed text-sk-secondary">
                Akun ini terdaftar tanpa profil kreator dan tidak memiliki akses administrasi. Silakan hubungi pengelola platform atau keluar untuk masuk dengan akun lain.
            </p>
        </div>
    </section>

    <!-- Main Dashboard -->
    <section id="appSection" hidden class="space-y-6">
        <!-- Mobile Section Header -->
        <div class="flex flex-wrap items-center justify-between gap-2 lg:hidden">
            <h2 id="skMobileTitle" class="text-lg font-semibold tracking-tight text-white">Dashboard Kreator</h2>
        </div>

        <!-- TAB: OVERVIEW -->
        <div id="panel-overview" class="space-y-6">
            <!-- 5 Financial Stat Cards (Saldo tersedia & Liability strictly separated) -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <article class="rounded-2xl border border-sk-violet/35 bg-gradient-to-br from-sk-card via-sk-card to-[#24132C] p-5">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Saldo Wallet Tersedia</p>
                        <x-badge variant="violet" size="xs">Tarik</x-badge>
                    </div>
                    <p id="statBalance" class="mt-2.5 text-2xl font-bold tracking-tight text-sk-violet">Rp0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Dana bersih yang dapat ditarik.</p>
                </article>

                <article class="rounded-2xl border border-sk-pending/35 bg-gradient-to-br from-sk-card via-sk-card to-[#241C14] p-5">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Liability Kreator</p>
                        <x-badge variant="liability" size="xs">Terpisah</x-badge>
                    </div>
                    <p id="statLiability" class="mt-2.5 text-2xl font-bold tracking-tight text-[#F8C868]">Rp0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Kewajiban refund/chargeback. Tidak dapat ditarik.</p>
                </article>

                <article class="rounded-2xl border border-sk-border bg-sk-card p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Total Donasi Net</p>
                    <p id="statNet" class="mt-2.5 text-2xl font-bold tracking-tight text-white">Rp0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Akumulasi donasi berhasil setelah biaya.</p>
                </article>

                <article class="rounded-2xl border border-sk-magenta/35 bg-gradient-to-br from-sk-card via-sk-card to-[#29112A] p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Donasi Berhasil</p>
                    <p id="statCount" class="mt-2.5 text-2xl font-bold tracking-tight text-[#FF8FF0]">0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Jumlah transaksi berstatus paid.</p>
                </article>

                <article class="rounded-2xl border border-sk-border bg-sk-card p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Payout Diproses</p>
                    <p id="statPendingPayout" class="mt-2.5 text-2xl font-bold tracking-tight text-[#FAD27B]">Rp0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Total pengajuan requested / approved.</p>
                </article>
            </div>

            <!-- Chart Empty State + Realtime Summary -->
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <section class="sk-card flex flex-col p-5 xl:col-span-2">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-semibold text-white">Grafik Pendapatan</h3>
                            <p class="text-xs text-sk-secondary">Ringkasan tren donasi bersih berdasarkan waktu.</p>
                        </div>
                        <x-badge variant="neutral" size="xs">Analytics Belum Tersedia</x-badge>
                    </div>
                    <x-empty-state
                        class="flex-1"
                        title="Grafik pendapatan belum tersedia"
                        description="Endpoint analytics agregasi belum tersedia di server. Grafik akan ditampilkan otomatis menggunakan data aktual setelah API analytics siap."
                    >
                        <x-slot:icon>
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                </section>

                <section class="sk-card flex flex-col justify-between gap-5 p-5">
                    <div class="space-y-4">
                        <div>
                            <h3 class="text-sm font-semibold text-white">Koneksi &amp; Tautan Cepat</h3>
                            <p class="mt-0.5 text-xs text-sk-secondary">Akses cepat ke halaman donasi publik dan status siaran langsung.</p>
                        </div>

                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3.5">
                            <p class="text-[11px] font-medium uppercase tracking-wider text-sk-muted">Status Realtime (Echo / Reverb)</p>
                            <div class="mt-2 flex items-center gap-2 text-sm font-medium text-white">
                                <span id="overviewRtDot" class="h-2.5 w-2.5 rounded-full bg-sk-muted"></span>
                                <span id="overviewRtText">Menunggu koneksi</span>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <p class="text-[11px] font-medium uppercase tracking-wider text-sk-muted">Halaman Donasi Publik</p>
                            <p id="overviewDonateUrl" class="truncate rounded-xl border border-sk-border bg-sk-bg/70 px-3 py-2 font-mono text-xs text-sk-secondary">-</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <x-button id="overviewRefreshBtn" variant="secondary" size="sm" class="flex-1">Muat Ulang Data</x-button>
                        <x-button type="button" size="sm" class="flex-1" data-sk-tab-jump="overlay">Kelola Overlay</x-button>
                    </div>
                </section>
            </div>

            <!-- Recent Donations Activity -->
            <section class="sk-card p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-white">Aktivitas Donasi Terbaru</h3>
                        <p class="text-xs text-sk-secondary">Menampilkan donasi terbaru langsung dari server.</p>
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

        <!-- TAB: DONATIONS (preserved features) -->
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

            <div class="sk-card overflow-hidden">
                <div id="donationsLoading" hidden class="p-5">
                    <x-loading-state label="Memuat riwayat donasi..." />
                </div>
                <div id="donationsError" role="alert" hidden class="p-5">
                    <p class="text-sm font-semibold text-white">Gagal memuat riwayat donasi</p>
                    <p id="donationsErrorText" class="mt-1 max-w-md text-xs text-[#FF9CB0]"></p>
                    <x-button id="donationsRetryBtn" variant="secondary" size="sm" class="mt-4">Coba Lagi</x-button>
                </div>
                <div id="donationsEmpty" hidden class="p-5">
                    <x-empty-state
                        title="Belum ada donasi"
                        description="Donasi yang sesuai dengan filter akan muncul di sini."
                    />
                </div>
                <div class="overflow-x-auto">
                    <table id="donationsTable" class="min-w-full text-left text-sm">
                        <thead class="border-b border-sk-border bg-sk-elevated/60 text-xs uppercase tracking-wider text-sk-secondary">
                            <tr>
                                <th class="px-4 py-3 font-medium">Tanggal</th>
                                <th class="px-4 py-3 font-medium">Donatur</th>
                                <th class="px-4 py-3 font-medium">Pesan</th>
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

        <!-- TAB: WALLET & LIABILITY (B.6.2.2) -->
        <div id="panel-wallet" hidden class="space-y-5">
            <!-- Header & Manual Refresh -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-white">Wallet &amp; Liability</h2>
                    <p class="mt-0.5 text-xs text-sk-secondary">Saldo wallet tersedia dan kewajiban kreator tercatat pada dua ledger terpisah (append-only).</p>
                </div>
                <x-button id="walletRefreshBtn" variant="secondary" size="sm">Muat Ulang Wallet</x-button>
            </div>

            <!-- Inconsistency Warnings (shown ONLY when backend reports consistent === false) -->
            <div id="walletConsistencyAlert" role="alert" hidden class="rounded-2xl border border-sk-danger/50 bg-sk-danger/12 px-4 py-3.5 text-sm text-[#FF9CB0]">
                <p class="font-semibold text-white">Peringatan Konsistensi Wallet Ledger: Tidak Konsisten</p>
                <p class="mt-1 text-xs leading-relaxed text-[#FF9CB0]">
                    Nilai saldo terhitung backend tidak cocok dengan saldo ledger terakhir. Jangan melakukan perubahan manual; segera hubungi administrator untuk rekonsiliasi.
                </p>
            </div>

            <div id="liabilityConsistencyAlert" role="alert" hidden class="rounded-2xl border border-sk-danger/50 bg-sk-danger/12 px-4 py-3.5 text-sm text-[#FF9CB0]">
                <p class="font-semibold text-white">Peringatan Konsistensi Liability Ledger: Tidak Konsisten</p>
                <p class="mt-1 text-xs leading-relaxed text-[#FF9CB0]">
                    Nilai kewajiban terhitung backend tidak cocok dengan saldo liability ledger terakhir. Segera hubungi administrator untuk pemeriksaan lebih lanjut.
                </p>
            </div>

            <!-- A, B, C: Three Strictly Separated Financial Cards -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <article class="rounded-2xl border border-sk-violet/40 bg-gradient-to-br from-sk-card via-sk-card to-[#24132C] p-5">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Saldo Wallet Tersedia</p>
                        <x-badge variant="violet" size="xs">Dapat Ditarik</x-badge>
                    </div>
                    <p id="walletBalanceSummary" class="mt-2.5 text-2xl font-bold tracking-tight text-sk-violet sm:text-3xl">Rp0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Satu-satunya saldo yang dapat digunakan untuk pengajuan payout.</p>
                </article>

                <article class="rounded-2xl border border-sk-pending/40 bg-gradient-to-br from-sk-card via-sk-card to-[#241C14] p-5">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Kewajiban Kreator</p>
                        <x-badge variant="liability" size="xs">Terpisah</x-badge>
                    </div>
                    <p id="walletLiabilitySummary" class="mt-2.5 text-2xl font-bold tracking-tight text-[#F8C868] sm:text-3xl">Rp0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Liability refund/chargeback bukan saldo yang dapat ditarik dan otomatis diselesaikan melalui pendapatan berikutnya.</p>
                </article>

                <article class="rounded-2xl border border-sk-border bg-sk-card p-5">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Payout Diproses</p>
                        <x-badge variant="pending" size="xs">Dalam Proses</x-badge>
                    </div>
                    <p id="walletPendingPayoutSummary" class="mt-2.5 text-2xl font-bold tracking-tight text-[#FAD27B] sm:text-3xl">Rp0</p>
                    <p class="mt-2 text-xs leading-relaxed text-sk-secondary">Total nominal payout berstatus requested / approved. Tidak ditambahkan ke saldo wallet tersedia.</p>
                </article>
            </div>

            <!-- D, E: Two Separate Consistency Cards (values straight from backend) -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <article class="sk-card p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sk-border pb-3">
                        <div>
                            <h3 class="text-sm font-semibold text-white">Status Konsistensi Wallet</h3>
                            <p class="text-xs text-sk-muted">Hasil verifikasi backend wallet ledger.</p>
                        </div>
                        <span id="consistencyBadge" class="inline-flex items-center rounded-full border border-sk-border bg-sk-elevated px-3 py-1 text-xs font-semibold text-sk-secondary">-</span>
                    </div>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-xs">
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Total Kredit</dt>
                            <dd id="walletCredits" class="mt-1 text-sm font-semibold text-sk-violet">Rp0</dd>
                        </div>
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Total Debit</dt>
                            <dd id="walletDebits" class="mt-1 text-sm font-semibold text-[#FF9CB0]">Rp0</dd>
                        </div>
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Saldo Terhitung</dt>
                            <dd id="walletComputedBalance" class="mt-1 text-sm font-semibold text-white">Rp0</dd>
                        </div>
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Saldo Ledger</dt>
                            <dd id="walletLedgerBalance" class="mt-1 text-sm font-semibold text-white">Rp0</dd>
                        </div>
                    </dl>
                </article>

                <article class="sk-card p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sk-border pb-3">
                        <div>
                            <h3 class="text-sm font-semibold text-white">Status Konsistensi Liability</h3>
                            <p class="text-xs text-sk-muted">Hasil verifikasi backend liability ledger (terpisah).</p>
                        </div>
                        <span id="liabilityConsistencyBadge" class="inline-flex items-center rounded-full border border-sk-border bg-sk-elevated px-3 py-1 text-xs font-semibold text-sk-secondary">-</span>
                    </div>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-xs">
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Total Kenaikan</dt>
                            <dd id="liabilityIncreases" class="mt-1 text-sm font-semibold text-[#F8C868]">Rp0</dd>
                        </div>
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Total Pelunasan</dt>
                            <dd id="liabilityDecreases" class="mt-1 text-sm font-semibold text-sk-violet">Rp0</dd>
                        </div>
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Liability Terhitung</dt>
                            <dd id="liabilityComputedBalance" class="mt-1 text-sm font-semibold text-white">Rp0</dd>
                        </div>
                        <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                            <dt class="text-sk-muted">Liability Ledger</dt>
                            <dd id="liabilityLedgerBalance" class="mt-1 text-sm font-semibold text-white">Rp0</dd>
                        </div>
                    </dl>
                    <p class="mt-3 rounded-xl border border-dashed border-sk-border bg-sk-bg/50 px-3 py-2 text-xs text-sk-muted">
                        Rincian baris jurnal liability (<span class="font-mono text-sk-secondary">liability_ledgers</span>) belum tersedia melalui API saat ini.
                    </p>
                </article>
            </div>

            <!-- Wallet Ledger History with Loading / Error / Empty / Responsive Table / Pagination -->
            <section id="walletLedgerSection" class="sk-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sk-border px-5 py-3.5">
                    <div>
                        <h3 class="text-sm font-semibold text-white">Riwayat Wallet Ledger</h3>
                        <p class="text-xs text-sk-muted">Catatan permanen (append-only) seluruh mutasi saldo wallet. Tidak dapat diubah atau dihapus.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span id="walletLedgerTotal" class="text-xs text-sk-secondary">0 transaksi</span>
                        <x-badge variant="neutral" size="xs">Append-only</x-badge>
                    </div>
                </div>

                <!-- Loading State -->
                <div id="walletLedgerLoading" hidden class="p-5">
                    <x-loading-state label="Memuat riwayat wallet ledger..." />
                </div>

                <!-- Error State -->
                <div id="walletLedgerError" role="alert" hidden class="p-5">
                    <div class="flex flex-col items-center justify-center rounded-2xl border border-sk-danger/40 bg-sk-danger/10 px-6 py-8 text-center">
                        <p class="text-sm font-semibold text-white">Gagal memuat data wallet ledger</p>
                        <p id="walletLedgerErrorText" class="mt-1 max-w-md text-xs text-[#FF9CB0]">Terjadi kesalahan saat menghubungi server.</p>
                        <x-button id="walletRetryBtn" variant="secondary" size="sm" class="mt-4">Coba Lagi</x-button>
                    </div>
                </div>

                <!-- Empty State -->
                <div id="walletLedgerEmpty" hidden class="p-5">
                    <x-empty-state
                        title="Belum ada transaksi wallet ledger"
                        description="Mutasi kredit donasi, penarikan payout, atau penyesuaian saldo akan muncul di sini sesuai urutan dari server."
                    />
                </div>

                <!-- Desktop Table -->
                <div id="walletLedgerTableWrap" class="hidden overflow-x-auto md:block">
                    <table class="min-w-[780px] w-full text-left text-sm">
                        <thead class="border-b border-sk-border bg-sk-elevated/60 text-xs uppercase tracking-wider text-sk-secondary">
                            <tr>
                                <th class="px-4 py-3 font-medium">Tanggal</th>
                                <th class="px-4 py-3 font-medium">Jenis Transaksi</th>
                                <th class="px-4 py-3 font-medium">Referensi / Catatan</th>
                                <th class="px-4 py-3 text-right font-medium">Kredit</th>
                                <th class="px-4 py-3 text-right font-medium">Debit</th>
                                <th class="px-4 py-3 text-right font-medium">Saldo Setelah Transaksi</th>
                            </tr>
                        </thead>
                        <tbody id="ledgerRows" class="divide-y divide-sk-border"></tbody>
                    </table>
                </div>

                <!-- Mobile Card List -->
                <div id="ledgerCards" class="divide-y divide-sk-border md:hidden"></div>

                <!-- Pagination Footer -->
                <div id="walletPagination" hidden class="flex flex-wrap items-center justify-between gap-3 border-t border-sk-border bg-sk-elevated/40 px-5 py-3.5">
                    <p id="walletPageInfo" class="text-xs text-sk-secondary"></p>
                    <div class="flex items-center gap-2">
                        <x-button id="walletPrevBtn" variant="secondary" size="sm">Sebelumnya</x-button>
                        <x-button id="walletNextBtn" variant="secondary" size="sm">Berikutnya</x-button>
                    </div>
                </div>
            </section>
        </div>

        <!-- TAB: PAYOUT (preserved features + Idempotency-Key reset fix) -->
        <div id="panel-payouts" hidden class="grid grid-cols-1 gap-6 lg:grid-cols-5">
            <form id="payoutForm" class="sk-card space-y-4 p-5 lg:col-span-2">
                <div>
                    <h3 class="text-base font-bold text-white">Ajukan Penarikan Saldo</h3>
                    <p id="payoutRuleText" class="mt-1 text-xs text-sk-secondary"></p>
                </div>
                <p id="payoutAvailableBalance" class="rounded-xl border border-sk-violet/25 bg-sk-purple/10 px-3 py-2 text-sm font-semibold text-sk-violet"></p>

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
                    <h3 class="text-sm font-semibold text-white">Riwayat Pengajuan Payout</h3>
                    <x-button id="payoutRefreshBtn" variant="secondary" size="sm">Muat Ulang</x-button>
                </div>
                <div id="payoutsLoading" hidden class="p-5">
                    <x-loading-state label="Memuat riwayat payout..." />
                </div>
                <div id="payoutsError" role="alert" hidden class="p-5">
                    <p class="text-sm font-semibold text-white">Gagal memuat riwayat payout</p>
                    <p id="payoutsErrorText" class="mt-1 max-w-md text-xs text-[#FF9CB0]"></p>
                    <x-button id="payoutsRetryBtn" variant="secondary" size="sm" class="mt-4">Coba Lagi</x-button>
                </div>
                <div id="payoutsEmpty" hidden class="p-5">
                    <x-empty-state
                        title="Belum ada pengajuan payout"
                        description="Pengajuan payout yang dibuat akan muncul di sini."
                    />
                </div>
                <div class="overflow-x-auto">
                    <table id="payoutsTable" class="min-w-full text-left text-sm">
                        <thead class="border-b border-sk-border bg-sk-elevated/60 text-xs uppercase tracking-wider text-sk-secondary">
                            <tr>
                                <th class="px-4 py-3 font-medium">Tanggal Pengajuan</th>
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

        <!-- TAB: OBS OVERLAY (preserved features) -->
        <div id="panel-overlay" hidden class="space-y-4">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <section class="sk-card space-y-3 p-5">
                    <div>
                        <h3 class="text-sm font-semibold text-white">Halaman Donasi Publik</h3>
                        <p class="mt-0.5 text-xs text-sk-secondary">Bagikan tautan ini kepada pendukung kamu.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <input id="donateUrl" type="text" readonly class="sk-input min-w-0 flex-1 font-mono text-xs">
                        <x-button id="copyDonateBtn" variant="secondary" size="sm">Salin</x-button>
                    </div>
                </section>

                <section class="sk-card space-y-3 p-5">
                    <div>
                        <h3 class="text-sm font-semibold text-white">URL Overlay OBS / TikTok LIVE</h3>
                        <p class="mt-0.5 text-xs text-sk-secondary">Rahasiakan URL ini. Gunakan sebagai Browser Source.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <input id="overlayUrl" type="text" readonly class="sk-input min-w-0 flex-1 font-mono text-xs">
                        <x-button id="copyOverlayBtn" variant="secondary" size="sm">Salin</x-button>
                    </div>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <x-button id="skipBtn" variant="secondary" size="sm">Skip Alert</x-button>
                        <x-button id="regenBtn" variant="danger" size="sm">Ganti Token</x-button>
                    </div>
                </section>
            </div>
        </div>

        <!-- TAB: ADMIN PAYOUT -->
        <div id="panel-admin-payouts" hidden class="space-y-4">
            <section id="adminOnlyNotice" hidden class="rounded-2xl border border-sk-violet/35 bg-sk-card p-5">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="primary" size="xs">Mode Admin</x-badge>
                    <h3 class="text-sm font-semibold text-white">Akun Administrator Tanpa Profil Kreator</h3>
                </div>
                <p class="mt-2 text-xs leading-relaxed text-sk-secondary">
                    Anda masuk sebagai administrator. Modul kreator (saldo, donasi, wallet, dan overlay) disembunyikan karena akun ini tidak memiliki profil kreator.
                </p>
            </section>

            <section class="sk-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-sk-border px-4 py-3">
                    <div>
                        <h3 class="text-sm font-semibold text-white">Admin Payout</h3>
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
                        <x-button id="adminRefreshBtn" variant="secondary" size="sm">Muat Ulang</x-button>
                    </div>
                </div>
                <div id="adminPayoutLoading" hidden class="p-5">
                    <x-loading-state label="Memuat daftar payout admin..." />
                </div>
                <div id="adminPayoutError" role="alert" hidden class="p-5">
                    <p class="text-sm font-semibold text-white">Gagal memuat daftar payout</p>
                    <p id="adminPayoutErrorText" class="mt-1 max-w-md text-xs text-[#FF9CB0]"></p>
                    <x-button id="adminPayoutRetryBtn" variant="secondary" size="sm" class="mt-4">Coba Lagi</x-button>
                </div>
                <div id="adminPayoutEmpty" hidden class="p-5">
                    <x-empty-state
                        title="Tidak ada payout"
                        description="Belum ada payout yang sesuai dengan filter status."
                    />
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

        <x-modal id="adminPayoutActionModal" title="Konfirmasi payout" max-width="max-w-lg">
            <form id="adminPayoutActionForm" class="space-y-4">
                <p id="adminPayoutActionSummary" class="text-sm leading-relaxed text-sk-secondary"></p>
                <div id="adminTransferReferenceField" hidden class="space-y-1.5">
                    <label for="adminTransferReference" class="block text-sm font-medium text-white">Referensi transfer</label>
                    <input id="adminTransferReference" name="transfer_reference" type="text" minlength="3" maxlength="100" class="sk-input" autocomplete="off">
                    <p class="text-xs text-sk-muted">Wajib, 3–100 karakter.</p>
                </div>
                <div id="adminRejectReasonField" hidden class="space-y-1.5">
                    <label for="adminRejectReason" class="block text-sm font-medium text-white">Alasan penolakan</label>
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
        <script type="module">
        const TOKEN_KEY = 'donasi_sanctum_token';
        const CREATOR_FLAG_KEY = 'donasi_has_creator';
        let token = sessionStorage.getItem(TOKEN_KEY) || '';
        let currentUser = null;
        let creatorInfo = null;
        let isAdmin = false;
        let hasCreator = false;
        let payoutFee = 2500;
        let minPayout = 50000;
        let regenArmed = false;
        let regenTimeout = null;
        let payoutIdemKey = null;
        let payoutIdemPayload = null;
        let payoutSubmitting = false;
        let donationPage = 1;
        let donationLastPage = 1;
        let donationsLoading = false;
        let donationFilters = { status: '', date: '' };
        let payoutPage = 1;
        let payoutLastPage = 1;
        let payoutsLoading = false;
        let payoutBanks = {};
        let adminPayoutPage = 1;
        let adminPayoutLastPage = 1;
        let adminPayoutFilter = '';
        let adminPayoutLoading = false;
        let activeAdminPayoutAction = null;
        let adminPayoutActionSubmitting = false;
        let echoChannel = null;
        let walletPage = 1;
        let walletLastPage = 1;
        let walletPrevUrl = null;
        let walletNextUrl = null;
        let walletLoading = false;

        const TAB_TITLES = {
            overview: 'Dashboard Kreator',
            donations: 'Riwayat Donasi',
            wallet: 'Wallet & Liability',
            payouts: 'Payout',
            overlay: 'OBS Overlay',
            'admin-payouts': 'Admin Payout',
        };

        const fmtRp = (v) => 'Rp' + Number(v || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
        const toast = document.getElementById('toast');

        function notify(msg, type = 'info') {
            toast.hidden = false;
            toast.textContent = msg;
            const styles = {
                success: 'border-sk-violet/45 bg-sk-purple/15 text-white',
                error: 'border-sk-danger/45 bg-sk-danger/12 text-[#FF9CB0]',
                warning: 'border-sk-pending/45 bg-sk-pending/12 text-[#FAD27B]',
                info: 'border-sk-magenta/35 bg-sk-magenta/10 text-[#FFB5F6]',
            };
            toast.className = 'mb-5 rounded-xl border px-4 py-3 text-sm font-medium ' + (styles[type] || styles.info);
        }

        function statusBadgeClass(status) {
            const base = 'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold ';
            if (status === 'paid') return base + 'border-sk-violet/40 bg-sk-purple/15 text-sk-violet';
            if (status === 'pending' || status === 'requested' || status === 'approved') return base + 'border-sk-pending/40 bg-sk-pending/12 text-[#FAD27B]';
            if (status === 'refunded') return base + 'border-sk-violet/40 bg-sk-purple/15 text-sk-violet';
            return base + 'border-sk-danger/40 bg-sk-danger/12 text-[#FF9CB0]';
        }

        function statusLabel(status) {
            const labels = {
                paid: 'Berhasil',
                pending: 'Menunggu pembayaran',
                expired: 'Kedaluwarsa',
                failed: 'Gagal',
                refunded: 'Dikembalikan',
                requested: 'Menunggu tinjauan',
                approved: 'Disetujui',
                rejected: 'Ditolak',
            };
            return labels[status] || status || '-';
        }

        async function api(path, options = {}) {
            const headers = {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                ...(token ? { Authorization: 'Bearer ' + token } : {}),
                ...(options.headers || {}),
            };
            const res = await fetch('/api/' + path, { ...options, headers });
            const data = await res.json().catch(() => ({}));
            if (res.status === 401 && path !== 'login') {
                const err = new Error(data.message || 'Sesi berakhir, silakan login kembali.');
                err.status = res.status;
                clearSession();
                throw err;
            }
            if (!res.ok) {
                const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Permintaan gagal.');
                const err = new Error(msg);
                err.status = res.status;
                throw err;
            }
            return data;
        }

        function updateNavbarProfile() {
            const box = document.getElementById('skNavProfile');
            if (!box || !currentUser) {
                if (box) box.hidden = true;
                return;
            }
            const name = String(currentUser.name || currentUser.email || 'Pengguna');
            document.getElementById('skNavAvatar').textContent = name.trim().charAt(0).toUpperCase() || '?';
            document.getElementById('skNavName').textContent = name;
            document.getElementById('skNavEmail').textContent = String(currentUser.email || '');

            const roleText = isAdmin && hasCreator ? 'Admin & Kreator' : (isAdmin ? 'Admin' : 'Kreator');
            document.getElementById('skNavRole').textContent = roleText;
            box.hidden = false;
        }

        function applyNavVisibility() {
            document.querySelectorAll('[data-sk-creator-nav]').forEach((el) => {
                el.hidden = !hasCreator;
            });
            document.querySelectorAll('[data-sk-admin-nav]').forEach((el) => {
                el.hidden = !isAdmin;
            });
            document.getElementById('rtBadge').hidden = !hasCreator;
            document.getElementById('adminOnlyNotice').hidden = !(isAdmin && !hasCreator);
        }

        function switchTab(target) {
            if (!currentUser) return;
            if (target === 'admin-payouts' && !isAdmin) return;
            if (target !== 'admin-payouts' && !hasCreator) return;

            document.querySelectorAll('[data-sk-tab]').forEach((btn) => {
                const active = btn.getAttribute('data-sk-tab') === target;
                btn.classList.toggle('sk-nav-item-active', active);
                if (active) {
                    btn.setAttribute('aria-current', 'page');
                } else {
                    btn.removeAttribute('aria-current');
                }
                const icon = btn.querySelector('.sk-nav-icon');
                if (icon) {
                    icon.classList.toggle('text-sk-violet', active);
                    icon.classList.toggle('text-sk-muted', !active);
                }
            });

            Object.keys(TAB_TITLES).forEach((id) => {
                const panel = document.getElementById('panel-' + id);
                if (panel) panel.hidden = id !== target;
            });

            const title = TAB_TITLES[target] || 'Dashboard Kreator';
            const desktopTitle = document.getElementById('skNavbarTitle');
            const mobileTitle = document.getElementById('skMobileTitle');
            if (desktopTitle) desktopTitle.textContent = title;
            if (mobileTitle) mobileTitle.textContent = title;

            window.SupportkuUI?.closeDrawer?.();

            if (target === 'admin-payouts' && isAdmin) {
                loadAdminPayouts().catch((err) => notify(err.message, 'error'));
            }
        }

        function clearSession() {
            const prevCreatorId = creatorInfo?.id;
            token = '';
            currentUser = null;
            creatorInfo = null;
            isAdmin = false;
            hasCreator = false;
            walletPage = 1;
            walletLastPage = 1;
            walletPrevUrl = null;
            walletNextUrl = null;
            walletLoading = false;
            sessionStorage.removeItem(TOKEN_KEY);
            sessionStorage.removeItem(CREATOR_FLAG_KEY);
            if (echoChannel && window.Echo && prevCreatorId) {
                window.Echo.leave(`private-creator.${prevCreatorId}`);
                echoChannel = null;
            }
            document.getElementById('authSection').hidden = false;
            document.getElementById('noCreatorSection').hidden = true;
            document.getElementById('appSection').hidden = true;
            document.getElementById('headerActions').hidden = true;
            updateNavbarProfile();
            applyNavVisibility();
            const desktopTitle = document.getElementById('skNavbarTitle');
            if (desktopTitle) desktopTitle.textContent = 'Dashboard Kreator';
        }

        function setRtStatus(label, online) {
            const badge = document.getElementById('rtBadge');
            badge.replaceChildren();
            const dot = document.createElement('span');
            dot.className = 'h-2 w-2 rounded-full ' + (online ? 'bg-sk-magenta' : 'bg-sk-muted');
            badge.append(dot, document.createTextNode(' ' + label));

            const ovDot = document.getElementById('overviewRtDot');
            const ovText = document.getElementById('overviewRtText');
            if (ovDot) ovDot.className = 'h-2.5 w-2.5 rounded-full ' + (online ? 'bg-sk-magenta' : 'bg-sk-muted');
            if (ovText) ovText.textContent = label;
        }

        function connectRealtime() {
            if (!window.Echo || !creatorInfo) return;
            try {
                window.Echo.connector.options.authEndpoint = '/api/broadcasting/auth';
                window.Echo.connector.options.auth = {
                    headers: {
                        Authorization: 'Bearer ' + token,
                        Accept: 'application/json',
                    },
                };
                if (window.Echo.connector.pusher?.config) {
                    window.Echo.connector.pusher.config.authEndpoint = '/api/broadcasting/auth';
                    window.Echo.connector.pusher.config.auth = {
                        headers: {
                            Authorization: 'Bearer ' + token,
                            Accept: 'application/json',
                        },
                    };
                }
                echoChannel = window.Echo.private(`creator.${creatorInfo.id}`);
                echoChannel.listen('.donation.updated', (ev) => {
                    notify(`Donasi ${ev.donor_name} (${fmtRp(ev.gross_amount)}) status: ${ev.status}`, ev.status === 'paid' ? 'success' : 'info');
                    loadDonations();
                    loadWallet(1, { notifyError: false });
                });
                window.Echo.connector.pusher?.connection?.bind('state_change', ({ current }) => {
                    setRtStatus(current === 'connected' ? 'Realtime' : current, current === 'connected');
                });
                setRtStatus('Menghubungkan', false);
            } catch (_) {
                setRtStatus('Offline', false);
            }
        }

        function renderEmptyRow(tbody, colSpan, message) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = colSpan;
            td.className = 'px-4 py-8 text-center text-sm text-sk-secondary';
            td.textContent = message;
            tr.append(td);
            tbody.replaceChildren(tr);
        }

        function renderRecentDonations(rows) {
            const list = document.getElementById('recentDonationsList');
            const empty = document.getElementById('recentDonationsEmpty');
            const recent = (rows || []).slice(0, 5);

            if (!recent.length) {
                list.replaceChildren();
                empty.hidden = false;
                return;
            }

            empty.hidden = true;
            list.replaceChildren(...recent.map((x) => {
                const row = document.createElement('div');
                row.className = 'flex flex-wrap items-center justify-between gap-3 py-3';

                const left = document.createElement('div');
                left.className = 'min-w-0 flex-1';

                const titleLine = document.createElement('div');
                titleLine.className = 'flex flex-wrap items-center gap-2';

                const name = document.createElement('span');
                name.className = 'text-sm font-semibold text-white';
                name.textContent = x.donor_name;

                const pill = document.createElement('span');
                pill.className = statusBadgeClass(x.status);
                pill.textContent = statusLabel(x.status);

                titleLine.append(name, pill);

                const msg = document.createElement('p');
                msg.className = 'mt-0.5 truncate text-xs text-sk-secondary';
                msg.textContent = x.message || 'Tanpa pesan';

                left.append(titleLine, msg);

                const right = document.createElement('div');
                right.className = 'shrink-0 text-right';

                const gross = document.createElement('p');
                gross.className = 'text-sm font-semibold text-white';
                gross.textContent = fmtRp(x.gross_amount);

                const net = document.createElement('p');
                net.className = 'text-xs text-sk-muted';
                net.textContent = 'Net ' + fmtRp(x.net_amount);

                right.append(gross, net);
                row.append(left, right);
                return row;
            }));
        }

        async function loadMe() {
            const data = await api('creator/me');
            creatorInfo = data.creator;
            hasCreator = true;
            sessionStorage.setItem(CREATOR_FLAG_KEY, '1');
            if (data.user) {
                currentUser = {
                    id: data.user.id,
                    name: data.user.name,
                    email: data.user.email,
                    is_admin: Boolean(data.user.is_admin),
                };
                isAdmin = Boolean(data.user.is_admin);
            }
            minPayout = Number(data.min_payout || 50000);
            payoutFee = Number(data.payout_admin_fee || 2500);
            document.getElementById('donateUrl').value = creatorInfo.donate_url;
            document.getElementById('overviewDonateUrl').textContent = creatorInfo.donate_url;
            document.getElementById('overlayUrl').value = creatorInfo.overlay_url;
            document.getElementById('statBalance').textContent = fmtRp(data.balance);
            document.getElementById('walletBalanceSummary').textContent = fmtRp(data.balance);
            document.getElementById('payoutAvailableBalance').textContent = `Saldo wallet tersedia: ${fmtRp(data.balance)}. Liability tidak termasuk saldo payout.`;
            document.getElementById('payoutRuleText').textContent = `Min ${fmtRp(minPayout)} • Biaya admin ${fmtRp(payoutFee)}`;
            document.getElementById('payoutAmount').min = minPayout;

            const bankSel = document.getElementById('bankCode');
            payoutBanks = data.banks || {};
            bankSel.replaceChildren(...Object.entries(payoutBanks).map(([code, name]) => {
                const opt = document.createElement('option');
                opt.value = code;
                opt.textContent = name;
                return opt;
            }));
            updatePayoutCalc();
        }

        async function loadDonations(page = donationPage) {
            if (donationsLoading) return;
            donationsLoading = true;
            setDonationViewState('loading');
            const targetPage = Math.max(1, Number(page) || 1);

            try {
                const params = new URLSearchParams({ page: String(targetPage) });
                if (donationFilters.status) params.set('status', donationFilters.status);
                if (donationFilters.date) params.set('date', donationFilters.date);
                const data = await api(`creator/donations?${params.toString()}`);
                const paginator = data;
                const rows = Array.isArray(paginator.data) ? paginator.data : [];
                donationPage = Number(paginator.current_page || 1);
                donationLastPage = Number(paginator.last_page || 1);

                document.getElementById('overlayUrl').value = data.overlay_url || document.getElementById('overlayUrl').value;
                if (data.summary?.balance !== undefined) {
                    document.getElementById('statBalance').textContent = fmtRp(data.summary.balance);
                    document.getElementById('walletBalanceSummary').textContent = fmtRp(data.summary.balance);
                    document.getElementById('payoutAvailableBalance').textContent = `Saldo wallet tersedia: ${fmtRp(data.summary.balance)}. Liability tidak termasuk saldo payout.`;
                }
                document.getElementById('statNet').textContent = fmtRp(data.summary?.paid_total_net);
                document.getElementById('statCount').textContent = String(data.summary?.paid_count ?? 0);

                if (!donationFilters.status && !donationFilters.date && donationPage === 1) {
                    renderRecentDonations(rows);
                }

                const tbody = document.getElementById('donationRows');
                if (!rows.length) {
                    tbody.replaceChildren();
                    setDonationViewState('empty');
                    return;
                }

                tbody.replaceChildren(...rows.map((x) => {
                    const tr = document.createElement('tr');
                    tr.className = 'transition hover:bg-sk-elevated/40';

                    const tdDate = document.createElement('td');
                    tdDate.className = 'whitespace-nowrap px-4 py-3 text-xs text-sk-secondary';
                    tdDate.textContent = fmtDate(x.created_at);

                    const tdName = document.createElement('td');
                    tdName.className = 'px-4 py-3 font-medium text-white';
                    tdName.textContent = x.donor_name || '-';

                    const tdMsg = document.createElement('td');
                    tdMsg.className = 'max-w-xs truncate px-4 py-3 text-sk-secondary';
                    tdMsg.textContent = x.message || '-';

                    const tdGross = document.createElement('td');
                    tdGross.className = 'whitespace-nowrap px-4 py-3 text-white';
                    tdGross.textContent = fmtRp(x.gross_amount);

                    const tdStatus = document.createElement('td');
                    tdStatus.className = 'px-4 py-3';
                    const pill = document.createElement('span');
                    pill.className = statusBadgeClass(x.status);
                    pill.textContent = statusLabel(x.status);
                    tdStatus.append(pill);

                    const tdAct = document.createElement('td');
                    tdAct.className = 'px-4 py-3';
                    if (x.status === 'paid') {
                        const replayButton = document.createElement('button');
                        replayButton.type = 'button';
                        replayButton.className = 'sk-btn sk-btn-secondary px-2.5 py-1 text-xs';
                        replayButton.textContent = 'Replay';
                        replayButton.addEventListener('click', async () => {
                            replayButton.disabled = true;
                            try {
                                const result = await api(`creator/overlay/replay/${x.id}`, { method: 'POST' });
                                notify(result.message || 'Alert berhasil dikirim ulang ke overlay.', 'success');
                            } catch (err) {
                                notify(err.message, 'error');
                            } finally {
                                replayButton.disabled = false;
                            }
                        });
                        tdAct.append(replayButton);
                    } else {
                        tdAct.textContent = '-';
                    }

                    tr.append(tdDate, tdName, tdMsg, tdGross, tdStatus, tdAct);
                    return tr;
                }));
                renderPaginator('donation', paginator, loadDonations, false);
                setDonationViewState('ready');
            } catch (err) {
                setDonationViewState('error', donationErrorMessage(err));
            } finally {
                donationsLoading = false;
            }
        }

        function ledgerTypeLabel(entry) {
            const ref = String(entry.reference_type || '').toLowerCase();
            const dir = String(entry.direction || '').toLowerCase();
            if (ref === 'donation') return dir === 'credit' ? 'Donasi Masuk' : 'Reversal Donasi';
            if (ref === 'payout') return dir === 'credit' ? 'Pengembalian Payout' : 'Penarikan Payout';
            if (ref === 'adjustment') return dir === 'credit' ? 'Penyesuaian Kredit' : 'Penyesuaian Debit';
            return dir === 'credit' ? 'Kredit' : 'Debit';
        }

        function ledgerReferenceText(entry) {
            const ref = String(entry.reference_type || '-');
            const refId = entry.reference_id !== null && entry.reference_id !== undefined ? ` #${entry.reference_id}` : '';
            return ref + refId;
        }

        function fmtDateTime(value) {
            if (!value) return '-';
            const dt = new Date(value);
            return Number.isNaN(dt.getTime()) ? String(value) : dt.toLocaleString('id-ID', { timeZone: 'Asia/Jakarta' });
        }

        function fmtDate(value) {
            if (!value) return '-';
            const dt = new Date(value);
            return Number.isNaN(dt.getTime()) ? String(value) : dt.toLocaleDateString('id-ID', { timeZone: 'Asia/Jakarta' });
        }

        function setDonationViewState(state, errorMessage = '') {
            document.getElementById('donationsLoading').hidden = state !== 'loading';
            document.getElementById('donationsError').hidden = state !== 'error';
            document.getElementById('donationsEmpty').hidden = state !== 'empty';
            document.getElementById('donationsTable').hidden = state !== 'ready';
            document.getElementById('donationPagination').hidden = state !== 'ready';
            document.getElementById('donationsRetryBtn').disabled = state === 'loading';
            document.getElementById('filterStatus').disabled = state === 'loading';
            document.getElementById('filterDate').disabled = state === 'loading';
            document.getElementById('applyDonationFiltersBtn').disabled = state === 'loading';
            document.getElementById('resetDonationFiltersBtn').disabled = state === 'loading';
            document.getElementById('refreshBtn').disabled = state === 'loading';
            if (state === 'error') {
                document.getElementById('donationsErrorText').textContent = errorMessage || 'Terjadi kesalahan saat menghubungi server.';
            }
        }

        function setPayoutViewState(state, errorMessage = '') {
            document.getElementById('payoutsLoading').hidden = state !== 'loading';
            document.getElementById('payoutsError').hidden = state !== 'error';
            document.getElementById('payoutsEmpty').hidden = state !== 'empty';
            document.getElementById('payoutsTable').hidden = state !== 'ready';
            document.getElementById('payoutPagination').hidden = state !== 'ready';
            document.getElementById('payoutRefreshBtn').disabled = payoutsLoading;
            document.getElementById('payoutsRetryBtn').disabled = state === 'loading';
            if (state === 'error') {
                document.getElementById('payoutsErrorText').textContent = errorMessage || 'Terjadi kesalahan saat menghubungi server.';
            }
        }

        function renderPaginator(prefix, paginator, onPage, isLoading) {
            const current = Number(paginator.current_page || 1);
            const last = Math.max(1, Number(paginator.last_page || 1));
            const total = Number(paginator.total ?? 0);
            const from = paginator.from ?? (total ? 1 : 0);
            const to = paginator.to ?? total;
            const info = document.getElementById(prefix + 'PageInfo');
            const buttons = document.getElementById(prefix + 'PageButtons');
            info.textContent = `Menampilkan ${from}–${to} dari ${total} data • Halaman ${current} dari ${last}`;

            const makeButton = (label, page, disabled, active = false) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = label;
                button.disabled = disabled || isLoading;
                button.setAttribute('aria-label', label === '‹' ? 'Halaman sebelumnya' : label === '›' ? 'Halaman berikutnya' : `Halaman ${label}`);
                if (active) button.setAttribute('aria-current', 'page');
                button.className = 'sk-btn px-2.5 py-1 text-xs ' + (
                    active
                        ? 'sk-btn-primary'
                        : 'sk-btn-secondary'
                );
                button.addEventListener('click', () => onPage(page));
                return button;
            };

            const pageNumbers = new Set([1, last]);
            for (let page = Math.max(1, current - 1); page <= Math.min(last, current + 1); page++) {
                pageNumbers.add(page);
            }
            const orderedPages = [...pageNumbers].sort((a, b) => a - b);
            const items = [makeButton('‹', current - 1, current <= 1 || !paginator.prev_page_url)];
            let previousPage = 0;
            orderedPages.forEach((page) => {
                if (previousPage && page - previousPage > 1) {
                    const gap = document.createElement('span');
                    gap.className = 'px-1 text-xs text-sk-muted';
                    gap.textContent = '…';
                    items.push(gap);
                }
                items.push(makeButton(String(page), page, false, page === current));
                previousPage = page;
            });
            items.push(makeButton('›', current + 1, current >= last || !paginator.next_page_url));
            buttons.replaceChildren(...items);
        }

        function donationErrorMessage(err) {
            return err.status ? `HTTP ${err.status}: ${err.message}` : err.message;
        }

        function payoutErrorMessage(err) {
            const messages = {
                401: 'HTTP 401: Sesi tidak valid atau telah berakhir. Silakan masuk kembali.',
                403: 'HTTP 403: Akun tidak memiliki izin untuk mengajukan payout.',
                409: 'HTTP 409: Pengajuan dengan Idempotency-Key ini memiliki payload berbeda atau saldo tidak mencukupi.',
                422: 'HTTP 422: Periksa kembali bank, rekening, nama pemilik, nominal, dan batas minimum.',
                429: 'HTTP 429: Terlalu banyak pengajuan. Tunggu sebentar lalu coba lagi.',
            };
            const summary = err.status ? (messages[err.status] || `HTTP ${err.status}: ${err.message}`) : `Gangguan jaringan: ${err.message}`;
            return err.status && err.message ? `${summary} ${err.message}` : summary;
        }

        function maskAccountNumber(value) {
            const account = String(value || '');
            if (!account) return '-';
            if (/[•*xX]/.test(account)) return account;
            return account.length > 4 ? `${'•'.repeat(Math.min(account.length - 4, 12))}${account.slice(-4)}` : account;
        }

        function setWalletViewState(state, errorMessage = '') {
            const loadingEl = document.getElementById('walletLedgerLoading');
            const errorEl = document.getElementById('walletLedgerError');
            const emptyEl = document.getElementById('walletLedgerEmpty');
            const tableWrap = document.getElementById('walletLedgerTableWrap');
            const cardsEl = document.getElementById('ledgerCards');
            const paginationEl = document.getElementById('walletPagination');

            loadingEl.hidden = state !== 'loading';
            errorEl.hidden = state !== 'error';
            emptyEl.hidden = state !== 'empty';
            tableWrap.classList.toggle('md:block', state === 'ready');
            tableWrap.classList.add('hidden');
            cardsEl.hidden = state !== 'ready';
            paginationEl.hidden = state !== 'ready';

            if (state === 'error') {
                document.getElementById('walletLedgerErrorText').textContent = errorMessage || 'Terjadi kesalahan saat menghubungi server.';
            }
        }

        function updateWalletPaginationButtons() {
            const prevBtn = document.getElementById('walletPrevBtn');
            const nextBtn = document.getElementById('walletNextBtn');
            const refreshBtn = document.getElementById('walletRefreshBtn');
            prevBtn.disabled = walletLoading || walletPage <= 1 || !walletPrevUrl;
            nextBtn.disabled = walletLoading || walletPage >= walletLastPage || !walletNextUrl;
            if (refreshBtn) refreshBtn.disabled = walletLoading;
        }

        function renderLedgerRows(rows) {
            const tbody = document.getElementById('ledgerRows');
            const cardsEl = document.getElementById('ledgerCards');

            tbody.replaceChildren(...rows.map((x) => {
                const isCredit = String(x.direction || '').toLowerCase() === 'credit';
                const tr = document.createElement('tr');
                tr.className = 'transition hover:bg-sk-elevated/40';

                const tdTime = document.createElement('td');
                tdTime.className = 'whitespace-nowrap px-4 py-3 text-xs text-sk-secondary';
                tdTime.textContent = fmtDateTime(x.created_at);

                const tdType = document.createElement('td');
                tdType.className = 'px-4 py-3';
                const typeBadge = document.createElement('span');
                typeBadge.className = 'inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ' + (
                    isCredit
                        ? 'border-sk-violet/40 bg-sk-purple/15 text-sk-violet'
                        : 'border-sk-danger/40 bg-sk-danger/12 text-[#FF9CB0]'
                );
                typeBadge.textContent = ledgerTypeLabel(x);
                const desc = document.createElement('p');
                desc.className = 'mt-1 max-w-[240px] truncate text-xs text-sk-secondary';
                desc.textContent = x.description || '-';
                tdType.append(typeBadge, desc);

                const tdRef = document.createElement('td');
                tdRef.className = 'px-4 py-3 text-xs';
                const refMain = document.createElement('p');
                refMain.className = 'font-medium capitalize text-white';
                refMain.textContent = ledgerReferenceText(x);
                const refKey = document.createElement('p');
                refKey.className = 'mt-0.5 max-w-[180px] truncate font-mono text-[11px] text-sk-muted';
                refKey.textContent = x.reference_key || '-';
                tdRef.append(refMain, refKey);

                const tdCredit = document.createElement('td');
                tdCredit.className = 'whitespace-nowrap px-4 py-3 text-right text-sm font-semibold ' + (isCredit ? 'text-sk-violet' : 'text-sk-muted');
                tdCredit.textContent = isCredit ? '+' + fmtRp(x.amount) : '-';

                const tdDebit = document.createElement('td');
                tdDebit.className = 'whitespace-nowrap px-4 py-3 text-right text-sm font-semibold ' + (!isCredit ? 'text-[#FF9CB0]' : 'text-sk-muted');
                tdDebit.textContent = !isCredit ? '-' + fmtRp(x.amount) : '-';

                const tdBal = document.createElement('td');
                tdBal.className = 'whitespace-nowrap px-4 py-3 text-right text-sm font-semibold text-white';
                tdBal.textContent = fmtRp(x.balance_after);

                tr.append(tdTime, tdType, tdRef, tdCredit, tdDebit, tdBal);
                return tr;
            }));

            cardsEl.replaceChildren(...rows.map((x) => {
                const isCredit = String(x.direction || '').toLowerCase() === 'credit';
                const card = document.createElement('article');
                card.className = 'space-y-2.5 px-4 py-4';

                const top = document.createElement('div');
                top.className = 'flex items-start justify-between gap-2';

                const badge = document.createElement('span');
                badge.className = 'inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ' + (
                    isCredit
                        ? 'border-sk-violet/40 bg-sk-purple/15 text-sk-violet'
                        : 'border-sk-danger/40 bg-sk-danger/12 text-[#FF9CB0]'
                );
                badge.textContent = ledgerTypeLabel(x);

                const amountEl = document.createElement('span');
                amountEl.className = 'text-sm font-bold ' + (isCredit ? 'text-sk-violet' : 'text-[#FF9CB0]');
                amountEl.textContent = (isCredit ? '+' : '-') + fmtRp(x.amount);

                top.append(badge, amountEl);

                const desc = document.createElement('p');
                desc.className = 'text-xs leading-relaxed text-sk-secondary';
                desc.textContent = x.description || '-';

                const meta = document.createElement('div');
                meta.className = 'flex flex-wrap items-center justify-between gap-2 text-[11px] text-sk-muted';

                const leftMeta = document.createElement('span');
                leftMeta.className = 'font-mono';
                leftMeta.textContent = ledgerReferenceText(x);

                const rightMeta = document.createElement('span');
                rightMeta.textContent = fmtDateTime(x.created_at);

                meta.append(leftMeta, rightMeta);

                const footer = document.createElement('div');
                footer.className = 'flex items-center justify-between border-t border-sk-border/70 pt-2 text-xs';

                const balLabel = document.createElement('span');
                balLabel.className = 'text-sk-muted';
                balLabel.textContent = 'Saldo Setelah Transaksi';

                const balVal = document.createElement('span');
                balVal.className = 'font-semibold text-white';
                balVal.textContent = fmtRp(x.balance_after);

                footer.append(balLabel, balVal);
                card.append(top, desc, meta, footer);
                return card;
            }));
        }

        async function loadWallet(page = walletPage, opts = {}) {
            const targetPage = Math.max(1, Number(page) || 1);
            walletLoading = true;
            updateWalletPaginationButtons();
            setWalletViewState('loading');

            try {
                const data = await api(`creator/wallet?page=${encodeURIComponent(String(targetPage))}`);

                // Strictly bind server values — NO client-side balance/liability arithmetic
                document.getElementById('statBalance').textContent = fmtRp(data.balance);
                document.getElementById('walletBalanceSummary').textContent = fmtRp(data.balance);
                document.getElementById('payoutAvailableBalance').textContent = `Saldo wallet tersedia: ${fmtRp(data.balance)}. Liability tidak termasuk saldo payout.`;
                document.getElementById('statLiability').textContent = fmtRp(data.liability_balance);
                document.getElementById('walletLiabilitySummary').textContent = fmtRp(data.liability_balance);
                document.getElementById('statPendingPayout').textContent = fmtRp(data.pending_payout_total);
                document.getElementById('walletPendingPayoutSummary').textContent = fmtRp(data.pending_payout_total);

                // D. Wallet consistency (separate)
                const consistency = data.consistency || {};
                const ok = Boolean(consistency.consistent);
                const badge = document.getElementById('consistencyBadge');
                badge.textContent = ok ? 'Konsisten' : 'Tidak Konsisten';
                badge.className = 'inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold ' + (
                    ok ? 'border-sk-violet/40 bg-sk-purple/15 text-sk-violet' : 'border-sk-danger/45 bg-sk-danger/12 text-[#FF9CB0]'
                );
                document.getElementById('walletConsistencyAlert').hidden = ok;
                document.getElementById('walletCredits').textContent = fmtRp(consistency.credits);
                document.getElementById('walletDebits').textContent = fmtRp(consistency.debits);
                document.getElementById('walletComputedBalance').textContent = fmtRp(consistency.computed_balance);
                document.getElementById('walletLedgerBalance').textContent = fmtRp(consistency.ledger_balance);

                // E. Liability consistency (separate)
                const liabConsistency = data.liability_consistency || {};
                const liabOk = Boolean(liabConsistency.consistent);
                const liabBadge = document.getElementById('liabilityConsistencyBadge');
                liabBadge.textContent = liabOk ? 'Konsisten' : 'Tidak Konsisten';
                liabBadge.className = 'inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold ' + (
                    liabOk ? 'border-sk-pending/40 bg-sk-pending/12 text-[#FAD27B]' : 'border-sk-danger/45 bg-sk-danger/12 text-[#FF9CB0]'
                );
                document.getElementById('liabilityConsistencyAlert').hidden = liabOk;
                document.getElementById('liabilityIncreases').textContent = fmtRp(liabConsistency.increases);
                document.getElementById('liabilityDecreases').textContent = fmtRp(liabConsistency.decreases);
                document.getElementById('liabilityComputedBalance').textContent = fmtRp(liabConsistency.computed_liability);
                document.getElementById('liabilityLedgerBalance').textContent = fmtRp(liabConsistency.ledger_liability);

                // Paginator metadata directly from Laravel
                const paginator = data.ledgers || {};
                const rows = Array.isArray(paginator.data) ? paginator.data : [];
                walletPage = Number(paginator.current_page || 1);
                walletLastPage = Number(paginator.last_page || 1);
                walletPrevUrl = paginator.prev_page_url || null;
                walletNextUrl = paginator.next_page_url || null;

                const total = Number(paginator.total ?? rows.length);
                document.getElementById('walletLedgerTotal').textContent = `${total} transaksi`;

                if (!rows.length) {
                    document.getElementById('ledgerRows').replaceChildren();
                    document.getElementById('ledgerCards').replaceChildren();
                    setWalletViewState('empty');
                } else {
                    renderLedgerRows(rows);
                    const from = paginator.from ?? 1;
                    const to = paginator.to ?? rows.length;
                    document.getElementById('walletPageInfo').textContent = `Menampilkan ${from}–${to} dari ${total} transaksi • Halaman ${walletPage} dari ${walletLastPage}`;
                    setWalletViewState('ready');
                }

                if (opts.notifySuccess) {
                    notify('Data wallet & liability berhasil diperbarui.', 'success');
                }
                if (opts.scrollToTable) {
                    document.getElementById('walletLedgerSection')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            } catch (err) {
                setWalletViewState('error', err.message);
                if (opts.notifyError !== false) {
                    notify(err.message, 'error');
                }
            } finally {
                walletLoading = false;
                updateWalletPaginationButtons();
            }
        }

        async function loadPayouts(page = payoutPage) {
            if (payoutsLoading) return;
            payoutsLoading = true;
            setPayoutViewState('loading');
            const targetPage = Math.max(1, Number(page) || 1);
            try {
                const data = await api(`creator/payouts?page=${encodeURIComponent(String(targetPage))}`);
                const paginator = data.data || {};
                const rows = Array.isArray(paginator.data) ? paginator.data : [];
                payoutPage = Number(paginator.current_page || 1);
                payoutLastPage = Number(paginator.last_page || 1);
                if (data.banks) payoutBanks = data.banks;

                const tbody = document.getElementById('payoutRows');
                if (!rows.length) {
                    tbody.replaceChildren();
                    setPayoutViewState('empty');
                    return;
                }

                tbody.replaceChildren(...rows.map((x) => {
                    const tr = document.createElement('tr');
                    tr.className = 'transition hover:bg-sk-elevated/40';

                    const tdDate = document.createElement('td');
                    tdDate.className = 'whitespace-nowrap px-4 py-3 text-xs text-sk-secondary';
                    tdDate.textContent = fmtDateTime(x.created_at);

                    const tdAcc = document.createElement('td');
                    tdAcc.className = 'px-4 py-3 text-xs text-white';
                    const bankName = payoutBanks[x.bank_code] || String(x.bank_code || '').toUpperCase();
                    const holder = x.account_holder ? ` (${x.account_holder})` : '';
                    tdAcc.textContent = `${bankName} • ${maskAccountNumber(x.account_number)}${holder}`;

                    const tdAmt = document.createElement('td');
                    tdAmt.className = 'whitespace-nowrap px-4 py-3 font-medium text-white';
                    tdAmt.textContent = fmtRp(x.amount);

                    const tdFee = document.createElement('td');
                    tdFee.className = 'whitespace-nowrap px-4 py-3 text-xs text-sk-secondary';
                    tdFee.textContent = x.admin_fee !== undefined && x.admin_fee !== null ? fmtRp(x.admin_fee) : '-';

                    const tdNet = document.createElement('td');
                    tdNet.className = 'whitespace-nowrap px-4 py-3 text-xs text-sk-secondary';
                    tdNet.textContent = x.net_amount !== undefined && x.net_amount !== null ? fmtRp(x.net_amount) : '-';

                    const tdStatus = document.createElement('td');
                    tdStatus.className = 'px-4 py-3';
                    const pill = document.createElement('span');
                    pill.className = statusBadgeClass(x.status);
                    pill.textContent = statusLabel(x.status);
                    tdStatus.append(pill);

                    const tdReference = document.createElement('td');
                    tdReference.className = 'px-4 py-3 text-xs text-sk-secondary';
                    tdReference.textContent = x.transfer_reference || x.rejection_reason || '-';

                    tr.append(tdDate, tdAcc, tdAmt, tdFee, tdNet, tdStatus, tdReference);
                    return tr;
                }));
                renderPaginator('payout', paginator, loadPayouts, false);
                setPayoutViewState('ready');
            } catch (err) {
                setPayoutViewState('error', donationErrorMessage(err));
            } finally {
                payoutsLoading = false;
                document.getElementById('payoutRefreshBtn').disabled = false;
            }
        }

        function setAdminPayoutViewState(state, errorMessage = '') {
            document.getElementById('adminPayoutLoading').hidden = state !== 'loading';
            document.getElementById('adminPayoutError').hidden = state !== 'error';
            document.getElementById('adminPayoutEmpty').hidden = state !== 'empty';
            document.getElementById('adminPayoutTable').hidden = state !== 'ready';
            document.getElementById('adminPayoutPagination').hidden = state !== 'ready';
            document.getElementById('adminRefreshBtn').disabled = adminPayoutLoading;
            document.getElementById('adminApplyFilterBtn').disabled = adminPayoutLoading;
            document.getElementById('adminPayoutStatus').disabled = adminPayoutLoading;
            document.getElementById('adminPayoutRetryBtn').disabled = state === 'loading';
            if (state === 'error') {
                document.getElementById('adminPayoutErrorText').textContent = errorMessage || 'Terjadi kesalahan saat menghubungi server.';
            }
        }

        function adminActionErrorMessage(err) {
            const prefix = err.status ? `HTTP ${err.status}: ` : '';
            return prefix + (err.message || 'Aksi payout gagal.');
        }

        function createAdminActionButton(label, action, payout, variant = 'secondary') {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `sk-btn sk-btn-${variant} px-2.5 py-1 text-xs`;
            button.textContent = label;
            button.addEventListener('click', () => openAdminPayoutAction(action, payout));
            return button;
        }

        async function loadAdminPayouts(page = adminPayoutPage) {
            if (!isAdmin || adminPayoutLoading) return;
            adminPayoutLoading = true;
            setAdminPayoutViewState('loading');
            const targetPage = Math.max(1, Number(page) || 1);
            try {
                const params = new URLSearchParams({ page: String(targetPage) });
                if (adminPayoutFilter) params.set('status', adminPayoutFilter);
                const paginator = await api(`admin/payouts?${params.toString()}`);
                const rows = Array.isArray(paginator.data) ? paginator.data : [];
                adminPayoutPage = Number(paginator.current_page || 1);
                adminPayoutLastPage = Number(paginator.last_page || 1);
                const tbody = document.getElementById('adminPayoutRows');

                if (!rows.length) {
                    tbody.replaceChildren();
                    setAdminPayoutViewState('empty');
                    return;
                }

                tbody.replaceChildren(...rows.map((x) => {
                    const tr = document.createElement('tr');
                    tr.className = 'transition hover:bg-sk-elevated/40';

                    const tdCreator = document.createElement('td');
                    tdCreator.className = 'px-4 py-3 text-xs text-white';
                    tdCreator.textContent = x.creator?.display_name
                        ? `${x.creator.display_name} (@${x.creator.username})`
                        : `Creator #${x.creator_id}`;

                    const tdDate = document.createElement('td');
                    tdDate.className = 'whitespace-nowrap px-4 py-3 text-xs text-sk-secondary';
                    tdDate.textContent = fmtDateTime(x.created_at);

                    const tdAccount = document.createElement('td');
                    tdAccount.className = 'whitespace-nowrap px-4 py-3 text-xs text-sk-secondary';
                    tdAccount.textContent = `${String(x.bank_code || '').toUpperCase()} • ${maskAccountNumber(x.account_number)}`;

                    const tdHolder = document.createElement('td');
                    tdHolder.className = 'px-4 py-3 text-xs text-white';
                    tdHolder.textContent = x.account_holder || '-';

                    const tdAmount = document.createElement('td');
                    tdAmount.className = 'whitespace-nowrap px-4 py-3 font-medium text-white';
                    tdAmount.textContent = fmtRp(x.amount);

                    const tdFee = document.createElement('td');
                    tdFee.className = 'whitespace-nowrap px-4 py-3 text-xs text-sk-secondary';
                    tdFee.textContent = x.admin_fee !== undefined && x.admin_fee !== null ? fmtRp(x.admin_fee) : '-';

                    const tdStatus = document.createElement('td');
                    tdStatus.className = 'px-4 py-3';
                    const badge = document.createElement('span');
                    badge.className = statusBadgeClass(x.status);
                    badge.textContent = statusLabel(x.status);
                    tdStatus.append(badge);

                    const tdReference = document.createElement('td');
                    tdReference.className = 'px-4 py-3 text-xs text-sk-secondary';
                    tdReference.textContent = x.transfer_reference || x.rejection_reason || '-';

                    const tdActions = document.createElement('td');
                    tdActions.className = 'px-4 py-3';
                    const actionGroup = document.createElement('div');
                    actionGroup.className = 'flex min-w-[190px] flex-wrap gap-1.5';
                    if (x.status === 'requested') {
                        actionGroup.append(
                            createAdminActionButton('Approve', 'approve', x),
                            createAdminActionButton('Reject', 'reject', x, 'danger'),
                        );
                    } else if (x.status === 'approved') {
                        actionGroup.append(
                            createAdminActionButton('Mark Paid', 'pay', x, 'primary'),
                            createAdminActionButton('Reject', 'reject', x, 'danger'),
                        );
                    } else {
                        actionGroup.textContent = '-';
                    }
                    tdActions.append(actionGroup);

                    tr.append(tdCreator, tdDate, tdAccount, tdHolder, tdAmount, tdFee, tdStatus, tdReference, tdActions);
                    return tr;
                }));
                renderPaginator('adminPayout', paginator, loadAdminPayouts, false);
                setAdminPayoutViewState('ready');
            } catch (err) {
                setAdminPayoutViewState('error', adminActionErrorMessage(err));
            } finally {
                adminPayoutLoading = false;
                document.getElementById('adminRefreshBtn').disabled = false;
                document.getElementById('adminApplyFilterBtn').disabled = false;
                document.getElementById('adminPayoutStatus').disabled = false;
            }
        }

        function openAdminPayoutAction(action, payout) {
            if (!isAdmin || !payout?.id) return;
            if (action === 'approve' && payout.status !== 'requested') return;
            if (action === 'pay' && payout.status !== 'approved') return;
            if (action === 'reject' && !['requested', 'approved'].includes(payout.status)) return;

            activeAdminPayoutAction = { action, id: payout.id };
            const labels = { approve: 'Setujui payout', pay: 'Tandai payout telah dibayar', reject: 'Tolak payout' };
            const summary = document.getElementById('adminPayoutActionSummary');
            summary.textContent = `${labels[action]} untuk ${payout.creator?.display_name || `Creator #${payout.creator_id}`} sebesar ${fmtRp(payout.amount)}?`;
            document.getElementById('adminTransferReferenceField').hidden = action !== 'pay';
            document.getElementById('adminRejectReasonField').hidden = action !== 'reject';
            const transferReference = document.getElementById('adminTransferReference');
            const rejectReason = document.getElementById('adminRejectReason');
            transferReference.required = action === 'pay';
            rejectReason.required = action === 'reject';
            transferReference.value = '';
            rejectReason.value = '';
            const confirm = document.getElementById('adminPayoutActionConfirm');
            confirm.textContent = action === 'approve' ? 'Setujui Payout' : action === 'pay' ? 'Konfirmasi Dibayar' : 'Tolak Payout';
            confirm.className = 'sk-btn px-4 py-2 text-sm ' + (action === 'reject' ? 'sk-btn-danger' : 'sk-btn-primary');
            window.SupportkuUI?.openModal('adminPayoutActionModal');
        }

        async function submitAdminPayoutAction(event) {
            event.preventDefault();
            if (!isAdmin || !activeAdminPayoutAction || adminPayoutActionSubmitting) return;
            const form = event.currentTarget;
            if (!form.reportValidity()) return;

            const { action, id } = activeAdminPayoutAction;
            const confirm = document.getElementById('adminPayoutActionConfirm');
            const cancel = document.getElementById('adminPayoutActionCancel');
            const fields = form.querySelectorAll('input, textarea');
            const payload = action === 'pay'
                ? { transfer_reference: document.getElementById('adminTransferReference').value.trim() }
                : action === 'reject'
                    ? { reason: document.getElementById('adminRejectReason').value.trim() }
                    : {};
            const requiredText = action === 'pay' ? payload.transfer_reference : payload.reason;
            if (requiredText !== undefined && (requiredText.length < 3 || requiredText.length > (action === 'pay' ? 100 : 255))) {
                notify(action === 'pay'
                    ? 'Referensi transfer harus 3–100 karakter setelah spasi di awal/akhir dihapus.'
                    : 'Alasan penolakan harus 3–255 karakter setelah spasi di awal/akhir dihapus.', 'error');
                return;
            }
            adminPayoutActionSubmitting = true;
            confirm.disabled = true;
            cancel.disabled = true;
            fields.forEach((field) => { field.disabled = true; });
            confirm.textContent = 'Memproses...';

            try {
                const result = await api(`admin/payouts/${encodeURIComponent(String(id))}/${action}`, {
                    method: 'POST',
                    body: JSON.stringify(payload),
                });
                window.SupportkuUI?.closeModal('adminPayoutActionModal');
                activeAdminPayoutAction = null;
                notify(result.message || 'Aksi payout berhasil diproses oleh server.', 'success');
                await loadAdminPayouts(adminPayoutPage);
            } catch (err) {
                notify(adminActionErrorMessage(err), 'error');
            } finally {
                adminPayoutActionSubmitting = false;
                confirm.disabled = false;
                cancel.disabled = false;
                fields.forEach((field) => { field.disabled = false; });
                confirm.textContent = activeAdminPayoutAction?.action === 'approve'
                    ? 'Setujui Payout'
                    : activeAdminPayoutAction?.action === 'pay'
                        ? 'Konfirmasi Dibayar'
                        : 'Tolak Payout';
            }
        }

        function updatePayoutCalc() {
            const amt = Math.max(0, Math.floor(Number(document.getElementById('payoutAmount').value || 0)));
            document.getElementById('payoutCalcText').textContent = amt > 0
                ? `Estimasi saldo terpotong: ${fmtRp(amt + payoutFee)} (termasuk biaya admin ${fmtRp(payoutFee)})`
                : '';
        }

        function resetPayoutIdempotency() {
            payoutIdemKey = null;
            payoutIdemPayload = null;
        }

        function createPayoutIdempotencyKey() {
            if (window.crypto?.randomUUID) return window.crypto.randomUUID();
            if (!window.crypto?.getRandomValues) {
                throw new Error('Browser tidak menyediakan generator kunci aman untuk pengajuan payout.');
            }
            const bytes = window.crypto.getRandomValues(new Uint8Array(16));
            return 'pay-' + Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
        }

        async function enterAdminOnlyMode() {
            hasCreator = false;
            creatorInfo = null;
            sessionStorage.setItem(CREATOR_FLAG_KEY, '0');
            document.getElementById('authSection').hidden = true;
            document.getElementById('noCreatorSection').hidden = true;
            document.getElementById('appSection').hidden = false;
            document.getElementById('headerActions').hidden = false;
            updateNavbarProfile();
            applyNavVisibility();
            switchTab('admin-payouts');
        }

        async function enterNoCreatorMode() {
            hasCreator = false;
            creatorInfo = null;
            sessionStorage.setItem(CREATOR_FLAG_KEY, '0');
            document.getElementById('authSection').hidden = true;
            document.getElementById('appSection').hidden = true;
            document.getElementById('noCreatorSection').hidden = false;
            document.getElementById('headerActions').hidden = false;
            updateNavbarProfile();
            applyNavVisibility();
        }

        async function enterDashboard(knownAuth = null) {
            if (knownAuth) {
                isAdmin = Boolean(knownAuth.is_admin);
                hasCreator = Boolean(knownAuth.has_creator);
                if (knownAuth.user) currentUser = knownAuth.user;
            } else {
                const user = await api('user');
                currentUser = {
                    id: user.id,
                    name: user.name,
                    email: user.email,
                    is_admin: Boolean(user.is_admin),
                };
                isAdmin = Boolean(user.is_admin);
                const flag = sessionStorage.getItem(CREATOR_FLAG_KEY);
                hasCreator = flag === '0' ? false : true;
            }

            // Admin without creator profile must NOT be forced to call /api/creator/me
            if (isAdmin && !hasCreator) {
                await enterAdminOnlyMode();
                return;
            }

            // Non-admin known to have no creator profile
            if (!isAdmin && !hasCreator) {
                await enterNoCreatorMode();
                return;
            }

            try {
                await loadMe();
            } catch (err) {
                if (err.status === 403) {
                    if (isAdmin) {
                        await enterAdminOnlyMode();
                        return;
                    }
                    await enterNoCreatorMode();
                    return;
                }
                throw err;
            }

            document.getElementById('authSection').hidden = true;
            document.getElementById('noCreatorSection').hidden = true;
            document.getElementById('appSection').hidden = false;
            document.getElementById('headerActions').hidden = false;
            updateNavbarProfile();
            applyNavVisibility();
            switchTab('overview');
            await Promise.all([loadDonations(), loadWallet(1), loadPayouts()]);
            connectRealtime();
        }

        // Auth tabs
        document.getElementById('tabLoginBtn').onclick = () => {
            document.getElementById('loginForm').hidden = false;
            document.getElementById('registerForm').hidden = true;
            document.getElementById('tabLoginBtn').className = 'sk-btn sk-btn-primary px-3 py-2 text-sm';
            document.getElementById('tabLoginBtn').setAttribute('aria-selected', 'true');
            document.getElementById('tabRegisterBtn').className = 'sk-btn sk-btn-ghost px-3 py-2 text-sm';
            document.getElementById('tabRegisterBtn').setAttribute('aria-selected', 'false');
        };
        document.getElementById('tabRegisterBtn').onclick = () => {
            document.getElementById('loginForm').hidden = true;
            document.getElementById('registerForm').hidden = false;
            document.getElementById('tabRegisterBtn').className = 'sk-btn sk-btn-primary px-3 py-2 text-sm';
            document.getElementById('tabRegisterBtn').setAttribute('aria-selected', 'true');
            document.getElementById('tabLoginBtn').className = 'sk-btn sk-btn-ghost px-3 py-2 text-sm';
            document.getElementById('tabLoginBtn').setAttribute('aria-selected', 'false');
        };

        // Sidebar & jump tab navigation
        document.querySelectorAll('[data-sk-tab]').forEach((btn) => {
            btn.addEventListener('click', () => switchTab(btn.getAttribute('data-sk-tab')));
        });
        document.querySelectorAll('[data-sk-tab-jump]').forEach((btn) => {
            btn.addEventListener('click', () => switchTab(btn.getAttribute('data-sk-tab-jump')));
        });

        document.getElementById('loginForm').onsubmit = async (e) => {
            e.preventDefault();
            try {
                const payload = Object.fromEntries(new FormData(e.target));
                const data = await api('login', { method: 'POST', body: JSON.stringify(payload) });
                token = data.token;
                sessionStorage.setItem(TOKEN_KEY, token);
                sessionStorage.setItem(CREATOR_FLAG_KEY, data.creator ? '1' : '0');
                toast.hidden = true;

                let userInfo = null;
                if (!data.creator) {
                    const meUser = await api('user');
                    userInfo = {
                        id: meUser.id,
                        name: meUser.name,
                        email: meUser.email,
                        is_admin: Boolean(meUser.is_admin),
                    };
                }

                await enterDashboard({
                    is_admin: Boolean(data.is_admin),
                    has_creator: Boolean(data.creator),
                    user: userInfo,
                });
            } catch (err) {
                notify(err.message, 'error');
            }
        };

        document.getElementById('registerForm').onsubmit = async (e) => {
            e.preventDefault();
            try {
                const data = await api('register', { method: 'POST', body: JSON.stringify(Object.fromEntries(new FormData(e.target))) });
                token = data.token;
                sessionStorage.setItem(TOKEN_KEY, token);
                sessionStorage.setItem(CREATOR_FLAG_KEY, '1');
                notify('Registrasi berhasil!', 'success');
                await enterDashboard({
                    is_admin: false,
                    has_creator: Boolean(data.creator),
                    user: null,
                });
            } catch (err) {
                notify(err.message, 'error');
            }
        };

        document.getElementById('logoutBtn').onclick = async () => {
            try { await api('logout', { method: 'POST' }); } catch (_) {}
            clearSession();
            notify('Anda telah keluar.', 'info');
        };

        document.getElementById('applyDonationFiltersBtn').onclick = () => {
            donationFilters = {
                status: document.getElementById('filterStatus').value,
                date: document.getElementById('filterDate').value,
            };
            donationPage = 1;
            loadDonations(1);
        };
        document.getElementById('resetDonationFiltersBtn').onclick = () => {
            document.getElementById('filterStatus').value = '';
            document.getElementById('filterDate').value = '';
            donationFilters = { status: '', date: '' };
            donationPage = 1;
            loadDonations(1);
        };
        document.getElementById('donationsRetryBtn').onclick = () => loadDonations(donationPage);
        document.getElementById('payoutRefreshBtn').onclick = () => loadPayouts(payoutPage);
        document.getElementById('payoutsRetryBtn').onclick = () => loadPayouts(payoutPage);
        document.getElementById('refreshBtn').onclick = () => Promise.all([loadDonations(), loadWallet(walletPage), loadPayouts()]);
        document.getElementById('overviewRefreshBtn').onclick = () => Promise.all([loadDonations(), loadWallet(1), loadPayouts()]);
        document.getElementById('walletRefreshBtn').onclick = () => loadWallet(walletPage, { notifySuccess: true });
        document.getElementById('walletRetryBtn').onclick = () => loadWallet(walletPage);
        document.getElementById('walletPrevBtn').onclick = () => {
            if (walletPage > 1 && walletPrevUrl && !walletLoading) {
                loadWallet(walletPage - 1, { scrollToTable: true });
            }
        };
        document.getElementById('walletNextBtn').onclick = () => {
            if (walletPage < walletLastPage && walletNextUrl && !walletLoading) {
                loadWallet(walletPage + 1, { scrollToTable: true });
            }
        };
        document.getElementById('adminRefreshBtn').onclick = () => loadAdminPayouts().catch((err) => notify(err.message, 'error'));
        document.getElementById('adminApplyFilterBtn').onclick = () => {
            adminPayoutFilter = document.getElementById('adminPayoutStatus').value;
            adminPayoutPage = 1;
            loadAdminPayouts(1);
        };
        document.getElementById('adminPayoutRetryBtn').onclick = () => loadAdminPayouts(adminPayoutPage);
        document.getElementById('adminPayoutActionForm').addEventListener('submit', submitAdminPayoutAction);

        document.getElementById('copyDonateBtn').onclick = async () => {
            try {
                if (!navigator.clipboard?.writeText) throw new Error('Clipboard tidak tersedia pada browser ini.');
                await navigator.clipboard.writeText(document.getElementById('donateUrl').value);
                notify('URL donasi disalin.', 'success');
            } catch (err) {
                notify(err.message || 'URL donasi tidak dapat disalin.', 'error');
            }
        };
        document.getElementById('copyOverlayBtn').onclick = async () => {
            try {
                if (!navigator.clipboard?.writeText) throw new Error('Clipboard tidak tersedia pada browser ini.');
                await navigator.clipboard.writeText(document.getElementById('overlayUrl').value);
                notify('URL overlay disalin.', 'success');
            } catch (err) {
                notify(err.message || 'URL overlay tidak dapat disalin.', 'error');
            }
        };

        document.getElementById('skipBtn').onclick = async () => {
            const button = document.getElementById('skipBtn');
            if (button.disabled) return;
            button.disabled = true;
            try {
                const result = await api('creator/overlay/skip', { method: 'POST' });
                notify(result.message || 'Perintah skip diproses oleh server.', 'success');
            } catch (err) {
                notify(err.message, 'error');
            } finally {
                button.disabled = false;
            }
        };

        document.getElementById('regenBtn').onclick = async (e) => {
            const button = e.currentTarget;
            if (!regenArmed) {
                regenArmed = true;
                button.textContent = 'Konfirmasi Ganti?';
                regenTimeout = setTimeout(() => {
                    regenArmed = false;
                    button.textContent = 'Ganti Token';
                    regenTimeout = null;
                }, 5000);
                return;
            }
            regenArmed = false;
            clearTimeout(regenTimeout);
            regenTimeout = null;
            button.disabled = true;
            button.textContent = 'Memperbarui...';
            try {
                const d = await api('creator/overlay/regenerate-token', { method: 'POST' });
                if (!d.overlay_url) {
                    document.getElementById('overlayUrl').value = '';
                    throw new Error('Server tidak mengembalikan URL overlay baru.');
                }
                document.getElementById('overlayUrl').value = d.overlay_url;
                notify('Token overlay baru dibuat. Perbarui URL di OBS/TikTok LIVE Studio.', 'success');
            } catch (err) {
                notify(err.message, 'error');
            } finally {
                button.disabled = false;
                button.textContent = 'Ganti Token';
            }
        };

        // Bug fix B.6.2.1: reset Idempotency-Key whenever ANY payout field changes
        ['payoutAmount', 'bankCode', 'accountNumber', 'accountHolder'].forEach((fieldId) => {
            const el = document.getElementById(fieldId);
            if (!el) return;
            el.addEventListener('input', () => {
                resetPayoutIdempotency();
                if (fieldId === 'payoutAmount') updatePayoutCalc();
            });
            el.addEventListener('change', () => {
                resetPayoutIdempotency();
                if (fieldId === 'payoutAmount') updatePayoutCalc();
            });
        });

        document.getElementById('payoutForm').onsubmit = async (e) => {
            e.preventDefault();
            if (payoutSubmitting) return;
            payoutSubmitting = true;
            const btn = document.getElementById('payoutSubmitBtn');
            btn.disabled = true;
            const form = e.currentTarget;
            const fd = new FormData(form);
            const payload = {
                bank_code: fd.get('bank_code'),
                account_number: fd.get('account_number'),
                account_holder: fd.get('account_holder'),
                amount: Number(fd.get('amount') || 0),
            };
            const serializedPayload = JSON.stringify(payload);
            form.querySelectorAll('input, select, button').forEach((field) => {
                field.disabled = true;
            });
            btn.textContent = 'Mengirim...';

            try {
                if (!payoutIdemKey || payoutIdemPayload !== serializedPayload) {
                    payoutIdemKey = createPayoutIdempotencyKey();
                    payoutIdemPayload = serializedPayload;
                }
                const result = await api('creator/payouts', {
                    method: 'POST',
                    headers: { 'Idempotency-Key': payoutIdemKey },
                    body: serializedPayload,
                });
                notify(result.message || 'Pengajuan payout berhasil dibuat.', 'success');
                form.reset();
                resetPayoutIdempotency();
                updatePayoutCalc();
                await Promise.all([loadWallet(1), loadPayouts(1)]);
            } catch (err) {
                notify(payoutErrorMessage(err), 'error');
            } finally {
                payoutSubmitting = false;
                form.querySelectorAll('input, select, button').forEach((field) => {
                    field.disabled = false;
                });
                btn.textContent = 'Ajukan Payout';
                btn.disabled = false;
            }
        };

        if (token) {
            enterDashboard().catch(() => clearSession());
        }
        </script>
    @endpush
@endcomponent
