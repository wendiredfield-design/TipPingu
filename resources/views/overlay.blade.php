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
        html, body { background: transparent !important; margin: 0; overflow: hidden; width: 100%; height: 100%; }
        #stage {
            position: fixed;
            inset: 0;
            display: flex;
            padding: 24px;
            pointer-events: none;
        }
        #stage[data-position="top-left"] { align-items: flex-start; justify-content: flex-start; }
        #stage[data-position="top-center"] { align-items: flex-start; justify-content: center; }
        #stage[data-position="top-right"] { align-items: flex-start; justify-content: flex-end; }
        #stage[data-position="center-left"] { align-items: center; justify-content: flex-start; }
        #stage[data-position="center"] { align-items: center; justify-content: center; }
        #stage[data-position="center-right"] { align-items: center; justify-content: flex-end; }
        #stage[data-position="bottom-left"] { align-items: flex-end; justify-content: flex-start; }
        #stage[data-position="bottom-center"] { align-items: flex-end; justify-content: center; }
        #stage[data-position="bottom-right"] { align-items: flex-end; justify-content: flex-end; }
        #box {
            width: max-content;
            max-width: min(680px, 100%);
            padding: 22px 28px;
            border-radius: 18px;
            background: linear-gradient(160deg, rgba(21, 21, 21, 0.96) 0%, rgba(8, 8, 8, 0.96) 100%);
            border: 1px solid var(--accent-color, #E32636);
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.72), 0 0 36px -10px rgba(181, 18, 27, 0.55), inset 0 1px 0 rgba(255, 255, 255, 0.08);
            color: #F5F5F5;
            text-align: center;
            opacity: 0;
            transition: opacity 0.35s ease, transform 0.35s ease;
            overflow-wrap: anywhere;
            pointer-events: auto;
        }
        #box[data-animation="slide"] { transform: translateY(-28px); }
        #box[data-animation="fade"] { transform: scale(0.97); }
        #box[data-animation="bounce"] { transform: translateY(18px) scale(0.94); }
        #box[data-animation="none"] { transition: none; }
        #box.on { opacity: 1; transform: translateY(0) scale(1); }
        #box[data-font="sans"] { font-family: ui-sans-serif, system-ui, sans-serif; }
        #box[data-font="serif"] { font-family: Georgia, "Times New Roman", serif; }
        #box[data-font="mono"] { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
        #box[data-theme="minimal"] {
            background: rgba(8, 8, 8, 0.76);
            box-shadow: none;
        }
        #accentBar {
            height: 3px;
            width: 84px;
            margin: 0 auto 12px;
            border-radius: 9999px;
            background: var(--accent-color);
            box-shadow: 0 0 14px var(--accent-color, #E32636);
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
        #headline { font-size: var(--text-size, 28px); font-weight: 800; color: #F5F5F5; }
        #headline .amt { color: var(--accent-color, #E32636); }
        #message { margin-top: 8px; font-size: max(16px, calc(var(--text-size, 28px) * 0.75)); color: #E5E5E5; }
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
        #testTag {
            display: inline-block;
            margin-top: 10px;
            padding: 3px 9px;
            border-radius: 9999px;
            background: rgba(227, 38, 54, 0.18);
            color: #FF8A93;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.1em;
        }
    </style>
</head>
<body>
<main id="stage" data-position="{{ $settings['position'] }}">
    <div id="box" data-theme="{{ $settings['theme'] }}" data-font="{{ $settings['font_family'] }}" data-animation="{{ $settings['animation'] }}" role="status" aria-live="polite">
        <div id="accentBar"></div>
        <div id="brandRow">
            <img src="{{ asset('assets/tippingu-logo.png') }}" alt="TipPingu">
            <span>
                @if (($channel ?? 'alert') === 'music')
                    TipPingu Musik
                @elseif (($channel ?? 'alert') === 'mediashare')
                    TipPingu Mediashare
                @else
                    TipPingu Alert
                @endif
            </span>
        </div>
        <div id="headline"></div>
        <div id="message"></div>
        <div id="mediaTag" hidden></div>
        <div id="videoWrap" hidden style="margin-top:12px;border-radius:10px;overflow:hidden;border:1px solid rgba(255,255,255,0.12);background:#000;aspect-ratio:16/9;">
            <iframe id="videoFrame" title="Mediashare Video" allow="autoplay; encrypted-media; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" style="width:100%;height:100%;border:0;"></iframe>
        </div>
        <div id="testTag" hidden>TEST ALERT</div>
    </div>
</main>
<audio id="mediaPlayer" hidden></audio>
<script type="module">
let settings = @json($settings);
const preview = @json($preview);
const overlayChannel = @json($channel ?? 'alert');
const token = @json($preview ? null : $creator->overlay_token);
const api = token ? `/api/overlay/${encodeURIComponent(token)}` : null;
const stage = document.getElementById('stage');
const box = document.getElementById('box');
const headline = document.getElementById('headline');
const message = document.getElementById('message');
const mediaTag = document.getElementById('mediaTag');
const videoWrap = document.getElementById('videoWrap');
const videoFrame = document.getElementById('videoFrame');
const testTag = document.getElementById('testTag');
const mediaPlayer = document.getElementById('mediaPlayer');

const queue = [];
const done = new Map();
let current = null;
let audio = null;
let lastPollingWarningAt = 0;

stage.dataset.position = settings.position;
box.dataset.theme = settings.theme;
box.dataset.animation = settings.animation;
box.style.setProperty('--accent-color', settings.accent_color);
box.style.setProperty('--text-size', `${settings.text_size}px`);

function applySettings(nextSettings) {
    settings = nextSettings;
    stage.dataset.position = settings.position;
    box.dataset.theme = settings.theme;
    box.dataset.font = settings.font_family;
    box.dataset.animation = settings.animation;
    box.style.setProperty('--accent-color', settings.accent_color);
    box.style.setProperty('--text-size', `${settings.text_size}px`);
}

function add(alert) {
    if (!alert || alert.id == null) return;
    if (!alert.is_test) {
        const type = alert.media_type || 'text';
        const isMusic = type === 'music';
        const isMediashare = ['video_link', 'voice_note', 'audio'].includes(type);
        if (overlayChannel === 'music' && !isMusic) return;
        if (overlayChannel === 'mediashare' && !isMediashare) return;
        if (overlayChannel === 'alert' && (isMediashare || isMusic)) return;
    }
    const now = Date.now();
    for (const [id, completedAt] of done) {
        if (now - completedAt >= 30000) done.delete(id);
    }
    if (now - (done.get(alert.id) || 0) < 30000) return;
    if (current?.id === alert.id || queue.some((q) => q.id === alert.id)) return;
    queue.push(alert);
    next();
}

function ack(id, state) {
    if (!api) return;
    fetch(`${api}/ack/${encodeURIComponent(id)}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ state }),
    }).then((response) => {
        if (!response.ok) throw new Error(`Overlay acknowledgement failed (${response.status}).`);
    }).catch((error) => console.warn('TipPingu overlay acknowledgement failed.', error));
}

function chime() {
    if (!settings.sound_enabled || settings.volume === 0) return;
    const AudioContextConstructor = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextConstructor) {
        console.warn('TipPingu overlay sound is not supported by this browser.');
        return;
    }

    try {
        audio ??= new AudioContextConstructor();
        const resumed = audio.resume?.();
        resumed?.catch((error) => console.warn('TipPingu overlay audio could not resume.', error));
        [880, 1320].forEach((freq, i) => {
            const o = audio.createOscillator();
            const g = audio.createGain();
            const t = audio.currentTime + i * 0.15;
            o.frequency.value = freq;
            g.gain.setValueAtTime(0.2 * (settings.volume / 100), t);
            g.gain.exponentialRampToValueAtTime(0.001, t + 0.5);
            o.connect(g).connect(audio.destination);
            o.start(t);
            o.stop(t + 0.5);
        });
    } catch (error) {
        console.warn('TipPingu overlay sound could not be played.', error);
    }
}

function next() {
    if (current || !queue.length) return;
    const alert = (current = queue.shift());

    headline.replaceChildren();
    const headlineParts = [];
    if (settings.show_name && alert.name) headlineParts.push(document.createTextNode(alert.name));
    if (settings.show_amount) {
        const amount = document.createElement('span');
        amount.className = 'amt';
        amount.textContent = `Rp${Number(alert.amount || 0).toLocaleString('id-ID')}`;
        headlineParts.push(amount);
    }
    headlineParts.forEach((part, index) => {
        if (index > 0) headline.append(document.createTextNode(' • '));
        headline.append(part);
    });

    message.hidden = !settings.show_message || !alert.message;
    message.textContent = settings.show_message ? (alert.message || '') : '';
    testTag.hidden = !alert.is_test;

    const mediaType = alert.media_type || 'text';
    const rawEmbed = typeof alert.media?.embed_url === 'string' ? alert.media.embed_url : '';
    const safeEmbedUrl = rawEmbed.startsWith('https://www.youtube-nocookie.com/embed/') || rawEmbed.startsWith('https://player.vimeo.com/video/')
        ? rawEmbed
        : '';

    if ((mediaType === 'video_link' || mediaType === 'music') && safeEmbedUrl) {
        mediaTag.hidden = false;
        mediaTag.textContent = mediaType === 'music' ? 'Musik YouTube' : 'Mediashare YouTube';
        const sep = safeEmbedUrl.includes('?') ? '&' : '?';
        videoFrame.src = `${safeEmbedUrl}${sep}autoplay=1`;
        videoWrap.hidden = false;
    } else if (mediaType === 'video_link' || mediaType === 'music') {
        mediaTag.hidden = false;
        mediaTag.textContent = mediaType === 'music' ? 'Request Musik' : 'Lampiran video';
        videoFrame.removeAttribute('src');
        videoWrap.hidden = true;
    } else if ((mediaType === 'voice_note' || mediaType === 'audio') && alert.media?.url) {
        mediaTag.hidden = false;
        mediaTag.textContent = mediaType === 'voice_note'
            ? 'Voice Note'
            : 'Audio';
        videoFrame.removeAttribute('src');
        videoWrap.hidden = true;
    } else {
        mediaTag.hidden = true;
        videoFrame.removeAttribute('src');
        videoWrap.hidden = true;
    }

    box.classList.add('on');
    if (!alert.is_test) ack(alert.id, 'playing');
    chime();

    const hasAudioMedia = Boolean((mediaType === 'voice_note' || mediaType === 'audio') && alert.media?.url);
    let spoken = hasAudioMedia || !(alert.tts && window.speechSynthesis);
    let mediaDone = !hasAudioMedia;
    let waited = false;

    const finish = () => {
        if (spoken && mediaDone && waited && current === alert) end(true);
    };

    const rawPlayDuration = Number(alert.play_duration || 0);
    const isLongMedia = mediaType === 'music' || mediaType === 'video_link' || mediaType === 'voice_note' || mediaType === 'audio';
    const duration = (isLongMedia && rawPlayDuration >= 5)
        ? Math.min(1800, rawPlayDuration) * 1000
        : Math.max(5, Math.min(60, Number(settings.alert_duration) || 12)) * 1000;
    alert.timers = [
        setTimeout(() => { waited = true; finish(); }, duration),
        setTimeout(() => current === alert && end(true), duration + 5000),
    ];

    if (hasAudioMedia) {
        mediaPlayer.src = alert.media.url;
        mediaPlayer.onended = () => { mediaDone = true; finish(); };
        mediaPlayer.onerror = () => {
            console.warn('TipPingu overlay media could not be loaded.');
            mediaDone = true;
            finish();
        };
        setTimeout(() => {
            if (current !== alert) return;
            mediaPlayer.play().catch((error) => {
                console.warn('TipPingu overlay media could not be played.', error);
                mediaDone = true;
                finish();
            });
        }, 750);
    } else if (!spoken) {
        const speechParts = [];
        if (settings.show_name && alert.name) speechParts.push(alert.name);
        if (settings.show_amount) speechParts.push(`${Number(alert.amount || 0).toLocaleString('id-ID')} rupiah`);
        if (settings.show_message && alert.message) speechParts.push(alert.message);
        const u = new SpeechSynthesisUtterance(speechParts.join('. '));
        u.lang = 'id-ID';
        u.onend = u.onerror = () => { spoken = true; finish(); };
        setTimeout(() => {
            if (current !== alert) return;
            try {
                window.speechSynthesis.speak(u);
            } catch (error) {
                console.warn('TipPingu overlay text-to-speech could not be played.', error);
                spoken = true;
                finish();
            }
        }, 700);
    }
}

function end(played) {
    if (!current) return;
    const alert = current;
    current = null;
    alert.timers.forEach(clearTimeout);
    try {
        window.speechSynthesis?.cancel();
    } catch (error) {
        console.warn('TipPingu overlay text-to-speech could not be stopped.', error);
    }
    try {
        mediaPlayer.pause();
        mediaPlayer.removeAttribute('src');
    } catch (error) {
        console.warn('TipPingu overlay media could not be stopped.', error);
    }
    try {
        videoFrame.removeAttribute('src');
        videoWrap.hidden = true;
    } catch (_) {}
    box.classList.remove('on');
    done.set(alert.id, Date.now());
    if (played && !alert.is_test) ack(alert.id, 'played');
    setTimeout(next, 600);
}

function reportPollingFailure(error) {
    const now = Date.now();
    if (now - lastPollingWarningAt < 30000) return;
    lastPollingWarningAt = now;
    console.warn('TipPingu overlay polling failed; it will retry.', error);
}

function sync() {
    if (!api) return;
    fetch(`${api}/pending?channel=${encodeURIComponent(overlayChannel)}`, { headers: { Accept: 'application/json' } })
        .then((r) => {
            if (!r.ok) throw new Error(`Overlay polling returned HTTP ${r.status}.`);
            return r.json();
        })
        .then((r) => {
            if (r.settings) applySettings(r.settings);
            if (!settings.enabled) {
                queue.length = 0;
                if (current) end(false);
                return;
            }
            const skipped = new Set((r.skipped_ids || []).map(String));
            for (let i = queue.length - 1; i >= 0; i--) {
                if (skipped.has(String(queue[i].id))) queue.splice(i, 1);
            }
            if (current && skipped.has(String(current.id))) end(false);
            r.data?.forEach(add);
            if (r.test_alert) add(r.test_alert);
        })
        .catch(reportPollingFailure);
}

// Subscribe via Laravel Echo + Reverb bundled by Vite
if (preview) {
    add({
        id: 'preview',
        name: 'Donatur Contoh',
        amount: 25000,
        message: 'Terima kasih atas dukungannya!',
        media_type: 'text',
        is_test: true,
    });
} else if (token && window.Echo) {
    const channel = window.Echo.channel(`overlay.${token}`);
    channel.listen('.alert', add);
    channel.listen('.test-alert', add);
    channel.listen('.skip', ({ id }) => {
        const i = queue.findIndex((q) => String(q.id) === String(id));
        if (i > -1) queue.splice(i, 1);
        if (String(current?.id) === String(id)) end(false);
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

if (!preview) {
    setInterval(sync, 20000);
    sync();
}
</script>
</body>
</html>
