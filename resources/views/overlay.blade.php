<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Overlay Donasi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html, body { background: transparent !important; margin: 0; overflow: hidden; }
        #box {
            margin: 24px auto;
            max-width: 680px;
            padding: 20px 26px;
            border-radius: 18px;
            background: rgba(20, 17, 36, 0.92);
            border: 1px solid rgba(129, 140, 248, 0.4);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
            color: #fff;
            text-align: center;
            opacity: 0;
            transform: translateY(-28px) scale(0.97);
            transition: opacity 0.35s ease, transform 0.35s ease;
            overflow-wrap: anywhere;
        }
        #box.on { opacity: 1; transform: translateY(0) scale(1); }
        #headline { font-size: clamp(22px, 3.6vw, 34px); font-weight: 800; color: #ffd166; }
        #message { margin-top: 8px; font-size: clamp(16px, 2.5vw, 24px); color: #f8fafc; }
    </style>
</head>
<body>
<div id="box" role="status" aria-live="polite">
    <div id="headline"></div>
    <div id="message"></div>
</div>
<script type="module">
const token = @json($creator->overlay_token);
const api = `/api/overlay/${encodeURIComponent(token)}`;
const box = document.getElementById('box');
const headline = document.getElementById('headline');
const message = document.getElementById('message');

const queue = [];
const done = new Map();
let current = null;
let audio = null;

function add(alert, live = false) {
    if (!alert || typeof alert.id === 'undefined') return;
    if (live) done.delete(alert.id);
    if (Date.now() - (done.get(alert.id) || 0) < 30000) return;
    if (current?.id === alert.id || queue.some((q) => q.id === alert.id)) return;
    queue.push(alert);
    next();
}

function ack(id, state) {
    fetch(`${api}/ack/${encodeURIComponent(id)}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ state }),
    }).catch(() => {});
}

function chime() {
    try {
        audio ??= new (window.AudioContext || window.webkitAudioContext)();
        audio.resume?.();
        [880, 1320].forEach((freq, i) => {
            const o = audio.createOscillator();
            const g = audio.createGain();
            const t = audio.currentTime + i * 0.15;
            o.frequency.value = freq;
            g.gain.setValueAtTime(0.2, t);
            g.gain.exponentialRampToValueAtTime(0.001, t + 0.5);
            o.connect(g).connect(audio.destination);
            o.start(t);
            o.stop(t + 0.5);
        });
    } catch (_) {}
}

function next() {
    if (current || !queue.length) return;
    const alert = (current = queue.shift());
    headline.textContent = `${alert.name} • Rp${Number(alert.amount || 0).toLocaleString('id-ID')}`;
    message.textContent = alert.message || '';
    box.classList.add('on');
    ack(alert.id, 'playing');
    chime();

    let spoken = !(alert.tts && window.speechSynthesis);
    let waited = false;
    const finish = () => {
        if (spoken && waited && current === alert) end(true);
    };

    alert.timers = [
        setTimeout(() => { waited = true; finish(); }, 7000),
        setTimeout(() => current === alert && end(true), 30000),
    ];

    if (!spoken) {
        const u = new SpeechSynthesisUtterance(`${alert.name} memberi ${alert.amount} rupiah. ${alert.message || ''}`);
        u.lang = 'id-ID';
        u.onend = u.onerror = () => { spoken = true; finish(); };
        setTimeout(() => current === alert && window.speechSynthesis.speak(u), 700);
    }
}

function end(played) {
    if (!current) return;
    const alert = current;
    current = null;
    alert.timers.forEach(clearTimeout);
    try { window.speechSynthesis?.cancel(); } catch (_) {}
    box.classList.remove('on');
    done.set(alert.id, Date.now());
    if (played) ack(alert.id, 'played');
    setTimeout(next, 600);
}

function sync() {
    fetch(`${api}/pending`, { headers: { Accept: 'application/json' } })
        .then((r) => (r.ok ? r.json() : null))
        .then((r) => r?.data?.forEach((a) => add(a, false)))
        .catch(() => {});
}

// Subscribe via Laravel Echo + Reverb bundled by Vite
if (window.Echo) {
    const channel = window.Echo.channel(`overlay.${token}`);
    channel.listen('.alert', (a) => add(a, true));
    channel.listen('.skip', ({ id }) => {
        const i = queue.findIndex((q) => q.id === id);
        if (i > -1) queue.splice(i, 1);
        if (current?.id === id) end(false);
    });

    const conn = window.Echo.connector?.pusher?.connection;
    if (conn) {
        let delay = 1000;
        let timer = null;
        conn.bind('state_change', ({ current: state }) => {
            clearTimeout(timer);
            if (state === 'connected') {
                delay = 1000;
                sync();
            } else if (['unavailable', 'failed', 'disconnected'].includes(state)) {
                timer = setTimeout(() => conn.connect?.(), delay);
                delay = Math.min(delay * 2, 30000);
            }
        });
    }
}

setInterval(sync, 20000);
sync();
</script>
</body>
</html>
