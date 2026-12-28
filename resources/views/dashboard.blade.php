<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Kreator — Platform Donasi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
<div class="mx-auto max-w-6xl px-4 py-6 sm:py-8">
    <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Dashboard Kreator</h1>
            <p class="text-sm text-slate-400">Kelola donasi, wallet, payout, dan overlay realtime.</p>
        </div>
        <div id="headerActions" hidden class="flex items-center gap-3">
            <span id="rtBadge" class="inline-flex items-center gap-1.5 rounded-full bg-slate-800 px-3 py-1 text-xs text-slate-300">
                <span class="h-2 w-2 rounded-full bg-slate-500"></span> Offline
            </span>
            <button id="logoutBtn" type="button"
                    class="rounded-xl border border-slate-700 bg-slate-900 px-3.5 py-2 text-xs font-semibold text-slate-200 transition hover:bg-slate-800">
                Keluar
            </button>
        </div>
    </header>

    <div id="toast" hidden class="mb-4 rounded-xl border px-4 py-3 text-sm font-medium"></div>

    <!-- Auth Section -->
    <section id="authSection" class="mx-auto max-w-md rounded-2xl border border-slate-800 bg-slate-900/80 p-6 shadow-xl">
        <div class="mb-5 grid grid-cols-2 gap-2 rounded-xl bg-slate-950 p-1">
            <button type="button" id="tabLoginBtn" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white">Masuk</button>
            <button type="button" id="tabRegisterBtn" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-400 hover:text-white">Daftar</button>
        </div>

        <form id="loginForm" class="space-y-4">
            <div>
                <label class="mb-1 block text-sm text-slate-300" for="loginEmail">Email</label>
                <input id="loginEmail" name="email" type="email" required placeholder="demo@example.test"
                       class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
            </div>
            <div>
                <label class="mb-1 block text-sm text-slate-300" for="loginPassword">Password</label>
                <input id="loginPassword" name="password" type="password" required placeholder="Password"
                       class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
            </div>
            <button type="submit" class="w-full rounded-xl bg-indigo-600 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Masuk</button>
        </form>

        <form id="registerForm" hidden class="space-y-3.5">
            <div>
                <label class="mb-1 block text-sm text-slate-300" for="regName">Nama Tampilan</label>
                <input id="regName" name="name" type="text" required minlength="2" maxlength="60"
                       class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
            </div>
            <div>
                <label class="mb-1 block text-sm text-slate-300" for="regUsername">Username (URL donasi)</label>
                <input id="regUsername" name="username" type="text" required minlength="3" maxlength="30" pattern="[a-zA-Z0-9_]+"
                       placeholder="huruf, angka, underscore"
                       class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
            </div>
            <div>
                <label class="mb-1 block text-sm text-slate-300" for="regEmail">Email</label>
                <input id="regEmail" name="email" type="email" required
                       class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
            </div>
            <div>
                <label class="mb-1 block text-sm text-slate-300" for="regPassword">Password (min 8, huruf &amp; angka)</label>
                <input id="regPassword" name="password" type="password" required minlength="8"
                       class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
            </div>
            <div>
                <label class="mb-1 block text-sm text-slate-300" for="regPasswordConf">Konfirmasi Password</label>
                <input id="regPasswordConf" name="password_confirmation" type="password" required minlength="8"
                       class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
            </div>
            <button type="submit" class="w-full rounded-xl bg-emerald-600 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500">Daftar Kreator</button>
        </form>
    </section>

    <!-- Main Dashboard -->
    <section id="appSection" hidden class="space-y-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <article class="rounded-2xl border border-slate-800 bg-slate-900/80 p-4">
                <p class="text-xs text-slate-400">Saldo Tersedia</p>
                <p id="statBalance" class="mt-1 text-2xl font-bold text-emerald-400">Rp0</p>
            </article>
            <article class="rounded-2xl border border-slate-800 bg-slate-900/80 p-4">
                <p class="text-xs text-slate-400">Total Donasi Net</p>
                <p id="statNet" class="mt-1 text-2xl font-bold text-white">Rp0</p>
            </article>
            <article class="rounded-2xl border border-slate-800 bg-slate-900/80 p-4">
                <p class="text-xs text-slate-400">Donasi Berhasil</p>
                <p id="statCount" class="mt-1 text-2xl font-bold text-indigo-300">0</p>
            </article>
            <article class="rounded-2xl border border-slate-800 bg-slate-900/80 p-4">
                <p class="text-xs text-slate-400">Payout Diproses</p>
                <p id="statPendingPayout" class="mt-1 text-2xl font-bold text-amber-300">Rp0</p>
            </article>
        </div>

        <!-- Overlay & Link Panel -->
        <section class="grid grid-cols-1 gap-4 rounded-2xl border border-slate-800 bg-slate-900/80 p-5 lg:grid-cols-2">
            <div>
                <p class="mb-1 text-xs font-medium text-slate-400">Halaman Donasi Publik</p>
                <div class="flex gap-2">
                    <input id="donateUrl" type="text" readonly class="min-w-0 flex-1 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-xs text-slate-200">
                    <button id="copyDonateBtn" type="button" class="rounded-xl bg-slate-800 px-3 py-2 text-xs font-semibold hover:bg-slate-700">Salin</button>
                </div>
            </div>
            <div>
                <p class="mb-1 text-xs font-medium text-slate-400">URL Overlay OBS / TikTok LIVE</p>
                <div class="flex flex-wrap gap-2">
                    <input id="overlayUrl" type="text" readonly class="min-w-0 flex-1 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-xs text-slate-200">
                    <button id="copyOverlayBtn" type="button" class="rounded-xl bg-slate-800 px-3 py-2 text-xs font-semibold hover:bg-slate-700">Salin</button>
                    <button id="skipBtn" type="button" class="rounded-xl bg-amber-600 px-3 py-2 text-xs font-semibold text-white hover:bg-amber-500">Skip Alert</button>
                    <button id="regenBtn" type="button" class="rounded-xl border border-rose-500/40 bg-rose-500/10 px-3 py-2 text-xs font-semibold text-rose-300 hover:bg-rose-500/20">Ganti Token</button>
                </div>
            </div>
        </section>

        <!-- Tabs -->
        <nav class="flex gap-2 overflow-x-auto border-b border-slate-800 pb-2">
            <button data-tab="donations" class="nav-tab rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Riwayat Donasi</button>
            <button data-tab="wallet" class="nav-tab rounded-xl px-4 py-2 text-sm font-semibold text-slate-400 hover:text-white">Wallet &amp; Ledger</button>
            <button data-tab="payouts" class="nav-tab rounded-xl px-4 py-2 text-sm font-semibold text-slate-400 hover:text-white">Payout</button>
        </nav>

        <!-- Donations Tab -->
        <section id="panel-donations" class="space-y-4">
            <div class="flex flex-wrap gap-3">
                <select id="filterStatus" class="rounded-xl border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                    <option value="">Semua status</option>
                    <option value="paid">paid</option>
                    <option value="pending">pending</option>
                    <option value="expired">expired</option>
                    <option value="failed">failed</option>
                    <option value="refunded">refunded</option>
                </select>
                <input id="filterDate" type="date" class="rounded-xl border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                <button id="refreshBtn" type="button" class="rounded-xl bg-slate-800 px-3.5 py-2 text-sm font-semibold hover:bg-slate-700">Muat Ulang</button>
            </div>
            <div class="overflow-x-auto rounded-2xl border border-slate-800 bg-slate-900/80">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-slate-800 text-xs uppercase text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Donatur</th>
                            <th class="px-4 py-3">Nominal</th>
                            <th class="px-4 py-3">Fee / Net</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Pesan</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="donationRows" class="divide-y divide-slate-800"></tbody>
                </table>
            </div>
        </section>

        <!-- Wallet Tab -->
        <section id="panel-wallet" hidden class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-slate-800 bg-slate-900/80 p-4 text-sm">
                <span>Integritas Ledger (Append-Only):</span>
                <span id="consistencyBadge" class="rounded-full bg-slate-800 px-3 py-1 text-xs font-semibold text-slate-300">-</span>
            </div>
            <div class="overflow-x-auto rounded-2xl border border-slate-800 bg-slate-900/80">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-slate-800 text-xs uppercase text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Tipe</th>
                            <th class="px-4 py-3">Nominal</th>
                            <th class="px-4 py-3">Saldo Akhir</th>
                            <th class="px-4 py-3">Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody id="ledgerRows" class="divide-y divide-slate-800"></tbody>
                </table>
            </div>
        </section>

        <!-- Payouts Tab -->
        <section id="panel-payouts" hidden class="grid grid-cols-1 gap-6 lg:grid-cols-5">
            <form id="payoutForm" class="space-y-3.5 rounded-2xl border border-slate-800 bg-slate-900/80 p-5 lg:col-span-2">
                <h2 class="text-base font-bold">Ajukan Penarikan Saldo</h2>
                <p id="payoutRuleText" class="text-xs text-slate-400"></p>
                <div>
                    <label class="mb-1 block text-xs text-slate-300" for="bankCode">Bank / E-Wallet</label>
                    <select id="bankCode" name="bank_code" required class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"></select>
                </div>
                <div>
                    <label class="mb-1 block text-xs text-slate-300" for="accountNumber">Nomor Rekening</label>
                    <input id="accountNumber" name="account_number" type="text" inputmode="numeric" pattern="\d{8,20}" required placeholder="8-20 digit angka"
                           class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="mb-1 block text-xs text-slate-300" for="accountHolder">Nama Pemilik Rekening</label>
                    <input id="accountHolder" name="account_holder" type="text" minlength="3" maxlength="100" required
                           class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="mb-1 block text-xs text-slate-300" for="payoutAmount">Nominal Penarikan (Rp)</label>
                    <input id="payoutAmount" name="amount" type="number" inputmode="numeric" required
                           class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <p id="payoutCalcText" class="text-xs text-slate-300"></p>
                <button id="payoutSubmitBtn" type="submit" class="w-full rounded-xl bg-emerald-600 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500">
                    Ajukan Payout
                </button>
            </form>

            <div class="overflow-x-auto rounded-2xl border border-slate-800 bg-slate-900/80 lg:col-span-3">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-slate-800 text-xs uppercase text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Bank / Rekening</th>
                            <th class="px-4 py-3">Nominal</th>
                            <th class="px-4 py-3">Admin</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Catatan</th>
                        </tr>
                    </thead>
                    <tbody id="payoutRows" class="divide-y divide-slate-800"></tbody>
                </table>
            </div>
        </section>
    </section>
</div>

<script type="module">
const TOKEN_KEY = 'donasi_sanctum_token';
let token = sessionStorage.getItem(TOKEN_KEY) || '';
let creatorInfo = null;
let payoutFee = 2500;
let minPayout = 50000;
let regenArmed = false;
let payoutIdemKey = null;
let echoChannel = null;

const fmtRp = (v) => 'Rp' + Number(v || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
const toast = document.getElementById('toast');

function notify(msg, type = 'info') {
    toast.hidden = false;
    toast.textContent = msg;
    const styles = {
        success: 'border-emerald-500/40 bg-emerald-500/10 text-emerald-300',
        error: 'border-rose-500/40 bg-rose-500/10 text-rose-300',
        info: 'border-indigo-500/40 bg-indigo-500/10 text-indigo-200',
    };
    toast.className = 'mb-4 rounded-xl border px-4 py-3 text-sm font-medium ' + (styles[type] || styles.info);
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
        clearSession();
        throw new Error('Sesi berakhir, silakan login kembali.');
    }
    if (!res.ok) {
        const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Permintaan gagal.');
        throw new Error(msg);
    }
    return data;
}

function clearSession() {
    token = '';
    sessionStorage.removeItem(TOKEN_KEY);
    if (echoChannel && window.Echo) {
        window.Echo.leave(`private-creator.${creatorInfo?.id}`);
        echoChannel = null;
    }
    document.getElementById('authSection').hidden = false;
    document.getElementById('appSection').hidden = true;
    document.getElementById('headerActions').hidden = true;
}

function setRtStatus(label, online) {
    const badge = document.getElementById('rtBadge');
    badge.replaceChildren();
    const dot = document.createElement('span');
    dot.className = 'h-2 w-2 rounded-full ' + (online ? 'bg-emerald-400' : 'bg-slate-500');
    badge.append(dot, document.createTextNode(' ' + label));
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
            loadWallet();
        });
        window.Echo.connector.pusher?.connection?.bind('state_change', ({ current }) => {
            setRtStatus(current === 'connected' ? 'Realtime' : current, current === 'connected');
        });
        setRtStatus('Menghubungkan', false);
    } catch (_) {
        setRtStatus('Offline', false);
    }
}

async function loadMe() {
    const data = await api('creator/me');
    creatorInfo = data.creator;
    minPayout = Number(data.min_payout || 50000);
    payoutFee = Number(data.payout_admin_fee || 2500);
    document.getElementById('donateUrl').value = creatorInfo.donate_url;
    document.getElementById('overlayUrl').value = creatorInfo.overlay_url;
    document.getElementById('statBalance').textContent = fmtRp(data.balance);
    document.getElementById('payoutRuleText').textContent = `Min ${fmtRp(minPayout)} • Biaya admin ${fmtRp(payoutFee)}`;
    document.getElementById('payoutAmount').min = minPayout;

    const bankSel = document.getElementById('bankCode');
    bankSel.replaceChildren(...Object.entries(data.banks || {}).map(([code, name]) => {
        const opt = document.createElement('option');
        opt.value = code;
        opt.textContent = name;
        return opt;
    }));
    updatePayoutCalc();
}

async function loadDonations() {
    const s = document.getElementById('filterStatus').value;
    const d = document.getElementById('filterDate').value;
    const data = await api(`creator/donations?status=${encodeURIComponent(s)}&date=${encodeURIComponent(d)}`);
    document.getElementById('overlayUrl').value = data.overlay_url;
    document.getElementById('statBalance').textContent = fmtRp(data.summary?.balance);
    document.getElementById('statNet').textContent = fmtRp(data.summary?.paid_total_net);
    document.getElementById('statCount').textContent = String(data.summary?.paid_count ?? 0);

    const tbody = document.getElementById('donationRows');
    if (!data.data.length) {
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 6;
        td.className = 'px-4 py-6 text-center text-slate-400';
        td.textContent = 'Belum ada donasi.';
        tr.append(td);
        tbody.replaceChildren(tr);
        return;
    }

    tbody.replaceChildren(...data.data.map((x) => {
        const tr = document.createElement('tr');
        tr.className = 'hover:bg-slate-800/40';

        const tdName = document.createElement('td');
        tdName.className = 'px-4 py-3 font-medium';
        tdName.textContent = x.donor_name;

        const tdGross = document.createElement('td');
        tdGross.className = 'px-4 py-3';
        tdGross.textContent = fmtRp(x.gross_amount);

        const tdFee = document.createElement('td');
        tdFee.className = 'px-4 py-3 text-xs text-slate-300';
        tdFee.textContent = `${fmtRp(x.fee_amount)} / ${fmtRp(x.net_amount)}`;

        const tdStatus = document.createElement('td');
        tdStatus.className = 'px-4 py-3';
        const pill = document.createElement('span');
        const color = x.status === 'paid' ? 'bg-emerald-500/15 text-emerald-300'
            : x.status === 'pending' ? 'bg-amber-500/15 text-amber-300'
            : x.status === 'refunded' ? 'bg-purple-500/15 text-purple-300'
            : 'bg-rose-500/15 text-rose-300';
        pill.className = `rounded-full px-2.5 py-0.5 text-xs font-semibold ${color}`;
        pill.textContent = x.status;
        tdStatus.append(pill);

        const tdMsg = document.createElement('td');
        tdMsg.className = 'max-w-xs truncate px-4 py-3 text-slate-300';
        tdMsg.textContent = x.message || '-';

        const tdAct = document.createElement('td');
        tdAct.className = 'px-4 py-3';
        if (x.status === 'paid') {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'rounded-lg bg-indigo-600/20 px-2.5 py-1 text-xs font-semibold text-indigo-300 hover:bg-indigo-600/40';
            b.textContent = 'Replay';
            b.onclick = async () => {
                try {
                    await api(`creator/overlay/replay/${x.id}`, { method: 'POST' });
                    notify('Alert dikirim ulang ke overlay.', 'success');
                } catch (err) {
                    notify(err.message, 'error');
                }
            };
            tdAct.append(b);
        } else {
            tdAct.textContent = '-';
        }

        tr.append(tdName, tdGross, tdFee, tdStatus, tdMsg, tdAct);
        return tr;
    }));
}

async function loadWallet() {
    const data = await api('creator/wallet');
    document.getElementById('statBalance').textContent = fmtRp(data.balance);
    document.getElementById('statPendingPayout').textContent = fmtRp(data.pending_payout_total);

    const badge = document.getElementById('consistencyBadge');
    const ok = Boolean(data.consistency?.consistent);
    badge.textContent = ok ? 'Konsisten' : 'Mismatch Detected';
    badge.className = 'rounded-full px-3 py-1 text-xs font-semibold ' + (
        ok ? 'bg-emerald-500/15 text-emerald-300' : 'bg-rose-500/15 text-rose-300'
    );

    const tbody = document.getElementById('ledgerRows');
    const rows = data.ledgers?.data || [];
    if (!rows.length) {
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 5;
        td.className = 'px-4 py-6 text-center text-slate-400';
        td.textContent = 'Belum ada transaksi ledger.';
        tr.append(td);
        tbody.replaceChildren(tr);
        return;
    }

    tbody.replaceChildren(...rows.map((x) => {
        const tr = document.createElement('tr');
        const tdTime = document.createElement('td');
        tdTime.className = 'whitespace-nowrap px-4 py-3 text-xs text-slate-400';
        tdTime.textContent = new Date(x.created_at).toLocaleString('id-ID');

        const tdDir = document.createElement('td');
        tdDir.className = 'px-4 py-3 text-xs font-semibold ' + (x.direction === 'credit' ? 'text-emerald-400' : 'text-rose-400');
        tdDir.textContent = x.direction.toUpperCase();

        const tdAmt = document.createElement('td');
        tdAmt.className = 'px-4 py-3 font-medium';
        tdAmt.textContent = (x.direction === 'credit' ? '+' : '-') + fmtRp(x.amount);

        const tdBal = document.createElement('td');
        tdBal.className = 'px-4 py-3 font-semibold';
        tdBal.textContent = fmtRp(x.balance_after);

        const tdDesc = document.createElement('td');
        tdDesc.className = 'px-4 py-3 text-xs text-slate-300';
        tdDesc.textContent = x.description;

        tr.append(tdTime, tdDir, tdAmt, tdBal, tdDesc);
        return tr;
    }));
}

async function loadPayouts() {
    const data = await api('creator/payouts');
    const rows = data.data?.data || [];
    const tbody = document.getElementById('payoutRows');
    if (!rows.length) {
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 5;
        td.className = 'px-4 py-6 text-center text-slate-400';
        td.textContent = 'Belum ada pengajuan payout.';
        tr.append(td);
        tbody.replaceChildren(tr);
        return;
    }

    tbody.replaceChildren(...rows.map((x) => {
        const tr = document.createElement('tr');
        const tdAcc = document.createElement('td');
        tdAcc.className = 'px-4 py-3 text-xs';
        tdAcc.textContent = `${x.bank_code.toUpperCase()} • ${x.account_number} (${x.account_holder})`;

        const tdAmt = document.createElement('td');
        tdAmt.className = 'px-4 py-3 font-medium';
        tdAmt.textContent = fmtRp(x.amount);

        const tdFee = document.createElement('td');
        tdFee.className = 'px-4 py-3 text-xs text-slate-400';
        tdFee.textContent = fmtRp(x.admin_fee);

        const tdStatus = document.createElement('td');
        tdStatus.className = 'px-4 py-3';
        const pill = document.createElement('span');
        pill.className = 'rounded-full bg-slate-800 px-2.5 py-0.5 text-xs font-semibold';
        pill.textContent = x.status;
        tdStatus.append(pill);

        const tdNote = document.createElement('td');
        tdNote.className = 'px-4 py-3 text-xs text-slate-400';
        tdNote.textContent = x.transfer_reference || x.rejection_reason || '-';

        tr.append(tdAcc, tdAmt, tdFee, tdStatus, tdNote);
        return tr;
    }));
}

function updatePayoutCalc() {
    const amt = Math.max(0, Math.floor(Number(document.getElementById('payoutAmount').value || 0)));
    document.getElementById('payoutCalcText').textContent = amt > 0
        ? `Total saldo terpotong: ${fmtRp(amt + payoutFee)} (termasuk biaya admin ${fmtRp(payoutFee)})`
        : '';
}

async function enterDashboard() {
    document.getElementById('authSection').hidden = true;
    document.getElementById('appSection').hidden = false;
    document.getElementById('headerActions').hidden = false;
    await loadMe();
    await Promise.all([loadDonations(), loadWallet(), loadPayouts()]);
    connectRealtime();
}

// Auth tabs
document.getElementById('tabLoginBtn').onclick = () => {
    document.getElementById('loginForm').hidden = false;
    document.getElementById('registerForm').hidden = true;
    document.getElementById('tabLoginBtn').className = 'rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white';
    document.getElementById('tabRegisterBtn').className = 'rounded-lg px-3 py-2 text-sm font-semibold text-slate-400 hover:text-white';
};
document.getElementById('tabRegisterBtn').onclick = () => {
    document.getElementById('loginForm').hidden = true;
    document.getElementById('registerForm').hidden = false;
    document.getElementById('tabRegisterBtn').className = 'rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white';
    document.getElementById('tabLoginBtn').className = 'rounded-lg px-3 py-2 text-sm font-semibold text-slate-400 hover:text-white';
};

// Navigation tabs
document.querySelectorAll('.nav-tab').forEach((btn) => {
    btn.onclick = () => {
        const target = btn.dataset.tab;
        document.querySelectorAll('.nav-tab').forEach((b) => {
            b.className = b === btn
                ? 'nav-tab rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white'
                : 'nav-tab rounded-xl px-4 py-2 text-sm font-semibold text-slate-400 hover:text-white';
        });
        ['donations', 'wallet', 'payouts'].forEach((id) => {
            document.getElementById('panel-' + id).hidden = id !== target;
        });
    };
});

document.getElementById('loginForm').onsubmit = async (e) => {
    e.preventDefault();
    try {
        const data = await api('login', { method: 'POST', body: JSON.stringify(Object.fromEntries(new FormData(e.target))) });
        token = data.token;
        sessionStorage.setItem(TOKEN_KEY, token);
        toast.hidden = true;
        await enterDashboard();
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
        notify('Registrasi berhasil!', 'success');
        await enterDashboard();
    } catch (err) {
        notify(err.message, 'error');
    }
};

document.getElementById('logoutBtn').onclick = async () => {
    try { await api('logout', { method: 'POST' }); } catch (_) {}
    clearSession();
    notify('Anda telah keluar.', 'info');
};

document.getElementById('filterStatus').onchange = loadDonations;
document.getElementById('filterDate').onchange = loadDonations;
document.getElementById('refreshBtn').onclick = () => Promise.all([loadDonations(), loadWallet(), loadPayouts()]);

document.getElementById('copyDonateBtn').onclick = async () => {
    await navigator.clipboard?.writeText(document.getElementById('donateUrl').value);
    notify('URL donasi disalin.', 'success');
};
document.getElementById('copyOverlayBtn').onclick = async () => {
    await navigator.clipboard?.writeText(document.getElementById('overlayUrl').value);
    notify('URL overlay disalin.', 'success');
};

document.getElementById('skipBtn').onclick = async () => {
    try {
        await api('creator/overlay/skip', { method: 'POST' });
        notify('Perintah skip dikirim ke overlay.', 'success');
    } catch (err) {
        notify(err.message, 'error');
    }
};

document.getElementById('regenBtn').onclick = async (e) => {
    if (!regenArmed) {
        regenArmed = true;
        e.target.textContent = 'Konfirmasi Ganti?';
        setTimeout(() => { regenArmed = false; e.target.textContent = 'Ganti Token'; }, 5000);
        return;
    }
    try {
        const d = await api('creator/overlay/regenerate-token', { method: 'POST' });
        document.getElementById('overlayUrl').value = d.overlay_url;
        notify('Token overlay baru dibuat. Perbarui URL di OBS/TikTok LIVE Studio.', 'success');
    } catch (err) {
        notify(err.message, 'error');
    } finally {
        regenArmed = false;
        e.target.textContent = 'Ganti Token';
    }
};

document.getElementById('payoutAmount').addEventListener('input', () => { payoutIdemKey = null; updatePayoutCalc(); });
document.getElementById('payoutForm').onsubmit = async (e) => {
    e.preventDefault();
    const btn = document.getElementById('payoutSubmitBtn');
    btn.disabled = true;
    payoutIdemKey ??= (window.crypto?.randomUUID ? window.crypto.randomUUID() : 'pay-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10));

    try {
        const fd = new FormData(e.target);
        await api('creator/payouts', {
            method: 'POST',
            headers: { 'Idempotency-Key': payoutIdemKey },
            body: JSON.stringify({
                bank_code: fd.get('bank_code'),
                account_number: fd.get('account_number'),
                account_holder: fd.get('account_holder'),
                amount: Number(fd.get('amount') || 0),
            }),
        });
        notify('Pengajuan payout berhasil dibuat.', 'success');
        e.target.reset();
        payoutIdemKey = null;
        updatePayoutCalc();
        await Promise.all([loadWallet(), loadPayouts()]);
    } catch (err) {
        notify(err.message, 'error');
    } finally {
        btn.disabled = false;
    }
};

if (token) {
    enterDashboard().catch(() => clearSession());
}
</script>
</body>
</html>
