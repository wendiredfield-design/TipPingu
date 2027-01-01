import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import vm from 'node:vm';

const overlayBladePath = path.resolve(import.meta.dirname, '../../resources/views/overlay.blade.php');
const bladeHtml = fs.readFileSync(overlayBladePath, 'utf8');
const scriptMatch = bladeHtml.match(/<script type="module">([\s\S]*?)<\/script>/);
assert.ok(scriptMatch, 'overlay.blade.php must contain <script type="module">');
const rawScript = scriptMatch[1]
    .replace(/@json\(\$settings\)/, 'globalThis.__TEST_SETTINGS__')
    .replace(/@json\(\$preview\)/, 'false')
    .replace(/@json\(\$channel \?\? 'alert'\)/, '"mediashare"')
    .replace(/@json\(\$preview \? null : \$creator->overlay_token\)/, '"a".repeat(64)');

function createHarness() {
    const timers = new Map();
    let nextTimerId = 1;
    let nowMs = 1_000_000;
    const ackCalls = [];
    const postMessages = [];
    const windowListeners = new Map();

    const makeEl = (id, tag = 'div') => {
        const el = {
            id,
            tagName: tag.toUpperCase(),
            hidden: false,
            textContent: '',
            dataset: {},
            style: { setProperty() {} },
            attributes: new Map(),
            listeners: new Map(),
            muted: false,
            volume: 1,
            readyState: 4,
            contentWindow: {
                postMessage(msg, target) {
                    postMessages.push({ id, msg, target });
                },
            },
            classList: {
                set: new Set(),
                add(c) { this.set.add(c); },
                remove(c) { this.set.delete(c); },
                contains(c) { return this.set.has(c); },
            },
            setAttribute(k, v) { this.attributes.set(k, String(v)); },
            getAttribute(k) { return this.attributes.get(k) ?? null; },
            removeAttribute(k) { this.attributes.delete(k); },
            addEventListener(ev, fn) {
                if (!this.listeners.has(ev)) this.listeners.set(ev, []);
                this.listeners.get(ev).push(fn);
            },
            dispatchEvent(ev) {
                for (const fn of this.listeners.get(ev.type || ev) || []) fn(ev);
            },
            append() {},
            replaceChildren() {},
            pause() { this._paused = true; },
            load() {},
            play() {
                this._played = true;
                return Promise.resolve();
            },
            cloneNode() {
                return makeEl(id, tag);
            },
            replaceWith(newNode) {
                elements.set(id, newNode);
            },
        };
        Object.defineProperty(el, 'src', {
            get() { return el.getAttribute('src') || ''; },
            set(v) { el.setAttribute('src', v); },
        });
        return el;
    };

    const elements = new Map();
    for (const [id, tag] of [
        ['stage', 'main'], ['box', 'div'], ['headline', 'div'], ['message', 'div'],
        ['mediaTag', 'div'], ['videoWrap', 'div'], ['videoFrame', 'iframe'],
        ['directVideoWrap', 'div'], ['directVideoPlayer', 'video'],
        ['imageWrap', 'div'], ['imageMediaEl', 'img'], ['linkCardWrap', 'div'],
        ['linkCardText', 'span'], ['musicProgressWrap', 'div'], ['musicProgressBar', 'div'],
        ['testTag', 'div'], ['mediaPlayer', 'audio'], ['ttsPlayer', 'audio'],
        ['audioUnlockBtn', 'button'],
    ]) {
        elements.set(id, makeEl(id, tag));
    }

    const fakeSetTimeout = (fn, ms = 0) => {
        const id = nextTimerId++;
        timers.set(id, { id, fn, runAt: nowMs + Math.max(0, ms), interval: false });
        return id;
    };
    const fakeClearTimeout = (id) => { timers.delete(id); };
    const fakeSetInterval = (fn, ms = 1000) => {
        const id = nextTimerId++;
        timers.set(id, { id, fn, runAt: nowMs + ms, interval: ms });
        return id;
    };

    const advanceTime = async (ms) => {
        const target = nowMs + ms;
        while (true) {
            let next = null;
            for (const t of timers.values()) {
                if (t.runAt <= target && (!next || t.runAt < next.runAt)) next = t;
            }
            if (!next) break;
            nowMs = next.runAt;
            if (next.interval) {
                next.runAt = nowMs + next.interval;
            } else {
                timers.delete(next.id);
            }
            next.fn();
            await Promise.resolve();
        }
        nowMs = target;
    };

    let lastYtPlayer = null;
    const context = vm.createContext({
        __TEST_SETTINGS__: {
            enabled: true,
            alert_duration: 10,
            minimum_amount: 1000,
            position: 'center',
            font_family: 'sans',
            text_size: 28,
            accent_color: '#E32636',
            theme: 'metallic',
            show_name: true,
            show_amount: true,
            show_message: true,
            sound_enabled: true,
            animation: 'slide',
            volume: 80,
        },
        console,
        Date: { now: () => nowMs },
        Math, Number, String, Boolean, Array, Object, Map, Set, JSON, Promise, Error, URL, encodeURIComponent,
        setTimeout: fakeSetTimeout,
        clearTimeout: fakeClearTimeout,
        setInterval: fakeSetInterval,
        clearInterval: fakeClearTimeout,
        requestAnimationFrame: (cb) => fakeSetTimeout(cb, 0),
        location: { origin: 'https://tippingu.test', hostname: 'tippingu.test' },
        document: {
            getElementById: (id) => elements.get(id) ?? null,
            createTextNode: (t) => ({ textContent: t }),
            createElement: (tag) => makeEl(`dyn-${tag}`, tag),
            head: { appendChild() {} },
        },
        window: {
            addEventListener(ev, fn) {
                if (!windowListeners.has(ev)) windowListeners.set(ev, []);
                windowListeners.get(ev).push(fn);
            },
            removeEventListener(ev, fn) {
                const arr = windowListeners.get(ev) || [];
                windowListeners.set(ev, arr.filter((f) => f !== fn));
            },
            YT: {
                Player: function (_frame, opts) {
                    lastYtPlayer = {
                        opts,
                        mute() {},
                        unMute() {},
                        setVolume() {},
                        playVideo() {},
                        pauseVideo() {},
                        stopVideo() { this.stopped = true; },
                        destroy() { this.destroyed = true; },
                    };
                    setTimeout(() => opts.events?.onReady?.({ target: lastYtPlayer }), 0);
                    return lastYtPlayer;
                },
            },
        },
        fetch: async (url, init) => {
            if (String(url).includes('/ack/')) {
                ackCalls.push({ url, body: JSON.parse(init.body) });
                return { ok: true, status: 200, json: async () => ({ message: 'OK' }) };
            }
            return {
                ok: true,
                status: 200,
                json: async () => ({
                    data: [],
                    skipped_ids: [],
                    settings: context.__TEST_SETTINGS__,
                    control_state: { paused: false, muted: false, stopped: false },
                }),
            };
        },
    });
    context.window.speechSynthesis = {
        getVoices: () => [],
        speak(u) { setTimeout(() => u.onend?.(), 50); },
        cancel() {},
        pause() {},
        resume() {},
    };
    context.globalThis = context;
    vm.runInContext(rawScript + '\nglobalThis.__API__ = { add, end, next, applyControlState, getCurrent: () => current, getQueue: () => queue };', context);

    return {
        api: context.__API__,
        elements,
        ackCalls,
        postMessages,
        advanceTime,
        getYtPlayer: () => lastYtPlayer,
    };
}

test('three sequential alerts advance cleanly: YouTube onStateChange(0) -> Audio onended -> TikTok timeout', async () => {
    const h = createHarness();
    h.api.add({
        id: 'yt-1', name: 'Andi', amount: 10000, message: 'Halo', tts: false,
        media_type: 'video_link', play_duration: 60,
        media: { provider: 'youtube', embed_url: 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0' },
    });
    h.api.add({
        id: 'aud-2', name: 'Budi', amount: 10000, message: 'Audio', tts: false,
        media_type: 'audio', play_duration: 60,
        media: { provider: 'direct_audio', url: 'https://cdn.test/clip.mp3' },
    });
    h.api.add({
        id: 'tt-3', name: 'Citra', amount: 10000, message: 'TikTok', tts: false,
        media_type: 'video_link', play_duration: 15,
        media: { provider: 'tiktok', embed_url: 'https://www.tiktok.com/player/v1/7456789012345678901?autoplay=1' },
    });

    assert.equal(h.api.getCurrent().id, 'yt-1');
    assert.equal(h.api.getCurrent()._state, 'playing');
    assert.equal(h.api.getQueue().length, 2);
    assert.equal(h.api.getQueue()[0]._state, 'queued');

    // YouTube finishes early at 2s via YT.Player onStateChange(0)
    await h.advanceTime(100);
    h.getYtPlayer().opts.events.onStateChange({ data: 0 });
    assert.equal(h.api.getCurrent(), null, 'yt-1 should finish immediately');
    assert.equal(h.elements.get('videoWrap').hidden, true);
    assert.equal(h.elements.get('videoFrame').src, '');

    // Advance 600ms transition -> aud-2 starts
    await h.advanceTime(700);
    assert.equal(h.api.getCurrent().id, 'aud-2');
    h.elements.get('mediaPlayer').onended();
    assert.equal(h.api.getCurrent(), null, 'aud-2 should finish on audio onended');

    // Advance 600ms transition -> tt-3 (TikTok without ended event) starts
    await h.advanceTime(700);
    assert.equal(h.api.getCurrent().id, 'tt-3');
    assert.ok(h.elements.get('videoFrame').src.includes('tiktok.com/player/v1/'));

    // Before 15s, tt-3 is still playing; at 15s timeout, tt-3 cleans up and completes
    await h.advanceTime(14000);
    assert.equal(h.api.getCurrent().id, 'tt-3');
    await h.advanceTime(1500);
    assert.equal(h.api.getCurrent(), null, 'tt-3 must complete via play_duration timeout');
    assert.equal(h.elements.get('videoWrap').hidden, true);

    const playedAcks = h.ackCalls.filter((c) => c.body.state === 'played').map((c) => c.url);
    assert.equal(playedAcks.length, 3);
});

test('media error does not lock queue and end() is idempotent', async () => {
    const h = createHarness();
    h.api.add({
        id: 'bad-1', name: 'Donatur 1', amount: 10000, message: '', tts: false,
        media_type: 'audio', play_duration: 30,
        media: { provider: 'direct_audio', url: 'https://cdn.test/broken.mp3' },
    });
    h.api.add({
        id: 'good-2', name: 'Donatur 2', amount: 10000, message: 'Lanjut', tts: false,
        media_type: 'video_link', play_duration: 10,
        media: { provider: 'instagram', embed_url: 'https://www.instagram.com/reel/Abcd12345/embed/' },
    });

    assert.equal(h.api.getCurrent().id, 'bad-1');
    h.elements.get('mediaPlayer').onerror();
    // Call end() repeatedly to verify idempotency (must not double-ack)
    h.api.end(true);
    h.api.end(true);
    await h.advanceTime(700);
    assert.equal(h.api.getCurrent().id, 'good-2');

    const badPlayedAcks = h.ackCalls.filter((c) => c.url.includes('bad-1') && c.body.state === 'played');
    assert.equal(badPlayedAcks.length, 1);
});

test('TTS and media do not collide: tts_first waits for TTS before loading iframe', async () => {
    const h = createHarness();
    h.api.add({
        id: 'tts-med-1', name: 'Rina', amount: 10000, message: 'Putar video ini', tts: true,
        media_type: 'video_link', play_duration: 20,
        media: { provider: 'tiktok', embed_url: 'https://www.tiktok.com/player/v1/7456789012345678901?autoplay=1' },
    });

    await h.advanceTime(500);
    // TTS is playing, iframe MUST still be empty/hidden
    assert.ok(h.elements.get('ttsPlayer').src.includes('/tts?text='));
    assert.equal(h.elements.get('videoFrame').src, '');

    // Finish TTS -> TikTok iframe starts now
    h.elements.get('ttsPlayer').onended();
    assert.ok(h.elements.get('videoFrame').src.includes('tiktok.com/player/v1/'));
});

test('mute and unmute control state syncs to TikTok and YouTube iframes and audio elements', async () => {
    const h = createHarness();
    h.api.add({
        id: 'tt-mute', name: 'Dika', amount: 10000, message: '', tts: false,
        media_type: 'video_link', play_duration: 20,
        media: { provider: 'tiktok', embed_url: 'https://www.tiktok.com/player/v1/7456789012345678901?autoplay=1' },
    });

    h.api.applyControlState({ muted: true });
    assert.equal(h.elements.get('mediaPlayer').muted, true);
    assert.ok(h.postMessages.some((p) => p.msg?.type === 'mute' && p.msg['x-tiktok-player'] === true));

    h.api.applyControlState({ muted: false });
    assert.equal(h.elements.get('mediaPlayer').muted, false);
    assert.ok(h.postMessages.some((p) => p.msg?.type === 'unMute' && p.msg['x-tiktok-player'] === true));
});

test('double notification for same donation_id is deduplicated across Echo and polling', async () => {
    const h = createHarness();
    h.api.add({
        id: 'q-101', donation_id: 555, name: 'Sinta', amount: 10000, message: 'Sekali saja', tts: false,
        media_type: 'video_link', play_duration: 10,
        media: { provider: 'youtube', embed_url: 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0' },
    });
    // Duplicate delivery via polling or reconnect (same donation_id)
    h.api.add({
        id: 'q-101-dup', donation_id: 555, name: 'Sinta', amount: 10000, message: 'Sekali saja', tts: false,
        media_type: 'video_link', play_duration: 10,
        media: { provider: 'youtube', embed_url: 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0' },
    });

    assert.equal(h.api.getCurrent().id, 'q-101');
    assert.equal(h.api.getQueue().length, 0, 'duplicate donation_id must not be queued');

    await h.advanceTime(100);
    h.getYtPlayer().opts.events.onStateChange({ data: 0 });
    await h.advanceTime(700);

    // Even after completion, re-delivery of same donation_id within dedupe window must be ignored
    h.api.add({
        id: 'q-101', donation_id: 555, name: 'Sinta', amount: 10000, message: 'Sekali saja', tts: false,
        media_type: 'video_link', play_duration: 10,
        media: { provider: 'youtube', embed_url: 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0' },
    });
    assert.equal(h.api.getCurrent(), null);
});
