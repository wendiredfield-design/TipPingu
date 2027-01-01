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
        html, body {
            background: transparent !important;
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }
        #stage {
            position: fixed;
            inset: 0;
            display: flex;
            padding: 16px;
            background: transparent !important;
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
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
            width: fit-content;
            max-width: min(640px, calc(100vw - 32px));
            padding: 14px 18px;
            border-radius: 16px;
            background: transparent !important;
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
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
            background: transparent !important;
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
        }
        #box[data-channel="music"] {
            width: fit-content;
            max-width: min(460px, calc(100vw - 32px));
            padding: 12px 16px;
            background: transparent !important;
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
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
            color: #E5E5E5;
            text-shadow: 0 2px 6px rgba(0, 0, 0, 0.9);
        }
        #brandRow img { width: 24px; height: 24px; object-fit: contain; }
        #headline { font-size: var(--text-size, 28px); font-weight: 800; color: #F5F5F5; text-shadow: 0 2px 6px rgba(0, 0, 0, 0.9); }
        #headline .amt { color: var(--accent-color, #E32636); text-shadow: 0 2px 6px rgba(0, 0, 0, 0.9); }
        #message { margin-top: 8px; font-size: max(16px, calc(var(--text-size, 28px) * 0.75)); color: #E5E5E5; text-shadow: 0 2px 6px rgba(0, 0, 0, 0.9); }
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
            text-shadow: 0 2px 6px rgba(0, 0, 0, 0.9);
        }
        #musicCardTitle, #musicCardArtist, #musicCardDonor {
            text-shadow: 0 2px 6px rgba(0, 0, 0, 0.9);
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
        <div id="musicCardWrap" hidden style="width:fit-content;max-width:100%;margin-top:8px;display:none;align-items:center;gap:14px;text-align:left;background:transparent;border:none;outline:none;box-shadow:none;">
            <img id="musicCardThumb" src="" alt="Cover lagu" style="width:72px;height:72px;border-radius:10px;object-fit:cover;flex-shrink:0;border:none;outline:none;background:transparent;">
            <div style="min-width:0;flex:1;">
                <p id="musicCardTitle" style="margin:0;font-size:15px;font-weight:800;color:#F5F5F5;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Memutar Lagu...</p>
                <p id="musicCardArtist" style="margin:2px 0 0;font-size:12px;color:#6EE7B7;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">YouTube Music</p>
                <p id="musicCardDonor" style="margin:4px 0 0;font-size:11px;font-weight:600;color:#D4D4D4;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"></p>
            </div>
        </div>
        <div id="mediaTag" hidden></div>
        <div id="videoWrap" hidden style="margin-top:12px;border-radius:10px;overflow:hidden;border:none;outline:none;box-shadow:none;background:transparent;aspect-ratio:16/9;">
            <iframe id="videoFrame" title="Mediashare Video" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" style="width:100%;height:100%;border:0;outline:none;background:transparent;"></iframe>
        </div>
        <div id="directVideoWrap" hidden style="margin-top:12px;border-radius:10px;overflow:hidden;border:none;outline:none;box-shadow:none;background:transparent;aspect-ratio:16/9;">
            <video id="directVideoPlayer" playsinline autoplay style="width:100%;height:100%;object-fit:contain;background:transparent;"></video>
        </div>
        <div id="imageWrap" hidden style="margin-top:12px;border-radius:10px;overflow:hidden;border:none;outline:none;box-shadow:none;background:transparent;">
            <img id="imageMediaEl" alt="Media donasi" style="max-width:100%;max-height:360px;display:block;margin:0 auto;object-fit:contain;background:transparent;">
        </div>
        <div id="linkCardWrap" hidden style="margin-top:12px;padding:6px 10px;border-radius:10px;background:transparent;border:none;outline:none;box-shadow:none;font-size:12px;color:#E5E5E5;text-shadow:0 2px 6px rgba(0,0,0,0.9);">
            <span id="linkCardText">Tautan media tersedia untuk dibuka.</span>
        </div>
        @if (($channel ?? 'alert') === 'music')
            <div id="musicProgressWrap" hidden><div id="musicProgressBar"></div></div>
        @endif
        <div id="testTag" hidden>TEST ALERT</div>
        <button id="audioUnlockBtn" type="button" hidden style="margin-top:12px;padding:8px 16px;border-radius:9999px;border:1px solid #E32636;background:rgba(181,18,27,0.85);color:#fff;font-size:12px;font-weight:700;cursor:pointer;pointer-events:auto;">Aktifkan Audio Overlay (OBS: Klik Kanan Source → Interact)</button>
    </div>
</main>
<audio id="mediaPlayer" hidden></audio>
<audio id="ttsPlayer" hidden></audio>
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
const musicCardWrap = document.getElementById('musicCardWrap');
const musicCardThumb = document.getElementById('musicCardThumb');
const musicCardTitle = document.getElementById('musicCardTitle');
const musicCardArtist = document.getElementById('musicCardArtist');
const musicCardDonor = document.getElementById('musicCardDonor');
const videoWrap = document.getElementById('videoWrap');
const directVideoWrap = document.getElementById('directVideoWrap');
const directVideoPlayer = document.getElementById('directVideoPlayer');
const imageWrap = document.getElementById('imageWrap');
const imageMediaEl = document.getElementById('imageMediaEl');
const linkCardWrap = document.getElementById('linkCardWrap');
const linkCardText = document.getElementById('linkCardText');
const musicProgressWrap = document.getElementById('musicProgressWrap');
const musicProgressBar = document.getElementById('musicProgressBar');
const testTag = document.getElementById('testTag');
const mediaPlayer = document.getElementById('mediaPlayer');
const ttsPlayer = document.getElementById('ttsPlayer');
const audioUnlockBtn = document.getElementById('audioUnlockBtn');
let videoFrame = document.getElementById('videoFrame');
let audioUnlocked = true;
let controlState = { paused: false, muted: false, stopped: false, autoplay: true };
let ttsSettings = { provider: 'auto', voice_gender: 'female', language: 'id-ID', rate: 0.96, pitch: 0.0, volume: 85, max_length: 200, play_order: 'tts_first' };
let pausedAtMs = null;
let remainingDurationMs = 0;
let nextTimer = null;
let ytApiLoading = false;
let ytApiReadyCallbacks = [];

function effectiveAudioVolume() {
    const base = Number(settings.volume);
    const pct = Number.isFinite(base) ? base : 70;
    return Math.max(0, Math.min(1, pct / 100));
}

function effectiveTtsVolume() {
    const base = Number(ttsSettings.volume ?? settings.volume);
    const pct = Number.isFinite(base) ? base : 85;
    return Math.max(0, Math.min(1, pct / 100));
}

function syncIframeAudioState() {
    if (!videoFrame || !videoFrame.contentWindow) return;
    const isMuted = Boolean(controlState.muted);
    const volPct = Math.round(effectiveAudioVolume() * 100);
    const src = videoFrame.getAttribute('src') || '';

    if (src.includes('youtube')) {
        try {
            if (current?._ytPlayer) {
                if (isMuted) current._ytPlayer.mute?.();
                else current._ytPlayer.unMute?.();
                current._ytPlayer.setVolume?.(volPct);
            }
            videoFrame.contentWindow.postMessage(JSON.stringify({
                event: 'command',
                func: isMuted ? 'mute' : 'unMute',
                args: [],
            }), '*');
            videoFrame.contentWindow.postMessage(JSON.stringify({
                event: 'command',
                func: 'setVolume',
                args: [volPct],
            }), '*');
        } catch (_) {}
    } else if (src.includes('tiktok.com')) {
        try {
            videoFrame.contentWindow.postMessage({
                type: isMuted ? 'mute' : 'unMute',
                'x-tiktok-player': true,
            }, 'https://www.tiktok.com');
            videoFrame.contentWindow.postMessage({
                type: 'setVolume',
                value: volPct,
                'x-tiktok-player': true,
            }, 'https://www.tiktok.com');
        } catch (_) {}
    }
}

function showAudioUnlockButton() {
    audioUnlocked = false;
    if (audioUnlockBtn) audioUnlockBtn.hidden = false;
}

audioUnlockBtn?.addEventListener('click', () => {
    audioUnlocked = true;
    audioUnlockBtn.hidden = true;
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (AudioCtx) {
            audio ??= new AudioCtx();
            audio.resume?.().catch(() => {});
        }
    } catch (_) {}
    const vol = effectiveAudioVolume();
    const ttsVol = effectiveTtsVolume();
    [mediaPlayer, directVideoPlayer].forEach((el) => {
        if (!el) return;
        el.muted = Boolean(controlState.muted);
        el.volume = vol;
        if (el.getAttribute('src')) el.play?.().catch(() => {});
    });
    if (ttsPlayer) {
        ttsPlayer.muted = Boolean(controlState.muted);
        ttsPlayer.volume = ttsVol;
        if (ttsPlayer.getAttribute('src')) ttsPlayer.play?.().catch(() => {});
    }
    if (videoFrame?.contentWindow) {
        syncIframeAudioState();
        const src = videoFrame.getAttribute('src') || '';
        if (src.includes('tiktok.com')) {
            try {
                videoFrame.contentWindow.postMessage({ type: 'play', 'x-tiktok-player': true }, 'https://www.tiktok.com');
            } catch (_) {}
        } else if (src.includes('youtube')) {
            try {
                current?._ytPlayer?.playVideo?.();
                videoFrame.contentWindow.postMessage(JSON.stringify({ event: 'command', func: 'playVideo', args: [] }), '*');
            } catch (_) {}
        }
    }
});

// Convert integer Rupiah amount into natural Indonesian words for clearer TTS pronunciation
function terbilangId(n) {
    const num = Math.floor(Math.abs(Number(n) || 0));
    if (num === 0) return 'nol';
    const satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
    const rec = (x) => {
        if (x < 12) return satuan[x];
        if (x < 20) return `${satuan[x - 10]} belas`;
        if (x < 100) return `${satuan[Math.floor(x / 10)]} puluh${x % 10 ? ' ' + rec(x % 10) : ''}`;
        if (x < 200) return `seratus${x % 100 ? ' ' + rec(x % 100) : ''}`;
        if (x < 1000) return `${satuan[Math.floor(x / 100)]} ratus${x % 100 ? ' ' + rec(x % 100) : ''}`;
        if (x < 2000) return `seribu${x % 1000 ? ' ' + rec(x % 1000) : ''}`;
        if (x < 1000000) return `${rec(Math.floor(x / 1000))} ribu${x % 1000 ? ' ' + rec(x % 1000) : ''}`;
        if (x < 1000000000) return `${rec(Math.floor(x / 1000000))} juta${x % 1000000 ? ' ' + rec(x % 1000000) : ''}`;
        return String(x);
    };
    return rec(num).trim();
}

function cleanTtsText(raw) {
    return String(raw || '')
        .replace(/https?:\/\/\S+/gi, '')
        .replace(/[^\p{L}\p{N}\s,.!?'-]/gu, ' ')
        .replace(/\s+/g, ' ')
        .trim()
        .slice(0, 180);
}

function buildSpeechText(alert) {
    const parts = [];
    const name = settings.show_name ? cleanTtsText(alert.name) : '';
    const msg = settings.show_message ? cleanTtsText(alert.message) : '';
    if (name && settings.show_amount) {
        parts.push(`${name} mengirim ${terbilangId(alert.amount)} rupiah`);
    } else if (name) {
        parts.push(name);
    } else if (settings.show_amount) {
        parts.push(`donasi ${terbilangId(alert.amount)} rupiah`);
    }
    if (msg) parts.push(msg);
    return parts.join('. ').slice(0, 180);
}

function pickIndonesianVoice() {
    if (!window.speechSynthesis) return null;
    const voices = window.speechSynthesis.getVoices() || [];
    const idVoices = voices.filter((v) => /^id[-_]/i.test(v.lang || '') || /indonesia/i.test(v.name || ''));
    if (!idVoices.length) return null;
    const preferMale = String(ttsSettings.voice_gender || 'female').toLowerCase() === 'male';
    return (
        (preferMale ? idVoices.find((v) => /ardi/i.test(v.name)) : idVoices.find((v) => /gadis/i.test(v.name))) ||
        idVoices.find((v) => /google/i.test(v.name)) ||
        idVoices.find((v) => /natural|online|neural/i.test(v.name)) ||
        idVoices[0]
    );
}

function speakWithBrowserFallback(text, alert, onDone) {
    let settled = false;
    const finishSpeech = () => {
        if (settled) return;
        settled = true;
        onDone();
    };
    if (!window.speechSynthesis || !text) {
        finishSpeech();
        return;
    }
    const run = () => {
        if (current !== alert || alert._state !== 'playing') {
            finishSpeech();
            return;
        }
        try {
            window.speechSynthesis.cancel?.();
            const u = new SpeechSynthesisUtterance(text);
            u.lang = ttsSettings.language || 'id-ID';
            const voice = pickIndonesianVoice();
            if (voice) u.voice = voice;
            u.rate = Math.max(0.5, Math.min(2.0, Number(ttsSettings.rate) || 0.96));
            u.pitch = 1.0;
            u.volume = effectiveTtsVolume();
            u.onend = finishSpeech;
            u.onerror = finishSpeech;
            window.speechSynthesis.speak(u);
            // Guard against Chromium/OBS SpeechSynthesis hanging without firing onend
            const estMs = Math.max(4000, Math.min(15000, text.length * 85));
            alert.timers?.push(setTimeout(finishSpeech, estMs));
        } catch (error) {
            console.warn('TipPingu overlay text-to-speech could not be played.', error);
            finishSpeech();
        }
    };
    const voices = window.speechSynthesis.getVoices?.() || [];
    if (voices.length === 0) {
        let called = false;
        const once = () => {
            if (called) return;
            called = true;
            window.speechSynthesis.onvoiceschanged = null;
            run();
        };
        window.speechSynthesis.onvoiceschanged = once;
        setTimeout(once, 350);
    } else {
        run();
    }
}

const queue = [];
const done = new Map();
const doneDonations = new Map();
let current = null;
let audio = null;
let lastPollingWarningAt = 0;
let lastExecutedCommandId = null;
let explicitDashboardMute = false;
let initialSyncDone = false;

function executeOverlayCommand(cmd) {
    if (!cmd || !cmd.command_id || cmd.command_id === lastExecutedCommandId) return;
    lastExecutedCommandId = cmd.command_id;
    const action = String(cmd.action || '').toLowerCase();

    // Ignore stale cached mute commands on initial page load so new tracks start unmuted
    if (!initialSyncDone && action === 'mute' && cmd.issued_at) {
        const ageMs = Date.now() - new Date(cmd.issued_at).getTime();
        if (Number.isFinite(ageMs) && ageMs > 15000) {
            return;
        }
    }

    if (action === 'pause') {
        controlState.paused = true;
        try { current?._ytPlayer?.pauseVideo?.(); } catch (_) {}
        try { directVideoPlayer?.pause?.(); } catch (_) {}
        try { mediaPlayer?.pause?.(); } catch (_) {}
        try { ttsPlayer?.pause?.(); } catch (_) {}
        try { window.speechSynthesis?.pause?.(); } catch (_) {}
        if (videoFrame?.contentWindow && (videoFrame.getAttribute('src') || '').includes('youtube')) {
            try { videoFrame.contentWindow.postMessage(JSON.stringify({ event: 'command', func: 'pauseVideo', args: [] }), '*'); } catch (_) {}
        }
    } else if (action === 'resume') {
        controlState.paused = false;
        controlState.stopped = false;
        try { current?._ytPlayer?.playVideo?.(); } catch (_) {}
        try { directVideoPlayer?.getAttribute('src') && directVideoPlayer.play?.().catch(() => {}); } catch (_) {}
        try { mediaPlayer?.getAttribute('src') && mediaPlayer.play?.().catch(() => {}); } catch (_) {}
        try { ttsPlayer?.getAttribute('src') && ttsPlayer.play?.().catch(() => {}); } catch (_) {}
        try { window.speechSynthesis?.resume?.(); } catch (_) {}
        if (videoFrame?.contentWindow && (videoFrame.getAttribute('src') || '').includes('youtube')) {
            try { videoFrame.contentWindow.postMessage(JSON.stringify({ event: 'command', func: 'playVideo', args: [] }), '*'); } catch (_) {}
        }
        if (!current) next();
    } else if (action === 'mute') {
        explicitDashboardMute = true;
        controlState.muted = true;
        if (mediaPlayer) mediaPlayer.muted = true;
        if (ttsPlayer) ttsPlayer.muted = true;
        if (directVideoPlayer) directVideoPlayer.muted = true;
        syncIframeAudioState();
    } else if (action === 'unmute') {
        explicitDashboardMute = false;
        controlState.muted = false;
        if (mediaPlayer) mediaPlayer.muted = false;
        if (ttsPlayer) ttsPlayer.muted = false;
        if (directVideoPlayer) directVideoPlayer.muted = false;
        syncIframeAudioState();
    } else if (action === 'skip') {
        if (current) end(false);
    } else if (action === 'stop') {
        controlState.stopped = true;
        queue.length = 0;
        if (current) end(false);
    }
}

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
    syncIframeAudioState();
}

function applyControlState(nextControl) {
    if (!nextControl || typeof nextControl !== 'object') return;
    const wasPaused = Boolean(controlState.paused);
    controlState = { ...controlState, ...nextControl };
    const effectiveMuted = Boolean(controlState.muted);
    const vol = effectiveAudioVolume();
    const ttsVol = effectiveTtsVolume();

    if (mediaPlayer) { mediaPlayer.muted = effectiveMuted; mediaPlayer.volume = vol; }
    if (ttsPlayer) { ttsPlayer.muted = effectiveMuted; ttsPlayer.volume = ttsVol; }
    if (directVideoPlayer) { directVideoPlayer.muted = effectiveMuted; directVideoPlayer.volume = vol; }
    syncIframeAudioState();

    if (controlState.stopped) {
        if (current) end(false);
        return;
    }

    if (controlState.paused && !wasPaused && current && current._state === 'playing') {
        pausedAtMs = Date.now();
        current.timers?.forEach(clearTimeout);
        current.timers = [];
        try { ttsPlayer?.pause?.(); } catch (_) {}
        try { mediaPlayer?.pause?.(); } catch (_) {}
        try { directVideoPlayer?.pause?.(); } catch (_) {}
        try { window.speechSynthesis?.pause?.(); } catch (_) {}
        try { current._ytPlayer?.pauseVideo?.(); } catch (_) {}
    } else if (!controlState.paused && wasPaused) {
        if (current && current._state === 'playing') {
            const waitMs = Math.max(1500, remainingDurationMs || 5000);
            pausedAtMs = null;
            current.timers = [
                setTimeout(() => current && end(true), waitMs),
            ];
            try { ttsPlayer?.getAttribute('src') && ttsPlayer.play?.().catch(() => {}); } catch (_) {}
            try { mediaPlayer?.getAttribute('src') && mediaPlayer.play?.().catch(() => {}); } catch (_) {}
            try { directVideoPlayer?.getAttribute('src') && directVideoPlayer.play?.().catch(() => {}); } catch (_) {}
            try { window.speechSynthesis?.resume?.(); } catch (_) {}
            try { current._ytPlayer?.playVideo?.(); } catch (_) {}
        } else {
            next();
        }
    }
}

function add(alert) {
    if (!alert || alert.id == null) return;
    if (!alert.is_test) {
        const type = alert.media_type || 'text';
        const isMusic = type === 'music';
        const isMediashare = ['video_link', 'voice_note', 'audio', 'image', 'video_upload', 'link'].includes(type);
        if (overlayChannel === 'music' && !isMusic) return;
        if (overlayChannel === 'mediashare' && !isMediashare) return;
        if (overlayChannel === 'alert' && (isMediashare || isMusic)) return;
    }
    const now = Date.now();
    for (const [id, completedAt] of done) {
        if (now - completedAt >= 300000) done.delete(id);
    }
    for (const [did, completedAt] of doneDonations) {
        if (now - completedAt >= 300000) doneDonations.delete(did);
    }
    if (now - (done.get(alert.id) || 0) < 300000) return;
    if (alert.donation_id != null && now - (doneDonations.get(alert.donation_id) || 0) < 300000) return;
    if (current?.id === alert.id || (alert.donation_id != null && current?.donation_id === alert.donation_id)) return;
    if (queue.some((q) => q.id === alert.id || (alert.donation_id != null && q.donation_id === alert.donation_id))) return;
    alert._state = 'queued';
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
    if (!settings.sound_enabled || settings.volume === 0 || controlState.muted) return;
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

function ensureYouTubeApi(cb) {
    if (window.YT && typeof window.YT.Player === 'function') {
        cb();
        return;
    }
    ytApiReadyCallbacks.push(cb);
    if (ytApiLoading) return;
    ytApiLoading = true;
    const prev = window.onYouTubeIframeAPIReady;
    window.onYouTubeIframeAPIReady = () => {
        prev?.();
        const cbs = ytApiReadyCallbacks.splice(0);
        cbs.forEach((fn) => { try { fn(); } catch (_) {} });
    };
    const tag = document.createElement('script');
    tag.src = 'https://www.youtube.com/iframe_api';
    tag.async = true;
    tag.onerror = () => { ytApiLoading = false; };
    document.head.appendChild(tag);
}

function next() {
    if (current || nextTimer || !queue.length) return;
    if (controlState.paused || controlState.stopped) return;
    const alert = queue.shift();
    alert._state = 'playing';
    alert.timers = [];
    alert.cleanups = [];
    alert._ytPlayer = null;
    alert._ackedPlayed = false;
    current = alert;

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
        'https://www.tiktok.com/embed/',
        'https://www.dailymotion.com/embed/video/',
        'https://streamable.com/e/',
        'https://www.facebook.com/plugins/video.php?',
        'https://player.twitch.tv/',
        'https://clips.twitch.tv/embed',
        'https://open.spotify.com/embed/',
        'https://w.soundcloud.com/player/',
        'https://embed.music.apple.com/',
        'https://platform.twitter.com/embed/Tweet.html',
    ];
    const isSafeInstagramEmbed = /^https:\/\/www\.instagram\.com\/(?:reel|p|tv)\/[A-Za-z0-9_-]{5,30}\/embed\/$/.test(rawEmbed);
    let safeEmbedUrl = (isSafeInstagramEmbed || allowedEmbedPrefixes.some((p) => rawEmbed.startsWith(p))) ? rawEmbed : '';
    const isMusicMode = mediaType === 'music';
    const isAudioEmbed = provider === 'spotify' || provider === 'apple_music';
    if (videoWrap) {
        if (isMusicMode) {
            videoWrap.style.width = '1px';
            videoWrap.style.height = '1px';
            videoWrap.style.opacity = '0';
            videoWrap.style.position = 'absolute';
            videoWrap.style.pointerEvents = 'none';
            videoWrap.style.overflow = 'hidden';
            videoWrap.style.margin = '0';
            videoWrap.style.border = '0';
            videoWrap.style.aspectRatio = '';
        } else {
            videoWrap.style.position = '';
            videoWrap.style.opacity = '';
            videoWrap.style.pointerEvents = '';
            videoWrap.style.width = '100%';
            videoWrap.style.maxHeight = '';
            videoWrap.style.margin = '12px 0 0';
            videoWrap.style.overflow = 'hidden';
            videoWrap.style.borderRadius = '10px';
            videoWrap.style.border = 'none';
            videoWrap.style.outline = 'none';
            videoWrap.style.boxShadow = 'none';
            videoWrap.style.background = 'transparent';
            if (isAudioEmbed) {
                videoWrap.style.aspectRatio = '';
                videoWrap.style.height = '160px';
            } else {
                videoWrap.style.aspectRatio = '16 / 9';
                videoWrap.style.height = '';
            }
        }
    }
    if (musicCardWrap) {
        if (isMusicMode) {
            musicCardWrap.hidden = false;
            musicCardWrap.style.display = 'flex';
            headline.hidden = true;
            message.hidden = true;
            if (musicCardThumb) {
                const thumbUrl = alert.media?.thumbnail || '';
                if (thumbUrl) {
                    musicCardThumb.src = thumbUrl;
                    musicCardThumb.hidden = false;
                } else {
                    musicCardThumb.removeAttribute('src');
                    musicCardThumb.hidden = true;
                }
            }
            if (musicCardTitle) musicCardTitle.textContent = alert.media?.title || alert.message || 'Musik YouTube';
            if (musicCardArtist) musicCardArtist.textContent = alert.media?.channel || 'YouTube Music';
            if (musicCardDonor) {
                const donorParts = [];
                if (settings.show_name && alert.name) donorParts.push(alert.name);
                if (settings.show_amount) donorParts.push(`Rp${Number(alert.amount || 0).toLocaleString('id-ID')}`);
                musicCardDonor.textContent = donorParts.join(' • ');
            }
        } else {
            musicCardWrap.hidden = true;
            musicCardWrap.style.display = 'none';
            headline.hidden = false;
        }
    }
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
        twitter: 'X / Twitter',
        spotify: 'Spotify',
        soundcloud: 'SoundCloud',
        apple_music: 'Apple Music',
        direct_video: 'Video',
        direct_audio: 'Audio',
        direct_image: 'Gambar',
        other: 'Tautan Media',
    };
    const rawPlayDuration = Number(alert.play_duration || 0);
    const metaParts = [];
    if (startSec > 0 && mediaType === 'video_link') metaParts.push(`Mulai ${fmtBadgeTime(startSec)}`);
    if (rawPlayDuration >= 5) metaParts.push(fmtBadgeDur(rawPlayDuration));
    const metaSuffix = metaParts.length ? ` • ${metaParts.join(' • ')}` : '';

    const hasAudioMedia = Boolean((mediaType === 'voice_note' || mediaType === 'audio' || provider === 'direct_audio') && alert.media?.url);
    const hasVideoUpload = Boolean((mediaType === 'video_upload' || (mediaType === 'video_link' && provider === 'direct_video')) && alert.media?.url && directVideoWrap && directVideoPlayer);
    const hasIframeMedia = Boolean((mediaType === 'video_link' || mediaType === 'music' || mediaType === 'link') && safeEmbedUrl);
    const hasVisualOrAudioMedia = hasAudioMedia || hasVideoUpload || hasIframeMedia;
    const speechText = buildSpeechText(alert);
    const effMuted = Boolean(controlState.muted);
    const effVol = effectiveAudioVolume();
    const effTtsVol = effectiveTtsVolume();
    const playOrder = String(ttsSettings.play_order || 'tts_first') === 'media_first' ? 'media_first' : 'tts_first';
    const shouldSpeak = Boolean(alert.tts && !hasAudioMedia && mediaType !== 'music' && settings.sound_enabled && !effMuted && effTtsVol > 0 && speechText);
    let pendingIframeSrc = '';

    if (imageWrap) imageWrap.hidden = true;
    if (imageMediaEl) imageMediaEl.removeAttribute('src');
    if (linkCardWrap) linkCardWrap.hidden = true;

    const isLongMedia = ['music', 'video_link', 'voice_note', 'audio', 'video_upload'].includes(mediaType);
    const duration = (isLongMedia && rawPlayDuration >= 5)
        ? Math.min(3600, rawPlayDuration) * 1000
        : Math.max(5, Math.min(60, Number(settings.alert_duration) || 12)) * 1000;
    remainingDurationMs = duration;

    let spoken = !shouldSpeak;
    let mediaDone = !hasVisualOrAudioMedia;
    let durationElapsed = false;
    let mediaTimerStarted = false;

    const maybeCompleteAlert = () => {
        if (current !== alert || alert._state !== 'playing') return;
        if (spoken && mediaDone && (!hasVisualOrAudioMedia || durationElapsed || !isLongMedia)) {
            end(true);
        } else if (spoken && !hasVisualOrAudioMedia && durationElapsed) {
            end(true);
        }
    };

    const markMediaFinished = (reason) => {
        if (current !== alert || alert._state !== 'playing' || mediaDone) return;
        mediaDone = true;
        durationElapsed = true;
        if (playOrder === 'media_first' && shouldSpeak && !spoken) {
            startTtsPlayback();
            return;
        }
        maybeCompleteAlert();
    };

    const startMediaDurationClock = () => {
        if (mediaTimerStarted || current !== alert || alert._state !== 'playing') return;
        mediaTimerStarted = true;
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
        alert.timers.push(setTimeout(() => {
            durationElapsed = true;
            if (hasVisualOrAudioMedia && !mediaDone) {
                // Paid duration reached: stop media cleanly
                markMediaFinished('duration_limit');
            } else {
                maybeCompleteAlert();
            }
        }, duration));
    };

    const startDirectVideo = () => {
        if (!hasVideoUpload || current !== alert || alert._state !== 'playing') return;
        videoFrame.removeAttribute('src');
        videoWrap.hidden = true;
        directVideoWrap.hidden = false;
        directVideoPlayer.muted = effMuted;
        directVideoPlayer.volume = effVol;
        directVideoPlayer.onloadedmetadata = () => {
            if (startSec > 0 && Number.isFinite(directVideoPlayer.duration)) {
                directVideoPlayer.currentTime = Math.min(startSec, Math.max(0, directVideoPlayer.duration - 1));
            }
        };
        directVideoPlayer.onended = () => markMediaFinished('direct_video_ended');
        directVideoPlayer.onerror = () => {
            console.warn('TipPingu overlay video failed to load.');
            markMediaFinished('direct_video_error');
        };
        directVideoPlayer.src = alert.media.url;
        directVideoPlayer.play?.().catch((err) => {
            console.warn('TipPingu overlay video autoplay blocked or failed.', err);
            if (err?.name === 'NotAllowedError') showAudioUnlockButton();
        });
        alert.timers.push(setTimeout(() => {
            if (current === alert && !mediaDone && directVideoPlayer.readyState === 0) {
                markMediaFinished('direct_video_load_timeout');
            }
        }, 15000));
        startMediaDurationClock();
    };

    const startIframeMedia = () => {
        if (!hasIframeMedia || !pendingIframeSrc || current !== alert || alert._state !== 'playing') return;
        if (directVideoWrap) directVideoWrap.hidden = true;
        if (directVideoPlayer) directVideoPlayer.removeAttribute('src');

        const onWindowMessage = (ev) => {
            if (current !== alert || alert._state !== 'playing') return;
            const origin = String(ev.origin || '');
            let msgData = ev.data;
            if (typeof msgData === 'string') {
                try { msgData = JSON.parse(msgData); } catch (_) {}
            }
            if (!msgData || typeof msgData !== 'object') return;

            if (origin.includes('youtube')) {
                if (msgData.event === 'infoDelivery' && msgData.info && msgData.info.playerState === 0) {
                    markMediaFinished('youtube_postmessage_ended');
                } else if (msgData.event === 'onStateChange' && msgData.info === 0) {
                    markMediaFinished('youtube_state_ended');
                } else if (msgData.event === 'onError') {
                    markMediaFinished('youtube_postmessage_error');
                }
            } else if (origin.includes('tiktok.com') && (msgData['x-tiktok-player'] || msgData.type)) {
                if (msgData.type === 'onPlayerReady') {
                    syncIframeAudioState();
                } else if (msgData.type === 'onStateChange' && msgData.value === 0) {
                    markMediaFinished('tiktok_ended');
                } else if (msgData.type === 'onError') {
                    markMediaFinished('tiktok_error');
                }
            }
        };
        window.addEventListener('message', onWindowMessage);
        alert.cleanups.push(() => window.removeEventListener('message', onWindowMessage));

        videoFrame.onerror = () => markMediaFinished('iframe_error');
        videoFrame.src = pendingIframeSrc;
        videoWrap.hidden = false;

        if (provider === 'youtube') {
            ensureYouTubeApi(() => {
                if (current !== alert || alert._state !== 'playing') return;
                try {
                    const targetVol = isMusicMode ? 100 : Math.round(effVol * 100);
                    alert._ytPlayer = new window.YT.Player(videoFrame, {
                        events: {
                            onReady: (e) => {
                                if (current !== alert) return;
                                try {
                                    if (explicitDashboardMute) {
                                        e.target.mute();
                                    } else {
                                        e.target.unMute();
                                        e.target.setVolume(targetVol);
                                    }
                                    e.target.playVideo();
                                } catch (_) {}
                            },
                            onStateChange: (e) => {
                                const playingState = (window.YT && window.YT.PlayerState && window.YT.PlayerState.PLAYING) ? window.YT.PlayerState.PLAYING : 1;
                                if (e.data === playingState && !explicitDashboardMute) {
                                    try {
                                        e.target.unMute?.();
                                        e.target.setVolume?.(targetVol);
                                        if (e.target.isMuted?.()) showAudioUnlockButton();
                                    } catch (_) {}
                                }
                                if (e.data === 0) markMediaFinished('youtube_api_ended');
                            },
                            onError: () => markMediaFinished('youtube_api_error'),
                        },
                    });
                } catch (_) {}
            });
        }

        startMediaDurationClock();
    };

    const startAudioMedia = () => {
        if (!hasAudioMedia || current !== alert || alert._state !== 'playing') return;
        mediaPlayer.muted = effMuted;
        mediaPlayer.volume = effVol;
        mediaPlayer.onended = () => markMediaFinished('audio_ended');
        mediaPlayer.onerror = () => {
            console.warn('TipPingu overlay media could not be loaded.');
            markMediaFinished('audio_error');
        };
        mediaPlayer.src = alert.media.url;
        alert.timers.push(setTimeout(() => {
            if (current !== alert || alert._state !== 'playing') return;
            mediaPlayer.play().catch((error) => {
                console.warn('TipPingu overlay media could not be played.', error);
                if (error?.name === 'NotAllowedError') showAudioUnlockButton();
                markMediaFinished('audio_play_failed');
            });
        }, 550));
        alert.timers.push(setTimeout(() => {
            if (current === alert && !mediaDone && mediaPlayer.readyState === 0) {
                markMediaFinished('audio_load_timeout');
            }
        }, 15000));
        startMediaDurationClock();
    };

    let ttsStarted = false;
    const startTtsPlayback = () => {
        if (ttsStarted || !shouldSpeak || current !== alert || alert._state !== 'playing') return;
        ttsStarted = true;
        let ttsSettled = false;
        const doneSpeaking = () => {
            if (ttsSettled || current !== alert || alert._state !== 'playing') return;
            ttsSettled = true;
            spoken = true;
            if (playOrder === 'tts_first') {
                if (hasVideoUpload) startDirectVideo();
                else if (hasIframeMedia) startIframeMedia();
                else startMediaDurationClock();
            }
            maybeCompleteAlert();
        };
        // Safety fallback so TTS stall never locks media or queue
        alert.timers.push(setTimeout(doneSpeaking, 15000));
        alert.timers.push(setTimeout(() => {
            if (current !== alert || alert._state !== 'playing') return;
            if (api && ttsPlayer) {
                ttsPlayer.muted = effMuted;
                ttsPlayer.volume = effTtsVol;
                ttsPlayer.onended = doneSpeaking;
                ttsPlayer.onerror = () => {
                    console.warn('TipPingu server TTS failed; falling back to browser speech.');
                    ttsPlayer.onended = ttsPlayer.onerror = null;
                    ttsPlayer.removeAttribute('src');
                    speakWithBrowserFallback(speechText, alert, doneSpeaking);
                };
                ttsPlayer.src = `${api}/tts?text=${encodeURIComponent(speechText)}`;
                ttsPlayer.play().catch((err) => {
                    console.warn('TipPingu server TTS playback blocked or failed; falling back.', err);
                    if (err?.name === 'NotAllowedError') showAudioUnlockButton();
                    ttsPlayer.onended = ttsPlayer.onerror = null;
                    ttsPlayer.removeAttribute('src');
                    speakWithBrowserFallback(speechText, alert, doneSpeaking);
                });
            } else {
                speakWithBrowserFallback(speechText, alert, doneSpeaking);
            }
        }, 350));
    };

    if ((mediaType === 'image' || (mediaType === 'video_link' && provider === 'direct_image')) && alert.media?.url && imageWrap && imageMediaEl) {
        mediaTag.hidden = false;
        mediaTag.textContent = `Gambar Donasi${metaSuffix}`;
        videoFrame.removeAttribute('src');
        videoWrap.hidden = true;
        if (directVideoWrap) directVideoWrap.hidden = true;
        imageMediaEl.src = alert.media.url;
        imageWrap.hidden = false;
    } else if (hasVideoUpload) {
        mediaTag.hidden = false;
        mediaTag.textContent = `Mediashare Video${metaSuffix}`;
        videoFrame.removeAttribute('src');
        videoWrap.hidden = true;
    } else if (hasIframeMedia) {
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
        let finalSrc = basePart.includes('autoplay=') || isAudioEmbed || provider === 'twitter' ? basePart : `${basePart}${sep}autoplay=1`;
        if (provider === 'youtube') {
            if (!finalSrc.includes('enablejsapi=')) finalSrc += `${finalSrc.includes('?') ? '&' : '?'}enablejsapi=1`;
            if (!finalSrc.includes('origin=') && location.origin && location.origin !== 'null') {
                finalSrc += `&origin=${encodeURIComponent(location.origin)}`;
            }
        }
        if (hashPart) finalSrc += `#${hashPart}`;
        pendingIframeSrc = finalSrc;
    } else if (mediaType === 'video_link' || mediaType === 'music' || mediaType === 'link') {
        mediaTag.hidden = false;
        const pLabel = providerLabels[provider] || 'Tautan';
        mediaTag.textContent = mediaType === 'music' ? 'Request Musik YouTube' : `Mediashare ${pLabel}${metaSuffix}`;
        videoFrame.removeAttribute('src');
        videoWrap.hidden = true;
        if (directVideoWrap) directVideoWrap.hidden = true;
        if (directVideoPlayer) directVideoPlayer.removeAttribute('src');
        if (linkCardWrap && linkCardText) {
            linkCardText.textContent = `${pLabel}: buka tautan asli melalui dashboard kreator.`;
            linkCardWrap.hidden = false;
        }
    } else if (hasAudioMedia) {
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

    // Global safety timeout so no alert can ever permanently lock the queue
    alert.timers.push(setTimeout(() => current === alert && end(true), duration + 25000));

    if (hasAudioMedia) {
        startAudioMedia();
    } else if (shouldSpeak && playOrder === 'tts_first') {
        startTtsPlayback();
    } else {
        if (hasVideoUpload) startDirectVideo();
        else if (hasIframeMedia) startIframeMedia();
        else startMediaDurationClock();
        if (shouldSpeak && playOrder === 'media_first' && !hasVisualOrAudioMedia) {
            startTtsPlayback();
        }
    }
}

function end(played) {
    if (!current || current._state === 'finishing' || current._state === 'completed') return;
    const alert = current;
    alert._state = 'finishing';

    (alert.timers || []).forEach(clearTimeout);
    alert.timers = [];
    (alert.cleanups || []).forEach((fn) => { try { fn(); } catch (_) {} });
    alert.cleanups = [];

    try {
        alert._ytPlayer?.stopVideo?.();
        alert._ytPlayer?.destroy?.();
    } catch (_) {}
    alert._ytPlayer = null;

    try {
        window.speechSynthesis?.cancel();
    } catch (error) {
        console.warn('TipPingu overlay text-to-speech could not be stopped.', error);
    }
    try {
        mediaPlayer.onended = null;
        mediaPlayer.onerror = null;
        mediaPlayer.pause();
        mediaPlayer.removeAttribute('src');
        mediaPlayer.load?.();
    } catch (error) {
        console.warn('TipPingu overlay media could not be stopped.', error);
    }
    try {
        if (ttsPlayer) {
            ttsPlayer.onended = null;
            ttsPlayer.onerror = null;
            ttsPlayer.pause?.();
            ttsPlayer.removeAttribute?.('src');
            ttsPlayer.load?.();
        }
    } catch (_) {}
    try {
        if (videoFrame) {
            videoFrame.onerror = null;
            const freshFrame = videoFrame.cloneNode(false);
            freshFrame.removeAttribute('src');
            videoFrame.replaceWith(freshFrame);
            videoFrame = freshFrame;
        }
        videoWrap.hidden = true;
    } catch (_) {}
    try {
        if (directVideoPlayer) {
            directVideoPlayer.onended = null;
            directVideoPlayer.onerror = null;
            directVideoPlayer.onloadedmetadata = null;
            directVideoPlayer.pause?.();
            directVideoPlayer.removeAttribute?.('src');
            directVideoPlayer.load?.();
        }
        if (directVideoWrap) directVideoWrap.hidden = true;
    } catch (_) {}
    if (imageWrap) imageWrap.hidden = true;
    if (imageMediaEl) imageMediaEl.removeAttribute('src');
    if (linkCardWrap) linkCardWrap.hidden = true;
    if (musicCardWrap) {
        musicCardWrap.hidden = true;
        musicCardWrap.style.display = 'none';
    }
    if (headline) headline.hidden = false;
    if (musicProgressWrap && musicProgressBar) {
        musicProgressWrap.hidden = true;
        musicProgressBar.style.transitionDuration = '0ms';
        musicProgressBar.style.width = '0%';
    }
    box.classList.remove('on');
    const finishedAt = Date.now();
    done.set(alert.id, finishedAt);
    if (alert.donation_id != null) doneDonations.set(alert.donation_id, finishedAt);
    if (!alert.is_test && !alert._ackedPlayed) {
        alert._ackedPlayed = true;
        ack(alert.id, played ? 'played' : 'skipped');
    }
    alert._state = 'completed';
    current = null;
    if (!nextTimer) {
        nextTimer = setTimeout(() => {
            nextTimer = null;
            next();
        }, 600);
    }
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
            if (r.tts_settings) ttsSettings = { ...ttsSettings, ...r.tts_settings };
            if (r.control_state) applyControlState(r.control_state);
            if (r.control) executeOverlayCommand(r.control);
            initialSyncDone = true;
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
let echoSubscribed = false;
if (preview) {
    add({
        id: 'preview',
        name: 'Donatur Contoh',
        amount: 25000,
        message: 'Terima kasih atas dukungannya!',
        media_type: overlayChannel === 'music' ? 'music' : (overlayChannel === 'mediashare' ? 'video_link' : 'text'),
        is_test: true,
    });
} else if (token && window.Echo && !echoSubscribed) {
    echoSubscribed = true;
    const channel = window.Echo.channel(`overlay.${token}`);
    channel.listen('.alert', add);
    channel.listen('.test-alert', add);
    channel.listen('.skip', ({ id }) => {
        const i = queue.findIndex((q) => String(q.id) === String(id));
        if (i > -1) queue.splice(i, 1);
        if (String(current?.id) === String(id)) end(false);
    });
    channel.listen('.control', (ev) => {
        if (!ev || !ev.action) return;
        if (ev.control_state) applyControlState(ev.control_state);
        if (ev.tts_settings) ttsSettings = { ...ttsSettings, ...ev.tts_settings };
        if (ev.control) executeOverlayCommand(ev.control);
        if (ev.action === 'skip' && ev.id) {
            const i = queue.findIndex((q) => String(q.id) === String(ev.id));
            if (i > -1) queue.splice(i, 1);
            if (String(current?.id) === String(ev.id)) end(false);
        } else if (ev.action === 'clear_queue') {
            queue.length = 0;
            if (current) end(false);
        } else if (ev.action === 'queue_updated') {
            sync();
        }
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
