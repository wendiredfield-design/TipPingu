<script type="module">
const INITIAL_TAB = @json($initialTab ?? 'overview');
const API_BASE = @json(url('/api'));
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
let donationsLoading = false;
let donationFilters = { status: '', date: '' };
let payoutPage = 1;
let payoutsLoading = false;
let payoutBanks = {};
let adminPayoutPage = 1;
let adminPayoutFilter = '';
let adminPayoutLoading = false;
let activeAdminPayoutAction = null;
let adminPayoutActionSubmitting = false;
let echoChannel = null;
let pollingTimer = null;
let donationSnapshot = '';
let overlaySettingsLoaded = false;
let overlaySettingsLoading = false;
let overlayHealthInterval = null;
let overlayApiStatus = 'checking';
let walletPage = 1;
let walletLastPage = 1;
let walletPrevUrl = null;
let walletNextUrl = null;
let walletLoading = false;

// CS State
let activeCsTicketId = null;
let activeAdminCsTicketId = null;
let csReplyType = 'text';
let csVnFile = null;
let csVnDuration = 0;
let csRecorder = null;
let csRecordChunks = [];
let csRecordTimer = null;
let csRecordSec = 0;

const TAB_TITLES = {
    overview: 'Dashboard Kreator',
    donations: 'Riwayat Donasi',
    wallet: 'Wallet & Liability',
    payouts: 'Payout',
    overlay: 'Streaming Overlay',
    support: 'Customer Service',
    profile: 'Profil Pengguna',
    settings: 'Pengaturan Akun',
    'admin-overview': 'Ringkasan Platform',
    'admin-transactions': 'Transaksi Global',
    'admin-users': 'Daftar Kreator / User',
    'admin-payouts': 'Admin Payout',
    'admin-cs': 'Admin Customer Service',
};

const fmtRp = (v) => 'Rp' + Number(v || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
const fmtDur = (sec) => {
    const s = Math.max(0, Math.floor(Number(sec || 0)));
    return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
};
const fmtSize = (bytes) => !bytes ? '' : (bytes < 1048576 ? (bytes / 1024).toFixed(1) + ' KB' : (bytes / 1048576).toFixed(2) + ' MB');
const toast = document.getElementById('toast');
let lastNotification = { key: null, at: 0 };

function notify(msg, type = 'info', key = null) {
    const now = Date.now();
    if (key && key === lastNotification.key && now - lastNotification.at < 8000) return;
    lastNotification = { key, at: now };
    toast.hidden = false;
    toast.dataset.notificationType = type;
    toast.textContent = msg;
    const styles = {
        success: 'border-emerald-500/40 bg-emerald-500/12 text-emerald-300',
        error: 'border-sk-danger/55 bg-sk-red/18 text-[#FF8A93]',
        warning: 'border-sk-pending/45 bg-sk-pending/12 text-[#FDE047]',
        info: 'border-sk-red-bright/40 bg-sk-card text-sk-text',
    };
    toast.className = 'mb-5 rounded-xl border px-4 py-3 text-sm font-medium ' + (styles[type] || styles.info);
}

// Status notifications come from backend verification (Reverb event / API), never from browser redirects.
function notifyDonationStatus(ev) {
    if (!ev || !ev.status) return;
    const name = String(ev.donor_name || 'Donatur').slice(0, 50);
    const amount = fmtRp(ev.gross_amount);
    const messages = {
        paid: [`Donasi ${name} (${amount}) berhasil. Alert dikirim ke overlay.`, 'success'],
        pending: [`Donasi ${name} (${amount}) menunggu konfirmasi pembayaran.`, 'info'],
        failed: [`Donasi ${name} (${amount}) gagal dibayar.`, 'error'],
        expired: [`Donasi ${name} (${amount}) kedaluwarsa.`, 'warning'],
        refunded: [`Donasi ${name} (${amount}) dikembalikan (refund).`, 'info'],
    };
    const [message, type] = messages[ev.status] || [`Status donasi ${name}: ${statusLabel(ev.status)}.`, 'info'];
    notify(message, type, `donation-status-${ev.id || ev.order_id || name}-${ev.status}`);
}

function statusBadgeClass(status) {
    const base = 'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold ';
    if (status === 'paid' || status === 'resolved') return base + 'border-emerald-500/40 bg-emerald-500/12 text-emerald-300';
    if (['pending', 'requested', 'approved', 'in_progress', 'open'].includes(status)) return base + 'border-sk-pending/40 bg-sk-pending/12 text-[#FDE047]';
    if (status === 'refunded' || status === 'closed') return base + 'border-sk-border bg-sk-elevated text-sk-secondary';
    return base + 'border-sk-danger/50 bg-sk-red/18 text-[#FF8A93]';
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
        open: 'Terbuka',
        in_progress: 'Diproses',
        resolved: 'Selesai',
        closed: 'Ditutup',
    };
    return labels[status] || status || '-';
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

function safeHref(url) {
    try {
        const u = new URL(String(url || ''));
        return ['http:', 'https:'].includes(u.protocol) ? u.href : null;
    } catch (_) {
        return null;
    }
}

function renderMediaBlock(media) {
    if (!media) return null;
    const type = media.type || media.message_type || 'text';
    const wrap = document.createElement('div');
    wrap.className = 'mt-2 space-y-2';

    const vUrl = safeHref(media.video_url);
    if (type === 'video_link' && vUrl) {
        const box = document.createElement('div');
        box.className = 'overflow-hidden rounded-xl border border-sk-border bg-sk-bg';
        const embedUrl = safeHref(media.video_embed_url);
        if (embedUrl) {
            const iframeWrap = document.createElement('div');
            iframeWrap.className = 'aspect-video w-full max-w-sm bg-black';
            const iframe = document.createElement('iframe');
            iframe.src = embedUrl;
            iframe.title = 'Video preview';
            iframe.className = 'h-full w-full';
            iframe.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
            iframe.setAttribute('allowfullscreen', '');
            iframe.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation');
            iframeWrap.append(iframe);
            box.append(iframeWrap);
        }
        const bar = document.createElement('div');
        bar.className = 'flex items-center justify-between gap-2 px-3 py-1.5 text-xs';
        const lbl = document.createElement('span');
        lbl.className = 'font-semibold uppercase text-[#FF8A93]';
        lbl.textContent = media.video_provider || 'Video';
        const a = document.createElement('a');
        a.href = vUrl;
        a.target = '_blank';
        a.rel = 'noopener noreferrer nofollow';
        a.className = 'truncate text-sk-secondary underline hover:text-sk-text';
        a.textContent = 'Buka Video ↗';
        bar.append(lbl, a);
        box.append(bar);
        wrap.append(box);
        return wrap;
    }

    const audioObj = media.audio || media.media || null;
    if ((type === 'voice_note' || type === 'audio') && audioObj?.url) {
        const box = document.createElement('div');
        box.className = 'w-full max-w-xs space-y-1.5 rounded-xl border border-sk-border bg-sk-bg/90 p-2.5';
        const meta = document.createElement('div');
        meta.className = 'flex items-center justify-between gap-2 text-[11px]';
        const name = document.createElement('span');
        name.className = 'truncate font-medium text-sk-text';
        name.textContent = (type === 'voice_note' ? 'Voice Note • ' : 'Audio • ') + (audioObj.original_name || 'audio');
        const info = document.createElement('span');
        info.className = 'shrink-0 font-mono text-sk-muted';
        info.textContent = [audioObj.duration_seconds ? fmtDur(audioObj.duration_seconds) : '', fmtSize(audioObj.size_bytes)].filter(Boolean).join(' • ');
        meta.append(name, info);
        const audio = document.createElement('audio');
        audio.controls = true;
        audio.preload = 'metadata';
        audio.src = audioObj.url;
        audio.className = 'sk-audio';
        box.append(meta, audio);
        wrap.append(box);
        return wrap;
    }

    return null;
}

async function api(path, options = {}) {
    const isFormData = options.body instanceof FormData;
    const headers = {
        Accept: 'application/json',
        ...(isFormData ? {} : { 'Content-Type': 'application/json' }),
        ...(token ? { Authorization: 'Bearer ' + token } : {}),
        ...(options.headers || {}),
    };
    let res;
    try {
        res = await fetch(API_BASE + '/' + path, { ...options, headers });
    } catch (_) {
        const err = new Error('Kesalahan koneksi ke server. Periksa jaringan lalu coba lagi.');
        err.isConnectionError = true;
        throw err;
    }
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

function fillOverlaySettingsForm(settings) {
    document.getElementById('overlayEnabled').checked = Boolean(settings.enabled);
    document.getElementById('overlayDuration').value = settings.alert_duration;
    document.getElementById('overlayMinimum').value = settings.minimum_amount;
    document.getElementById('overlayPosition').value = settings.position;
    document.getElementById('overlayTheme').value = settings.theme;
    document.getElementById('overlayFont').value = settings.font_family;
    document.getElementById('overlayTextSize').value = settings.text_size;
    document.getElementById('overlayColor').value = settings.accent_color;
    document.getElementById('overlayAnimation').value = settings.animation;
    document.getElementById('overlayShowName').checked = Boolean(settings.show_name);
    document.getElementById('overlayShowAmount').checked = Boolean(settings.show_amount);
    document.getElementById('overlayShowMessage').checked = Boolean(settings.show_message);
    document.getElementById('overlaySoundEnabled').checked = Boolean(settings.sound_enabled);
    document.getElementById('overlayVolume').value = settings.volume;
}

function setOverlayUrls(baseUrl) {
    const clean = String(baseUrl || '').replace(/\/+$/, '');
    const alertInput = document.getElementById('overlayUrl');
    const mediaInput = document.getElementById('overlayMediashareUrl');
    const musicInput = document.getElementById('overlayMusicUrl');
    if (alertInput) alertInput.value = clean;
    if (mediaInput) mediaInput.value = clean ? `${clean}/mediashare` : '';
    if (musicInput) musicInput.value = clean ? `${clean}/music` : '';
}

function refreshOverlayPreview() {
    const url = document.getElementById('overlayUrl').value;
    const preview = document.getElementById('overlayPreview');
    preview.src = url ? `${url}?preview=1&refresh=${Date.now()}` : 'about:blank';
}

async function loadOverlaySettings(force = false) {
    if (overlaySettingsLoading || (overlaySettingsLoaded && !force)) return;
    overlaySettingsLoading = true;
    const loading = document.getElementById('overlaySettingsLoading');
    const error = document.getElementById('overlaySettingsError');
    loading.hidden = false;
    error.hidden = true;
    try {
        const data = await api('creator/overlay/settings');
        fillOverlaySettingsForm(data.settings);
        setOverlayUrls(data.overlay_url || creatorInfo?.overlay_url || '');
        overlaySettingsLoaded = true;
        refreshOverlayPreview();
    } catch (err) {
        error.textContent = err.message || 'Pengaturan overlay gagal dimuat.';
        error.hidden = false;
    } finally {
        loading.hidden = true;
        overlaySettingsLoading = false;
        updateOverlayConnectionStatus();
    }
}

function updateNavbarProfile() {
    const box = document.getElementById('skNavProfile');
    if (!box) return;
    if (!currentUser) { box.hidden = true; return; }
    box.hidden = false;
    const name = creatorInfo?.display_name || currentUser.name || 'Pengguna';
    const navAvatarFallback = document.getElementById('skNavAvatar');
    const navAvatarImg = document.getElementById('skNavAvatarImg');
    if (navAvatarFallback) navAvatarFallback.textContent = name.charAt(0).toUpperCase();
    if (navAvatarImg && navAvatarFallback) {
        const navPhotoUrl = creatorInfo?.avatar_url || currentUser?.profile_photo_url || null;
        if (navPhotoUrl) {
            navAvatarImg.onerror = () => {
                navAvatarImg.hidden = true;
                navAvatarFallback.hidden = false;
            };
            navAvatarImg.src = navPhotoUrl;
            navAvatarImg.hidden = false;
            navAvatarFallback.hidden = true;
        } else {
            navAvatarImg.hidden = true;
            navAvatarFallback.hidden = false;
        }
    }
    document.getElementById('skNavName').textContent = name;
    document.getElementById('skNavEmail').textContent = currentUser.email || '';
    document.getElementById('skNavRole').textContent = isAdmin ? (hasCreator ? 'Admin & Kreator' : 'Admin') : (hasCreator ? 'Kreator' : 'Pengguna');
}

function applyNavVisibility() {
    document.querySelectorAll('[data-sk-creator-nav]').forEach((el) => { el.hidden = !hasCreator; });
    document.querySelectorAll('[data-sk-admin-nav]').forEach((el) => { el.hidden = !isAdmin; });
}

function switchTab(tab) {
    const allTabs = Object.keys(TAB_TITLES);
    if (!allTabs.includes(tab)) tab = hasCreator ? 'overview' : (isAdmin ? 'admin-payouts' : 'support');
    if (['overview', 'donations', 'wallet', 'payouts', 'overlay'].includes(tab) && !hasCreator) {
        tab = isAdmin ? 'admin-payouts' : 'support';
    }
    if (['admin-overview', 'admin-transactions', 'admin-users', 'admin-payouts', 'admin-cs'].includes(tab) && !isAdmin) {
        tab = hasCreator ? 'overview' : 'support';
    }

    allTabs.forEach((key) => {
        const panel = document.getElementById('panel-' + key);
        if (panel) panel.hidden = key !== tab;
    });

    document.querySelectorAll('[data-sk-tab]').forEach((btn) => {
        const active = btn.getAttribute('data-sk-tab') === tab;
        btn.classList.toggle('sk-nav-item-active', active);
        if (active) btn.setAttribute('aria-current', 'page');
        else btn.removeAttribute('aria-current');
        const icon = btn.querySelector('.sk-nav-icon');
        if (icon) {
            icon.classList.toggle('text-sk-red-bright', active);
            icon.classList.toggle('text-sk-muted', !active);
        }
    });

    const title = TAB_TITLES[tab] || 'Dashboard';
    const desktopTitle = document.getElementById('skNavbarTitle');
    const mobileTitle = document.getElementById('skMobileTitle');
    if (desktopTitle) desktopTitle.textContent = title;
    if (mobileTitle) mobileTitle.textContent = title;

    window.TipPinguUI?.closeDrawer?.();

    if (tab === 'admin-overview') loadAdminOverview();
    if (tab === 'admin-transactions') loadAdminTransactions(adminTxPage);
    if (tab === 'admin-users') loadAdminUsers(adminUsersPage);
    if (tab === 'admin-payouts') loadAdminPayouts(adminPayoutPage);
    if (tab === 'admin-cs') loadAdminCsTickets();
    if (tab === 'support') loadCsTickets();
    if (tab === 'profile') populateProfileForm();
    if (tab === 'settings') populateSettingsForm();
    if (tab === 'overlay') {
        loadOverlaySettings();
        loadControlCenterQueue();
        startOverlayHealthPolling();
    } else {
        clearInterval(overlayHealthInterval);
        overlayHealthInterval = null;
    }
}

function clearSession() {
    token = '';
    currentUser = null;
    creatorInfo = null;
    isAdmin = false;
    hasCreator = false;
    sessionStorage.removeItem(TOKEN_KEY);
    sessionStorage.removeItem(CREATOR_FLAG_KEY);
    clearInterval(pollingTimer);
    clearInterval(overlayHealthInterval);
    overlayHealthInterval = null;
    donationSnapshot = '';
    if (echoChannel && window.Echo) {
        try { window.Echo.leave(echoChannel.name); } catch (_) {}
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
    dot.className = 'h-2 w-2 rounded-full ' + (online ? 'bg-sk-red-bright' : 'bg-sk-muted');
    badge.append(dot, document.createTextNode(' ' + label));
    const ovDot = document.getElementById('overviewRtDot');
    const ovText = document.getElementById('overviewRtText');
    if (ovDot) ovDot.className = 'h-2.5 w-2.5 rounded-full ' + (online ? 'bg-sk-red-bright' : 'bg-sk-muted');
    if (ovText) ovText.textContent = label;
    updateOverlayConnectionStatus();
}

function updateOverlayConnectionStatus() {
    const status = document.getElementById('overlayConnectionStatus');
    if (!status) return;
    const state = window.Echo?.connector?.pusher?.connection?.state;
    if (overlayApiStatus !== 'online') {
        status.textContent = overlayApiStatus === 'checking'
            ? 'Memeriksa koneksi overlay...'
            : `Polling overlay gagal (${overlayApiStatus})`;
        status.className = overlayApiStatus === 'checking'
            ? 'rounded-full border border-sk-border px-2.5 py-1 text-xs text-sk-secondary'
            : 'rounded-full border border-sk-danger/45 px-2.5 py-1 text-xs text-[#FF8A93]';
    } else if (state === 'connected') {
        status.textContent = 'Reverb terhubung · polling aktif';
        status.className = 'rounded-full border border-emerald-500/40 px-2.5 py-1 text-xs text-emerald-300';
    } else {
        status.textContent = state ? `Polling aktif · Reverb ${state}` : 'Polling aktif · Reverb tidak tersedia';
        status.className = 'rounded-full border border-sk-pending/40 px-2.5 py-1 text-xs text-[#FDE047]';
    }
}

async function checkOverlayHealth() {
    const url = document.getElementById('overlayUrl').value;
    const match = url.match(/\/overlay\/([a-f0-9]{64}|[a-f0-9]{8}-(?:[a-f0-9]{4}-){3}[a-f0-9]{12})$/);
    if (!match) {
        overlayApiStatus = 'URL tidak valid';
        updateOverlayConnectionStatus();
        return;
    }

    try {
        const response = await fetch(`${window.location.origin}/api/overlay/${encodeURIComponent(match[1])}/health`, {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) {
            overlayApiStatus = String(response.status);
        } else {
            overlayApiStatus = 'online';
        }
    } catch (error) {
        overlayApiStatus = 'offline';
        console.warn('TipPingu overlay health check failed.', error);
    }
    updateOverlayConnectionStatus();
}

function startOverlayHealthPolling() {
    clearInterval(overlayHealthInterval);
    overlayApiStatus = 'checking';
    updateOverlayConnectionStatus();
    checkOverlayHealth();
    overlayHealthInterval = setInterval(checkOverlayHealth, 30000);
}

// Without a WebSocket server (Reverb) the dashboard refreshes donations on a timer instead.
function startDonationPolling() {
    clearInterval(pollingTimer);
    pollingTimer = setInterval(() => {
        const live = window.Echo?.connector?.pusher?.connection?.state === 'connected';
        if (!live && !document.hidden && token && hasCreator) loadDonations(donationPage, { silent: true });
    }, 10000);
    if (!window.Echo) setRtStatus('Otomatis 10 dtk', true);
    updateOverlayConnectionStatus();
}

function connectRealtime() {
    if (!creatorInfo) return;
    startDonationPolling();
    if (!window.Echo) return;
    try {
        window.Echo.connector.options.authEndpoint = API_BASE + '/broadcasting/auth';
        window.Echo.connector.options.auth = { headers: { Authorization: 'Bearer ' + token, Accept: 'application/json' } };
        if (window.Echo.connector.pusher?.config) {
            window.Echo.connector.pusher.config.authEndpoint = API_BASE + '/broadcasting/auth';
            window.Echo.connector.pusher.config.auth = { headers: { Authorization: 'Bearer ' + token, Accept: 'application/json' } };
        }
        echoChannel = window.Echo.private(`creator.${creatorInfo.id}`);
        echoChannel.listen('.donation.updated', (ev) => {
            notifyDonationStatus(ev);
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
        row.className = 'flex flex-wrap items-start justify-between gap-3 py-3';
        const left = document.createElement('div');
        left.className = 'min-w-0 flex-1';
        const titleLine = document.createElement('div');
        titleLine.className = 'flex flex-wrap items-center gap-2';
        const name = document.createElement('span');
        name.className = 'text-sm font-semibold text-sk-text';
        name.textContent = x.donor_name;
        const pill = document.createElement('span');
        pill.className = statusBadgeClass(x.status);
        pill.textContent = statusLabel(x.status);
        titleLine.append(name, pill);
        const msg = document.createElement('p');
        msg.className = 'mt-0.5 text-xs text-sk-secondary';
        msg.textContent = x.message || 'Tanpa pesan';
        left.append(titleLine, msg);
        const mediaEl = renderMediaBlock(x.media);
        if (mediaEl) left.append(mediaEl);

        const right = document.createElement('div');
        right.className = 'shrink-0 text-right';
        const gross = document.createElement('p');
        gross.className = 'text-sm font-semibold text-sk-text';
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
        currentUser = { id: data.user.id, name: data.user.name, email: data.user.email, is_admin: Boolean(data.user.is_admin) };
        isAdmin = Boolean(data.user.is_admin);
    }
    minPayout = Number(data.min_payout || 50000);
    payoutFee = Number(data.payout_admin_fee || 2500);
    document.getElementById('donateUrl').value = creatorInfo.donate_url;
    document.getElementById('overviewDonateUrl').textContent = creatorInfo.donate_url;
    const overviewOpenBtn = document.getElementById('overviewOpenDonateBtn');
    if (overviewOpenBtn) overviewOpenBtn.href = creatorInfo.donate_url;
    document.getElementById('overlayUrl').value = creatorInfo.overlay_url;
    loadCreatorAnalytics(currentAnalyticsDays);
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
    populateProfileForm();
    populateSettingsForm();
}

async function loadDonations(page = donationPage, opts = {}) {
    if (donationsLoading) return;
    donationsLoading = true;
    if (!opts.silent) setDonationViewState('loading');
    try {
        const params = new URLSearchParams({ page: String(Math.max(1, Number(page) || 1)) });
        if (donationFilters.status) params.set('status', donationFilters.status);
        if (donationFilters.date) params.set('date', donationFilters.date);
        const data = await api(`creator/donations?${params.toString()}`);
        const rows = Array.isArray(data.data) ? data.data : [];
        donationPage = Number(data.current_page || 1);

        // Background refresh: leave the table alone (and any playing audio) unless something changed.
        const snapshot = JSON.stringify([rows.map((x) => [x.id, x.status]), data.summary]);
        const changed = snapshot !== donationSnapshot;
        donationSnapshot = snapshot;
        if (opts.silent) {
            if (!changed) return;
            loadWallet(walletPage, { notifyError: false });
        }

        setOverlayUrls(data.overlay_url || document.getElementById('overlayUrl').value);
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
        if (!rows.length) { tbody.replaceChildren(); setDonationViewState('empty'); return; }

        tbody.replaceChildren(...rows.map((x) => {
            const tr = document.createElement('tr');
            tr.className = 'align-top transition hover:bg-sk-elevated/40';
            const tdDate = document.createElement('td');
            tdDate.className = 'whitespace-nowrap px-4 py-3 text-xs text-sk-secondary';
            tdDate.textContent = fmtDate(x.created_at);
            const tdName = document.createElement('td');
            tdName.className = 'px-4 py-3 font-medium text-sk-text';
            tdName.textContent = x.donor_name || '-';
            const tdMsg = document.createElement('td');
            tdMsg.className = 'min-w-[220px] max-w-md px-4 py-3 text-sk-secondary';
            const msgText = document.createElement('p');
            msgText.textContent = x.message || (x.media?.type && x.media.type !== 'text' ? '' : '-');
            if (msgText.textContent) tdMsg.append(msgText);
            const mediaEl = renderMediaBlock(x.media);
            if (mediaEl) tdMsg.append(mediaEl);
            const tdGross = document.createElement('td');
            tdGross.className = 'whitespace-nowrap px-4 py-3 font-semibold text-sk-text';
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
                const replayBtn = document.createElement('button');
                replayBtn.type = 'button';
                replayBtn.className = 'sk-btn sk-btn-secondary px-2.5 py-1 text-xs';
                replayBtn.textContent = 'Replay';
                replayBtn.onclick = async () => {
                    replayBtn.disabled = true;
                    try {
                        await api(`creator/overlay/replay/${x.id}`, { method: 'POST' });
                        notify('Alert berhasil dikirim ulang ke overlay.', 'success');
                    } catch (err) {
                        notify(err.message, 'error');
                    } finally { replayBtn.disabled = false; }
                };
                tdAct.append(replayBtn);
            } else { tdAct.textContent = '-'; }
            tr.append(tdDate, tdName, tdMsg, tdGross, tdStatus, tdAct);
            return tr;
        }));
        renderPaginator('donation', data, loadDonations, false);
        setDonationViewState('ready');
    } catch (err) {
        if (!opts.silent) setDonationViewState('error', err.status ? `HTTP ${err.status}: ${err.message}` : err.message);
    } finally { donationsLoading = false; }
}

function setDonationViewState(state, errorMessage = '') {
    document.getElementById('donationsLoading').hidden = state !== 'loading';
    document.getElementById('donationsError').hidden = state !== 'error';
    document.getElementById('donationsEmpty').hidden = state !== 'empty';
    document.getElementById('donationsTable').hidden = state !== 'ready';
    document.getElementById('donationPagination').hidden = state !== 'ready';
    if (state === 'error') document.getElementById('donationsErrorText').textContent = errorMessage;
}

function setPayoutViewState(state, errorMessage = '') {
    document.getElementById('payoutsLoading').hidden = state !== 'loading';
    document.getElementById('payoutsError').hidden = state !== 'error';
    document.getElementById('payoutsEmpty').hidden = state !== 'empty';
    document.getElementById('payoutsTable').hidden = state !== 'ready';
    document.getElementById('payoutPagination').hidden = state !== 'ready';
    if (state === 'error') document.getElementById('payoutsErrorText').textContent = errorMessage;
}

function renderPaginator(prefix, paginator, onPage, isLoading) {
    const current = Number(paginator.current_page || 1);
    const last = Math.max(1, Number(paginator.last_page || 1));
    const total = Number(paginator.total ?? 0);
    const from = paginator.from ?? (total ? 1 : 0);
    const to = paginator.to ?? total;
    document.getElementById(prefix + 'PageInfo').textContent = `Menampilkan ${from}–${to} dari ${total} data • Halaman ${current} dari ${last}`;
    const buttons = document.getElementById(prefix + 'PageButtons');
    const makeBtn = (label, page, disabled, active = false) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = label;
        b.disabled = disabled || isLoading;
        b.className = 'sk-btn px-2.5 py-1 text-xs ' + (active ? 'sk-btn-primary' : 'sk-btn-secondary');
        b.onclick = () => onPage(page);
        return b;
    };
    const pages = new Set([1, last]);
    for (let p = Math.max(1, current - 1); p <= Math.min(last, current + 1); p++) pages.add(p);
    const sorted = [...pages].sort((a, b) => a - b);
    const items = [makeBtn('‹', current - 1, current <= 1)];
    let prev = 0;
    sorted.forEach((p) => {
        if (prev && p - prev > 1) {
            const g = document.createElement('span');
            g.className = 'px-1 text-xs text-sk-muted';
            g.textContent = '…';
            items.push(g);
        }
        items.push(makeBtn(String(p), p, false, p === current));
        prev = p;
    });
    items.push(makeBtn('›', current + 1, current >= last));
    buttons.replaceChildren(...items);
}

function maskAccountNumber(value) {
    const a = String(value || '');
    if (!a) return '-';
    return a.length > 4 ? `${'•'.repeat(Math.min(a.length - 4, 12))}${a.slice(-4)}` : a;
}

function ledgerTypeLabel(entry) {
    const ref = String(entry.reference_type || '').toLowerCase();
    const dir = String(entry.direction || '').toLowerCase();
    if (ref === 'donation') return dir === 'credit' ? 'Donasi Masuk' : 'Reversal Donasi';
    if (ref === 'payout') return dir === 'credit' ? 'Pengembalian Payout' : 'Penarikan Payout';
    if (ref === 'adjustment') return dir === 'credit' ? 'Penyesuaian Kredit' : 'Penyesuaian Debit';
    return dir === 'credit' ? 'Kredit' : 'Debit';
}

function setWalletViewState(state, errMsg = '') {
    document.getElementById('walletLedgerLoading').hidden = state !== 'loading';
    document.getElementById('walletLedgerError').hidden = state !== 'error';
    document.getElementById('walletLedgerEmpty').hidden = state !== 'empty';
    const wrap = document.getElementById('walletLedgerTableWrap');
    wrap.classList.toggle('md:block', state === 'ready');
    wrap.classList.add('hidden');
    document.getElementById('ledgerCards').hidden = state !== 'ready';
    document.getElementById('walletPagination').hidden = state !== 'ready';
    if (state === 'error') document.getElementById('walletLedgerErrorText').textContent = errMsg;
}

function updateWalletPaginationButtons() {
    document.getElementById('walletPrevBtn').disabled = walletLoading || walletPage <= 1 || !walletPrevUrl;
    document.getElementById('walletNextBtn').disabled = walletLoading || walletPage >= walletLastPage || !walletNextUrl;
    document.getElementById('walletRefreshBtn').disabled = walletLoading;
}

async function loadWallet(page = walletPage, opts = {}) {
    walletLoading = true;
    updateWalletPaginationButtons();
    setWalletViewState('loading');
    try {
        const data = await api(`creator/wallet?page=${encodeURIComponent(String(Math.max(1, Number(page) || 1)))}`);
        document.getElementById('statBalance').textContent = fmtRp(data.balance);
        document.getElementById('walletBalanceSummary').textContent = fmtRp(data.balance);
        document.getElementById('payoutAvailableBalance').textContent = `Saldo wallet tersedia: ${fmtRp(data.balance)}. Liability tidak termasuk saldo payout.`;
        document.getElementById('statLiability').textContent = fmtRp(data.liability_balance);
        document.getElementById('walletLiabilitySummary').textContent = fmtRp(data.liability_balance);
        document.getElementById('statPendingPayout').textContent = fmtRp(data.pending_payout_total);
        document.getElementById('walletPendingPayoutSummary').textContent = fmtRp(data.pending_payout_total);

        const c = data.consistency || {};
        const ok = Boolean(c.consistent);
        const cb = document.getElementById('consistencyBadge');
        cb.textContent = ok ? 'Konsisten' : 'Tidak Konsisten';
        cb.className = 'inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold ' + (ok ? 'border-emerald-500/40 bg-emerald-500/12 text-emerald-300' : 'border-sk-danger/55 bg-sk-red/18 text-[#FF8A93]');
        document.getElementById('walletConsistencyAlert').hidden = ok;
        document.getElementById('walletCredits').textContent = fmtRp(c.credits);
        document.getElementById('walletDebits').textContent = fmtRp(c.debits);
        document.getElementById('walletComputedBalance').textContent = fmtRp(c.computed_balance);
        document.getElementById('walletLedgerBalance').textContent = fmtRp(c.ledger_balance);

        const lc = data.liability_consistency || {};
        const lok = Boolean(lc.consistent);
        const lcb = document.getElementById('liabilityConsistencyBadge');
        lcb.textContent = lok ? 'Konsisten' : 'Tidak Konsisten';
        lcb.className = 'inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold ' + (lok ? 'border-sk-pending/40 bg-sk-pending/12 text-[#FDE047]' : 'border-sk-danger/55 bg-sk-red/18 text-[#FF8A93]');
        document.getElementById('liabilityConsistencyAlert').hidden = lok;
        document.getElementById('liabilityIncreases').textContent = fmtRp(lc.increases);
        document.getElementById('liabilityDecreases').textContent = fmtRp(lc.decreases);
        document.getElementById('liabilityComputedBalance').textContent = fmtRp(lc.computed_liability);
        document.getElementById('liabilityLedgerBalance').textContent = fmtRp(lc.ledger_liability);

        const pg = data.ledgers || {};
        const rows = Array.isArray(pg.data) ? pg.data : [];
        walletPage = Number(pg.current_page || 1);
        walletLastPage = Number(pg.last_page || 1);
        walletPrevUrl = pg.prev_page_url || null;
        walletNextUrl = pg.next_page_url || null;
        const total = Number(pg.total ?? rows.length);
        document.getElementById('walletLedgerTotal').textContent = `${total} transaksi`;

        if (!rows.length) {
            document.getElementById('ledgerRows').replaceChildren();
            document.getElementById('ledgerCards').replaceChildren();
            setWalletViewState('empty');
        } else {
            document.getElementById('ledgerRows').replaceChildren(...rows.map((x) => {
                const isCredit = x.direction === 'credit';
                const tr = document.createElement('tr');
                tr.className = 'transition hover:bg-sk-elevated/40';
                const c1 = document.createElement('td'); c1.className = 'whitespace-nowrap px-4 py-3 text-xs text-sk-secondary'; c1.textContent = fmtDateTime(x.created_at);
                const c2 = document.createElement('td'); c2.className = 'px-4 py-3';
                const b = document.createElement('span'); b.className = 'inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ' + (isCredit ? 'border-emerald-500/40 bg-emerald-500/12 text-emerald-300' : 'border-sk-danger/45 bg-sk-red/18 text-[#FF8A93]'); b.textContent = ledgerTypeLabel(x);
                const d = document.createElement('p'); d.className = 'mt-1 max-w-[240px] truncate text-xs text-sk-secondary'; d.textContent = x.description || '-';
                c2.append(b, d);
                const c3 = document.createElement('td'); c3.className = 'px-4 py-3 text-xs'; c3.textContent = `${x.reference_type || '-'}${x.reference_id ? ' #' + x.reference_id : ''}`;
                const c4 = document.createElement('td'); c4.className = 'whitespace-nowrap px-4 py-3 text-right text-sm font-semibold ' + (isCredit ? 'text-emerald-400' : 'text-sk-muted'); c4.textContent = isCredit ? '+' + fmtRp(x.amount) : '-';
                const c5 = document.createElement('td'); c5.className = 'whitespace-nowrap px-4 py-3 text-right text-sm font-semibold ' + (!isCredit ? 'text-[#FF8A93]' : 'text-sk-muted'); c5.textContent = !isCredit ? '-' + fmtRp(x.amount) : '-';
                const c6 = document.createElement('td'); c6.className = 'whitespace-nowrap px-4 py-3 text-right text-sm font-semibold text-sk-text'; c6.textContent = fmtRp(x.balance_after);
                tr.append(c1, c2, c3, c4, c5, c6);
                return tr;
            }));
            document.getElementById('ledgerCards').replaceChildren(...rows.map((x) => {
                const isCredit = x.direction === 'credit';
                const card = document.createElement('article');
                card.className = 'space-y-2 px-4 py-4 text-xs';
                const top = document.createElement('div'); top.className = 'flex items-center justify-between gap-2';
                const badge = document.createElement('span'); badge.className = 'font-semibold ' + (isCredit ? 'text-emerald-400' : 'text-[#FF8A93]'); badge.textContent = ledgerTypeLabel(x);
                const amt = document.createElement('span'); amt.className = 'font-bold ' + (isCredit ? 'text-emerald-400' : 'text-[#FF8A93]'); amt.textContent = (isCredit ? '+' : '-') + fmtRp(x.amount);
                top.append(badge, amt);
                const desc = document.createElement('p'); desc.className = 'text-sk-secondary'; desc.textContent = x.description || '-';
                const bot = document.createElement('div'); bot.className = 'flex justify-between text-sk-muted';
                bot.append(document.createTextNode(fmtDateTime(x.created_at)), document.createTextNode('Saldo: ' + fmtRp(x.balance_after)));
                card.append(top, desc, bot);
                return card;
            }));
            document.getElementById('walletPageInfo').textContent = `Menampilkan ${pg.from ?? 1}–${pg.to ?? rows.length} dari ${total} transaksi • Halaman ${walletPage} dari ${walletLastPage}`;
            setWalletViewState('ready');
        }
        if (opts.notifySuccess) notify('Data wallet & liability berhasil diperbarui.', 'success');
    } catch (err) {
        setWalletViewState('error', err.message);
        if (opts.notifyError !== false) notify(err.message, 'error');
    } finally { walletLoading = false; updateWalletPaginationButtons(); }
}

async function loadPayouts(page = payoutPage) {
    if (payoutsLoading) return;
    payoutsLoading = true;
    setPayoutViewState('loading');
    try {
        const data = await api(`creator/payouts?page=${encodeURIComponent(String(Math.max(1, Number(page) || 1)))}`);
        const pg = data.data || {};
        const rows = Array.isArray(pg.data) ? pg.data : [];
        payoutPage = Number(pg.current_page || 1);
        if (data.banks) payoutBanks = data.banks;
        const tbody = document.getElementById('payoutRows');
        if (!rows.length) { tbody.replaceChildren(); setPayoutViewState('empty'); return; }
        tbody.replaceChildren(...rows.map((x) => {
            const tr = document.createElement('tr'); tr.className = 'transition hover:bg-sk-elevated/40';
            const cells = [
                fmtDateTime(x.created_at),
                `${payoutBanks[x.bank_code] || String(x.bank_code || '').toUpperCase()} • ${maskAccountNumber(x.account_number)}`,
                fmtRp(x.amount),
                x.admin_fee != null ? fmtRp(x.admin_fee) : '-',
                x.net_amount != null ? fmtRp(x.net_amount) : '-',
            ];
            cells.forEach((txt, i) => {
                const td = document.createElement('td');
                td.className = 'whitespace-nowrap px-4 py-3 ' + (i === 2 ? 'font-semibold text-sk-text' : 'text-xs text-sk-secondary');
                td.textContent = txt;
                tr.append(td);
            });
            const tdSt = document.createElement('td'); tdSt.className = 'px-4 py-3';
            const p = document.createElement('span'); p.className = statusBadgeClass(x.status); p.textContent = statusLabel(x.status); tdSt.append(p);
            const tdRef = document.createElement('td'); tdRef.className = 'px-4 py-3 text-xs text-sk-secondary'; tdRef.textContent = x.transfer_reference || x.rejection_reason || '-';
            tr.append(tdSt, tdRef);
            return tr;
        }));
        renderPaginator('payout', pg, loadPayouts, false);
        setPayoutViewState('ready');
    } catch (err) { setPayoutViewState('error', err.message); }
    finally { payoutsLoading = false; }
}

function setAdminPayoutViewState(state, errMsg = '') {
    document.getElementById('adminPayoutLoading').hidden = state !== 'loading';
    document.getElementById('adminPayoutError').hidden = state !== 'error';
    document.getElementById('adminPayoutEmpty').hidden = state !== 'empty';
    document.getElementById('adminPayoutTable').hidden = state !== 'ready';
    document.getElementById('adminPayoutPagination').hidden = state !== 'ready';
    if (state === 'error') document.getElementById('adminPayoutErrorText').textContent = errMsg;
}

async function loadAdminPayouts(page = adminPayoutPage) {
    if (!isAdmin || adminPayoutLoading) return;
    adminPayoutLoading = true;
    setAdminPayoutViewState('loading');
    try {
        const params = new URLSearchParams({ page: String(Math.max(1, Number(page) || 1)) });
        if (adminPayoutFilter) params.set('status', adminPayoutFilter);
        const pg = await api(`admin/payouts?${params.toString()}`);
        const rows = Array.isArray(pg.data) ? pg.data : [];
        adminPayoutPage = Number(pg.current_page || 1);
        const tbody = document.getElementById('adminPayoutRows');
        if (!rows.length) { tbody.replaceChildren(); setAdminPayoutViewState('empty'); return; }
        tbody.replaceChildren(...rows.map((x) => {
            const tr = document.createElement('tr'); tr.className = 'transition hover:bg-sk-elevated/40';
            const addTd = (txt, cls = 'px-4 py-3 text-xs text-sk-secondary') => {
                const td = document.createElement('td'); td.className = cls; td.textContent = txt; tr.append(td);
            };
            addTd(x.creator?.display_name ? `${x.creator.display_name} (@${x.creator.username})` : `Creator #${x.creator_id}`, 'px-4 py-3 text-xs text-sk-text');
            addTd(fmtDateTime(x.created_at), 'whitespace-nowrap px-4 py-3 text-xs text-sk-secondary');
            addTd(`${String(x.bank_code || '').toUpperCase()} • ${maskAccountNumber(x.account_number)}`, 'whitespace-nowrap px-4 py-3 text-xs text-sk-secondary');
            addTd(x.account_holder || '-', 'px-4 py-3 text-xs text-sk-text');
            addTd(fmtRp(x.amount), 'whitespace-nowrap px-4 py-3 font-semibold text-sk-text');
            addTd(x.admin_fee != null ? fmtRp(x.admin_fee) : '-', 'whitespace-nowrap px-4 py-3 text-xs text-sk-secondary');
            const tdSt = document.createElement('td'); tdSt.className = 'px-4 py-3';
            const badge = document.createElement('span'); badge.className = statusBadgeClass(x.status); badge.textContent = statusLabel(x.status); tdSt.append(badge); tr.append(tdSt);
            addTd(x.transfer_reference || x.rejection_reason || '-');
            const tdAct = document.createElement('td'); tdAct.className = 'px-4 py-3';
            const grp = document.createElement('div'); grp.className = 'flex min-w-[160px] flex-wrap gap-1.5';
            const mk = (lbl, act, v) => {
                const b = document.createElement('button'); b.type = 'button'; b.className = `sk-btn sk-btn-${v} px-2.5 py-1 text-xs`; b.textContent = lbl;
                b.onclick = () => openAdminPayoutAction(act, x); return b;
            };
            if (x.status === 'requested') grp.append(mk('Approve', 'approve', 'secondary'), mk('Reject', 'reject', 'danger'));
            else if (x.status === 'approved') grp.append(mk('Mark Paid', 'pay', 'primary'), mk('Reject', 'reject', 'danger'));
            else grp.textContent = '-';
            tdAct.append(grp); tr.append(tdAct);
            return tr;
        }));
        renderPaginator('adminPayout', pg, loadAdminPayouts, false);
        setAdminPayoutViewState('ready');
    } catch (err) { setAdminPayoutViewState('error', err.message); }
    finally { adminPayoutLoading = false; }
}

function openAdminPayoutAction(action, payout) {
    activeAdminPayoutAction = { action, id: payout.id };
    const labels = { approve: 'Setujui payout', pay: 'Tandai payout telah dibayar', reject: 'Tolak payout' };
    document.getElementById('adminPayoutActionSummary').textContent = `${labels[action]} untuk ${payout.creator?.display_name || `Creator #${payout.creator_id}`} sebesar ${fmtRp(payout.amount)}?`;
    document.getElementById('adminTransferReferenceField').hidden = action !== 'pay';
    document.getElementById('adminRejectReasonField').hidden = action !== 'reject';
    document.getElementById('adminTransferReference').required = action === 'pay';
    document.getElementById('adminRejectReason').required = action === 'reject';
    document.getElementById('adminTransferReference').value = '';
    document.getElementById('adminRejectReason').value = '';
    const confirm = document.getElementById('adminPayoutActionConfirm');
    confirm.textContent = action === 'approve' ? 'Setujui Payout' : action === 'pay' ? 'Konfirmasi Dibayar' : 'Tolak Payout';
    confirm.className = 'sk-btn px-4 py-2 text-sm ' + (action === 'reject' ? 'sk-btn-danger' : 'sk-btn-primary');
    window.TipPinguUI?.openModal('adminPayoutActionModal');
}

async function submitAdminPayoutAction(e) {
    e.preventDefault();
    if (!activeAdminPayoutAction || adminPayoutActionSubmitting) return;
    const { action, id } = activeAdminPayoutAction;
    const payload = action === 'pay'
        ? { transfer_reference: document.getElementById('adminTransferReference').value.trim() }
        : action === 'reject' ? { reason: document.getElementById('adminRejectReason').value.trim() } : {};
    adminPayoutActionSubmitting = true;
    try {
        const res = await api(`admin/payouts/${id}/${action}`, { method: 'POST', body: JSON.stringify(payload) });
        window.TipPinguUI?.closeModal('adminPayoutActionModal');
        activeAdminPayoutAction = null;
        notify(res.message || 'Aksi payout berhasil.', 'success');
        await loadAdminPayouts(adminPayoutPage);
    } catch (err) { notify(err.message, 'error'); }
    finally { adminPayoutActionSubmitting = false; }
}

// ==========================================
// CUSTOMER SERVICE (USER & ADMIN)
// ==========================================
function renderChatMessages(container, messages, viewerRole) {
    container.replaceChildren(...(messages || []).map((m) => {
        const isMe = m.sender_role === viewerRole;
        const row = document.createElement('div');
        row.className = 'flex ' + (isMe ? 'justify-end' : 'justify-start');

        const bubble = document.createElement('div');
        bubble.className = 'max-w-[85%] rounded-2xl border px-3.5 py-2.5 text-sm shadow-sm ' + (
            isMe
                ? 'border-sk-red-bright/45 bg-gradient-to-br from-[#2B0C0E] to-[#1A0D0E] text-sk-text'
                : 'border-sk-border bg-sk-card text-sk-text'
        );

        const sender = document.createElement('div');
        sender.className = 'mb-1 flex items-center gap-2 text-[11px] font-semibold ' + (isMe ? 'text-[#FF8A93]' : 'text-sk-secondary');
        sender.textContent = m.sender_name + (m.sender_role === 'admin' ? ' • CS' : '');
        bubble.append(sender);

        if (m.body) {
            const p = document.createElement('p');
            p.className = 'whitespace-pre-wrap break-words text-sm leading-relaxed';
            p.textContent = m.body;
            bubble.append(p);
        }

        const mediaEl = renderMediaBlock({
            type: m.message_type,
            video_url: m.video_url,
            video_provider: m.video_provider,
            video_embed_url: m.video_embed_url,
            media: m.media,
        });
        if (mediaEl) bubble.append(mediaEl);

        const meta = document.createElement('div');
        meta.className = 'mt-1.5 flex items-center justify-end gap-2 text-[10px] text-sk-muted';
        meta.append(document.createTextNode(fmtDateTime(m.created_at)));
        if (isMe) {
            const st = document.createElement('span');
            st.className = m.read_at ? 'text-emerald-400' : 'text-sk-muted';
            st.textContent = m.read_at ? '• Dibaca' : '• Terkirim';
            meta.append(st);
        }
        bubble.append(meta);
        row.append(bubble);
        return row;
    }));
    container.scrollTop = container.scrollHeight;
}

async function loadCsTickets() {
    try {
        const res = await api('cs/tickets');
        const rows = Array.isArray(res.data) ? res.data : [];
        const list = document.getElementById('csTicketList');
        const empty = document.getElementById('csTicketEmpty');
        if (!rows.length) { list.replaceChildren(); empty.hidden = false; return; }
        empty.hidden = true;
        list.replaceChildren(...rows.map((t) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'block w-full px-4 py-3 text-left transition hover:bg-sk-elevated/60 ' + (activeCsTicketId === t.id ? 'bg-sk-red/12 border-l-2 border-sk-red-bright' : '');
            const top = document.createElement('div');
            top.className = 'flex items-center justify-between gap-2';
            const code = document.createElement('span'); code.className = 'font-mono text-[10px] text-sk-muted'; code.textContent = t.ticket_code;
            const st = document.createElement('span'); st.className = statusBadgeClass(t.status); st.textContent = statusLabel(t.status);
            top.append(code, st);
            const subj = document.createElement('p'); subj.className = 'mt-1 truncate text-sm font-semibold text-sk-text'; subj.textContent = t.subject;
            const sub = document.createElement('div'); sub.className = 'mt-1 flex items-center justify-between text-[11px] text-sk-muted';
            sub.append(document.createTextNode(t.category || 'umum'), document.createTextNode(fmtDateTime(t.last_message_at)));
            btn.append(top, subj, sub);
            btn.onclick = () => openCsTicket(t.id);
            return btn;
        }));
    } catch (err) { notify(err.message, 'error'); }
}

async function openCsTicket(id) {
    activeCsTicketId = id;
    try {
        const res = await api(`cs/tickets/${id}`);
        document.getElementById('csThreadPlaceholder').hidden = true;
        document.getElementById('csThreadWrap').hidden = false;
        document.getElementById('csThreadCode').textContent = res.ticket.ticket_code;
        document.getElementById('csThreadSubject').textContent = res.ticket.subject;
        document.getElementById('csThreadCategory').textContent = res.ticket.category;
        const st = document.getElementById('csThreadStatus');
        st.className = statusBadgeClass(res.ticket.status);
        st.textContent = statusLabel(res.ticket.status);
        renderChatMessages(document.getElementById('csMessages'), res.messages, 'user');
        loadCsTickets();
    } catch (err) { notify(err.message, 'error'); }
}

async function loadAdminCsTickets() {
    if (!isAdmin) return;
    try {
        const status = document.getElementById('adminCsFilterStatus').value;
        const qs = status ? `?status=${encodeURIComponent(status)}` : '';
        const res = await api('admin/cs/tickets' + qs);
        const rows = Array.isArray(res.data) ? res.data : [];
        const list = document.getElementById('adminCsTicketList');
        const empty = document.getElementById('adminCsTicketEmpty');
        if (!rows.length) { list.replaceChildren(); empty.hidden = false; return; }
        empty.hidden = true;
        list.replaceChildren(...rows.map((t) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'block w-full px-4 py-3 text-left transition hover:bg-sk-elevated/60 ' + (activeAdminCsTicketId === t.id ? 'bg-sk-red/12 border-l-2 border-sk-red-bright' : '');
            const top = document.createElement('div'); top.className = 'flex items-center justify-between gap-2';
            const usr = document.createElement('span'); usr.className = 'text-[11px] font-medium text-[#FF8A93]'; usr.textContent = t.user?.name || `User #${t.user_id}`;
            const st = document.createElement('span'); st.className = statusBadgeClass(t.status); st.textContent = statusLabel(t.status);
            top.append(usr, st);
            const subj = document.createElement('p'); subj.className = 'mt-1 truncate text-sm font-semibold text-sk-text'; subj.textContent = t.subject;
            const sub = document.createElement('div'); sub.className = 'mt-1 flex items-center justify-between text-[11px] text-sk-muted';
            sub.append(document.createTextNode(`${t.ticket_code} • ${t.category}`), document.createTextNode(fmtDateTime(t.last_message_at)));
            btn.append(top, subj, sub);
            btn.onclick = () => openAdminCsTicket(t.id);
            return btn;
        }));
    } catch (err) { notify(err.message, 'error'); }
}

async function openAdminCsTicket(id) {
    activeAdminCsTicketId = id;
    try {
        const res = await api(`cs/tickets/${id}`);
        document.getElementById('adminCsPlaceholder').hidden = true;
        document.getElementById('adminCsThreadWrap').hidden = false;
        document.getElementById('adminCsCode').textContent = res.ticket.ticket_code;
        document.getElementById('adminCsUserEmail').textContent = res.ticket.user_email || '';
        document.getElementById('adminCsSubject').textContent = res.ticket.subject;
        document.getElementById('adminCsStatusSelect').value = res.ticket.status;
        renderChatMessages(document.getElementById('adminCsMessages'), res.messages, 'admin');
        loadAdminCsTickets();
    } catch (err) { notify(err.message, 'error'); }
}

// ==========================================
// PROFILE & SETTINGS
// ==========================================
function populateProfileForm() {
    if (!currentUser) return;
    const display = creatorInfo?.display_name || currentUser.name || '';
    const avatarFallback = document.getElementById('profileAvatar');
    const avatarImg = document.getElementById('profileAvatarImg');
    const avatarUploadWrap = document.getElementById('profileAvatarUploadWrap');
    if (avatarFallback) avatarFallback.textContent = display.charAt(0).toUpperCase() || '?';
    if (avatarImg && avatarFallback) {
        const photoUrl = creatorInfo?.avatar_url || currentUser?.profile_photo_url || null;
        if (photoUrl) {
            avatarImg.onerror = () => {
                avatarImg.hidden = true;
                avatarFallback.hidden = false;
            };
            avatarImg.src = photoUrl;
            avatarImg.hidden = false;
            avatarFallback.hidden = true;
        } else {
            avatarImg.hidden = true;
            avatarFallback.hidden = false;
        }
    }
    if (avatarUploadWrap) avatarUploadWrap.hidden = false;
    document.getElementById('profileCardName').textContent = display;
    document.getElementById('profileCardEmail').textContent = currentUser.email || '-';
    const roleLabel = isAdmin ? (hasCreator ? 'Admin & Kreator' : 'Administrator') : (hasCreator ? 'Kreator' : 'User / Pendukung');
    document.getElementById('profileCardRole').textContent = roleLabel;
    document.getElementById('profileCardUsername').textContent = creatorInfo ? `@${creatorInfo.username}` : 'Tanpa profil kreator';
    document.getElementById('profName').value = currentUser.name || '';
    document.getElementById('profEmail').value = currentUser.email || '';
    document.getElementById('profDisplayWrap').hidden = !hasCreator;
    const roleDesc = document.getElementById('profileRoleDesc');
    if (roleDesc) roleDesc.textContent = `Peran aktif: ${roleLabel}`;
    const donateWrap = document.getElementById('profileDonateUrlWrap');
    const donateInput = document.getElementById('profileDonateUrl');
    if (donateWrap && donateInput) {
        donateWrap.hidden = !hasCreator || !creatorInfo?.donate_url;
        donateInput.value = creatorInfo?.donate_url || '';
    }
    if (hasCreator && creatorInfo) {
        document.getElementById('profDisplayName').value = creatorInfo.display_name || '';
    }
}

function populateSettingsForm() {
    const card = document.getElementById('settingsCreatorCard');
    const noCard = document.getElementById('settingsNoCreatorCard');
    const isCreatorActive = hasCreator && Boolean(creatorInfo);
    if (card) card.hidden = !isCreatorActive;
    if (noCard) noCard.hidden = isCreatorActive;
    if (!isCreatorActive) return;
    document.getElementById('setMinAmount').value = creatorInfo.min_amount;
    const msEn = document.getElementById('setMediashareEnabled');
    if (msEn) msEn.checked = creatorInfo.mediashare_enabled !== false;
    const rateEl = document.getElementById('setMediashareRate');
    if (rateEl) rateEl.value = creatorInfo.mediashare_rate_per_second ?? 56;
    const msMin = document.getElementById('setMediashareMinAmount');
    if (msMin) msMin.value = creatorInfo.mediashare_min_amount ?? 10000;
    const musEn = document.getElementById('setMusicEnabled');
    if (musEn) musEn.checked = creatorInfo.music_enabled !== false;
    const musicEl = document.getElementById('setMusicPrice');
    if (musicEl) musicEl.value = creatorInfo.music_price ?? 20000;
    const musMax = document.getElementById('setMusicMaxDuration');
    if (musMax) musMax.value = creatorInfo.music_max_duration_seconds ?? 360;
    updateMediaPricingPreviews();
    document.getElementById('setMaxMsg').value = creatorInfo.max_message_length;
    document.getElementById('setFeeBearer').value = creatorInfo.fee_bearer || 'creator';
    document.getElementById('setTtsEnabled').checked = Boolean(creatorInfo.tts_enabled);
    const bankEl = document.getElementById('setDefaultBank');
    if (bankEl) bankEl.value = creatorInfo.default_bank_code || '';
    const accEl = document.getElementById('setDefaultAccountNumber');
    if (accEl) accEl.value = creatorInfo.default_account_number || '';
    const holderEl = document.getElementById('setDefaultAccountHolder');
    if (holderEl) holderEl.value = creatorInfo.default_account_holder || '';
    const autoEl = document.getElementById('setAutoPayout');
    if (autoEl) autoEl.checked = creatorInfo.auto_payout_enabled !== false;

    // Pre-fill payout form from saved default bank/e-wallet if empty
    const pBank = document.getElementById('bankCode');
    const pAcc = document.getElementById('accountNumber');
    const pHolder = document.getElementById('accountHolder');
    if (pBank && !pBank.value && creatorInfo.default_bank_code) pBank.value = creatorInfo.default_bank_code;
    if (pAcc && !pAcc.value && creatorInfo.default_account_number) pAcc.value = creatorInfo.default_account_number;
    if (pHolder && !pHolder.value && creatorInfo.default_account_holder) pHolder.value = creatorInfo.default_account_holder;
}

// ==========================================
// SESSION & BOOTSTRAP
// ==========================================
function updatePayoutCalc() {
    const amt = Math.max(0, Math.floor(Number(document.getElementById('payoutAmount').value || 0)));
    document.getElementById('payoutCalcText').textContent = amt > 0
        ? `Estimasi saldo terpotong: ${fmtRp(amt + payoutFee)} (termasuk biaya admin ${fmtRp(payoutFee)})` : '';
}
function resetPayoutIdempotency() { payoutIdemKey = null; payoutIdemPayload = null; }
function createPayoutIdempotencyKey() {
    if (window.crypto?.randomUUID) return window.crypto.randomUUID();
    const bytes = window.crypto.getRandomValues(new Uint8Array(16));
    return 'pay-' + Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
}

async function enterDashboard(knownAuth = null) {
    if (knownAuth) {
        isAdmin = Boolean(knownAuth.is_admin);
        hasCreator = Boolean(knownAuth.has_creator);
        if (knownAuth.user) currentUser = knownAuth.user;
    } else {
        const user = await api('user');
        currentUser = { id: user.id, name: user.name, email: user.email, is_admin: Boolean(user.is_admin) };
        isAdmin = Boolean(user.is_admin);
        hasCreator = sessionStorage.getItem(CREATOR_FLAG_KEY) !== '0';
    }

    if (isAdmin && !hasCreator) {
        document.getElementById('authSection').hidden = true;
        document.getElementById('noCreatorSection').hidden = true;
        document.getElementById('appSection').hidden = false;
        document.getElementById('headerActions').hidden = false;
        document.getElementById('adminOnlyNotice').hidden = false;
        updateNavbarProfile();
        applyNavVisibility();
        switchTab(['admin-cs', 'profile', 'settings'].includes(INITIAL_TAB) ? INITIAL_TAB : 'admin-payouts');
        return;
    }

    if (!isAdmin && !hasCreator) {
        document.getElementById('authSection').hidden = true;
        document.getElementById('appSection').hidden = true;
        document.getElementById('noCreatorSection').hidden = false;
        document.getElementById('headerActions').hidden = false;
        updateNavbarProfile();
        applyNavVisibility();
        return;
    }

    try { await loadMe(); }
    catch (err) {
        if (err.status === 403) {
            hasCreator = false;
            sessionStorage.setItem(CREATOR_FLAG_KEY, '0');
            return enterDashboard({ is_admin: isAdmin, has_creator: false, user: currentUser });
        }
        throw err;
    }

    document.getElementById('authSection').hidden = true;
    document.getElementById('noCreatorSection').hidden = true;
    document.getElementById('appSection').hidden = false;
    document.getElementById('headerActions').hidden = false;
    updateNavbarProfile();
    applyNavVisibility();
    switchTab(INITIAL_TAB);
    await Promise.all([loadDonations(), loadWallet(1), loadPayouts()]);
    connectRealtime();
}

// ==========================================
// EVENT BINDINGS
// ==========================================
document.getElementById('tabLoginBtn').onclick = () => {
    document.getElementById('loginForm').hidden = false;
    document.getElementById('registerForm').hidden = true;
    document.getElementById('tabLoginBtn').className = 'sk-btn sk-btn-primary px-3 py-2 text-sm';
    document.getElementById('tabRegisterBtn').className = 'sk-btn sk-btn-ghost px-3 py-2 text-sm';
};
document.getElementById('tabRegisterBtn').onclick = () => {
    document.getElementById('loginForm').hidden = true;
    document.getElementById('registerForm').hidden = false;
    document.getElementById('tabRegisterBtn').className = 'sk-btn sk-btn-primary px-3 py-2 text-sm';
    document.getElementById('tabLoginBtn').className = 'sk-btn sk-btn-ghost px-3 py-2 text-sm';
};

document.querySelectorAll('[data-sk-tab]').forEach((btn) => btn.addEventListener('click', () => switchTab(btn.getAttribute('data-sk-tab'))));
document.querySelectorAll('[data-sk-tab-jump]').forEach((btn) => btn.addEventListener('click', () => switchTab(btn.getAttribute('data-sk-tab-jump'))));

document.getElementById('loginForm').onsubmit = async (e) => {
    e.preventDefault();
    try {
        const data = await api('login', { method: 'POST', body: JSON.stringify(Object.fromEntries(new FormData(e.target))) });
        token = data.token;
        sessionStorage.setItem(TOKEN_KEY, token);
        sessionStorage.setItem(CREATOR_FLAG_KEY, data.creator ? '1' : '0');
        toast.hidden = true;
        let userInfo = null;
        if (!data.creator) {
            const u = await api('user');
            userInfo = { id: u.id, name: u.name, email: u.email, is_admin: Boolean(u.is_admin) };
        }
        await enterDashboard({ is_admin: Boolean(data.is_admin), has_creator: Boolean(data.creator), user: userInfo });
    } catch (err) {
        const captchaFailed = /CAPTCHA|Turnstile|verifikasi keamanan/i.test(err.message || '');
        notify(err.message || (captchaFailed ? 'Verifikasi CAPTCHA gagal. Selesaikan ulang verifikasi.' : 'Login gagal.'), 'error', captchaFailed ? 'captcha-login' : 'login-failed');
        if (window.turnstile) { try { window.resetTurnstile('#turnstile-dash-login'); } catch (_) {} }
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
        await enterDashboard({ is_admin: false, has_creator: true, user: null });
    } catch (err) {
        const captchaFailed = /CAPTCHA|Turnstile|verifikasi keamanan/i.test(err.message || '');
        notify(err.message || (captchaFailed ? 'Verifikasi CAPTCHA gagal. Selesaikan ulang verifikasi.' : 'Registrasi gagal.'), 'error', captchaFailed ? 'captcha-register' : 'register-failed');
        if (window.turnstile) { try { window.resetTurnstile('#turnstile-dash-register'); } catch (_) {} }
    }
};

document.getElementById('logoutBtn').onclick = async () => {
    try { await api('logout', { method: 'POST' }); } catch (_) {}
    clearSession();
    notify('Anda telah keluar.', 'info');
};

document.getElementById('applyDonationFiltersBtn').onclick = () => {
    donationFilters = { status: document.getElementById('filterStatus').value, date: document.getElementById('filterDate').value };
    loadDonations(1);
};
document.getElementById('resetDonationFiltersBtn').onclick = () => {
    document.getElementById('filterStatus').value = '';
    document.getElementById('filterDate').value = '';
    donationFilters = { status: '', date: '' };
    loadDonations(1);
};
document.getElementById('donationsRetryBtn').onclick = () => loadDonations(donationPage);
document.getElementById('payoutRefreshBtn').onclick = () => loadPayouts(payoutPage);
document.getElementById('payoutsRetryBtn').onclick = () => loadPayouts(payoutPage);
document.getElementById('refreshBtn').onclick = () => Promise.all([loadDonations(), loadWallet(walletPage), loadPayouts()]);
document.getElementById('overviewRefreshBtn').onclick = () => Promise.all([loadDonations(), loadWallet(1), loadPayouts()]);
document.getElementById('walletRefreshBtn').onclick = () => loadWallet(walletPage, { notifySuccess: true });
document.getElementById('walletRetryBtn').onclick = () => loadWallet(walletPage);
document.getElementById('walletPrevBtn').onclick = () => walletPage > 1 && loadWallet(walletPage - 1);
document.getElementById('walletNextBtn').onclick = () => walletPage < walletLastPage && loadWallet(walletPage + 1);
document.getElementById('adminRefreshBtn').onclick = () => loadAdminPayouts(adminPayoutPage);
document.getElementById('adminApplyFilterBtn').onclick = () => { adminPayoutFilter = document.getElementById('adminPayoutStatus').value; loadAdminPayouts(1); };
document.getElementById('adminPayoutRetryBtn').onclick = () => loadAdminPayouts(adminPayoutPage);
document.getElementById('adminPayoutActionForm').addEventListener('submit', submitAdminPayoutAction);

document.getElementById('overlaySettingsForm').onsubmit = async (event) => {
    event.preventDefault();
    const button = document.getElementById('saveOverlaySettingsBtn');
    const error = document.getElementById('overlaySettingsError');
    const settings = {
        enabled: document.getElementById('overlayEnabled').checked,
        alert_duration: Number(document.getElementById('overlayDuration').value),
        minimum_amount: Number(document.getElementById('overlayMinimum').value),
        position: document.getElementById('overlayPosition').value,
        theme: document.getElementById('overlayTheme').value,
        font_family: document.getElementById('overlayFont').value,
        text_size: Number(document.getElementById('overlayTextSize').value),
        accent_color: document.getElementById('overlayColor').value,
        animation: document.getElementById('overlayAnimation').value,
        show_name: document.getElementById('overlayShowName').checked,
        show_amount: document.getElementById('overlayShowAmount').checked,
        show_message: document.getElementById('overlayShowMessage').checked,
        sound_enabled: document.getElementById('overlaySoundEnabled').checked,
        volume: Number(document.getElementById('overlayVolume').value),
    };
    button.disabled = true;
    error.hidden = true;
    try {
        const data = await api('creator/overlay/settings', { method: 'PATCH', body: JSON.stringify(settings) });
        fillOverlaySettingsForm(data.settings);
        overlaySettingsLoaded = true;
        refreshOverlayPreview();
        notify(data.message || 'Pengaturan overlay berhasil disimpan.', 'success');
    } catch (err) {
        error.textContent = err.message || 'Pengaturan overlay gagal disimpan.';
        error.hidden = false;
    } finally {
        button.disabled = false;
    }
};

document.getElementById('testOverlayAlertBtn').onclick = async (event) => {
    const button = event.currentTarget;
    button.disabled = true;
    try {
        const data = await api('creator/overlay/test-alert', { method: 'POST' });
        notify(data.message || 'Test alert dikirim.', 'success');
    } catch (err) {
        notify(err.message || 'Test alert gagal dikirim.', 'error');
    } finally {
        button.disabled = false;
    }
};
document.getElementById('refreshOverlayPreviewBtn').onclick = refreshOverlayPreview;

document.getElementById('copyDonateBtn').onclick = async () => {
    try { await navigator.clipboard.writeText(document.getElementById('donateUrl').value); notify('URL donasi disalin.', 'success'); }
    catch (_) { notify('Gagal menyalin URL.', 'error'); }
};
document.getElementById('copyOverlayBtn').onclick = async () => {
    try { await navigator.clipboard.writeText(document.getElementById('overlayUrl').value); notify('URL overlay donasi teks disalin.', 'success'); }
    catch (_) { notify('Gagal menyalin URL.', 'error'); }
};
const copyMediashareBtn = document.getElementById('copyOverlayMediashareBtn');
if (copyMediashareBtn) {
    copyMediashareBtn.onclick = async () => {
        try { await navigator.clipboard.writeText(document.getElementById('overlayMediashareUrl').value); notify('URL overlay mediashare disalin.', 'success'); }
        catch (_) { notify('Gagal menyalin URL.', 'error'); }
    };
}
const copyMusicBtn = document.getElementById('copyOverlayMusicBtn');
if (copyMusicBtn) {
    copyMusicBtn.onclick = async () => {
        try { await navigator.clipboard.writeText(document.getElementById('overlayMusicUrl').value); notify('URL overlay musik YouTube disalin.', 'success'); }
        catch (_) { notify('Gagal menyalin URL.', 'error'); }
    };
}
document.getElementById('skipBtn').onclick = async () => {
    try { await api('creator/overlay/skip', { method: 'POST' }); notify('Perintah skip dikirim.', 'success'); loadControlCenterQueue(); }
    catch (err) { notify(err.message, 'error'); }
};

// ===== DONATION ALERT CONTROL CENTER =====
let ccControlState = { paused: false, muted: false, stopped: false };
let ccClearArmed = false;
let ccClearTimer = null;

function renderControlStateBadges(state) {
    ccControlState = { ...ccControlState, ...(state || {}) };
    const badge = document.getElementById('ccStatusBadge');
    const muteBadge = document.getElementById('ccMuteBadge');
    const muteBtn = document.getElementById('ccMuteToggleBtn');
    if (badge) {
        if (ccControlState.stopped) {
            badge.textContent = 'Dihentikan';
            badge.className = 'inline-flex items-center rounded-full border border-sk-danger/50 bg-sk-red/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#FF8A93]';
        } else if (ccControlState.paused) {
            badge.textContent = 'Dijeda (Paused)';
            badge.className = 'inline-flex items-center rounded-full border border-sk-pending/50 bg-sk-pending/15 px-2.5 py-0.5 text-[11px] font-semibold text-[#FDE047]';
        } else {
            badge.textContent = 'Aktif';
            badge.className = 'inline-flex items-center rounded-full border border-emerald-500/40 bg-emerald-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-300';
        }
    }
    if (muteBadge) muteBadge.hidden = !ccControlState.muted;
    if (muteBtn) muteBtn.textContent = ccControlState.muted ? 'Unmute' : 'Mute';
}

async function loadControlCenterQueue() {
    if (!hasCreator || !token) return;
    try {
        const d = await api('creator/overlay/queue');
        renderControlStateBadges(d.control_state);

        const provWrap = document.getElementById('ccProviderStatus');
        if (provWrap && d.tts_providers) {
            provWrap.replaceChildren(...Object.values(d.tts_providers).map((p) => {
                const span = document.createElement('span');
                span.className = 'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 ' + (p.configured
                    ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-300'
                    : 'border-sk-border bg-sk-bg text-sk-muted');
                span.textContent = `${p.configured ? '●' : '○'} ${p.label}`;
                return span;
            }));
        }

        const activeSum = document.getElementById('ccTtsActiveSummary');
        if (activeSum && d.tts_summary) {
            activeSum.textContent = d.tts_summary.message || '';
            activeSum.className = 'text-[11px] ' + (d.tts_summary.is_neural ? 'text-emerald-300' : 'text-amber-300');
        }

        if (d.tts_settings) {
            const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
            setVal('ccTtsProvider', d.tts_settings.provider || 'auto');
            setVal('ccTtsGender', d.tts_settings.voice_gender || 'female');
            setVal('ccTtsPlayOrder', d.tts_settings.play_order || 'tts_first');
            setVal('ccTtsRate', d.tts_settings.rate ?? 0.96);
            setVal('ccTtsVolume', d.tts_settings.volume ?? 85);
            setVal('ccTtsMaxLen', d.tts_settings.max_length ?? 200);
            const rLabel = document.getElementById('ccTtsRateLabel');
            if (rLabel) rLabel.textContent = Number(d.tts_settings.rate ?? 0.96).toFixed(2);
            const vLabel = document.getElementById('ccTtsVolumeLabel');
            if (vLabel) vLabel.textContent = String(d.tts_settings.volume ?? 85);
        }
        if (d.control_state) {
            const setChk = (id, v) => { const el = document.getElementById(id); if (el) el.checked = Boolean(v); };
            setChk('ccVideoEnabled', d.control_state.video_enabled ?? true);
            setChk('ccAudioEnabled', d.control_state.audio_enabled ?? true);
            setChk('ccImageEnabled', d.control_state.image_enabled ?? true);
            setChk('ccSocialEnabled', d.control_state.social_enabled ?? true);
            setChk('ccShowNoMsg', d.control_state.show_without_message ?? true);
            setChk('ccShowWithMsg', d.control_state.show_with_message ?? true);
        }
        const ttsEn = document.getElementById('ccTtsEnabled');
        if (ttsEn && creatorInfo) ttsEn.checked = Boolean(creatorInfo.tts_enabled);

        const playingBox = document.getElementById('ccPlayingBox');
        if (playingBox) {
            playingBox.replaceChildren();
            if (!d.playing) {
                playingBox.textContent = 'Belum ada alert aktif.';
            } else {
                const title = document.createElement('p');
                title.className = 'font-semibold text-sk-text';
                title.textContent = `${d.playing.name} • ${fmtRp(d.playing.amount)} (${d.playing.media_type})`;
                const msg = document.createElement('p');
                msg.className = 'mt-1 text-sk-secondary';
                msg.textContent = d.playing.message || '(tanpa pesan)';
                playingBox.append(title, msg);
            }
        }

        const qList = document.getElementById('ccQueueList');
        const qCount = document.getElementById('ccQueueCount');
        const items = Array.isArray(d.queue) ? d.queue : [];
        if (qCount) qCount.textContent = `${items.length} item`;
        if (qList) {
            qList.replaceChildren();
            if (!items.length) {
                qList.textContent = 'Antrean kosong.';
            } else {
                items.forEach((item) => {
                    const row = document.createElement('div');
                    row.className = 'flex flex-wrap items-center justify-between gap-2 rounded-lg border border-sk-border bg-sk-card p-2.5';
                    const info = document.createElement('div');
                    info.className = 'min-w-0 flex-1';
                    const t = document.createElement('p');
                    t.className = 'truncate font-semibold text-sk-text';
                    t.textContent = `${item.is_held ? '[DITUNDA] ' : ''}${item.priority > 0 ? `[P${item.priority}] ` : ''}${item.name} • ${fmtRp(item.amount)}`;
                    const s = document.createElement('p');
                    s.className = 'truncate text-[11px] text-sk-muted';
                    s.textContent = `${item.media_type}${item.provider ? ` (${item.provider})` : ''} • ${item.message || 'tanpa pesan'}`;
                    info.append(t, s);

                    const btns = document.createElement('div');
                    btns.className = 'flex flex-wrap gap-1';
                    const mkBtn = (label, cls, fn) => {
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.className = `sk-btn px-2 py-1 text-[10px] ${cls}`;
                        b.textContent = label;
                        b.onclick = fn;
                        return b;
                    };
                    btns.append(
                        mkBtn(item.is_held ? 'Lepas' : 'Tunda', 'sk-btn-secondary', async () => {
                            await api(`creator/overlay/queue/${encodeURIComponent(item.id)}/hold`, { method: 'POST', body: JSON.stringify({ is_held: !item.is_held }) });
                            loadControlCenterQueue();
                        }),
                        mkBtn('Prioritas+', 'sk-btn-secondary', async () => {
                            await api(`creator/overlay/queue/${encodeURIComponent(item.id)}/priority`, { method: 'POST', body: JSON.stringify({ priority: Math.min(100, (item.priority || 0) + 10) }) });
                            loadControlCenterQueue();
                        }),
                        mkBtn('Skip', 'sk-btn-danger', async () => {
                            await api(`creator/overlay/queue/${encodeURIComponent(item.id)}`, { method: 'DELETE' });
                            loadControlCenterQueue();
                        }),
                    );
                    row.append(info, btns);
                    qList.appendChild(row);
                });
            }
        }

        const hList = document.getElementById('ccHistoryList');
        const history = Array.isArray(d.history) ? d.history : [];
        if (hList) {
            hList.replaceChildren();
            if (!history.length) {
                hList.textContent = 'Belum ada riwayat alert.';
            } else {
                history.forEach((h) => {
                    const p = document.createElement('div');
                    p.className = 'flex items-center justify-between gap-2 rounded-lg bg-sk-card/60 px-2.5 py-1.5';
                    const lbl = document.createElement('span');
                    lbl.textContent = `${h.name} • ${fmtRp(h.amount)} (${h.media_type}) — ${h.state}`;
                    const replay = document.createElement('button');
                    replay.type = 'button';
                    replay.className = 'text-[11px] font-semibold text-[#FF8A93] hover:underline';
                    replay.textContent = 'Replay';
                    replay.onclick = async () => {
                        await api(`creator/overlay/replay/${h.donation_id}`, { method: 'POST' });
                        notify('Alert diputar ulang.', 'success');
                        loadControlCenterQueue();
                    };
                    p.append(lbl, replay);
                    hList.appendChild(p);
                });
            }
        }
    } catch (_) {}
}

document.getElementById('ccRefreshQueueBtn')?.addEventListener('click', loadControlCenterQueue);
document.getElementById('ccTtsRate')?.addEventListener('input', (e) => {
    const lbl = document.getElementById('ccTtsRateLabel');
    if (lbl) lbl.textContent = Number(e.target.value || 0.96).toFixed(2);
});
document.getElementById('ccTtsVolume')?.addEventListener('input', (e) => {
    const lbl = document.getElementById('ccTtsVolumeLabel');
    if (lbl) lbl.textContent = String(e.target.value || 85);
});
['pause', 'resume', 'stop'].forEach((act) => {
    const id = `cc${act.charAt(0).toUpperCase()}${act.slice(1)}Btn`;
    document.getElementById(id)?.addEventListener('click', async () => {
        try {
            const res = await api(`creator/overlay/${act}`, { method: 'POST' });
            renderControlStateBadges(res.control_state);
            notify(res.message, 'success');
        } catch (err) { notify(err.message, 'error'); }
    });
});
document.getElementById('ccMuteToggleBtn')?.addEventListener('click', async () => {
    const act = ccControlState.muted ? 'unmute' : 'mute';
    try {
        const res = await api(`creator/overlay/${act}`, { method: 'POST' });
        renderControlStateBadges(res.control_state);
        notify(res.message, 'success');
    } catch (err) { notify(err.message, 'error'); }
});
document.querySelectorAll('[data-overlay-ctrl]').forEach((btn) => {
    btn.addEventListener('click', async () => {
        const action = btn.dataset.overlayCtrl;
        const statusLbl = document.getElementById('liveCtrlStatusLabel');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const origText = btn.textContent;
        btn.disabled = true;
        try {
            const headers = {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            };
            if (token) headers.Authorization = `Bearer ${token}`;
            const response = await fetch('/dashboard/overlay/control', {
                method: 'POST',
                headers,
                body: JSON.stringify({ action }),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(data.message || `Gagal mengirim perintah ${action}.`);
            }
            if (data.control_state) renderControlStateBadges(data.control_state);
            if (statusLbl) statusLbl.textContent = data.message || `Perintah ${action} terkirim.`;
            notify(data.message || `Perintah ${action} dikirim ke overlay.`, 'success');
        } catch (err) {
            if (statusLbl) statusLbl.textContent = 'Gagal';
            notify(err.message || 'Gagal mengontrol overlay.', 'error');
        } finally {
            btn.disabled = false;
            btn.textContent = origText;
        }
    });
});
document.getElementById('ccReplayLastBtn')?.addEventListener('click', async () => {
    try {
        await api('creator/overlay/replay-last', { method: 'POST' });
        notify('Alert terakhir diputar ulang.', 'success');
        loadControlCenterQueue();
    } catch (err) { notify(err.message, 'error'); }
});
document.getElementById('ccClearQueueBtn')?.addEventListener('click', async (e) => {
    const btn = e.currentTarget;
    if (!ccClearArmed) {
        ccClearArmed = true;
        btn.textContent = 'Konfirmasi Kosongkan?';
        ccClearTimer = setTimeout(() => { ccClearArmed = false; btn.textContent = 'Clear Queue'; }, 5000);
        return;
    }
    ccClearArmed = false;
    clearTimeout(ccClearTimer);
    btn.textContent = 'Clear Queue';
    try {
        const res = await api('creator/overlay/clear-queue', { method: 'POST' });
        notify(res.message, 'success');
        loadControlCenterQueue();
    } catch (err) { notify(err.message, 'error'); }
});
document.getElementById('ccTestTtsBtn')?.addEventListener('click', async () => {
    try {
        const res = await api('creator/overlay/test-tts', { method: 'POST' });
        notify(res.message, 'success');
    } catch (err) { notify(err.message, 'error'); }
});
document.getElementById('ccTestMediaBtn')?.addEventListener('click', async () => {
    try {
        const res = await api('creator/overlay/test-media', { method: 'POST' });
        notify(res.message, 'success');
    } catch (err) { notify(err.message, 'error'); }
});
let ccPreviewAudio = null;
document.getElementById('ccPreviewTtsBtn')?.addEventListener('click', async () => {
    const provider = document.getElementById('ccTtsProvider')?.value || 'auto';
    const gender = document.getElementById('ccTtsGender')?.value || 'female';
    const rate = Number(document.getElementById('ccTtsRate')?.value || 0.96);
    const vol = Math.max(0, Math.min(1, Number(document.getElementById('ccTtsVolume')?.value ?? 85) / 100));
    const sample = 'Halo! Terima kasih sudah mendukung kreator dengan donasi sepuluh ribu rupiah.';
    if (ccPreviewAudio) {
        try { ccPreviewAudio.pause(); } catch (_) {}
        ccPreviewAudio = null;
    }
    if (provider === 'browser') {
        if (!window.speechSynthesis) return notify('Browser tidak mendukung SpeechSynthesis.', 'error');
        const u = new SpeechSynthesisUtterance(sample);
        u.lang = 'id-ID';
        u.rate = rate;
        u.volume = vol;
        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(u);
        notify('Preview suara via Browser SpeechSynthesis (Fallback Lokal).', 'info');
        return;
    }
    try {
        const res = await fetch(`/api/creator/tts/preview?provider=${encodeURIComponent(provider)}&voice_gender=${encodeURIComponent(gender)}&rate=${encodeURIComponent(rate)}&text=${encodeURIComponent(sample)}`, {
            headers: { Authorization: `Bearer ${token}` },
        });
        if (!res.ok) {
            const errData = await res.json().catch(() => ({}));
            throw new Error(errData.message || 'Preview TTS gagal.');
        }
        const usedProvider = res.headers.get('X-TTS-Provider') || provider;
        const isNeural = res.headers.get('X-TTS-Is-Neural') === '1';
        const blob = await res.blob();
        const url = URL.createObjectURL(blob);
        ccPreviewAudio = new Audio(url);
        ccPreviewAudio.volume = vol;
        ccPreviewAudio.onended = () => URL.revokeObjectURL(url);
        await ccPreviewAudio.play();
        notify(
            isNeural
                ? `Preview Neural AI TTS aktif (${usedProvider}).`
                : `Preview suara mode fallback (${usedProvider} — bukan Neural AI).`,
            isNeural ? 'success' : 'warning',
        );
    } catch (err) {
        notify(err.message || 'Preview suara gagal; coba fallback browser.', 'error');
    }
});
document.getElementById('ccPreferencesForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        const res = await api('creator/overlay/preferences', {
            method: 'PATCH',
            body: JSON.stringify({
                tts_enabled: document.getElementById('ccTtsEnabled')?.checked ?? true,
                tts_settings: {
                    provider: document.getElementById('ccTtsProvider')?.value || 'auto',
                    voice_gender: document.getElementById('ccTtsGender')?.value || 'female',
                    play_order: document.getElementById('ccTtsPlayOrder')?.value || 'tts_first',
                    rate: Number(document.getElementById('ccTtsRate')?.value || 0.96),
                    volume: Number(document.getElementById('ccTtsVolume')?.value ?? 85),
                    max_length: Number(document.getElementById('ccTtsMaxLen')?.value || 200),
                },
                control_state: {
                    video_enabled: document.getElementById('ccVideoEnabled')?.checked ?? true,
                    audio_enabled: document.getElementById('ccAudioEnabled')?.checked ?? true,
                    image_enabled: document.getElementById('ccImageEnabled')?.checked ?? true,
                    social_enabled: document.getElementById('ccSocialEnabled')?.checked ?? true,
                    show_without_message: document.getElementById('ccShowNoMsg')?.checked ?? true,
                    show_with_message: document.getElementById('ccShowWithMsg')?.checked ?? true,
                },
            }),
        });
        if (creatorInfo) creatorInfo.tts_enabled = res.tts_enabled;
        notify(res.message, 'success');
    } catch (err) { notify(err.message, 'error'); }
});
document.getElementById('regenBtn').onclick = async (e) => {
    const btn = e.currentTarget;
    if (!regenArmed) {
        regenArmed = true; btn.textContent = 'Konfirmasi Ganti?';
        regenTimeout = setTimeout(() => { regenArmed = false; btn.textContent = 'Ganti Token'; }, 5000);
        return;
    }
    regenArmed = false; clearTimeout(regenTimeout); btn.disabled = true;
    try {
        const d = await api('creator/overlay/regenerate-token', { method: 'POST' });
        setOverlayUrls(d.overlay_url || '');
        if (creatorInfo) creatorInfo.overlay_url = d.overlay_url || '';
        refreshOverlayPreview();
        checkOverlayHealth();
        notify('Token baru dibuat dan URL sebelumnya dinonaktifkan. Perbarui di aplikasi streaming.', 'success');
    } catch (err) { notify(err.message, 'error'); }
    finally { btn.disabled = false; btn.textContent = 'Ganti Token'; }
};

['payoutAmount', 'bankCode', 'accountNumber', 'accountHolder'].forEach((id) => {
    const el = document.getElementById(id);
    if (!el) return;
    el.addEventListener('input', () => { resetPayoutIdempotency(); if (id === 'payoutAmount') updatePayoutCalc(); });
    el.addEventListener('change', () => { resetPayoutIdempotency(); if (id === 'payoutAmount') updatePayoutCalc(); });
});
document.getElementById('payoutForm').onsubmit = async (e) => {
    e.preventDefault();
    if (payoutSubmitting) return;
    payoutSubmitting = true;
    const fd = new FormData(e.currentTarget);
    const payload = { bank_code: fd.get('bank_code'), account_number: fd.get('account_number'), account_holder: fd.get('account_holder'), amount: Number(fd.get('amount') || 0) };
    const raw = JSON.stringify(payload);
    if (!payoutIdemKey || payoutIdemPayload !== raw) { payoutIdemKey = createPayoutIdempotencyKey(); payoutIdemPayload = raw; }
    try {
        const res = await api('creator/payouts', { method: 'POST', headers: { 'Idempotency-Key': payoutIdemKey }, body: raw });
        notify(res.message || 'Pengajuan payout berhasil.', 'success');
        e.currentTarget.reset(); resetPayoutIdempotency(); updatePayoutCalc();
        await Promise.all([loadWallet(1), loadPayouts(1)]);
    } catch (err) { notify(err.message, 'error'); }
    finally { payoutSubmitting = false; }
};

// CS Bindings
document.getElementById('csRefreshBtn').onclick = loadCsTickets;
document.getElementById('csNewTicketOpenBtn').onclick = () => window.TipPinguUI?.openModal('csNewTicketModal');
document.getElementById('csNewType').onchange = (e) => {
    const v = e.target.value;
    document.getElementById('csNewVideoWrap').hidden = v !== 'video_link';
    document.getElementById('csNewAudioWrap').hidden = !['voice_note', 'audio'].includes(v);
};
document.getElementById('csNewTicketForm').onsubmit = async (e) => {
    e.preventDefault();
    const btn = document.getElementById('csNewSubmitBtn'); btn.disabled = true;
    try {
        const fd = new FormData(e.target);
        const res = await api('cs/tickets', { method: 'POST', body: fd });
        notify(res.message || 'Tiket dibuat.', 'success');
        window.TipPinguUI?.closeModal('csNewTicketModal');
        e.target.reset();
        document.getElementById('csNewVideoWrap').hidden = true;
        document.getElementById('csNewAudioWrap').hidden = true;
        await loadCsTickets();
        if (res.ticket?.id) await openCsTicket(res.ticket.id);
    } catch (err) {
        notify(err.message, 'error');
        if (window.turnstile) { try { window.resetTurnstile('#turnstile-support-ticket'); } catch (_) {} }
    } finally { btn.disabled = false; }
};

document.querySelectorAll('.cs-reply-tab').forEach((btn) => {
    btn.onclick = () => {
        csReplyType = btn.dataset.csReplyType;
        document.querySelectorAll('.cs-reply-tab').forEach((b) => {
            b.className = 'cs-reply-tab sk-btn px-2.5 py-1 text-xs ' + (b.dataset.csReplyType === csReplyType ? 'sk-btn-primary' : 'sk-btn-ghost');
        });
        document.getElementById('csReplyVideoWrap').hidden = csReplyType !== 'video_link';
        document.getElementById('csReplyVnWrap').hidden = csReplyType !== 'voice_note';
        document.getElementById('csReplyAudioWrap').hidden = csReplyType !== 'audio';
    };
});

document.getElementById('csVnStartBtn').onclick = async () => {
    if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
        notify('Browser tidak mendukung rekaman suara langsung. Gunakan Unggah File.', 'warning'); return;
    }
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        csRecorder = new MediaRecorder(stream);
        csRecordChunks = []; csRecordSec = 0;
        csRecorder.ondataavailable = (ev) => ev.data.size > 0 && csRecordChunks.push(ev.data);
        csRecorder.onstop = () => {
            stream.getTracks().forEach((t) => t.stop()); clearInterval(csRecordTimer);
            const mime = csRecorder.mimeType || 'audio/webm';
            const ext = mime.includes('mp4') ? 'm4a' : mime.includes('ogg') ? 'ogg' : 'webm';
            csVnFile = new File([new Blob(csRecordChunks, { type: mime })], `cs-voice-${Date.now()}.${ext}`, { type: mime });
            csVnDuration = csRecordSec;
            document.getElementById('csVnAudio').src = URL.createObjectURL(csVnFile);
            document.getElementById('csVnMeta').textContent = `Voice Note • ${fmtDur(csVnDuration)} • ${fmtSize(csVnFile.size)}`;
            document.getElementById('csVnPreviewWrap').hidden = false;
            document.getElementById('csVnStartBtn').hidden = false;
            document.getElementById('csVnStopBtn').hidden = true;
            document.getElementById('csVnTimer').textContent = '';
        };
        csRecorder.start();
        document.getElementById('csVnStartBtn').hidden = true;
        document.getElementById('csVnStopBtn').hidden = false;
        document.getElementById('csVnTimer').textContent = '00:00';
        csRecordTimer = setInterval(() => {
            csRecordSec += 1;
            document.getElementById('csVnTimer').textContent = fmtDur(csRecordSec);
            if (csRecordSec >= 180) document.getElementById('csVnStopBtn').click();
        }, 1000);
    } catch (_) { notify('Izin mikrofon ditolak.', 'error'); }
};
document.getElementById('csVnStopBtn').onclick = () => csRecorder?.state === 'recording' && csRecorder.stop();
document.getElementById('csVnClearBtn').onclick = () => { csVnFile = null; csVnDuration = 0; document.getElementById('csVnPreviewWrap').hidden = true; };
document.getElementById('csVnFile').onchange = (e) => {
    const f = e.target.files?.[0]; if (!f) return;
    csVnFile = f; csVnDuration = 0;
    document.getElementById('csVnAudio').src = URL.createObjectURL(f);
    document.getElementById('csVnMeta').textContent = `${f.name} • ${fmtSize(f.size)}`;
    document.getElementById('csVnPreviewWrap').hidden = false;
};
document.getElementById('csReplyAudioFile').onchange = (e) => {
    const f = e.target.files?.[0];
    document.getElementById('csReplyAudioPreviewWrap').hidden = !f;
    if (!f) return;
    document.getElementById('csReplyAudioMeta').textContent = `${f.name} • ${fmtSize(f.size)}`;
    document.getElementById('csReplyAudioPlayer').src = URL.createObjectURL(f);
};

document.getElementById('csReplyForm').onsubmit = async (e) => {
    e.preventDefault();
    if (!activeCsTicketId) return;
    const btn = document.getElementById('csReplySubmitBtn'); btn.disabled = true;
    try {
        const fd = new FormData();
        fd.append('message_type', csReplyType);
        const body = document.getElementById('csReplyBody').value.trim();
        if (body) fd.append('body', body);
        if (csReplyType === 'video_link') fd.append('video_url', document.getElementById('csReplyVideoUrl').value.trim());
        if (csReplyType === 'voice_note') {
            if (!csVnFile) throw new Error('Rekam atau pilih file voice note terlebih dahulu.');
            fd.append('audio_file', csVnFile, csVnFile.name);
            if (csVnDuration > 0) fd.append('duration_seconds', String(csVnDuration));
        }
        if (csReplyType === 'audio') {
            const f = document.getElementById('csReplyAudioFile').files?.[0];
            if (!f) throw new Error('Pilih file audio/musik terlebih dahulu.');
            fd.append('audio_file', f, f.name);
        }
        await api(`cs/tickets/${activeCsTicketId}/messages`, { method: 'POST', body: fd });
        document.getElementById('csReplyBody').value = '';
        document.getElementById('csReplyVideoUrl').value = '';
        document.getElementById('csReplyAudioFile').value = '';
        document.getElementById('csReplyAudioPreviewWrap').hidden = true;
        csVnFile = null; csVnDuration = 0; document.getElementById('csVnPreviewWrap').hidden = true;
        await openCsTicket(activeCsTicketId);
    } catch (err) { notify(err.message, 'error'); }
    finally { btn.disabled = false; }
};

// Admin CS bindings
document.getElementById('adminCsRefreshBtn').onclick = loadAdminCsTickets;
document.getElementById('adminCsFilterStatus').onchange = loadAdminCsTickets;
document.getElementById('adminCsSaveStatusBtn').onclick = async () => {
    if (!activeAdminCsTicketId) return;
    try {
        const status = document.getElementById('adminCsStatusSelect').value;
        const res = await api(`admin/cs/tickets/${activeAdminCsTicketId}/status`, { method: 'PATCH', body: JSON.stringify({ status }) });
        notify(res.message || 'Status diperbarui.', 'success');
        loadAdminCsTickets();
    } catch (err) { notify(err.message, 'error'); }
};
document.getElementById('adminCsReplyType').onchange = (e) => {
    const v = e.target.value;
    document.getElementById('adminCsReplyVideo').hidden = v !== 'video_link';
    document.getElementById('adminCsReplyFile').hidden = v !== 'audio';
};
document.getElementById('adminCsReplyForm').onsubmit = async (e) => {
    e.preventDefault();
    if (!activeAdminCsTicketId) return;
    const type = document.getElementById('adminCsReplyType').value;
    const fd = new FormData();
    fd.append('message_type', type);
    const body = document.getElementById('adminCsReplyBody').value.trim();
    if (body) fd.append('body', body);
    if (type === 'video_link') fd.append('video_url', document.getElementById('adminCsReplyVideo').value.trim());
    if (type === 'audio') {
        const f = document.getElementById('adminCsReplyFile').files?.[0];
        if (!f) { notify('Pilih file audio terlebih dahulu.', 'error'); return; }
        fd.append('audio_file', f, f.name);
    }
    try {
        await api(`cs/tickets/${activeAdminCsTicketId}/messages`, { method: 'POST', body: fd });
        document.getElementById('adminCsReplyBody').value = '';
        document.getElementById('adminCsReplyVideo').value = '';
        document.getElementById('adminCsReplyFile').value = '';
        await openAdminCsTicket(activeAdminCsTicketId);
    } catch (err) { notify(err.message, 'error'); }
};

// Profile & Settings bindings
document.getElementById('profileCopyUrlBtn')?.addEventListener('click', async () => {
    const val = document.getElementById('profileDonateUrl')?.value || '';
    if (!val) return;
    try {
        await navigator.clipboard.writeText(val);
        notify('Tautan donasi berhasil disalin.', 'success');
    } catch {
        notify('Gagal menyalin otomatis. Silakan salin manual.', 'warning');
    }
});

document.getElementById('profileForm').onsubmit = async (e) => {
    e.preventDefault();
    const btn = document.getElementById('profSaveBtn');
    const origText = btn?.textContent || 'Simpan Perubahan Profil';
    if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan...'; }
    try {
        const payload = { name: document.getElementById('profName').value.trim() };
        if (hasCreator) payload.display_name = document.getElementById('profDisplayName').value.trim();
        const res = await api('creator/profile', { method: 'PATCH', body: JSON.stringify(payload) });
        if (res.user) currentUser = res.user;
        if (res.creator) creatorInfo = res.creator;
        updateNavbarProfile();
        populateProfileForm();
        notify(res.message || 'Profil disimpan.', 'success');
    } catch (err) {
        notify(err.message, 'error');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = origText; }
    }
};

document.getElementById('profileAvatarInput')?.addEventListener('change', async (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    const statusEl = document.getElementById('profileAvatarStatus');
    if (file.size > 5 * 1024 * 1024) {
        notify('Ukuran foto maksimal 5 MB.', 'error');
        e.target.value = '';
        return;
    }
    if (statusEl) statusEl.textContent = 'Mengunggah foto...';
    try {
        const fd = new FormData();
        fd.append('avatar', file);
        const res = await fetch('/api/profile/photo', {
            method: 'POST',
            headers: {
                Authorization: `Bearer ${token}`,
                Accept: 'application/json',
            },
            body: fd,
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.message || 'Gagal mengunggah foto profil.');
        if (data.user) currentUser = data.user;
        if (data.creator) creatorInfo = data.creator;
        const freshUrl = data.avatar_url ? `${data.avatar_url}${data.avatar_url.includes('?') ? '&' : '?'}v=${Date.now()}` : null;
        if (creatorInfo && freshUrl) creatorInfo.avatar_url = freshUrl;
        if (currentUser && freshUrl) currentUser.profile_photo_url = freshUrl;
        populateProfileForm();
        updateNavbarProfile();
        if (statusEl) statusEl.textContent = 'Foto profil berhasil diperbarui!';
        notify(data.message || 'Foto profil diperbarui.', 'success');
    } catch (err) {
        if (statusEl) statusEl.textContent = 'Gagal mengunggah foto.';
        notify(err.message || 'Gagal mengunggah foto.', 'error');
    } finally {
        e.target.value = '';
    }
});

function fmtDurationLabel(seconds) {
    const s = Math.max(0, Math.floor(Number(seconds || 0)));
    const m = Math.floor(s / 60);
    const rem = s % 60;
    return m > 0 ? `${m} menit ${rem} detik` : `${rem} detik`;
}

function updateMediaPricingPreviews() {
    const rate = Math.max(1, Number(document.getElementById('setMediashareRate')?.value || 56));
    const minMs = Math.max(1000, Number(document.getElementById('setMediashareMinAmount')?.value || 10000));
    const msPreview = document.getElementById('mediashareCalcPreview');
    if (msPreview) {
        const durMin = Math.floor(minMs / rate);
        const dur10k = Math.floor(10000 / rate);
        msPreview.textContent = `Simulasi: Rp${minMs.toLocaleString('id-ID')} = ${fmtDurationLabel(durMin)} • Rp10.000 = ${fmtDurationLabel(dur10k)}`;
    }
    const musicPriceVal = Math.max(1000, Number(document.getElementById('setMusicPrice')?.value || 20000));
    const musicMaxVal = Math.max(30, Number(document.getElementById('setMusicMaxDuration')?.value || 360));
    const musPreview = document.getElementById('musicCalcPreview');
    if (musPreview) {
        musPreview.textContent = `Simulasi: 1 lagu YouTube = Rp${musicPriceVal.toLocaleString('id-ID')} (diputar full maks ${fmtDurationLabel(musicMaxVal)})`;
    }
}

['setMediashareRate', 'setMediashareMinAmount', 'setMusicPrice', 'setMusicMaxDuration'].forEach((id) => {
    document.getElementById(id)?.addEventListener('input', updateMediaPricingPreviews);
});

document.querySelectorAll('[data-ms-preset]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const [rate, minAmt] = String(btn.dataset.msPreset || '').split(':');
        if (rate) document.getElementById('setMediashareRate').value = rate;
        if (minAmt) document.getElementById('setMediashareMinAmount').value = minAmt;
        updateMediaPricingPreviews();
    });
});

document.getElementById('settingsForm').onsubmit = async (e) => {
    e.preventDefault();
    const btn = document.getElementById('setSaveBtn');
    const origText = btn?.textContent || 'Simpan Pengaturan';
    if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan...'; }
    try {
        const payload = {
            min_amount: Number(document.getElementById('setMinAmount').value),
            mediashare_enabled: Boolean(document.getElementById('setMediashareEnabled')?.checked ?? true),
            mediashare_rate_per_second: Number(document.getElementById('setMediashareRate')?.value || 56),
            mediashare_min_amount: Number(document.getElementById('setMediashareMinAmount')?.value || 10000),
            music_enabled: Boolean(document.getElementById('setMusicEnabled')?.checked ?? true),
            music_price: Number(document.getElementById('setMusicPrice')?.value || 20000),
            music_max_duration_seconds: Number(document.getElementById('setMusicMaxDuration')?.value || 360),
            max_message_length: Number(document.getElementById('setMaxMsg').value),
            fee_bearer: document.getElementById('setFeeBearer').value,
            tts_enabled: document.getElementById('setTtsEnabled').checked,
            default_bank_code: document.getElementById('setDefaultBank')?.value || null,
            default_account_number: document.getElementById('setDefaultAccountNumber')?.value.replace(/\D+/g, '') || null,
            default_account_holder: document.getElementById('setDefaultAccountHolder')?.value.trim() || null,
            auto_payout_enabled: Boolean(document.getElementById('setAutoPayout')?.checked ?? true),
        };
        const res = await api('creator/settings', { method: 'PATCH', body: JSON.stringify(payload) });
        if (res.creator) creatorInfo = res.creator;
        populateSettingsForm();
        notify(res.message || 'Pengaturan disimpan.', 'success');
    } catch (err) {
        notify(err.message, 'error');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = origText; }
    }
};

document.getElementById('changePasswordForm').onsubmit = async (e) => {
    e.preventDefault();
    const btn = document.getElementById('pwdSaveBtn');
    const origText = btn?.textContent || 'Ubah Password';
    if (btn) { btn.disabled = true; btn.textContent = 'Memproses...'; }
    try {
        const payload = Object.fromEntries(new FormData(e.target));
        const res = await api('creator/password', { method: 'PATCH', body: JSON.stringify(payload) });
        e.target.reset();
        notify(res.message || 'Password berhasil diubah.', 'success');
    } catch (err) {
        notify(err.message, 'error');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = origText; }
    }
};

let adminTxPage = 1;
let adminUsersPage = 1;

function makeAdminCell(text, className = 'px-4 py-3 text-xs text-sk-secondary') {
    const td = document.createElement('td');
    td.className = className;
    td.textContent = text;
    return td;
}

function renderAdminDonationRow(d, includeOrderId = false) {
    const tr = document.createElement('tr');
    tr.className = 'align-middle transition hover:bg-sk-elevated/40';
    tr.append(makeAdminCell(fmtDateTime(d.created_at), 'whitespace-nowrap px-4 py-3 text-xs text-sk-secondary'));
    if (includeOrderId) {
        tr.append(makeAdminCell(d.order_id || '-', 'whitespace-nowrap px-4 py-3 font-mono text-[11px] text-sk-muted'));
    }
    tr.append(
        makeAdminCell(d.creator_name || '-', 'px-4 py-3 text-xs font-medium text-sk-text'),
        makeAdminCell(d.donor_name || '-', 'px-4 py-3 text-xs text-sk-secondary'),
        makeAdminCell(fmtRp(d.gross_amount), 'whitespace-nowrap px-4 py-3 text-right text-xs font-semibold text-sk-text'),
        makeAdminCell(fmtRp(d.fee_amount), 'whitespace-nowrap px-4 py-3 text-right text-xs text-[#FF8A93]'),
        makeAdminCell(fmtRp(d.net_amount), 'whitespace-nowrap px-4 py-3 text-right text-xs text-emerald-400'),
    );
    const tdStatus = document.createElement('td');
    tdStatus.className = 'px-4 py-3';
    const pill = document.createElement('span');
    pill.className = statusBadgeClass(d.status);
    pill.textContent = statusLabel(d.status);
    tdStatus.append(pill);
    tr.append(tdStatus);
    return tr;
}

async function loadAdminOverview() {
    if (!isAdmin) return;
    const loading = document.getElementById('adminOverviewLoading');
    const errorEl = document.getElementById('adminOverviewError');
    const rowsEl = document.getElementById('adminRecentDonationsRows');
    if (loading) loading.hidden = false;
    if (errorEl) errorEl.hidden = true;
    try {
        const d = await api('admin/overview');
        const s = d.summary || {};
        document.getElementById('adminStatFeeTotal').textContent = fmtRp(s.fee_total);
        document.getElementById('adminStatVolumeTotal').textContent = fmtRp(s.volume_total);
        document.getElementById('adminStatCreatorsTotal').textContent = String(s.creators_total ?? 0);
        document.getElementById('adminStatUsersSub').textContent = `${s.users_total ?? 0} total akun terdaftar.`;
        document.getElementById('adminStatPaidCount').textContent = String(s.paid_count ?? 0);
        const recent = Array.isArray(d.recent_donations) ? d.recent_donations : [];
        if (rowsEl) {
            rowsEl.replaceChildren(...(recent.length
                ? recent.map((item) => renderAdminDonationRow(item, false))
                : [(() => {
                    const tr = document.createElement('tr');
                    const td = document.createElement('td');
                    td.colSpan = 7;
                    td.className = 'px-4 py-6 text-center text-xs text-sk-muted';
                    td.textContent = 'Belum ada transaksi donasi.';
                    tr.append(td);
                    return tr;
                })()]));
        }
    } catch (err) {
        if (errorEl) {
            errorEl.textContent = err.message || 'Gagal memuat ringkasan platform.';
            errorEl.hidden = false;
        }
    } finally {
        if (loading) loading.hidden = true;
    }
}

async function loadAdminTransactions(page = 1) {
    if (!isAdmin) return;
    const loading = document.getElementById('adminTxLoading');
    const errorEl = document.getElementById('adminTxError');
    const emptyEl = document.getElementById('adminTxEmpty');
    const tableEl = document.getElementById('adminTxTable');
    const rowsEl = document.getElementById('adminTxRows');
    const pagEl = document.getElementById('adminTxPagination');
    if (loading) loading.hidden = false;
    if (errorEl) errorEl.hidden = true;
    if (emptyEl) emptyEl.hidden = true;
    try {
        const params = new URLSearchParams({ page: String(Math.max(1, Number(page) || 1)) });
        const status = document.getElementById('adminTxStatusFilter')?.value || '';
        const q = String(document.getElementById('adminTxSearchInput')?.value || '').trim();
        if (status) params.set('status', status);
        if (q) params.set('q', q);
        const data = await api(`admin/transactions?${params.toString()}`);
        const rows = Array.isArray(data.data) ? data.data : [];
        adminTxPage = Number(data.current_page || 1);
        if (!rows.length) {
            rowsEl?.replaceChildren();
            if (tableEl) tableEl.hidden = true;
            if (pagEl) pagEl.hidden = true;
            if (emptyEl) emptyEl.hidden = false;
            return;
        }
        if (tableEl) tableEl.hidden = false;
        if (pagEl) pagEl.hidden = false;
        rowsEl?.replaceChildren(...rows.map((item) => renderAdminDonationRow(item, true)));
        renderPaginator('adminTx', data, loadAdminTransactions, false);
    } catch (err) {
        if (errorEl) {
            errorEl.textContent = err.message || 'Gagal memuat transaksi global.';
            errorEl.hidden = false;
        }
    } finally {
        if (loading) loading.hidden = true;
    }
}

async function loadAdminUsers(page = 1) {
    if (!isAdmin) return;
    const loading = document.getElementById('adminUsersLoading');
    const errorEl = document.getElementById('adminUsersError');
    const emptyEl = document.getElementById('adminUsersEmpty');
    const tableEl = document.getElementById('adminUsersTable');
    const rowsEl = document.getElementById('adminUsersRows');
    const pagEl = document.getElementById('adminUsersPagination');
    if (loading) loading.hidden = false;
    if (errorEl) errorEl.hidden = true;
    if (emptyEl) emptyEl.hidden = true;
    try {
        const params = new URLSearchParams({ page: String(Math.max(1, Number(page) || 1)) });
        const q = String(document.getElementById('adminUsersSearchInput')?.value || '').trim();
        if (q) params.set('q', q);
        const data = await api(`admin/users?${params.toString()}`);
        const rows = Array.isArray(data.data) ? data.data : [];
        adminUsersPage = Number(data.current_page || 1);
        if (!rows.length) {
            rowsEl?.replaceChildren();
            if (tableEl) tableEl.hidden = true;
            if (pagEl) pagEl.hidden = true;
            if (emptyEl) emptyEl.hidden = false;
            return;
        }
        if (tableEl) tableEl.hidden = false;
        if (pagEl) pagEl.hidden = false;
        rowsEl?.replaceChildren(...rows.map((u) => {
            const tr = document.createElement('tr');
            tr.className = 'align-middle transition hover:bg-sk-elevated/40';

            const tdUser = document.createElement('td');
            tdUser.className = 'px-4 py-3';
            const wrap = document.createElement('div');
            wrap.className = 'flex items-center gap-2.5';
            if (u.avatar_url) {
                const img = document.createElement('img');
                img.src = u.avatar_url;
                img.alt = u.name || '';
                img.className = 'h-8 w-8 shrink-0 rounded-full object-cover ring-1 ring-sk-red-bright/40';
                wrap.append(img);
            } else {
                const avatar = document.createElement('span');
                avatar.className = 'flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-sk-red-bright/40 bg-sk-red/20 text-xs font-bold text-[#FF8A93]';
                avatar.textContent = String(u.name || '?').charAt(0).toUpperCase();
                wrap.append(avatar);
            }
            const nameWrap = document.createElement('div');
            const nameEl = document.createElement('p');
            nameEl.className = 'text-xs font-semibold text-sk-text';
            nameEl.textContent = u.name || '-';
            nameWrap.append(nameEl);
            if (u.display_name && u.display_name !== u.name) {
                const sub = document.createElement('p');
                sub.className = 'text-[11px] text-sk-muted';
                sub.textContent = u.display_name;
                nameWrap.append(sub);
            }
            wrap.append(nameWrap);
            tdUser.append(wrap);

            const tdEmail = makeAdminCell(u.email || '-', 'px-4 py-3 text-xs text-sk-secondary');
            const tdLink = document.createElement('td');
            tdLink.className = 'px-4 py-3 text-xs';
            if (u.donate_url && u.username) {
                const a = document.createElement('a');
                a.href = u.donate_url;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                a.className = 'font-mono text-[#FF8A93] hover:underline';
                a.textContent = `/u/${u.username}`;
                tdLink.append(a);
            } else {
                tdLink.textContent = '-';
                tdLink.classList.add('text-sk-muted');
            }
            const tdCount = makeAdminCell(String(u.paid_donations_count ?? 0), 'px-4 py-3 text-right text-xs font-semibold text-sk-text');
            const tdBal = makeAdminCell(fmtRp(u.wallet_balance), 'whitespace-nowrap px-4 py-3 text-right text-xs font-semibold text-emerald-400');
            const tdStatus = document.createElement('td');
            tdStatus.className = 'px-4 py-3';
            const roleBadge = document.createElement('span');
            roleBadge.className = 'inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ' + (
                u.is_admin
                    ? 'border-sk-red-bright/50 bg-sk-red/20 text-[#FF8A93]'
                    : (u.has_creator ? 'border-emerald-500/40 bg-emerald-500/12 text-emerald-300' : 'border-sk-border bg-sk-elevated text-sk-secondary')
            );
            roleBadge.textContent = u.is_admin ? 'Admin' : (u.has_creator ? 'Kreator Aktif' : 'User');
            tdStatus.append(roleBadge);

            tr.append(tdUser, tdEmail, tdLink, tdCount, tdBal, tdStatus);
            return tr;
        }));
        renderPaginator('adminUsers', data, loadAdminUsers, false);
    } catch (err) {
        if (errorEl) {
            errorEl.textContent = err.message || 'Gagal memuat daftar kreator & user.';
            errorEl.hidden = false;
        }
    } finally {
        if (loading) loading.hidden = true;
    }
}

document.getElementById('adminOverviewRefreshBtn')?.addEventListener('click', loadAdminOverview);
document.getElementById('adminTxApplyBtn')?.addEventListener('click', () => loadAdminTransactions(1));
document.getElementById('adminTxRefreshBtn')?.addEventListener('click', () => loadAdminTransactions(adminTxPage));
document.getElementById('adminTxSearchInput')?.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') { e.preventDefault(); loadAdminTransactions(1); }
});
document.getElementById('adminUsersSearchBtn')?.addEventListener('click', () => loadAdminUsers(1));
document.getElementById('adminUsersRefreshBtn')?.addEventListener('click', () => loadAdminUsers(adminUsersPage));
document.getElementById('adminUsersSearchInput')?.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') { e.preventDefault(); loadAdminUsers(1); }
});

// Creator Revenue Analytics Chart (7 / 30 days)
let currentAnalyticsDays = 7;
function renderAnalyticsChart(series) {
    const svg = document.getElementById('analyticsChartSvg');
    const tip = document.getElementById('analyticsChartTooltip');
    if (!svg) return;
    const ns = 'http://www.w3.org/2000/svg';
    svg.replaceChildren();
    const items = Array.isArray(series) ? series : [];
    if (!items.length) return;

    const w = 640;
    const h = 200;
    const padL = 12;
    const padR = 12;
    const padT = 16;
    const padB = 28;
    const innerW = w - padL - padR;
    const innerH = h - padT - padB;
    const maxVal = Math.max(1000, ...items.map((x) => Number(x.net_amount || 0)));

    // Grid lines
    for (let i = 0; i <= 3; i++) {
        const gy = padT + (innerH / 3) * i;
        const line = document.createElementNS(ns, 'line');
        line.setAttribute('x1', String(padL));
        line.setAttribute('x2', String(w - padR));
        line.setAttribute('y1', String(gy));
        line.setAttribute('y2', String(gy));
        line.setAttribute('stroke', 'rgba(255,255,255,0.08)');
        line.setAttribute('stroke-dasharray', '3 3');
        svg.appendChild(line);
    }

    const step = innerW / items.length;
    const barW = Math.max(4, Math.min(28, step * 0.62));
    const labelEvery = items.length > 10 ? Math.ceil(items.length / 7) : 1;

    items.forEach((pt, idx) => {
        const val = Math.max(0, Number(pt.net_amount || 0));
        const bh = val > 0 ? Math.max(4, (val / maxVal) * innerH) : 2;
        const x = padL + idx * step + (step - barW) / 2;
        const y = padT + innerH - bh;

        const rect = document.createElementNS(ns, 'rect');
        rect.setAttribute('x', x.toFixed(1));
        rect.setAttribute('y', y.toFixed(1));
        rect.setAttribute('width', barW.toFixed(1));
        rect.setAttribute('height', bh.toFixed(1));
        rect.setAttribute('rx', '4');
        rect.setAttribute('fill', val > 0 ? '#E32636' : 'rgba(255,255,255,0.12)');
        rect.style.cursor = 'pointer';
        rect.addEventListener('mouseenter', (ev) => {
            rect.setAttribute('fill', val > 0 ? '#FF6B77' : 'rgba(255,255,255,0.28)');
            if (!tip) return;
            document.getElementById('analyticsTipDate').textContent = pt.date || pt.label;
            document.getElementById('analyticsTipValue').textContent = fmtRp(val);
            document.getElementById('analyticsTipCount').textContent = `${Number(pt.count || 0)} donasi berhasil`;
            tip.hidden = false;
            const boxRect = svg.parentElement.getBoundingClientRect();
            const leftPct = Math.min(72, Math.max(2, ((ev.clientX - boxRect.left) / Math.max(1, boxRect.width)) * 100));
            tip.style.left = `${leftPct}%`;
            tip.style.top = '10px';
        });
        rect.addEventListener('mouseleave', () => {
            rect.setAttribute('fill', val > 0 ? '#E32636' : 'rgba(255,255,255,0.12)');
            if (tip) tip.hidden = true;
        });
        svg.appendChild(rect);

        if (idx % labelEvery === 0 || idx === items.length - 1) {
            const txt = document.createElementNS(ns, 'text');
            txt.setAttribute('x', (x + barW / 2).toFixed(1));
            txt.setAttribute('y', String(h - 8));
            txt.setAttribute('text-anchor', 'middle');
            txt.setAttribute('fill', '#9CA3AF');
            txt.setAttribute('font-size', '10');
            txt.textContent = pt.label || '';
            svg.appendChild(txt);
        }
    });
}

async function loadCreatorAnalytics(days = 7) {
    if (!hasCreator) return;
    currentAnalyticsDays = days === 30 ? 30 : 7;
    document.querySelectorAll('.analytics-range-btn').forEach((btn) => {
        const active = Number(btn.dataset.analyticsDays) === currentAnalyticsDays;
        btn.className = 'analytics-range-btn sk-btn px-3 py-1 text-xs ' + (active ? 'sk-btn-primary' : 'sk-btn-ghost');
    });
    const loading = document.getElementById('analyticsChartLoading');
    const svg = document.getElementById('analyticsChartSvg');
    const sumText = document.getElementById('analyticsSummaryText');
    if (loading) loading.hidden = false;
    if (svg) svg.style.opacity = '0.35';
    try {
        const data = await api(`creator/analytics?days=${currentAnalyticsDays}`);
        if (sumText) {
            sumText.textContent = `${currentAnalyticsDays} hari terakhir · Total bersih ${fmtRp(data.total_net)} (${Number(data.total_count || 0)} donasi).`;
        }
        renderAnalyticsChart(data.series || []);
    } catch (_) {
        if (sumText) sumText.textContent = 'Gagal memuat grafik pendapatan.';
    } finally {
        if (loading) loading.hidden = true;
        if (svg) svg.style.opacity = '1';
    }
}

document.querySelectorAll('.analytics-range-btn').forEach((btn) => {
    btn.addEventListener('click', () => loadCreatorAnalytics(Number(btn.dataset.analyticsDays)));
});

document.getElementById('overviewCopyDonateBtn')?.addEventListener('click', async () => {
    const val = document.getElementById('overviewDonateUrl')?.textContent?.trim() || '';
    if (!val || val === '-') return;
    try {
        await navigator.clipboard.writeText(val);
        notify('Tersalin', 'success');
    } catch (_) {
        notify('Gagal menyalin otomatis.', 'warning');
    }
});

async function downloadAdminCsv(path, filename) {
    try {
        const res = await fetch(`${API_BASE}/${path}`, {
            headers: { Authorization: `Bearer ${token}` },
        });
        if (!res.ok) throw new Error('Gagal mengunduh CSV.');
        const blob = await res.blob();
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
        notify(`File ${filename} berhasil diunduh.`, 'success');
    } catch (err) {
        notify(err.message || 'Export CSV gagal.', 'error');
    }
}

document.getElementById('adminTxExportBtn')?.addEventListener('click', () => {
    const params = new URLSearchParams();
    const status = document.getElementById('adminTxStatusFilter')?.value || '';
    const q = String(document.getElementById('adminTxSearchInput')?.value || '').trim();
    if (status) params.set('status', status);
    if (q) params.set('q', q);
    const qs = params.toString();
    downloadAdminCsv(`admin/transactions/export${qs ? '?' + qs : ''}`, 'transaksi-global.csv');
});

document.getElementById('adminPayoutExportBtn')?.addEventListener('click', () => {
    const status = document.getElementById('adminPayoutStatus')?.value || '';
    downloadAdminCsv(`admin/payouts/export${status ? '?status=' + encodeURIComponent(status) : ''}`, 'admin-payouts.csv');
});

if (token) {
    enterDashboard().catch(() => clearSession());
}
</script>
