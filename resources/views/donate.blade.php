<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dukung {{ $creator->display_name }} — Donasi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
<main class="mx-auto max-w-xl px-4 py-8 sm:py-12">
    <header class="mb-6 text-center">
        <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-600/20 text-2xl font-bold text-indigo-300 ring-1 ring-indigo-500/40">
            {{ mb_strtoupper(mb_substr($creator->display_name, 0, 1)) }}
        </div>
        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Dukung {{ $creator->display_name }}</h1>
        <p class="mt-1 text-sm text-slate-400">@<span>{{ $creator->username }}</span> • Pembayaran QRIS instan &amp; aman</p>
    </header>

    <section id="toast" hidden class="mb-4 rounded-xl border px-4 py-3 text-sm font-medium"></section>

    <section class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5 shadow-xl sm:p-6">
        <form id="donateForm" class="space-y-4">
            <div>
                <label for="donor_name" class="mb-1.5 block text-sm font-medium text-slate-300">Nama Donatur</label>
                <input id="donor_name" name="donor_name" type="text" maxlength="50" required
                       placeholder="Contoh: Budi"
                       class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
            </div>

            <div>
                <label for="amount" class="mb-1.5 block text-sm font-medium text-slate-300">
                    Nominal (Rp) <span class="text-xs font-normal text-slate-400">min Rp{{ number_format((int) $creator->min_amount, 0, ',', '.') }}</span>
                </label>
                <div class="mb-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach ([10000, 25000, 50000, 100000] as $preset)
                        @if ($preset >= (int) $creator->min_amount)
                            <button type="button" data-preset="{{ $preset }}"
                                    class="preset-btn rounded-xl border border-slate-700 bg-slate-800/70 px-2.5 py-2 text-xs font-semibold text-slate-200 transition hover:border-indigo-500 hover:bg-indigo-600/20">
                                Rp{{ number_format($preset, 0, ',', '.') }}
                            </button>
                        @endif
                    @endforeach
                </div>
                <input id="amount" name="amount" type="number" inputmode="numeric"
                       min="{{ (int) $creator->min_amount }}" max="{{ (int) config('donation.max_amount_global', 10000000) }}"
                       step="1" value="{{ (int) $creator->min_amount }}" required
                       class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
            </div>

            <div>
                <div class="mb-1.5 flex items-center justify-between">
                    <label for="message" class="text-sm font-medium text-slate-300">Pesan Dukungan <span class="text-xs font-normal text-slate-400">(opsional)</span></label>
                    <span id="charCount" class="text-xs text-slate-400">0/{{ $creator->max_message_length }}</span>
                </div>
                <textarea id="message" name="message" rows="3" maxlength="{{ $creator->max_message_length }}"
                          placeholder="Tulis pesan semangat untuk {{ $creator->display_name }}..."
                          class="w-full resize-none rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30"></textarea>
            </div>

            <div class="rounded-xl border border-slate-800 bg-slate-950/70 p-4 text-sm">
                <div class="mb-2 flex items-center justify-between text-slate-400">
                    <span>Nominal donasi</span>
                    <span id="feeRequested">Rp0</span>
                </div>
                <div class="mb-2 flex items-center justify-between text-slate-400">
                    <span>Biaya QRIS ({{ rtrim(rtrim(number_format((float) config('donation.mdr_rate', '0.007') * 100, 2, '.', ''), '0'), '.') }}%)</span>
                    <span id="feeAmount">Rp0</span>
                </div>
                <div class="mb-2 flex items-center justify-between text-xs text-slate-500">
                    <span>Ditanggung oleh</span>
                    <span>{{ $creator->fee_bearer->value === 'donor' ? 'Donatur' : 'Kreator' }}</span>
                </div>
                <div class="my-2 border-t border-slate-800"></div>
                <div class="flex items-center justify-between font-semibold text-white">
                    <span>Total bayar</span>
                    <span id="feeGross">Rp0</span>
                </div>
                <div class="mt-1 flex items-center justify-between text-xs text-emerald-400">
                    <span>Diterima kreator</span>
                    <span id="feeNet">Rp0</span>
                </div>
            </div>

            <button id="submitBtn" type="submit"
                    class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-500 disabled:cursor-not-allowed disabled:opacity-60">
                Bayar dengan QRIS
            </button>
        </form>
    </section>

    <section id="paymentCard" hidden class="mt-6 rounded-2xl border border-slate-800 bg-slate-900/80 p-5 text-center shadow-xl sm:p-6">
        <div id="statusBadge" class="mx-auto mb-3 inline-flex items-center rounded-full bg-amber-500/15 px-3 py-1 text-xs font-semibold text-amber-300 ring-1 ring-amber-500/30">
            Menunggu Pembayaran
        </div>
        <p class="text-xs text-slate-400">Order ID: <span id="orderIdText" class="font-mono text-slate-200"></span></p>
        <p id="payTotalText" class="mt-1 text-xl font-bold text-white"></p>

        <div id="qrWrap" class="mx-auto my-4 inline-block rounded-2xl bg-white p-3">
            <img id="qrImg" alt="Kode QRIS Pembayaran" class="h-60 w-60 max-w-full object-contain">
        </div>

        <p id="expiryText" class="text-sm text-slate-300"></p>
        <p id="countdownText" class="mt-1 font-mono text-xs text-slate-400"></p>
        <button id="newDonationBtn" type="button" hidden
                class="mt-4 w-full rounded-xl border border-slate-700 bg-slate-800 px-4 py-2.5 text-sm font-medium text-slate-200 transition hover:bg-slate-700">
            Buat Donasi Baru
        </button>
    </section>

    <footer class="mt-8 text-center text-xs text-slate-500">
        <a href="{{ url('/') }}" class="hover:text-slate-300">Beranda</a>
        <span class="mx-2">•</span>
        <a href="{{ url('/dashboard') }}" class="hover:text-slate-300">Dashboard Kreator</a>
    </footer>
</main>

<script>
const username = @json($creator->username);
const mdrRate = Number(@json((string) config('donation.mdr_rate', '0.007')));
const feeBearer = @json($creator->fee_bearer->value);
const maxMessage = Number(@json((int) $creator->max_message_length));

const donateForm = document.getElementById('donateForm');
const amountInput = document.getElementById('amount');
const messageInput = document.getElementById('message');
const charCount = document.getElementById('charCount');
const submitBtn = document.getElementById('submitBtn');
const toast = document.getElementById('toast');
const paymentCard = document.getElementById('paymentCard');
const statusBadge = document.getElementById('statusBadge');
const orderIdText = document.getElementById('orderIdText');
const payTotalText = document.getElementById('payTotalText');
const qrWrap = document.getElementById('qrWrap');
const qrImg = document.getElementById('qrImg');
const expiryText = document.getElementById('expiryText');
const countdownText = document.getElementById('countdownText');
const newDonationBtn = document.getElementById('newDonationBtn');

let pollTimer = null;
let countdownTimer = null;
let idempotencyKey = null;

const fmtRp = (val) => 'Rp' + Number(val || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });

function showToast(msg, type = 'error') {
    toast.hidden = false;
    toast.textContent = msg;
    toast.className = 'mb-4 rounded-xl border px-4 py-3 text-sm font-medium ' + (
        type === 'success'
            ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-300'
            : 'border-rose-500/40 bg-rose-500/10 text-rose-300'
    );
}

function updateFeePreview() {
    const requested = Math.max(0, Math.floor(Number(amountInput.value || 0)));
    let gross = requested;
    if (feeBearer === 'donor' && mdrRate >= 0 && mdrRate < 0.5) {
        gross = Math.ceil(requested / (1 - mdrRate));
    }
    const fee = Math.round(gross * mdrRate * 100) / 100;
    const net = Math.max(0, Math.round((gross - fee) * 100) / 100);

    document.getElementById('feeRequested').textContent = fmtRp(requested);
    document.getElementById('feeAmount').textContent = fmtRp(fee);
    document.getElementById('feeGross').textContent = fmtRp(gross);
    document.getElementById('feeNet').textContent = fmtRp(net);
}

function updateStatusUI(status) {
    const map = {
        pending: ['Menunggu Pembayaran', 'bg-amber-500/15 text-amber-300 ring-amber-500/30'],
        paid: ['Pembayaran Berhasil!', 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/30'],
        expired: ['Kedaluwarsa', 'bg-slate-700/60 text-slate-300 ring-slate-600'],
        failed: ['Pembayaran Gagal', 'bg-rose-500/15 text-rose-300 ring-rose-500/30'],
        refunded: ['Dikembalikan (Refund)', 'bg-purple-500/15 text-purple-300 ring-purple-500/30'],
    };
    const [label, cls] = map[status] || [status, 'bg-slate-700 text-slate-200 ring-slate-600'];
    statusBadge.textContent = label;
    statusBadge.className = 'mx-auto mb-3 inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ' + cls;

    if (status !== 'pending') {
        qrWrap.hidden = true;
        newDonationBtn.hidden = false;
        clearInterval(pollTimer);
        clearInterval(countdownTimer);
        countdownText.textContent = '';
        if (status === 'paid') {
            expiryText.textContent = 'Terima kasih atas dukunganmu! Alert sedang dikirim ke kreator.';
            showToast('Pembayaran berhasil diterima. Terima kasih!', 'success');
        } else {
            expiryText.textContent = 'Transaksi telah berakhir. Silakan buat donasi baru jika diperlukan.';
        }
    }
}

function startPolling(orderId, expiresAt) {
    clearInterval(pollTimer);
    clearInterval(countdownTimer);
    const deadline = new Date(expiresAt).getTime();

    const tick = () => {
        const diff = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
        const m = String(Math.floor(diff / 60)).padStart(2, '0');
        const s = String(diff % 60).padStart(2, '0');
        countdownText.textContent = diff > 0 ? `Sisa waktu: ${m}:${s}` : 'Waktu pembayaran habis';
    };
    tick();
    countdownTimer = setInterval(tick, 1000);

    pollTimer = setInterval(async () => {
        try {
            const res = await fetch(`/api/donations/${encodeURIComponent(orderId)}`, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) return;
            const data = await res.json();
            updateStatusUI(data.status);
        } catch (_) {}
    }, 5000);
}

function makeIdempotencyKey() {
    if (window.crypto?.randomUUID) return window.crypto.randomUUID();
    return 'don-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12);
}

document.querySelectorAll('.preset-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
        amountInput.value = btn.dataset.preset;
        idempotencyKey = null;
        updateFeePreview();
    });
});

amountInput.addEventListener('input', () => { idempotencyKey = null; updateFeePreview(); });
messageInput.addEventListener('input', () => {
    charCount.textContent = `${messageInput.value.length}/${maxMessage}`;
});

newDonationBtn.addEventListener('click', () => {
    paymentCard.hidden = true;
    donateForm.reset();
    idempotencyKey = null;
    updateFeePreview();
    charCount.textContent = `0/${maxMessage}`;
    toast.hidden = true;
});

donateForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    toast.hidden = true;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Memproses QRIS...';

    idempotencyKey ??= makeIdempotencyKey();

    try {
        const fd = new FormData(donateForm);
        const payload = {
            username,
            donor_name: String(fd.get('donor_name') || '').trim(),
            amount: Number(fd.get('amount') || 0),
            message: String(fd.get('message') || ''),
        };

        const res = await fetch('/api/donations', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'Idempotency-Key': idempotencyKey,
            },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (!res.ok) {
            throw new Error(data.message || 'Gagal membuat donasi.');
        }

        paymentCard.hidden = false;
        qrWrap.hidden = !data.payment_url_or_qr;
        newDonationBtn.hidden = true;
        orderIdText.textContent = data.order_id;
        payTotalText.textContent = fmtRp(data.gross_amount);
        if (data.payment_url_or_qr) {
            qrImg.src = data.payment_url_or_qr;
        }
        expiryText.textContent = 'Scan sebelum ' + new Date(data.expires_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        updateStatusUI(data.status);
        startPolling(data.order_id, data.expires_at);
        paymentCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        idempotencyKey = null;
    } catch (err) {
        showToast(err.message || 'Terjadi kesalahan saat memproses donasi.');
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Bayar dengan QRIS';
    }
});

updateFeePreview();
</script>
</body>
</html>
