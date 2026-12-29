<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/favicon-32x32.png') }}">
    <title>Overlay Donasi — TipPingu</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html, body { background: transparent !important; margin: 0; overflow: hidden; }
        #box {
            margin: 24px auto;
            max-width: 680px;
            padding: 22px 28px;
            border-radius: 18px;
            background: linear-gradient(160deg, rgba(21, 21, 21, 0.96) 0%, rgba(8, 8, 8, 0.96) 100%);
            border: 1px solid rgba(227, 38, 54, 0.65);
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.72), 0 0 36px -10px rgba(181, 18, 27, 0.55), inset 0 1px 0 rgba(255, 255, 255, 0.08);
            color: #F5F5F5;
            text-align: center;
            opacity: 0;
            transform: translateY(-28px) scale(0.97);
            transition: opacity 0.35s ease, transform 0.35s ease;
            overflow-wrap: anywhere;
        }
        #box.on { opacity: 1; transform: translateY(0) scale(1); }
        #accentBar {
            height: 3px;
            width: 84px;
            margin: 0 auto 12px;
            border-radius: 9999px;
            background: linear-gradient(90deg, #B5121B, #E32636, #B5121B);
            box-shadow: 0 0 14px rgba(227, 38, 54, 0.8);
        }
        #brandRow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #A0A0A0;
        }
        #brandRow img { width: 24px; height: 24px; object-fit: contain; }
        #headline { font-size: clamp(22px, 3.6vw, 34px); font-weight: 800; color: #F5F5F5; }
        #headline .amt { color: #E32636; }
        #message { margin-top: 8px; font-size: clamp(16px, 2.5vw, 24px); color: #E5E5E5; }
        #mediaTag {
            display: inline-block;
            margin-top: 10px;
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            color: #FF8A93;
            background: rgba(181, 18, 27, 0.25);
            border: 1px solid rgba(227, 38, 54, 0.5);
        }
        #mediaDetails { margin-top: 8px; font-size: 12px; color: #B8B8B8; }
        #youtubePlayerWrap {
            width: min(100%, 560px);
            aspect-ratio: 16 / 9;
            margin: 14px auto 0;
            overflow: hidden;
            border-radius: 12px;
            background: #000;
        }
        #youtubePlayerWrap iframe, #youtubePlayerWrap > div { width: 100%; height: 100%; border: 0; }
    </style>
</head>
<body>
<div id="box" role="status" aria-live="polite">
    <div id="accentBar"></div>
    <div id="brandRow">
        <img src="{{ asset('assets/tippingu-logo.png') }}" alt="TipPingu">
        <span>TipPingu Alert</span>
    </div>
    <div id="headline"></div>
    <div id="message"></div>
    <div id="mediaTag" hidden></div>
    <div id="mediaDetails" hidden></div>
    <div id="youtubePlayerWrap" hidden><div id="youtubePlayer"></div></div>
</div>
<audio id="mediaPlayer" hidden></audio>
<script type="module">
const token = @json($creator->overlay_token);
const api = `/api/overlay/${encodeURIComponent(token)}`;
const box = document.getElementById('box');
const headline = document.getElementById('headline');
const message = document.getElementById('message');
const mediaTag = document.getElementById('mediaTag');
const mediaDetails = document.getElementById('mediaDetails');
const mediaPlayer = document.getElementById('mediaPlayer');
const youtubePlayerWrap = document.getElementById('youtubePlayerWrap');
const youtubePlayerRoot = document.getElementById('youtubePlayer');

const queue = [];
const done = new Map();
let current = null;
let audio = null;
let youtubePlayer = null;
let youtubeApiPromise = null;
let youtubeTimer = null;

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

function loadYouTubeApi() {
    if (window.YT?.Player) return Promise.resolve(window.YT);
    if (youtubeApiPromise) return youtubeApiPromise;

    youtubeApiPromise = new Promise((resolve, reject) => {
        const timer = setTimeout(() => reject(new Error('YouTube player tidak merespons.')), 12000);
        window.onYouTubeIframeAPIReady = () => {
            clearTimeout(timer);
            resolve(window.YT);
        };
        const script = document.createElement('script');
        script.src = 'https://www.youtube.com/iframe_api';
        script.async = true;
        script.onerror = () => {
            clearTimeout(timer);
            reject(new Error('YouTube player gagal dimuat.'));
        };
        document.head.append(script);
    });

    return youtubeApiPromise;
}

function stopYouTube() {
    clearTimeout(youtubeTimer);
    youtubeTimer = null;
    if (youtubePlayer) {
        try {
            youtubePlayer.stopVideo();
            youtubePlayer.destroy();
        } catch (_) {}
        youtubePlayer = null;
    }
    youtubePlayerRoot.replaceChildren();
    youtubePlayerWrap.hidden = true;
}

function playYouTube(alert, mediaFinished) {
    const videoId = String(alert.youtube_video_id || '');
    const duration = Math.max(10, Math.min(180, Number(alert.media_play_duration_seconds || 0)));
    const start = Math.max(0, Number(alert.youtube_start_seconds || 0));
    if (!/^[A-Za-z0-9_-]{11}$/.test(videoId) || !duration) {
        mediaFinished();
        return;
    }

    youtubePlayerWrap.hidden = false;
    mediaDetails.hidden = false;
    mediaDetails.textContent = `${alert.youtube_title || 'Video YouTube'} • ${alert.youtube_channel || 'YouTube'} • Atribusi: YouTube`;
    let finished = false;
    const finish = () => {
        if (current !== alert || finished) return;
        finished = true;
        stopYouTube();
        mediaFinished();
    };

    loadYouTubeApi().then((YT) => {
        if (current !== alert) return;
        youtubePlayerRoot.replaceChildren();
        const target = document.createElement('div');
        youtubePlayerRoot.append(target);
        youtubePlayer = new YT.Player(target, {
            width: '560',
            height: '315',
            videoId,
            playerVars: {
                autoplay: 1,
                controls: 1,
                playsinline: 1,
                rel: 0,
                start,
                end: Math.min(Number(alert.youtube_duration_seconds || start + duration), start + duration),
                origin: location.origin,
            },
            events: {
                onReady: (event) => {
                    if (current !== alert) {
                        event.target.destroy();
                        return;
                    }
                    event.target.setVolume(Math.max(0, Math.min(100, Number(alert.media_volume ?? 100))));
                    event.target.seekTo(start, true);
                    event.target.playVideo();
                    youtubeTimer = setTimeout(() => {
                        event.target.stopVideo();
                        finish();
                    }, duration * 1000);
                },
                onStateChange: (event) => {
                    if (event.data === YT.PlayerState.ENDED) finish();
                },
                onError: () => {
                    mediaDetails.textContent = 'Video tidak dapat di-embed; alert teks tetap tampil. Atribusi: YouTube';
                    finish();
                },
            },
        });
    }).catch(() => {
        mediaDetails.textContent = 'Video tidak dapat dimuat; alert teks tetap tampil. Atribusi: YouTube';
        finish();
    });
}

function next() {
    if (current || !queue.length) {
        scheduleSync();
        return;
    }
    const alert = (current = queue.shift());
    scheduleSync();

    headline.replaceChildren();
    headline.append(document.createTextNode(`${alert.name} • `));
    const amtSpan = document.createElement('span');
    amtSpan.className = 'amt';
    amtSpan.textContent = `Rp${Number(alert.amount || 0).toLocaleString('id-ID')}`;
    headline.append(amtSpan);

    message.textContent = alert.message || '';

    const mediaType = alert.media_type || 'text';
    const youtubeMedia = mediaType === 'video_link' && alert.media_enabled
        && /^[A-Za-z0-9_-]{11}$/.test(String(alert.youtube_video_id || ''))
        && Number(alert.media_play_duration_seconds) >= 10;
    const audioMedia = (mediaType === 'voice_note' || mediaType === 'audio') && alert.media?.url;
    if (mediaType === 'video_link' && alert.video_url && alert.media_enabled) {
        mediaTag.hidden = false;
        const label = alert.media_category === 'music' && alert.video_provider === 'youtube'
            ? 'YOUTUBE MUSIC'
            : String(alert.video_provider || 'VIDEO').toUpperCase();
        mediaTag.textContent = `Lampiran ${label}`;
    } else if (audioMedia) {
        mediaTag.hidden = false;
        mediaTag.textContent = mediaType === 'voice_note'
            ? 'Voice Note'
            : `Audio: ${alert.media.original_name || 'Musik'}`;
    } else {
        mediaTag.hidden = true;
    }

    box.classList.add('on');
    ack(alert.id, 'playing');
    chime();

    const hasMedia = Boolean(youtubeMedia || audioMedia);
    let spoken = !(alert.tts && window.speechSynthesis);
    let mediaDone = !hasMedia;
    let waited = false;
    let mediaStarted = false;

    const finish = () => {
        if (spoken && mediaDone && waited && current === alert) end(true);
    };

    const startMedia = () => {
        if (current !== alert || mediaStarted) return;
        mediaStarted = true;
        if (youtubeMedia) {
            mediaDone = false;
            playYouTube(alert, () => {
                mediaDone = true;
                finish();
            });
        } else if (audioMedia) {
            mediaDone = false;
            mediaPlayer.volume = 1;
            mediaPlayer.src = alert.media.url;
            mediaPlayer.onended = () => { mediaDone = true; finish(); };
            mediaPlayer.onerror = () => { mediaDone = true; finish(); };
            setTimeout(() => {
                if (current !== alert) return;
                mediaPlayer.play().catch(() => { mediaDone = true; finish(); });
            }, 100);
        }
    };

    const youtubeDuration = youtubeMedia ? Math.min(180, Number(alert.media_play_duration_seconds)) : 0;
    alert.timers = [
        setTimeout(() => { waited = true; finish(); }, 7000),
        setTimeout(() => current === alert && end(true), Math.max(45000, (youtubeDuration + 45) * 1000)),
    ];

    if (!spoken) {
        const u = new SpeechSynthesisUtterance(`${alert.name} memberi ${alert.amount} rupiah. ${alert.message || ''}`);
        u.lang = 'id-ID';
        u.onend = u.onerror = () => {
            spoken = true;
            startMedia();
            finish();
        };
        setTimeout(() => {
            if (current !== alert) return;
            window.speechSynthesis.speak(u);
        }, 700);
    } else {
        setTimeout(startMedia, 700);
    }
}

function end(played) {
    if (!current) return;
    const alert = current;
    current = null;
    alert.timers.forEach(clearTimeout);
    try { window.speechSynthesis?.cancel(); } catch (_) {}
    stopYouTube();
    try {
        mediaPlayer.pause();
        mediaPlayer.removeAttribute('src');
        mediaPlayer.load();
    } catch (_) {}
    box.classList.remove('on');
    mediaTag.hidden = true;
    mediaDetails.hidden = true;
    mediaDetails.textContent = '';
    done.set(alert.id, Date.now());
    if (played) ack(alert.id, 'played');
    setTimeout(next, 600);
}

function sync() {
    return fetch(`${api}/pending`, { headers: { Accept: 'application/json' } })
        .then((r) => {
            if (r.status === 404) {
                queue.length = 0;
                if (current) end(false);
                return null;
            }
            return r.ok ? r.json() : null;
        })
        .then((r) => {
            if (!r) return;
            const skipped = new Set((r.skipped_ids || []).map(Number));
            for (let i = queue.length - 1; i >= 0; i--) {
                if (skipped.has(Number(queue[i].id))) queue.splice(i, 1);
            }
            if (current && skipped.has(Number(current.id))) end(false);
            r.data?.forEach((a) => add(a, false));
        })
        .catch(() => {});
}

let syncTimer = null;
function scheduleSync() {
    clearTimeout(syncTimer);
    syncTimer = setTimeout(() => {
        sync().finally(scheduleSync);
    }, current || queue.length ? 2000 : 20000);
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

sync();
scheduleSync();
</script>
</body>
</html>
