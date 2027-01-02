<!-- TAB: ADMIN OVERVIEW (RINGKASAN PLATFORM) -->
<div id="panel-admin-overview" hidden class="space-y-6">
    <section id="adminOnlyNotice" hidden class="rounded-2xl border border-sk-red-bright/40 bg-sk-card p-4">
        <div class="flex flex-wrap items-center gap-2">
            <x-badge variant="primary" size="xs">Mode Admin</x-badge>
            <h3 class="text-sm font-semibold text-sk-text">Akun Administrator Tanpa Profil Kreator</h3>
        </div>
        <p class="mt-1.5 text-xs leading-relaxed text-sk-secondary">
            Anda masuk sebagai administrator. Gunakan menu <strong>Ringkasan</strong>, <strong>Transaksi Global</strong>, <strong>Daftar Kreator</strong>, <strong>Admin Payout</strong>, dan <strong>Admin CS</strong> untuk operasional platform.
        </p>
    </section>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-sk-text">Ringkasan Platform</h2>
            <p class="mt-0.5 text-xs text-sk-secondary">Statistik global pendapatan fee platform, volume donasi, kreator, dan transaksi terbaru.</p>
        </div>
        <x-button id="adminOverviewRefreshBtn" type="button" variant="secondary" size="sm">Muat Ulang</x-button>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-sk-red-bright/45 bg-gradient-to-br from-sk-card via-sk-card to-[#280B0D] p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Pendapatan Platform (Fee 2,5%)</p>
            <p id="adminStatFeeTotal" class="mt-2.5 text-2xl font-bold tracking-tight text-[#FF6B77]">Rp0</p>
            <p class="mt-2 text-xs text-sk-muted">Total potongan fee 2,5% lunas.</p>
        </article>
        <article class="sk-card p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Total Volume Donasi</p>
            <p id="adminStatVolumeTotal" class="mt-2.5 text-2xl font-bold tracking-tight text-sk-text">Rp0</p>
            <p class="mt-2 text-xs text-sk-muted">Total donasi berhasil diterima.</p>
        </article>
        <article class="sk-card p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Total Kreator</p>
            <p id="adminStatCreatorsTotal" class="mt-2.5 text-2xl font-bold tracking-tight text-[#FDE047]">0</p>
            <p id="adminStatUsersSub" class="mt-2 text-xs text-sk-muted">0 total akun terdaftar.</p>
        </article>
        <article class="rounded-2xl border border-emerald-500/35 bg-gradient-to-br from-sk-card via-sk-card to-[#0D2116] p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">Total Transaksi Sukses</p>
            <p id="adminStatPaidCount" class="mt-2.5 text-2xl font-bold tracking-tight text-emerald-400">0</p>
            <p class="mt-2 text-xs text-sk-muted">Donasi berstatus paid / settled.</p>
        </article>
    </div>

    <section class="sk-card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sk-border px-4 py-3">
            <div>
                <h3 class="text-sm font-semibold text-sk-text">10 Transaksi Donasi Terbaru</h3>
                <p class="text-xs text-sk-secondary">Ringkasan transaksi masuk terakhir dari seluruh kreator.</p>
            </div>
            <x-button type="button" variant="ghost" size="sm" data-sk-tab-jump="admin-transactions">Lihat Semua</x-button>
        </div>
        <div id="adminOverviewLoading" hidden class="p-5"><x-loading-state label="Memuat ringkasan platform..." /></div>
        <div id="adminOverviewError" role="alert" hidden class="p-5 text-sm text-[#FF8A93]"></div>
        <div class="overflow-x-auto">
            <table id="adminRecentDonationsTable" class="min-w-full text-left text-sm">
                <thead class="border-b border-sk-border bg-sk-elevated/60 text-xs uppercase tracking-wider text-sk-secondary">
                    <tr>
                        <th class="px-4 py-3 font-medium">Waktu</th>
                        <th class="px-4 py-3 font-medium">Kreator</th>
                        <th class="px-4 py-3 font-medium">Donatur</th>
                        <th class="px-4 py-3 text-right font-medium">Nominal Kotor</th>
                        <th class="px-4 py-3 text-right font-medium">Fee 2,5%</th>
                        <th class="px-4 py-3 text-right font-medium">Net Kreator</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody id="adminRecentDonationsRows" class="divide-y divide-sk-border"></tbody>
            </table>
        </div>
    </section>
</div>

<!-- TAB: ADMIN TRANSAKSI GLOBAL -->
<div id="panel-admin-transactions" hidden class="space-y-4">
    <div class="sk-card flex flex-wrap items-center justify-between gap-3 p-4">
        <div class="flex flex-wrap items-center gap-2.5">
            <select id="adminTxStatusFilter" aria-label="Filter status transaksi global" class="sk-input w-auto min-w-[170px]">
                <option value="">Semua Status</option>
                <option value="paid">Paid / Settled</option>
                <option value="pending">Pending</option>
                <option value="expired_failed">Expired / Failed</option>
                <option value="refunded">Refunded</option>
            </select>
            <input id="adminTxSearchInput" type="search" placeholder="Cari donatur, kreator, atau Order ID..." class="sk-input w-64 text-xs">
        </div>
        <div class="flex flex-wrap gap-2">
            <x-button id="adminTxApplyBtn" type="button" size="sm">Terapkan</x-button>
            <x-button id="adminTxExportBtn" type="button" variant="secondary" size="sm">Export CSV</x-button>
            <x-button id="adminTxRefreshBtn" type="button" variant="secondary" size="sm">Muat Ulang</x-button>
        </div>
    </div>

    <section class="sk-card overflow-hidden">
        <div id="adminTxLoading" hidden class="p-5"><x-loading-state label="Memuat transaksi global..." /></div>
        <div id="adminTxError" role="alert" hidden class="p-5 text-sm text-[#FF8A93]"></div>
        <div id="adminTxEmpty" hidden class="p-5"><x-empty-state title="Tidak ada transaksi" description="Tidak ada transaksi yang sesuai filter atau pencarian." /></div>
        <div class="overflow-x-auto">
            <table id="adminTxTable" class="min-w-full text-left text-sm">
                <thead class="border-b border-sk-border bg-sk-elevated/60 text-xs uppercase tracking-wider text-sk-secondary">
                    <tr>
                        <th class="px-4 py-3 font-medium">Waktu</th>
                        <th class="px-4 py-3 font-medium">Order ID</th>
                        <th class="px-4 py-3 font-medium">Kreator</th>
                        <th class="px-4 py-3 font-medium">Donatur</th>
                        <th class="px-4 py-3 text-right font-medium">Nominal Kotor</th>
                        <th class="px-4 py-3 text-right font-medium">Fee 2,5%</th>
                        <th class="px-4 py-3 text-right font-medium">Net Kreator</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody id="adminTxRows" class="divide-y divide-sk-border"></tbody>
            </table>
        </div>
        <div id="adminTxPagination" hidden class="flex flex-wrap items-center justify-between gap-3 border-t border-sk-border bg-sk-elevated/40 px-4 py-3">
            <p id="adminTxPageInfo" class="text-xs text-sk-secondary"></p>
            <div id="adminTxPageButtons" class="flex flex-wrap items-center gap-1.5"></div>
        </div>
    </section>
</div>

<!-- TAB: ADMIN DAFTAR KREATOR / USER -->
<div id="panel-admin-users" hidden class="space-y-4">
    <div class="sk-card flex flex-wrap items-center justify-between gap-3 p-4">
        <input id="adminUsersSearchInput" type="search" placeholder="Cari nama, email, atau username kreator..." class="sk-input w-full max-w-sm text-xs">
        <div class="flex flex-wrap gap-2">
            <x-button id="adminUsersSearchBtn" type="button" size="sm">Cari</x-button>
            <x-button id="adminUsersRefreshBtn" type="button" variant="secondary" size="sm">Muat Ulang</x-button>
        </div>
    </div>

    <section class="sk-card overflow-hidden">
        <div id="adminUsersLoading" hidden class="p-5"><x-loading-state label="Memuat daftar kreator & user..." /></div>
        <div id="adminUsersError" role="alert" hidden class="p-5 text-sm text-[#FF8A93]"></div>
        <div id="adminUsersEmpty" hidden class="p-5"><x-empty-state title="Tidak ada pengguna" description="Tidak ada akun yang sesuai pencarian." /></div>
        <div class="overflow-x-auto">
            <table id="adminUsersTable" class="min-w-full text-left text-sm">
                <thead class="border-b border-sk-border bg-sk-elevated/60 text-xs uppercase tracking-wider text-sk-secondary">
                    <tr>
                        <th class="px-4 py-3 font-medium">Pengguna</th>
                        <th class="px-4 py-3 font-medium">Email</th>
                        <th class="px-4 py-3 font-medium">Slug / Link Donasi</th>
                        <th class="px-4 py-3 text-right font-medium">Donasi Masuk</th>
                        <th class="px-4 py-3 text-right font-medium">Saldo Wallet</th>
                        <th class="px-4 py-3 font-medium">Status Akun</th>
                    </tr>
                </thead>
                <tbody id="adminUsersRows" class="divide-y divide-sk-border"></tbody>
            </table>
        </div>
        <div id="adminUsersPagination" hidden class="flex flex-wrap items-center justify-between gap-3 border-t border-sk-border bg-sk-elevated/40 px-4 py-3">
            <p id="adminUsersPageInfo" class="text-xs text-sk-secondary"></p>
            <div id="adminUsersPageButtons" class="flex flex-wrap items-center gap-1.5"></div>
        </div>
    </section>
</div>
