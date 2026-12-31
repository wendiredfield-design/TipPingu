import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import test from 'node:test';
import vm from 'node:vm';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const bladePath = path.resolve(__dirname, '../../resources/views/donate.blade.php');
const bladeSource = fs.readFileSync(bladePath, 'utf8');

function extractDonateScript() {
    const startMarker = '<script>\n    (() => {';
    const startIndex = bladeSource.indexOf(startMarker);
    const altStartMarker = '<script>\r\n    (() => {';
    const resolvedStart = startIndex !== -1 ? startIndex : bladeSource.indexOf(altStartMarker);
    assert.notEqual(resolvedStart, -1, 'Could not find inline script start in donate.blade.php');

    const bodyStart = bladeSource.indexOf('<script>', resolvedStart) + '<script>'.length;
    const bodyEnd = bladeSource.indexOf('</script>', bodyStart);
    assert.notEqual(bodyEnd, -1, 'Could not find inline script end in donate.blade.php');

    return bladeSource
        .slice(bodyStart, bodyEnd)
        .replace('@json($creator->username)', JSON.stringify('testcreator'))
        .replace("@json(url('/api/donations'))", JSON.stringify('https://example.test/api/donations'))
        .replace("@json(config('donation.payment_methods', []))", JSON.stringify({
            qris: { label: 'QRIS', fee_rate: 0.007 },
            credit_card: { label: 'Kartu Kredit', fee_rate: 0.029 },
        }))
        .replace(
            "@json((bool) config('donation.is_production', false) ? 'app.midtrans.com' : 'app.sandbox.midtrans.com')",
            JSON.stringify('app.sandbox.midtrans.com'),
        )
        .replace('@json($creator->fee_bearer->value)', JSON.stringify('creator'))
        .replace('@json((int) $creator->max_message_length)', JSON.stringify(200))
        .replace('@json((int) ($creator->mediashare_rate_per_second ?? 56))', JSON.stringify(56))
        .replace('@json((int) ($creator->mediashare_min_amount ?? 10000))', JSON.stringify(10000))
        .replace('@json((int) ($creator->mediashare_max_duration_seconds ?? 180))', JSON.stringify(180))
        .replace('@json((int) ($creator->music_price ?? 20000))', JSON.stringify(20000))
        .replace('@json((int) ($creator->music_max_duration_seconds ?? 360))', JSON.stringify(360))
        .replace("@json(route('donations.store'))", JSON.stringify('https://example.test/donations'))
        .replace('@json(csrf_token())', JSON.stringify('test-csrf-token'));
}

function makeElement(tag = 'div') {
    const listeners = new Map();
    const classes = new Set();
    return {
        tagName: tag.toUpperCase(),
        value: '',
        textContent: '',
        innerHTML: '',
        hidden: false,
        disabled: false,
        dataset: {},
        style: {},
        files: [],
        children: [],
        attributes: new Map(),
        classList: {
            add: (...names) => names.forEach((n) => classes.add(n)),
            remove: (...names) => names.forEach((n) => classes.delete(n)),
            contains: (name) => classes.has(name),
            toggle: (name, force) => {
                if (force === undefined) {
                    if (classes.has(name)) {
                        classes.delete(name);
                        return false;
                    }
                    classes.add(name);
                    return true;
                }
                if (force) classes.add(name);
                else classes.delete(name);
                return Boolean(force);
            },
        },
        addEventListener: (event, handler) => {
            if (!listeners.has(event)) listeners.set(event, []);
            listeners.get(event).push(handler);
        },
        dispatchEvent: async (event) => {
            const handlers = listeners.get(event.type) || [];
            for (const handler of handlers) {
                await handler(event);
            }
        },
        setAttribute: function (name, value) {
            this.attributes.set(name, String(value));
            if (name === 'id') this.id = String(value);
        },
        getAttribute: function (name) {
            return this.attributes.has(name) ? this.attributes.get(name) : null;
        },
        removeAttribute: function (name) {
            this.attributes.delete(name);
        },
        appendChild: function (child) {
            this.children.push(child);
            return child;
        },
        replaceChildren: function () {
            this.children = [];
        },
        querySelector: () => null,
        querySelectorAll: () => [],
        closest: () => makeElement('section'),
        scrollIntoView: () => {},
        focus: () => {},
    };
}

function createHarness({ fetchImpl, turnstileToken = 'valid-token', hasMidtrans3ds = false } = {}) {
    const elements = new Map();
    const getEl = (id) => {
        if (!elements.has(id)) elements.set(id, makeElement());
        return elements.get(id);
    };

    const donateForm = getEl('donateForm');
    const turnstileWidget = makeElement('div');
    turnstileWidget.dataset.widgetId = 'widget-1';
    donateForm.querySelector = (selector) => (selector === '.cf-turnstile' ? turnstileWidget : null);

    getEl('donor_name').value = 'Budi';
    getEl('amount').value = '10000';
    getEl('message').value = 'Semangat!';
    getEl('paymentMethodInput').value = 'qris';
    getEl('mediaTypeInput').value = 'text';

    const videoTab = makeElement('button');
    videoTab.dataset.mediaTab = 'video_link';
    const textTab = makeElement('button');
    textTab.dataset.mediaTab = 'text';
    const cardMethodBtn = makeElement('button');
    cardMethodBtn.dataset.paymentMethod = 'credit_card';
    const qrisMethodBtn = makeElement('button');
    qrisMethodBtn.dataset.paymentMethod = 'qris';

    const resetCalls = [];
    const fetchCalls = [];
    const historyCalls = [];
    const storage = new Map();

    const document = {
        getElementById: getEl,
        createElement: makeElement,
        querySelector: () => null,
        querySelectorAll: (selector) => {
            if (selector === '.media-tab') return [textTab, videoTab];
            if (selector === '.payment-method') return [qrisMethodBtn, cardMethodBtn];
            return [];
        },
    };

    const window = {
        turnstile: {
            getResponse: () => turnstileToken,
        },
        resetTurnstile: (selector) => {
            resetCalls.push(selector);
        },
        addEventListener: () => {},
        removeEventListener: () => {},
        showToast: (message, type, code) => {
            window.lastToast = { message, type, code };
        },
        MidtransNew3ds: hasMidtrans3ds
            ? {
                getCardToken: (_data, callbacks) => callbacks.onSuccess({ status_code: '200', token_id: 'tok-123' }),
            }
            : undefined,
    };

    class MockFormData {
        constructor() {
            this.entries = [];
        }
        append(key, value) {
            this.entries.push([key, value]);
        }
    }

    const fetch = async (url, options) => {
        fetchCalls.push({ url, options });
        return fetchImpl(url, options);
    };

    let uuidCounter = 0;
    const context = {
        document,
        window,
        fetch,
        FormData: MockFormData,
        URLSearchParams,
        URL,
        Headers: Map,
        TypeError,
        Error,
        Number,
        String,
        Boolean,
        Object,
        Array,
        Math,
        JSON,
        Date,
        encodeURIComponent,
        setTimeout,
        clearTimeout,
        setInterval: () => 1,
        clearInterval: () => {},
        console,
        crypto: { randomUUID: () => `11111111-1111-4111-8111-${String(++uuidCounter).padStart(12, '0')}` },
        sessionStorage: {
            getItem: (k) => (storage.has(k) ? storage.get(k) : null),
            setItem: (k, v) => storage.set(k, String(v)),
            removeItem: (k) => storage.delete(k),
        },
        history: {
            replaceState: (...args) => historyCalls.push(args),
        },
        location: {
            pathname: '/testcreator',
            search: '',
            origin: 'https://example.test',
        },
    };

    vm.runInNewContext(extractDonateScript(), context, { filename: 'donate.blade.php' });

    const submit = async () => {
        await donateForm.dispatchEvent({ type: 'submit', preventDefault: () => {} });
    };

    return {
        getEl,
        videoTab,
        cardMethodBtn,
        resetCalls,
        fetchCalls,
        historyCalls,
        window,
        submit,
    };
}

function makeResponse(status, body, correlationId = '22222222-2222-4222-8222-222222222222') {
    const headers = new Map([['X-Donation-Correlation-ID', correlationId]]);
    return {
        ok: status >= 200 && status < 300,
        status,
        headers: { get: (k) => headers.get(k) ?? null },
        json: async () => body,
    };
}

test('validasi lokal gagal tidak mereset CAPTCHA dan tidak memanggil fetch', async () => {
    const h = createHarness({
        fetchImpl: async () => {
            throw new Error('fetch should not be called');
        },
    });

    await h.videoTab.dispatchEvent({ type: 'click' });
    h.getEl('video_url').value = '';

    await h.submit();

    assert.equal(h.fetchCalls.length, 0);
    assert.equal(h.resetCalls.length, 0);
    assert.match(h.getEl('toast').textContent, /link video/i);
});

test('tokenisasi lokal gagal sebelum fetch tidak mereset CAPTCHA', async () => {
    const h = createHarness({
        hasMidtrans3ds: false,
        fetchImpl: async () => {
            throw new Error('fetch should not be called');
        },
    });

    await h.cardMethodBtn.dispatchEvent({ type: 'click' });

    await h.submit();

    assert.equal(h.fetchCalls.length, 0);
    assert.equal(h.resetCalls.length, 0);
    assert.match(h.getEl('toast').textContent, /Tokenisasi kartu tidak tersedia/i);
});

test('network failure setelah fetch dikirim mereset CAPTCHA', async () => {
    const h = createHarness({
        fetchImpl: async () => {
            throw new TypeError('Failed to fetch');
        },
    });

    await h.submit();

    assert.equal(h.fetchCalls.length, 1);
    assert.deepEqual(h.resetCalls, ['#turnstile-donate']);
    assert.match(h.getEl('toast').textContent, /Kesalahan koneksi/i);
});

test('server mengembalikan kegagalan CAPTCHA eksplisit mereset CAPTCHA', async () => {
    const h = createHarness({
        fetchImpl: async () =>
            makeResponse(422, {
                message: 'The given data was invalid.',
                errors: {
                    'cf-turnstile-response': ['Verifikasi CAPTCHA gagal.'],
                },
            }, '33333333-3333-4333-8333-333333333333'),
    });

    await h.submit();

    assert.equal(h.fetchCalls.length, 1);
    assert.deepEqual(h.resetCalls, ['#turnstile-donate']);
    assert.match(h.getEl('toast').textContent, /CAPTCHA/i);
    assert.match(h.getEl('toast').textContent, /33333333-3333-4333-8333-333333333333/);
});

test('server mengembalikan error pembayaran biasa tidak mereset CAPTCHA dan tidak dianggap kegagalan CAPTCHA', async () => {
    const h = createHarness({
        fetchImpl: async () =>
            makeResponse(502, {
                message: 'Pembayaran sedang bermasalah, silakan coba lagi.',
            }, '44444444-4444-4444-8444-444444444444'),
    });

    await h.submit();

    assert.equal(h.fetchCalls.length, 1);
    assert.equal(h.resetCalls.length, 0);
    assert.doesNotMatch(h.getEl('toast').textContent, /CAPTCHA/i);
    assert.match(h.getEl('toast').textContent, /Gateway belum mengonfirmasi/i);
    assert.match(h.getEl('toast').textContent, /44444444-4444-4444-8444-444444444444/);
});

test('submit berhasil menjalankan alur pembayaran dan tidak mereset CAPTCHA', async () => {
    const h = createHarness({
        fetchImpl: async () =>
            makeResponse(201, {
                order_id: 'TIP-OK-123',
                status: 'pending',
                requested_amount: 10000,
                gross_amount: 10000,
                fee_amount: '70',
                net_amount: '9930',
                fee_bearer: 'creator',
                payment_type: 'qris',
                payment_details: {},
                payment_url_or_qr: 'https://api.sandbox.midtrans.com/v2/qris/tx-123/qr-code',
                expires_at: '2026-12-30T16:00:00+07:00',
            }),
    });

    await h.submit();

    assert.equal(h.fetchCalls.length, 1);
    assert.equal(h.resetCalls.length, 0);
    assert.equal(h.getEl('submitBtn').textContent, 'Transaksi dibuat');
    assert.equal(h.getEl('submitBtn').disabled, true);
    assert.equal(h.historyCalls.length, 1);
    assert.match(h.historyCalls[0][2], /order=TIP-OK-123/);
    assert.match(h.getEl('toast').textContent, /Transaksi dibuat/i);
});

test('server mengembalikan konflik 409 menampilkan pesan spesifik dan tidak mereset CAPTCHA', async () => {
    const h = createHarness({
        fetchImpl: async () =>
            makeResponse(409, {
                message: 'Transaksi sebelumnya sudah tercatat di Midtrans.',
            }, '55555555-5555-4555-8555-555555555555'),
    });

    await h.submit();

    assert.equal(h.fetchCalls.length, 1);
    assert.equal(h.resetCalls.length, 0);
    assert.match(h.getEl('toast').textContent, /Transaksi sebelumnya sudah tercatat/i);
    assert.match(h.getEl('toast').textContent, /55555555-5555-4555-8555-555555555555/);
});

test('perubahan nominal otomatis membuat Idempotency-Key baru sedangkan retry sama memakai key yang sama', async () => {
    const h = createHarness({
        fetchImpl: async () =>
            makeResponse(502, {
                message: 'Gateway timeout.',
            }),
    });

    await h.submit();
    const firstKey = h.fetchCalls[0].options.headers['Idempotency-Key'];

    // Retry dengan data yang sama harus tetap memakai key yang sama
    await h.submit();
    const secondKey = h.fetchCalls[1].options.headers['Idempotency-Key'];
    assert.equal(secondKey, firstKey);

    // Ubah nominal: harus otomatis membuat Idempotency-Key baru
    h.getEl('amount').value = '25000';
    await h.submit();
    const thirdKey = h.fetchCalls[2].options.headers['Idempotency-Key'];
    assert.notEqual(thirdKey, firstKey);
});
