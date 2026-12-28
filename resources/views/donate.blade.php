@component('layouts.guest', [
    'title' => 'Dukung '.$creator->display_name.' — Supportku',
    'description' => 'Kirim dukungan QRIS untuk '.$creator->display_name.' lengkap dengan pesan teks, link video, voice note, atau musik/audio.',
])
    <header class="sticky top-0 z-20 border-b border-sk-border bg-sk-sidebar/85 backdrop-blur-md">
        <div class="mx-auto flex h-14 max-w-3xl items-center justify-between px-4">
            <a href="{{ url('/') }}" class="flex items-center gap-2">
                <span class="sk-gradient-bg flex h-7 w-7 items-center justify-center rounded-lg" aria-hidden="true">
                    <svg class="h-4 w-4 text-sk-text" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M13.2 2 4.5 13.4h6.1L10.8 22l8.7-11.4h-6.1L13.2 2Z" />
                    </svg>
                </span>
                <span class="text-xs font-bold tracking-[0.14em] text-sk-text sm:text-sm">SUPPORTKU</span>
            </a>
            <a href="{{ url('/dashboard') }}" class="text-xs font-medium text-sk-secondary transition hover:text-sk-text">Dashboard Kreator</a>
        </div>
    </header>

    <main class="mx-auto max-w-2xl px-4 py-8 sm:py-12">
        <header class="mb-7 text-center">
            <div class="sk-gradient-bg mx-auto mb-3.5 flex h-16 w-16 items-center justify-center rounded-2xl text-2xl font-bold text-sk-text ring-1 ring-white/15">
                {{ mb_strtoupper(mb_substr($creator->display_name, 0, 1)) }}
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-sk-text sm:text-3xl">Dukung {{ $creator->display_name }}</h1>
            <p class="mt-1.5 text-sm text-sk-secondary">@<span>{{ $creator->username }}</span> • Pembayaran QRIS instan &amp; multimedia</p>
        </header>

        <section id="toast" role="alert" hidden class="mb-5 rounded-xl border px-4 py-3 text-sm font-medium"></section>

        <section class="sk-card-elevated p-5 sm:p-7">
            <form id="donateForm" class="space-y-5" enctype="multipart/form-data">
                <div>
                    <label for="donor_name" class="mb-1.5 block text-sm font-medium text-sk-secondary">Nama Donatur</label>
                    <input id="donor_name" name="donor_name" type="text" maxlength="50" required
                           placeholder="Contoh: Budi"
                           class="sk-input">
                </div>

                <div>
                    <label for="amount" class="mb-1.5 block text-sm font-medium text-sk-secondary">
                        Nominal (Rp) <span class="text-xs font-normal text-sk-muted">min Rp{{ number_format((int) $creator->min_amount, 0, ',', '.') }}</span>
                    </label>
                    <div class="mb-2.5 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ([10000, 25000, 50000, 100000] as $preset)
                            @if ($preset >= (int) $creator->min_amount)
                                <button type="button" data-preset="{{ $preset }}"
                                        class="preset-btn sk-btn sk-btn-secondary py-2 text-xs font-semibold">
                                    Rp{{ number_format($preset, 0, ',', '.') }}
                                </button>
                            @endif
                        @endforeach
                    </div>
                    <input id="amount" name="amount" type="number" inputmode="numeric"
                           min="{{ (int) $creator->min_amount }}" max="{{ (int) config('donation.max_amount_global', 10000000) }}"
                           step="1" value="{{ (int) $creator->min_amount }}" required
                           class="sk-input font-semibold">
                </div>

                <!-- Multimedia Type Selector -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-sk-secondary">Jenis Dukungan Media</label>
                    <input type="hidden" id="mediaTypeInput" name="media_type" value="text">
                    <div class="grid grid-cols-2 gap-1.5 rounded-xl border border-sk-border bg-sk-bg p-1 sm:grid-cols-4" role="tablist" aria-label="Jenis media dukungan">
                        <button type="button" role="tab" data-media-tab="text" aria-selected="true" class="media-tab sk-btn sk-btn-primary px-2.5 py-2 text-xs">
                            Teks
                        </button>
                        <button type="button" role="tab" data-media-tab="video_link" aria-selected="false" class="media-tab sk-btn sk-btn-ghost px-2.5 py-2 text-xs">
                            Link Video
                        </button>
                        <button type="button" role="tab" data-media-tab="voice_note" aria-selected="false" class="media-tab sk-btn sk-btn-ghost px-2.5 py-2 text-xs">
                            Voice Note
                        </button>
                        <button type="button" role="tab" data-media-tab="audio" aria-selected="false" class="media-tab sk-btn sk-btn-ghost px-2.5 py-2 text-xs">
                            Audio / Musik
                        </button>
                    </div>
                </div>

                <!-- Text Message (always available as caption/message) -->
                <div>
                    <div class="mb-1.5 flex items-center justify-between">
                        <label for="message" class="text-sm font-medium text-sk-secondary">Pesan Dukungan <span class="text-xs font-normal text-sk-muted">(opsional)</span></label>
                        <span id="charCount" class="text-xs text-sk-muted">0/{{ $creator->max_message_length }}</span>
                    </div>
                    <textarea id="message" name="message" rows="3" maxlength="{{ $creator->max_message_length }}"
                              placeholder="Tulis pesan semangat untuk {{ $creator->display_name }}..."
                              class="sk-input resize-none"></textarea>
                </div>

                <!-- Video Link Panel -->
                <div id="panelVideoLink" hidden class="space-y-3 rounded-xl border border-sk-border bg-sk-bg/70 p-4">
                    <div>
                        <label for="videoUrlInput" class="mb-1.5 block text-xs font-medium text-sk-secondary">Link Video (YouTube, Vimeo, TikTok, Twitch, dll.)</label>
                        <input id="videoUrlInput" name="video_url" type="url" maxlength="500"
                               placeholder="https://www.youtube.com/watch?v=..."
                               class="sk-input text-xs">
                    </div>
                    <div id="videoPreviewBox" hidden class="overflow-hidden rounded-xl border border-sk-border bg-sk-card">
                        <div id="videoEmbedWrap" hidden class="aspect-video w-full bg-black">
                            <iframe id="videoEmbedFrame" title="Preview video" class="h-full w-full" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen sandbox="allow-scripts allow-same-origin allow-presentation"></iframe>
                        </div>
                        <div class="flex items-center justify-between gap-2 px-3 py-2 text-xs">
                            <span id="videoProviderLabel" class="font-semibold text-[#FF8A93]"></span>
                            <a id="videoExternalLink" href="#" target="_blank" rel="noopener noreferrer nofollow" class="text-sk-secondary underline hover:text-sk-text">Buka tautan ↗</a>
                        </div>
                    </div>
                </div>

                <!-- Voice Note Recorder Panel -->
                <div id="panelVoiceNote" hidden class="space-y-3 rounded-xl border border-sk-border bg-sk-bg/70 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-semibold text-sk-text">Rekam Voice Note</p>
                            <p class="text-[11px] text-sk-muted">Rekam langsung dari mikrofon browser atau unggah file rekaman (maks 10 MB).</p>
                        </div>
                        <span id="vnTimer" class="hidden inline-flex items-center gap-1.5 rounded-full border border-sk-red-bright/45 bg-sk-red/20 px-2.5 py-1 font-mono text-xs font-semibold text-[#FF8A93]">
                            <span class="sk-rec-dot h-2 w-2 rounded-full bg-sk-red-bright"></span>
                            <span id="vnTimerText">00:00</span>
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="vnStartBtn" class="sk-btn sk-btn-primary px-3.5 py-2 text-xs">
                            Mulai Rekam
                        </button>
                        <button type="button" id="vnStopBtn" hidden class="sk-btn sk-btn-danger px-3.5 py-2 text-xs">
                            Berhenti
                        </button>
                        <button type="button" id="vnClearBtn" hidden class="sk-btn sk-btn-secondary px-3 py-2 text-xs">
                            Hapus Rekaman
                        </button>
                        <label class="sk-btn sk-btn-secondary cursor-pointer px-3 py-2 text-xs">
                            Unggah File
                            <input id="vnFileFallback" type="file" accept=".mp3,.wav,.ogg,.oga,.opus,.m4a,.aac,.flac,.webm,.3gp,audio/*" class="sr-only">
                        </label>
                    </div>

                    <div id="vnPreviewWrap" hidden class="space-y-2 rounded-xl border border-sk-border bg-sk-card p-3">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span id="vnFileMeta" class="truncate font-medium text-sk-text">Rekaman suara siap dikirim</span>
                            <span id="vnDurationMeta" class="shrink-0 font-mono text-sk-secondary"></span>
                        </div>
                        <audio id="vnPreviewAudio" controls class="sk-audio"></audio>
                    </div>
                    <p id="vnStatusMsg" class="text-[11px] text-sk-muted"></p>
                </div>

                <!-- Audio / Music Upload Panel -->
                <div id="panelAudio" hidden class="space-y-3 rounded-xl border border-sk-border bg-sk-bg/70 p-4">
                    <div>
                        <label for="audioFileInput" class="mb-1.5 block text-xs font-medium text-sk-secondary">Unggah File Audio / Musik (MP3, WAV, OGG, M4A, AAC, FLAC, WEBM — maks {{ round((int) config('donation.media_max_kb', 10240) / 1024, 1) }} MB)</label>
                        <input id="audioFileInput" type="file" accept=".mp3,.wav,.ogg,.oga,.opus,.m4a,.aac,.flac,.webm,audio/*"
                               class="sk-input cursor-pointer text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-sk-red file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-sk-text hover:file:bg-sk-red-bright">
                    </div>
                    <div id="audioPreviewWrap" hidden class="space-y-2 rounded-xl border border-sk-border bg-sk-card p-3">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span id="audioFileMeta" class="truncate font-medium text-sk-text"></span>
                            <button type="button" id="audioClearBtn" class="shrink-0 text-[#FF8A93] hover:underline">Hapus</button>
                        </div>
                        <p id="audioSizeMeta" class="text-[11px] text-sk-muted"></p>
                        <audio id="audioPreviewPlayer" controls class="sk-audio"></audio>
                    </div>
                </div>

                <!-- Fee Summary -->
                <div class="rounded-xl border border-sk-border bg-sk-bg/80 p-4 text-sm">
                    <div class="mb-2 flex items-center justify-between text-sk-secondary">
                        <span>Nominal donasi</span>
                        <span id="feeRequested">Rp0</span>
                    </div>
                    <div class="mb-2 flex items-center justify-between text-sk-secondary">
                        <span>Biaya QRIS ({{ rtrim(rtrim(number_format((float) config('donation.mdr_rate', '0.007') * 100, 2, '.', ''), '0'), '.') }}%)</span>
                        <span id="feeAmount">Rp0</span>
                    </div>
                    <div class="mb-2 flex items-center justify-between text-xs text-sk-muted">
                        <span>Ditanggung oleh</span>
                        <span>{{ $creator->fee_bearer->value === 'donor' ? 'Donatur' : 'Kreator' }}</span>
                    </div>
                    <div class="sk-metallic-line my-2.5"></div>
                    <div class="flex items-center justify-between font-semibold text-sk-text">
                        <span>Total bayar</span>
                        <span id="feeGross">Rp0</span>
                    </div>
                    <div class="mt-1 flex items-center justify-between text-xs text-emerald-400">
                        <span>Diterima kreator</span>
                        <span id="feeNet">Rp0</span>
                    </div>
                </div>

                <x-turnstile action="donate" id="turnstile-donate" />

                <button id="submitBtn" type="submit" class="sk-btn sk-btn-primary w-full py-3 text-sm">
                    Bayar dengan QRIS
                </button>
            </form>
        </section>

        <!-- Payment QRIS Status Card -->
        <section id="paymentCard" hidden class="sk-card-elevated mt-6 p-5 text-center sm:p-6">
            <div id="statusBadge" class="mx-auto mb-3 inline-flex items-center rounded-full border border-sk-pending/40 bg-sk-pending/15 px-3 py-1 text-xs font-semibold text-[#FDE047]">
                Menunggu Pembayaran
            </div>
            <p class="text-xs text-sk-secondary">Order ID: <span id="orderIdText" class="font-mono text-sk-text"></span></p>
            <p id="payTotalText" class="mt-1 text-2xl font-bold text-sk-text"></p>

            <div id="qrWrap" class="mx-auto my-4 inline-block rounded-2xl border border-sk-border bg-white p-3">
                <img id="qrImg" alt="Kode QRIS Pembayaran" class="h-60 w-60 max-w-full object-contain">
            </div>

            <p id="expiryText" class="text-sm text-sk-secondary"></p>
            <p id="countdownText" class="mt-1 font-mono text-xs text-sk-muted"></p>
            <button id="newDonationBtn" type="button" hidden class="sk-btn sk-btn-secondary mt-5 w-full py-2.5 text-sm">
                Buat Donasi Baru
            </button>
        </section>

        <footer class="mt-8 text-center text-xs text-sk-muted">
            <a href="{{ url('/') }}" class="transition hover:text-sk-text">Beranda</a>
            <span class="mx-2">•</span>
            <a href="{{ url('/login') }}" class="transition hover:text-sk-text">Masuk</a>
            <span class="mx-2">•</span>
            <a href="{{ url('/dashboard') }}" class="transition hover:text-sk-text">Dashboard Kreator</a>
        </footer>
    </main>

    @push('scripts')
    <script>
    (() => {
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

        // Multimedia elements
        const mediaTypeInput = document.getElementById('mediaTypeInput');
        const panelVideoLink = document.getElementById('panelVideoLink');
        const panelVoiceNote = document.getElementById('panelVoiceNote');
        const panelAudio = document.getElementById('panelAudio');
        const videoUrlInput = document.getElementById('videoUrlInput');
        const videoPreviewBox = document.getElementById('videoPreviewBox');
        const videoEmbedWrap = document.getElementById('videoEmbedWrap');
        const videoEmbedFrame = document.getElementById('videoEmbedFrame');
        const videoProviderLabel = document.getElementById('videoProviderLabel');
        const videoExternalLink = document.getElementById('videoExternalLink');

        const vnStartBtn = document.getElementById('vnStartBtn');
        const vnStopBtn = document.getElementById('vnStopBtn');
        const vnClearBtn = document.getElementById('vnClearBtn');
        const vnTimer = document.getElementById('vnTimer');
        const vnTimerText = document.getElementById('vnTimerText');
        const vnPreviewWrap = document.getElementById('vnPreviewWrap');
        const vnPreviewAudio = document.getElementById('vnPreviewAudio');
        const vnFileMeta = document.getElementById('vnFileMeta');
        const vnDurationMeta = document.getElementById('vnDurationMeta');
        const vnStatusMsg = document.getElementById('vnStatusMsg');
        const vnFileFallback = document.getElementById('vnFileFallback');

        const audioFileInput = document.getElementById('audioFileInput');
        const audioPreviewWrap = document.getElementById('audioPreviewWrap');
        const audioFileMeta = document.getElementById('audioFileMeta');
        const audioSizeMeta = document.getElementById('audioSizeMeta');
        const audioPreviewPlayer = document.getElementById('audioPreviewPlayer');
        const audioClearBtn = document.getElementById('audioClearBtn');

        let pollTimer = null;
        let countdownTimer = null;
        let idempotencyKey = null;

        let activeMediaType = 'text';
        let recordedFile = null;
        let recordedDuration = 0;
        let selectedAudioFile = null;
        let selectedAudioDuration = 0;
        let mediaRecorder = null;
        let recordChunks = [];
        let recordTimer = null;
        let recordSeconds = 0;
        let previewObjectUrls = [];

        const fmtRp = (val) => 'Rp' + Number(val || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
        const fmtSize = (bytes) => bytes < 1024 * 1024
            ? (bytes / 1024).toFixed(1) + ' KB'
            : (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        const fmtDur = (sec) => {
            const s = Math.max(0, Math.floor(Number(sec || 0)));
            return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
        };

        function showToast(msg, type = 'error') {
            toast.hidden = false;
            toast.textContent = msg;
            toast.className = 'mb-5 rounded-xl border px-4 py-3 text-sm font-medium ' + (
                type === 'success'
                    ? 'border-emerald-500/40 bg-emerald-500/12 text-emerald-300'
                    : 'border-sk-danger/50 bg-sk-red/18 text-[#FF8A93]'
            );
        }

        function setMediaType(type) {
            activeMediaType = type;
            mediaTypeInput.value = type;
            idempotencyKey = null;

            document.querySelectorAll('.media-tab').forEach((btn) => {
                const active = btn.dataset.mediaTab === type;
                btn.setAttribute('aria-selected', String(active));
                btn.className = 'media-tab sk-btn px-2.5 py-2 text-xs ' + (active ? 'sk-btn-primary' : 'sk-btn-ghost');
            });

            panelVideoLink.hidden = type !== 'video_link';
            panelVoiceNote.hidden = type !== 'voice_note';
            panelAudio.hidden = type !== 'audio';
        }

        function parseVideoPreview(raw) {
            const urlStr = String(raw || '').trim();
            if (!urlStr) {
                videoPreviewBox.hidden = true;
                videoEmbedFrame.src = 'about:blank';
                return;
            }
            let u;
            try { u = new URL(urlStr); } catch (_) {
                videoPreviewBox.hidden = true;
                return;
            }
            if (!['http:', 'https:'].includes(u.protocol)) {
                videoPreviewBox.hidden = true;
                return;
            }

            const host = u.hostname.toLowerCase();
            let embed = null;
            let label = 'Video Eksternal';

            if (host.includes('youtube.com') || host.includes('youtu.be')) {
                label = 'YouTube';
                let id = null;
                if (host.includes('youtu.be')) {
                    id = u.pathname.replace('/', '').slice(0, 11);
                } else if (u.searchParams.get('v')) {
                    id = u.searchParams.get('v');
                } else {
                    const m = u.pathname.match(/\/(?:embed|shorts|live|v)\/([A-Za-z0-9_-]{11})/);
                    if (m) id = m[1];
                }
                if (id && /^[A-Za-z0-9_-]{11}$/.test(id)) {
                    embed = `https://www.youtube-nocookie.com/embed/${id}?rel=0`;
                }
            } else if (host.includes('vimeo.com')) {
                label = 'Vimeo';
                const m = u.pathname.match(/\/(\d{5,12})/);
                if (m) embed = `https://player.vimeo.com/video/${m[1]}`;
            } else if (host.includes('tiktok.com')) {
                label = 'TikTok';
            } else if (host.includes('twitch.tv')) {
                label = 'Twitch';
            }

            videoProviderLabel.textContent = label;
            videoExternalLink.href = u.href;
            if (embed) {
                videoEmbedWrap.hidden = false;
                videoEmbedFrame.src = embed;
            } else {
                videoEmbedWrap.hidden = true;
                videoEmbedFrame.src = 'about:blank';
            }
            videoPreviewBox.hidden = false;
        }

        function setAudioPreview(audioEl, file, onDuration) {
            const url = URL.createObjectURL(file);
            previewObjectUrls.push(url);
            audioEl.src = url;
            audioEl.onloadedmetadata = () => {
                if (Number.isFinite(audioEl.duration)) {
                    onDuration(Math.round(audioEl.duration));
                }
            };
        }

        function clearVoiceNote() {
            recordedFile = null;
            recordedDuration = 0;
            vnPreviewWrap.hidden = true;
            vnClearBtn.hidden = true;
            vnPreviewAudio.removeAttribute('src');
            vnFileFallback.value = '';
            vnStatusMsg.textContent = '';
            vnDurationMeta.textContent = '';
        }

        function clearAudioUpload() {
            selectedAudioFile = null;
            selectedAudioDuration = 0;
            audioPreviewWrap.hidden = true;
            audioPreviewPlayer.removeAttribute('src');
            audioFileInput.value = '';
        }

        vnStartBtn.addEventListener('click', async () => {
            if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
                vnStatusMsg.textContent = 'Browser ini tidak mendukung perekaman suara langsung. Gunakan tombol Unggah File.';
                return;
            }
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                const preferredTypes = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg;codecs=opus'];
                const mimeType = preferredTypes.find((t) => MediaRecorder.isTypeSupported(t)) || '';
                mediaRecorder = mimeType ? new MediaRecorder(stream, { mimeType }) : new MediaRecorder(stream);
                recordChunks = [];
                recordSeconds = 0;

                mediaRecorder.ondataavailable = (ev) => {
                    if (ev.data && ev.data.size > 0) recordChunks.push(ev.data);
                };
                mediaRecorder.onstop = () => {
                    stream.getTracks().forEach((t) => t.stop());
                    clearInterval(recordTimer);
                    vnTimer.classList.add('hidden');
                    vnStartBtn.hidden = false;
                    vnStopBtn.hidden = true;

                    const actualMime = mediaRecorder.mimeType || 'audio/webm';
                    const ext = actualMime.includes('mp4') ? 'm4a' : actualMime.includes('ogg') ? 'ogg' : 'webm';
                    const blob = new Blob(recordChunks, { type: actualMime });
                    recordedFile = new File([blob], `voice-note-${Date.now()}.${ext}`, { type: actualMime });
                    recordedDuration = recordSeconds;

                    vnFileMeta.textContent = `Voice Note • ${fmtSize(recordedFile.size)}`;
                    vnDurationMeta.textContent = fmtDur(recordedDuration);
                    setAudioPreview(vnPreviewAudio, recordedFile, (d) => {
                        recordedDuration = d;
                        vnDurationMeta.textContent = fmtDur(d);
                    });
                    vnPreviewWrap.hidden = false;
                    vnClearBtn.hidden = false;
                    vnStatusMsg.textContent = 'Rekaman siap dikirim bersama donasi Anda.';
                    idempotencyKey = null;
                };

                mediaRecorder.start();
                vnStartBtn.hidden = true;
                vnStopBtn.hidden = false;
                vnTimer.classList.remove('hidden');
                vnTimerText.textContent = '00:00';
                vnStatusMsg.textContent = 'Sedang merekam... tekan Berhenti jika sudah selesai.';
                recordTimer = setInterval(() => {
                    recordSeconds += 1;
                    vnTimerText.textContent = fmtDur(recordSeconds);
                    if (recordSeconds >= 180) vnStopBtn.click();
                }, 1000);
            } catch (_) {
                vnStatusMsg.textContent = 'Izin mikrofon ditolak atau tidak tersedia. Anda dapat mengunggah file rekaman secara manual.';
            }
        });

        vnStopBtn.addEventListener('click', () => {
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                mediaRecorder.stop();
            }
        });
        vnClearBtn.addEventListener('click', clearVoiceNote);

        vnFileFallback.addEventListener('change', () => {
            const file = vnFileFallback.files?.[0];
            if (!file) return;
            recordedFile = file;
            recordedDuration = 0;
            vnFileMeta.textContent = `${file.name} • ${fmtSize(file.size)}`;
            vnDurationMeta.textContent = '';
            setAudioPreview(vnPreviewAudio, file, (d) => {
                recordedDuration = d;
                vnDurationMeta.textContent = fmtDur(d);
            });
            vnPreviewWrap.hidden = false;
            vnClearBtn.hidden = false;
            vnStatusMsg.textContent = 'File rekaman suara siap dikirim.';
            idempotencyKey = null;
        });

        audioFileInput.addEventListener('change', () => {
            const file = audioFileInput.files?.[0];
            if (!file) { clearAudioUpload(); return; }
            selectedAudioFile = file;
            selectedAudioDuration = 0;
            audioFileMeta.textContent = file.name;
            audioSizeMeta.textContent = fmtSize(file.size);
            setAudioPreview(audioPreviewPlayer, file, (d) => {
                selectedAudioDuration = d;
                audioSizeMeta.textContent = `${fmtSize(file.size)} • Durasi ${fmtDur(d)}`;
            });
            audioPreviewWrap.hidden = false;
            idempotencyKey = null;
        });
        audioClearBtn.addEventListener('click', clearAudioUpload);

        document.querySelectorAll('.media-tab').forEach((btn) => {
            btn.addEventListener('click', () => setMediaType(btn.dataset.mediaTab));
        });
        videoUrlInput.addEventListener('input', () => {
            idempotencyKey = null;
            parseVideoPreview(videoUrlInput.value);
        });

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
                pending: ['Menunggu Pembayaran', 'border-sk-pending/40 bg-sk-pending/15 text-[#FDE047]'],
                paid: ['Pembayaran Berhasil!', 'border-emerald-500/40 bg-emerald-500/15 text-emerald-300'],
                expired: ['Kedaluwarsa', 'border-sk-border bg-sk-elevated text-sk-secondary'],
                failed: ['Pembayaran Gagal', 'border-sk-danger/50 bg-sk-red/18 text-[#FF8A93]'],
                refunded: ['Dikembalikan (Refund)', 'border-sk-red-bright/45 bg-sk-red/18 text-[#FF8A93]'],
            };
            const [label, cls] = map[status] || [status, 'border-sk-border bg-sk-elevated text-sk-text'];
            statusBadge.textContent = label;
            statusBadge.className = 'mx-auto mb-3 inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold ' + cls;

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
            setMediaType('text');
            clearVoiceNote();
            clearAudioUpload();
            parseVideoPreview('');
            idempotencyKey = null;
            updateFeePreview();
            charCount.textContent = `0/${maxMessage}`;
            toast.hidden = true;
            if (window.turnstile) {
                try { window.turnstile.reset('#turnstile-donate'); } catch (_) {}
            }
        });

        donateForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            toast.hidden = true;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses QRIS...';

            idempotencyKey ??= makeIdempotencyKey();

            try {
                const fd = new FormData();
                fd.append('username', username);
                fd.append('donor_name', String(document.getElementById('donor_name').value || '').trim());
                fd.append('amount', String(Number(amountInput.value || 0)));
                fd.append('message', String(messageInput.value || ''));
                fd.append('media_type', activeMediaType);

                const turnstileToken = donateForm.querySelector('[name="cf-turnstile-response"]')?.value || '';
                if (turnstileToken) fd.append('cf-turnstile-response', turnstileToken);

                if (activeMediaType === 'video_link') {
                    const vUrl = String(videoUrlInput.value || '').trim();
                    if (!vUrl) throw new Error('Masukkan link video terlebih dahulu.');
                    fd.append('video_url', vUrl);
                } else if (activeMediaType === 'voice_note') {
                    if (!recordedFile) throw new Error('Rekam atau unggah voice note terlebih dahulu.');
                    fd.append('audio_file', recordedFile, recordedFile.name);
                    if (recordedDuration > 0) fd.append('duration_seconds', String(recordedDuration));
                } else if (activeMediaType === 'audio') {
                    if (!selectedAudioFile) throw new Error('Pilih file audio atau musik terlebih dahulu.');
                    fd.append('audio_file', selectedAudioFile, selectedAudioFile.name);
                    if (selectedAudioDuration > 0) fd.append('duration_seconds', String(selectedAudioDuration));
                }

                const res = await fetch('/api/donations', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Idempotency-Key': idempotencyKey,
                    },
                    body: fd,
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Gagal membuat donasi.');
                    throw new Error(msg);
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
                if (window.turnstile) {
                    try { window.turnstile.reset('#turnstile-donate'); } catch (_) {}
                }
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Bayar dengan QRIS';
            }
        });

        updateFeePreview();
    })();
    </script>
    @endpush
@endcomponent
