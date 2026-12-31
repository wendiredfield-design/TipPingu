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
        #box[data-channel="music"] {
            max-width: min(520px, 100%);
            border-color: rgba(16, 185, 129, 0.65);
            background: linear-gradient(155deg, rgba(6, 26, 22, 0.96) 0%, rgba(8, 12, 14, 0.97) 100%);
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.75), 0 0 38px -10px rgba(16, 185, 129, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.08);
        }
        #box[data-channel="music"] #accentBar {
            background: linear-gradient(90deg, #10B981, #FDE047, #10B981);
            box-shadow: 0 0 14px rgba(16, 185, 129, 0.7);
            width: 120px;
        }
        #box[data-channel="music"] #mediaTag {
            color: #6EE7B7;
            background: rgba(16, 185, 129, 0.18);
            border-color: rgba(16, 185, 129, 0.48);
        }
        #musicEq {
            display: inline-flex;
            align-items: flex-end;
            gap: 3px;
            height: 14px;
            margin-left: 4px;
        }
        #musicEq span {
            width: 3px;
            border-radius: 9999px;
            background: #10B981;
            animation: eqBounce 0.9s ease-in-out infinite alternate;
        }
        #musicEq span:nth-child(2) { animation-delay: 0.2s; background: #FDE047; }
        #musicEq span:nth-child(3) { animation-delay: 0.4s; }
        #musicEq span:nth-child(4) { animation-delay: 0.15s; background: #34D399; }
        @keyframes eqBounce {
            from { height: 4px; }
            to { height: 14px; }
        }
        #musicProgressWrap {
            margin-top: 12px;
            height: 4px;
            width: 100%;
            overflow: hidden;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.12);
        }
        #musicProgressBar {
            height: 100%;
            width: 0%;
            border-radius: 9999px;
            background: linear-gradient(90deg, #10B981, #FDE047);
            transition: width linear;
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
    <div id="box" data-channel="{{ $channel ?? 'alert' }}" data-theme="{{ $settings['theme'] }}" data-font="{{ $settings['font_family'] }}" data-animation="{{ $settings['animation'] }}" role="status" aria-live="polite">
        <div id="accentBar"></div>
        <div id="brandRow">
            <img src="{{ asset('assets/tippingu-logo.png') }}" alt="TipPingu">
            <span>
                @if (($channel ?? 'alert') === 'music')
                    Now Playing • Musik YT
                @elseif (($channel ?? 'alert') === 'mediashare')
                    TipPingu Mediashare
                @else
                    TipPingu Alert
                @endif
            </span>
            @if (($channel ?? 'alert') === 'music')
                <span id="musicEq" aria-hidden="true"><span></span><span></span><span></span><span></span></span>
            @endif
        </div>
        <div id="headline"></div>
        <div id="message"></div>
        <div id="mediaTag" hidden></div>
        <div id="videoWrap" hidden style="margin-top:12px;border-radius:10px;overflow:hidden;border:1px solid rgba(255,255,255,0.12);background:#000;aspect-ratio:16/9;">
            <iframe id="videoFrame" title="Mediashare Video" allow="autoplay; encrypted-media; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" style="width:100%;height:100%;border:0;"></iframe>
        </div>
        <div id="directVideoWrap" hidden style="margin-top:12px;border-radius:10px;overflow:hidden;border:1px solid rgba(255,255,255,0.12);background:#000;aspect-ratio:16/9;">
            <video id="directVideoPlayer" playsinline autoplay style="width:100%;height:100%;object-fit:contain;"></video>
        </div>
        @if (($channel ?? 'alert') === 'music')
            <div id="musicProgressWrap" hidden><div id="musicProgressBar"></div></div>
        @endif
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
const directVideoWrap = document.getElementById('directVideoWrap');
const directVideoPlayer = document.getElementById('directVideoPlayer');
const musicProgressWrap = document.getElementById('musicProgressWrap');
const musicProgressBar = document.getElementById('musicProgressBar');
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
    const provider = String(alert.media?.provider || '').toLowerCase();
    const startSec = Math.max(0, Number(alert.video_start_seconds ?? alert.media?.start_seconds ?? 0));
    const rawEmbed = typeof alert.media?.embed_url === 'string' ? alert.media.embed_url : '';
    const allowedEmbedPrefixes = [
        'https://www.youtube-nocookie.com/embed/',
        'https://player.vimeo.com/video/',
        'https://www.tiktok.com/player/v1/',
        'https://www.instagram.com/',
        'https://www.dailymotion.com/embed/video/',
        'https://streamable.com/e/',
        'https://www.facebook.com/plugins/video.php?',
        'https://player.twitch.tv/',
        'https://clips.twitch.tv/embed',
    ];
    let safeEmbedUrl = allowedEmbedPrefixes.some((p) => rawEmbed.startsWith(p)) ? rawEmbed : '';
    if (safeEmbedUrl && (safeEmbedUrl.startsWith('https://player.twitch.tv/') || safeEmbedUrl.startsWith('https://clips.twitch.tv/embed'))) {
        try {
            const tu = new URL(safeEmbedUrl);
            tu.searchParams.set('parent', location.hostname || 'localhost');
            safeEmbedUrl = tu.toString();
        } catch (_) {}
    }

    const fmtBadgeTime = (sec) => {
        const s = Math.max(0, Math.floor(sec));
        return `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`;
    };
    const fmtBadgeDur = (sec) => {
        const s = Math.max(0, Math.floor(sec));
        const m = Math.floor(s / 60);
        const rem = s % 60;
        return m > 0 ? `${m} mnt ${rem} dtk` : `${rem} dtk`;
    };
    const providerLabels = {
        youtube: 'YouTube',
        vimeo: 'Vimeo',
        tiktok: 'TikTok',
        instagram: 'Instagram',
        twitch: 'Twitch',
        dailymotion: 'Dailymotion',
        streamable: 'Streamable',
        facebook: 'Facebook',
        direct_video: 'Video',
        other: 'Video Eksternal',
    };
    const rawPlayDuration = Number(alert.play_duration || 0);
    const metaParts = [];
    if (startSec > 0 && mediaType === 'video_link') metaParts.push(`Mulai ${fmtBadgeTime(startSec)}`);
    if (rawPlayDuration >= 5) metaParts.push(fmtBadgeDur(rawPlayDuration));
    const metaSuffix = metaParts.length ? ` • ${metaParts.join(' • ')}` : '';

    if (mediaType === 'video_link' && provider === 'direct_video' && alert.media?.url?.startsWith('https://') && directVideoWrap && directVideoPlayer) {
        mediaTag.hidden = false;
        mediaTag.textContent = `Mediashare Video${metaSuffix}`;
        videoFrame.removeAttribute('src');
        videoWrap.hidden = true;
        directVideoWrap.hidden = false;
        directVideoPlayer.src = alert.media.url;
        directVideoPlayer.onloadedmetadata = () => {
            if (startSec > 0 && Number.isFinite(directVideoPlayer.duration)) {
                directVideoPlayer.currentTime = Math.min(startSec, Math.max(0, directVideoPlayer.duration - 1));
            }
        };
        directVideoPlayer.play?.().catch(() => {});
    } else if ((mediaType === 'video_link' || mediaType === 'music') && safeEmbedUrl) {
        mediaTag.hidden = false;
        if (mediaType === 'music') {
            mediaTag.textContent = `Musik YouTube Full${rawPlayDuration >= 5 ? ` • maks ${fmtBadgeDur(rawPlayDuration)}` : ''}`;
        } else {
            const pLabel = providerLabels[provider] || 'Video';
            mediaTag.textContent = `Mediashare ${pLabel}${metaSuffix}`;
        }
        if (directVideoWrap) directVideoWrap.hidden = true;
        if (directVideoPlayer) directVideoPlayer.removeAttribute('src');
        const [basePart, hashPart] = safeEmbedUrl.split('#');
        const sep = basePart.includes('?') ? '&' : '?';
        let finalSrc = basePart.includes('autoplay=') ? basePart : `${basePart}${sep}autoplay=1`;
        if (hashPart) finalSrc += `#${hashPart}`;
        videoFrame.src = finalSrc;
        videoWrap.hidden = false;
    } else if (mediaType === 'video_link' || mediaType === 'music') {
        mediaTag.hidden = false;
        const pLabel = providerLabels[provider] || 'Video';
        mediaTag.textContent = mediaType === 'music' ? 'Request Musik YouTube' : `Mediashare ${pLabel}${metaSuffix}`;
        videoFrame.removeAttribute('src');
        videoWrap.hidden = true;
        if (directVideoWrap) directVideoWrap.hidden = true;
        if (directVideoPlayer) directVideoPlayer.removeAttribute('src');
    } else if ((mediaType === 'voice_note' || mediaType === 'audio') && alert.media?.url) {
        mediaTag.hidden = false;
        mediaTag.textContent = (mediaType === 'voice_note' ? 'Voice Note' : 'Audio') + metaSuffix;
        videoFrame.removeAttribute('src');
        videoWrap.hidden = true;
        if (directVideoWrap) directVideoWrap.hidden = true;
        if (directVideoPlayer) directVideoPlayer.removeAttribute('src');
    } else {
        mediaTag.hidden = true;
        videoFrame.removeAttribute('src');
        videoWrap.hidden = true;
        if (directVideoWrap) directVideoWrap.hidden = true;
        if (directVideoPlayer) directVideoPlayer.removeAttribute('src');
    }

    box.classList.add('on');
    if (!alert.is_test) ack(alert.id, 'playing');
    chime();

    const hasAudioMedia = Boolean((mediaType === 'voice_note' || mediaType === 'audio') && alert.media?.url);
    let spoken = hasAudioMedia || mediaType === 'music' || !(alert.tts && window.speechSynthesis);
    let mediaDone = !hasAudioMedia;
    let waited = false;

    const finish = () => {
        if (spoken && mediaDone && waited && current === alert) end(true);
    };

    const isLongMedia = mediaType === 'music' || mediaType === 'video_link' || mediaType === 'voice_note' || mediaType === 'audio';
    const duration = (isLongMedia && rawPlayDuration >= 5)
        ? Math.min(1800, rawPlayDuration) * 1000
        : Math.max(5, Math.min(60, Number(settings.alert_duration) || 12)) * 1000;
    if (musicProgressWrap && musicProgressBar) {
        if (mediaType === 'music') {
            musicProgressWrap.hidden = false;
            musicProgressBar.style.transitionDuration = '0ms';
            musicProgressBar.style.width = '0%';
            requestAnimationFrame(() => {
                musicProgressBar.style.transitionDuration = `${duration}ms`;
                musicProgressBar.style.width = '100%';
            });
        } else {
            musicProgressWrap.hidden = true;
        }
    }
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
    try {
        directVideoPlayer?.pause?.();
        directVideoPlayer?.removeAttribute?.('src');
        if (directVideoWrap) directVideoWrap.hidden = true;
    } catch (_) {}
    if (musicProgressWrap && musicProgressBar) {
        musicProgressWrap.hidden = true;
        musicProgressBar.style.transitionDuration = '0ms';
        musicProgressBar.style.width = '0%';
    }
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

let wsConnected = false;
let pollIntervalId = null;

function scheduleFastPoll(intervalMs) {
    if (pollIntervalId) clearInterval(pollIntervalId);
    pollIntervalId = setInterval(sync, intervalMs);
}

// Subscribe via Laravel Echo + Reverb bundled by Vite
if (preview) {
    add({
        id: 'preview',
        name: 'Donatur Contoh',
        amount: 25000,
        message: 'Terima kasih atas dukungannya!',
        media_type: overlayChannel === 'music' ? 'music' : (overlayChannel === 'mediashare' ? 'video_link' : 'text'),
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
                wsConnected = true;
                delay = 1000;
                scheduleFastPoll(15000);
                sync();
            } else if (['unavailable', 'failed', 'disconnected'].includes(state)) {
                wsConnected = false;
                scheduleFastPoll(2500);
                timer = setTimeout(() => conn.connect?.(), delay);
                delay = Math.min(delay * 2, 30000);
            }
        });
    }
}

if (!preview) {
    // Fast 2.5s polling fallback guarantees < 7s overlay arrival even if Reverb WS drops
    scheduleFastPoll(wsConnected ? 15000 : 2500);
    sync();
}
</script>
</body>
</html>
