@component('layouts.guest', [
    'title' => 'Dukung '.$creator->display_name.' — TipPingu',
    'description' => 'Kirim dukungan melalui QRIS, Virtual Account, e-wallet, kartu, atau gerai pembayaran untuk '.$creator->display_name.'.',
])
    <header class="sticky top-0 z-20 border-b border-sk-border bg-sk-sidebar/85 backdrop-blur-md">
        <div class="mx-auto flex h-14 max-w-3xl items-center justify-between px-4">
            <x-brand-logo size="sm" :href="url('/')" />
            <a href="{{ url('/dashboard') }}" class="text-xs font-medium text-sk-secondary transition hover:text-sk-text">Dashboard Kreator</a>
        </div>
    </header>

    <main class="mx-auto max-w-2xl px-4 py-8 sm:py-12">
        <header class="mb-7 text-center">
            <div class="sk-gradient-bg mx-auto mb-3.5 flex h-16 w-16 items-center justify-center rounded-2xl text-2xl font-bold text-sk-text ring-1 ring-white/15">
                {{ mb_strtoupper(mb_substr($creator->display_name, 0, 1)) }}
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-sk-text sm:text-3xl">Dukung {{ $creator->display_name }}</h1>
            <p class="mt-1.5 text-sm text-sk-secondary">@<span>{{ $creator->username }}</span> • Pilih metode pembayaran &amp; dukungan media</p>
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

                <div>
                    <h2 class="mb-2 block text-sm font-medium text-sk-secondary">Pilih metode pembayaran</h2>
                    <input type="hidden" id="paymentMethodInput" name="payment_method" value="qris">
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3" role="group" aria-label="Metode pembayaran">
                        @foreach (config('donation.payment_methods', []) as $method => $details)
                            <button type="button" class="payment-method sk-card flex min-h-16 items-center gap-2 border border-sk-border px-3 py-2 text-left transition hover:border-sk-red-bright"
                                    data-payment-method="{{ $method }}" data-fee-rate="{{ $details['fee_rate'] ?? '' }}"
                                    aria-pressed="{{ $method === 'qris' ? 'true' : 'false' }}">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-sk-border bg-sk-bg text-[10px] font-bold text-sk-text">
                                    {{ $method === 'credit_card' ? 'CARD' : mb_strtoupper(mb_substr($details['label'], 0, 3)) }}
                                </span>
                                <span class="text-xs font-semibold text-sk-text">{{ $details['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                    <p id="methodFeeNotice" class="mt-2 text-xs text-sk-muted"></p>
                </div>

                <div id="cardFields" hidden class="grid grid-cols-2 gap-3 rounded-xl border border-sk-border bg-sk-bg/70 p-4">
                    <label class="col-span-2 text-xs font-medium text-sk-secondary">Nomor kartu
                        <input id="cardNumber" inputmode="numeric" autocomplete="cc-number" class="sk-input mt-1" placeholder="Nomor kartu">
                    </label>
                    <label class="text-xs font-medium text-sk-secondary">Bulan kedaluwarsa
                        <input id="cardMonth" inputmode="numeric" autocomplete="cc-exp-month" maxlength="2" class="sk-input mt-1" placeholder="MM">
                    </label>
                    <label class="text-xs font-medium text-sk-secondary">Tahun kedaluwarsa
                        <input id="cardYear" inputmode="numeric" autocomplete="cc-exp-year" maxlength="4" class="sk-input mt-1" placeholder="YYYY">
                    </label>
                    <label class="col-span-2 text-xs font-medium text-sk-secondary">CVV
                        <input id="cardCvv" type="password" inputmode="numeric" autocomplete="cc-csc" maxlength="4" class="sk-input mt-1" placeholder="CVV">
                    </label>
                    <p class="col-span-2 text-[11px] text-sk-muted">Detail kartu ditokenisasi oleh Midtrans di browser dan tidak dikirim ke server TipPingu.</p>
                </div>

                <!-- Multimedia Type Selector -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-sk-secondary">Jenis Dukungan Media</label>
                    <input type="hidden" id="mediaTypeInput" name="media_type" value="text">
                    <div class="grid grid-cols-2 gap-1.5 rounded-xl border border-sk-border bg-sk-bg p-1 sm:grid-cols-4" role="tablist" aria-label="Jenis media dukungan">
                        <button type="button" role="tab" data-media-tab="text" aria-selected="true" class="media-tab sk-btn sk-btn-primary px-2.5 py-2 text-xs">
                            Teks
                        </button>
                        @if ($creator->video_share_enabled || $creator->music_share_enabled)
                            <button type="button" role="tab" data-media-tab="video_link" aria-selected="false" class="media-tab sk-btn sk-btn-ghost px-2.5 py-2 text-xs">
                                YouTube
                            </button>
                        @endif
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
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-medium text-sk-secondary">Pilih jenis media YouTube</p>
                        <span id="youtubeMinimumLabel" class="text-[11px] text-sk-muted"></span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        @if ($creator->video_share_enabled)
                            <button type="button" data-youtube-category="video" class="youtube-category sk-btn sk-btn-secondary px-3 py-2 text-xs">Video</button>
                        @endif
                        @if ($creator->music_share_enabled)
                            <button type="button" data-youtube-category="music" class="youtube-category sk-btn sk-btn-secondary px-3 py-2 text-xs">Musik</button>
                        @endif
                    </div>
                    <div class="flex gap-2 border-b border-sk-border">
                        <button type="button" data-youtube-tab="search" class="youtube-tab border-b-2 border-sk-red-bright px-3 py-2 text-xs font-semibold text-sk-text">Cari di YouTube</button>
                        <button type="button" data-youtube-tab="paste" class="youtube-tab border-b-2 border-transparent px-3 py-2 text-xs font-semibold text-sk-muted">Tempel Link</button>
                    </div>
                    <div id="youtubeSearchPanel" class="space-y-2">
                        <div class="flex gap-2">
                            <label for="youtubeQuery" class="sr-only">Cari video YouTube</label>
                            <input id="youtubeQuery" type="search" maxlength="100" class="sk-input min-w-0 flex-1 text-xs" placeholder="Judul, artis, atau kata kunci">
                            <button type="button" id="youtubeSearchButton" class="sk-btn sk-btn-primary shrink-0 px-3 py-2 text-xs">Cari</button>
                        </div>
                        <p id="youtubeSearchStatus" role="status" class="text-[11px] text-sk-muted"></p>
                        <div id="youtubeResults" class="space-y-2"></div>
                    </div>
                    <div id="youtubePastePanel" hidden class="space-y-2">
                        <label for="videoUrlInput" class="block text-xs font-medium text-sk-secondary">Tempel URL video YouTube</label>
                        <div class="flex gap-2">
                            <input id="videoUrlInput" type="url" maxlength="500" placeholder="https://www.youtube.com/watch?v=..." class="sk-input min-w-0 flex-1 text-xs">
                            <button type="button" id="youtubeInspectButton" class="sk-btn sk-btn-secondary shrink-0 px-3 py-2 text-xs">Validasi</button>
                        </div>
                        <p id="youtubeInspectStatus" role="status" class="text-[11px] text-sk-muted"></p>
                    </div>
                    <div id="selectedYoutubeVideo" hidden class="space-y-3 rounded-xl border border-sk-red-bright/35 bg-sk-card p-3">
                        <div class="flex gap-3">
                            <img id="selectedYoutubeThumbnail" alt="" class="h-16 w-28 rounded-lg object-cover">
                            <div class="min-w-0 flex-1">
                                <p id="selectedYoutubeTitle" class="line-clamp-2 text-xs font-semibold text-sk-text"></p>
                                <p id="selectedYoutubeChannel" class="mt-1 text-[11px] text-sk-secondary"></p>
                                <a id="selectedYoutubeAttribution" target="_blank" rel="noopener noreferrer nofollow" class="mt-1 inline-block text-[10px] text-[#FF8A93] underline">Tonton di YouTube</a>
                            </div>
                        </div>
                        <div id="youtubePreviewWrap" hidden class="aspect-video w-full overflow-hidden rounded-lg bg-black">
                            <iframe id="youtubePreviewFrame" title="Pratinjau player YouTube" class="h-full w-full" referrerpolicy="strict-origin-when-cross-origin" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen sandbox="allow-scripts allow-same-origin allow-presentation"></iframe>
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <label for="youtubeStartSeconds" class="text-xs text-sk-secondary">
                                Mulai dari detik
                                <input id="youtubeStartSeconds" type="number" min="0" value="0" class="sk-input mt-1 text-xs">
                            </label>
                            <p id="youtubeDurationEstimate" aria-live="polite" class="self-end text-xs font-medium text-[#FF8A93]"></p>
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
                        <span>Biaya terkonfigurasi <span id="feeRateLabel"></span></span>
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
                        <span>Perkiraan bersih kreator*</span>
                        <span id="feeNet">Rp0</span>
                    </div>
                    <p class="mt-2 text-[10px] leading-relaxed text-sk-muted">*Biaya MDR merchant Midtrans mengikuti kontrak akun dan tidak tersedia untuk dikalkulasi otomatis. Angka ini hanya memakai tarif TipPingu yang dikonfigurasi.</p>
                </div>

                <x-turnstile action="donate" id="turnstile-donate" />

                <button id="submitBtn" type="submit" class="sk-btn sk-btn-primary w-full py-3 text-sm">
                    Bayar
                </button>
            </form>
        </section>

        <!-- Payment instruction and status card -->
        <section id="paymentCard" hidden class="sk-card-elevated mt-6 p-5 text-center sm:p-6">
            <div id="statusBadge" class="mx-auto mb-3 inline-flex items-center rounded-full border border-sk-pending/40 bg-sk-pending/15 px-3 py-1 text-xs font-semibold text-[#FDE047]">
                Menunggu konfirmasi
            </div>
            <p class="text-xs text-sk-secondary">Order ID: <span id="orderIdText" class="font-mono text-sk-text"></span></p>
            <p class="mt-1 text-xs text-sk-secondary">Pembayaran untuk <span class="font-semibold text-sk-text">{{ $creator->display_name }}</span></p>
            <p id="payTotalText" class="mt-1 text-2xl font-bold text-sk-text"></p>
            <div id="paymentInstructions" class="mx-auto my-4 max-w-md space-y-2 text-sm text-sk-secondary"></div>
            <button id="snapPaymentButton" type="button" hidden class="sk-btn sk-btn-primary mt-2 inline-flex px-5 py-2.5 text-sm">Lanjutkan pembayaran</button>
            <a id="paymentActionLink" hidden target="_blank" rel="noopener noreferrer" class="sk-btn sk-btn-primary mt-2 inline-flex px-5 py-2.5 text-sm">Lanjutkan pembayaran</a>

            <div id="qrWrap" hidden class="mx-auto my-4 inline-flex rounded-2xl border border-sk-red-bright/50 bg-sk-sidebar p-3 shadow-lg">
                <div class="rounded-xl bg-white p-3">
                    <img id="qrImg" alt="Kode QR Pembayaran" class="h-60 w-60 max-w-full object-contain">
                </div>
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
    @if (config('donation.client_key'))
        <script src="{{ config('donation.is_production') ? 'https://api.midtrans.com/v2/assets/js/midtrans.js' : 'https://api.sandbox.midtrans.com/v2/assets/js/midtrans.js' }}"
                data-client-key="{{ config('donation.client_key') }}"></script>
        @if (config('donation.payment_methods.dana') !== null || config('donation.payment_methods.ovo') !== null)
            <script src="{{ config('donation.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
                    data-client-key="{{ config('donation.client_key') }}"></script>
        @endif
    @endif
    @php
        $youtubeRules = [
            'creatorMinAmount' => (int) $creator->min_amount,
            'minGlobal' => (int) config('donation.min_amount_global', 1000),
            'videoEnabled' => (bool) $creator->video_share_enabled,
            'musicEnabled' => (bool) $creator->music_share_enabled,
            'videoMinAmount' => (int) $creator->video_min_amount,
            'musicMinAmount' => (int) $creator->music_min_amount,
            'rateAmount' => (int) $creator->media_rate_amount,
            'rateSeconds' => (int) $creator->media_rate_seconds,
            'minSeconds' => (int) $creator->media_min_seconds,
            'maxSeconds' => (int) $creator->media_max_seconds,
        ];
    @endphp
    <script>
    (() => {
        const username = @json($creator->username);
        const donationStatusUrl = @json(url('/api/donations'));
        const paymentMethods = @json(config('donation.payment_methods', []));
        const feeBearer = @json($creator->fee_bearer->value);
        const maxMessage = Number(@json((int) $creator->max_message_length));
        const youtubeApiBase = @json(url('/api/youtube'));
        const youtubeRules = @json($youtubeRules);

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
        const paymentInstructions = document.getElementById('paymentInstructions');
        const snapPaymentButton = document.getElementById('snapPaymentButton');
        const paymentActionLink = document.getElementById('paymentActionLink');
        const paymentMethodInput = document.getElementById('paymentMethodInput');
        const methodFeeNotice = document.getElementById('methodFeeNotice');
        const cardFields = document.getElementById('cardFields');
        const expiryText = document.getElementById('expiryText');
        const countdownText = document.getElementById('countdownText');
        const newDonationBtn = document.getElementById('newDonationBtn');

        // Multimedia elements
        const mediaTypeInput = document.getElementById('mediaTypeInput');
        const panelVideoLink = document.getElementById('panelVideoLink');
        const panelVoiceNote = document.getElementById('panelVoiceNote');
        const panelAudio = document.getElementById('panelAudio');
        const videoUrlInput = document.getElementById('videoUrlInput');
        const youtubeQuery = document.getElementById('youtubeQuery');
        const youtubeSearchButton = document.getElementById('youtubeSearchButton');
        const youtubeSearchStatus = document.getElementById('youtubeSearchStatus');
        const youtubeResults = document.getElementById('youtubeResults');
        const youtubeInspectButton = document.getElementById('youtubeInspectButton');
        const youtubeInspectStatus = document.getElementById('youtubeInspectStatus');
        const youtubeSearchPanel = document.getElementById('youtubeSearchPanel');
        const youtubePastePanel = document.getElementById('youtubePastePanel');
        const youtubeMinimumLabel = document.getElementById('youtubeMinimumLabel');
        const selectedYoutubeVideo = document.getElementById('selectedYoutubeVideo');
        const selectedYoutubeThumbnail = document.getElementById('selectedYoutubeThumbnail');
        const selectedYoutubeTitle = document.getElementById('selectedYoutubeTitle');
        const selectedYoutubeChannel = document.getElementById('selectedYoutubeChannel');
        const selectedYoutubeAttribution = document.getElementById('selectedYoutubeAttribution');
        const youtubePreviewWrap = document.getElementById('youtubePreviewWrap');
        const youtubePreviewFrame = document.getElementById('youtubePreviewFrame');
        const youtubeStartSeconds = document.getElementById('youtubeStartSeconds');
        const youtubeDurationEstimate = document.getElementById('youtubeDurationEstimate');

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
        let activeYoutubeCategory = youtubeRules.videoEnabled ? 'video' : 'music';
        let activeYoutubeTab = 'search';
        let selectedYoutube = null;
        let selectedMinimumAmount = 0;
        let activePaymentMethod = 'qris';
        let paymentCreated = false;
        let snapPaymentToken = null;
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

        function setYoutubeTab(tab) {
            activeYoutubeTab = tab;
            youtubeSearchPanel.hidden = tab !== 'search';
            youtubePastePanel.hidden = tab !== 'paste';
            document.querySelectorAll('.youtube-tab').forEach((button) => {
                const active = button.dataset.youtubeTab === tab;
                button.classList.toggle('border-sk-red-bright', active);
                button.classList.toggle('text-sk-text', active);
                button.classList.toggle('border-transparent', !active);
                button.classList.toggle('text-sk-muted', !active);
            });
        }

        function minimumYoutubeAmount(category) {
            const mediaMinimum = category === 'music' ? youtubeRules.musicMinAmount : youtubeRules.videoMinAmount;
            const rateAmount = Math.max(1, youtubeRules.rateAmount);
            const rateSeconds = Math.max(1, youtubeRules.rateSeconds);
            const durationMinimumAmount = Math.ceil((youtubeRules.minSeconds * rateAmount) / rateSeconds);
            return Math.max(youtubeRules.minGlobal, youtubeRules.creatorMinAmount, mediaMinimum, durationMinimumAmount);
        }

        function updateYoutubeMinimum() {
            const minimum = minimumYoutubeAmount(activeYoutubeCategory);
            youtubeMinimumLabel.textContent = `Minimal donasi media ini Rp${minimum.toLocaleString('id-ID')}`;
            selectedMinimumAmount = minimum;
            updateYoutubeChoices();
            updateYoutubeDurationEstimate();
        }

        function updateYoutubeChoices() {
            const amount = Math.floor(Number(amountInput.value || 0));
            youtubeResults.querySelectorAll('button[data-minimum-amount]').forEach((button) => {
                const minimum = Number(button.dataset.minimumAmount);
                const disabled = amount < minimum;
                button.disabled = disabled;
                button.setAttribute('aria-disabled', String(disabled));
                button.querySelector('.youtube-result-choice').textContent = disabled
                    ? `Min Rp${minimum.toLocaleString('id-ID')}`
                    : 'Pilih';
            });
        }

        function updateYoutubeDurationEstimate() {
            if (!selectedYoutube) {
                youtubeDurationEstimate.textContent = '';
                return;
            }
            const amount = Math.floor(Number(amountInput.value || 0));
            if (amount < selectedMinimumAmount) {
                youtubeDurationEstimate.textContent = `Minimal donasi Rp${selectedMinimumAmount.toLocaleString('id-ID')}`;
                return;
            }
            const seconds = Math.floor((amount * youtubeRules.rateSeconds) / Math.max(1, youtubeRules.rateAmount));
            const maximum = Math.min(180, youtubeRules.maxSeconds);
            youtubeDurationEstimate.textContent = seconds > maximum
                ? `Donasimu memutar maksimal ${maximum} detik`
                : `Donasimu memutar ${seconds} detik`;
        }

        function clearSelectedYoutube() {
            selectedYoutube = null;
            selectedYoutubeVideo.hidden = true;
            youtubePreviewWrap.hidden = true;
            youtubePreviewFrame.src = 'about:blank';
            youtubeStartSeconds.value = '0';
            youtubeDurationEstimate.textContent = '';
        }

        function selectYoutubeVideo(video) {
            const id = String(video?.video_id || '');
            if (!/^[A-Za-z0-9_-]{11}$/.test(id)) {
                throw new Error('Respons video YouTube tidak valid.');
            }
            const embedUrl = new URL(String(video.embed_url || ''));
            if (embedUrl.protocol !== 'https:' || embedUrl.hostname !== 'www.youtube-nocookie.com'
                || embedUrl.pathname !== `/embed/${id}`) {
                throw new Error('URL embed video tidak lolos validasi.');
            }

            selectedYoutube = video;
            selectedMinimumAmount = Number(video.minimum_amount || minimumYoutubeAmount(activeYoutubeCategory));
            videoUrlInput.value = video.watch_url;
            selectedYoutubeThumbnail.src = `https://i.ytimg.com/vi/${id}/hqdefault.jpg`;
            selectedYoutubeTitle.textContent = video.title || 'Video YouTube';
            selectedYoutubeChannel.textContent = `${video.channel || 'YouTube'} • ${fmtDur(video.duration_seconds)}`;
            selectedYoutubeAttribution.href = `https://www.youtube.com/watch?v=${id}`;
            selectedYoutubeVideo.hidden = false;
            youtubePreviewWrap.hidden = false;
            embedUrl.searchParams.set('autoplay', '0');
            embedUrl.searchParams.set('controls', '1');
            embedUrl.searchParams.set('start', '0');
            youtubePreviewFrame.src = embedUrl.href;
            youtubeStartSeconds.max = String(Math.max(0, Number(video.duration_seconds) - 1));
            updateYoutubeDurationEstimate();
        }

        function setYoutubeCategory(category) {
            if (!['video', 'music'].includes(category)) return;
            if (category === 'video' && !youtubeRules.videoEnabled) return;
            if (category === 'music' && !youtubeRules.musicEnabled) return;
            activeYoutubeCategory = category;
            document.querySelectorAll('.youtube-category').forEach((button) => {
                const active = button.dataset.youtubeCategory === category;
                button.classList.toggle('border-sk-red-bright', active);
                button.classList.toggle('ring-1', active);
                button.classList.toggle('ring-sk-red-bright', active);
            });
            clearSelectedYoutube();
            videoUrlInput.value = '';
            youtubeResults.replaceChildren();
            youtubeSearchStatus.textContent = '';
            youtubeInspectStatus.textContent = '';
            updateYoutubeMinimum();
        }

        function makeYoutubeResult(video) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'flex w-full items-center gap-3 rounded-xl border border-sk-border bg-sk-card p-2 text-left transition hover:border-sk-red-bright disabled:cursor-not-allowed disabled:opacity-50';
            button.dataset.minimumAmount = String(selectedMinimumAmount);
            button.setAttribute('aria-disabled', 'false');
            const image = document.createElement('img');
            image.src = `https://i.ytimg.com/vi/${video.video_id}/hqdefault.jpg`;
            image.alt = '';
            image.className = 'h-14 w-24 shrink-0 rounded-lg object-cover';
            const info = document.createElement('span');
            info.className = 'min-w-0 flex-1';
            const title = document.createElement('span');
            title.className = 'block line-clamp-2 text-xs font-semibold text-sk-text';
            title.textContent = video.title || 'Video YouTube';
            const details = document.createElement('span');
            details.className = 'mt-1 block text-[10px] text-sk-secondary';
            details.textContent = `${video.channel || 'YouTube'} • ${fmtDur(video.duration_seconds)}`;
            const choose = document.createElement('span');
            choose.className = 'youtube-result-choice shrink-0 rounded-lg bg-sk-red/20 px-2 py-1 text-[10px] font-semibold text-[#FF8A93]';
            choose.textContent = 'Pilih';
            info.append(title, details);
            button.append(image, info, choose);
            button.addEventListener('click', () => {
                try {
                    selectYoutubeVideo(video);
                    youtubeInspectStatus.textContent = '';
                } catch (error) {
                    showToast(error.message || 'Video YouTube tidak valid.');
                }
            });
            return button;
        }

        async function searchYoutube() {
            const query = String(youtubeQuery.value || '').trim();
            if (query.length < 2) {
                youtubeSearchStatus.textContent = 'Masukkan minimal 2 karakter untuk mencari.';
                return;
            }
            youtubeSearchButton.disabled = true;
            youtubeSearchStatus.textContent = 'Mencari video yang dapat di-embed...';
            youtubeResults.replaceChildren();
            try {
                const response = await fetch(`${youtubeApiBase}/search`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({ username, q: query, category: activeYoutubeCategory }),
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    if (data.fallback === 'paste_link') setYoutubeTab('paste');
                    throw new Error(data.message || 'Pencarian YouTube gagal.');
                }
                youtubeSearchStatus.textContent = data.data?.length
                    ? `Hasil pencarian YouTube • ${data.data.length} video`
                    : 'Tidak ada video yang dapat di-embed untuk kata kunci ini.';
                selectedMinimumAmount = Number(data.minimum_amount || minimumYoutubeAmount(activeYoutubeCategory));
                updateYoutubeMinimum();
                data.data?.forEach((video) => youtubeResults.append(makeYoutubeResult(video)));
                updateYoutubeChoices();
            } catch (error) {
                youtubeSearchStatus.textContent = error.message || 'Pencarian YouTube gagal.';
            } finally {
                youtubeSearchButton.disabled = false;
            }
        }

        async function inspectYoutubeLink() {
            const videoUrl = String(videoUrlInput.value || '').trim();
            if (!videoUrl) {
                youtubeInspectStatus.textContent = 'Tempel URL YouTube terlebih dahulu.';
                return;
            }
            youtubeInspectButton.disabled = true;
            youtubeInspectStatus.textContent = 'Memvalidasi video di server...';
            try {
                const response = await fetch(`${youtubeApiBase}/inspect`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({ username, video_url: videoUrl, category: activeYoutubeCategory }),
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(data.message || 'Video YouTube tidak dapat divalidasi.');
                selectYoutubeVideo({ ...data.data, minimum_amount: data.minimum_amount });
                youtubeInspectStatus.textContent = 'Video valid dan diizinkan untuk di-embed.';
                selectedMinimumAmount = Number(data.minimum_amount || minimumYoutubeAmount(activeYoutubeCategory));
                updateYoutubeDurationEstimate();
            } catch (error) {
                clearSelectedYoutube();
                youtubeInspectStatus.textContent = error.message || 'Video YouTube tidak dapat divalidasi.';
            } finally {
                youtubeInspectButton.disabled = false;
            }
        }

        function setPaymentMethod(method) {
            if (!Object.prototype.hasOwnProperty.call(paymentMethods, method)) return;
            activePaymentMethod = method;
            paymentMethodInput.value = method;
            idempotencyKey = null;
            cardFields.hidden = method !== 'credit_card';

            document.querySelectorAll('.payment-method').forEach((button) => {
                const active = button.dataset.paymentMethod === method;
                button.setAttribute('aria-pressed', String(active));
                button.classList.toggle('border-sk-red-bright', active);
                button.classList.toggle('ring-1', active);
                button.classList.toggle('ring-sk-red-bright', active);
            });

            updateFeePreview();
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
        document.querySelectorAll('.youtube-category').forEach((button) => {
            button.addEventListener('click', () => setYoutubeCategory(button.dataset.youtubeCategory));
        });
        document.querySelectorAll('.youtube-tab').forEach((button) => {
            button.addEventListener('click', () => setYoutubeTab(button.dataset.youtubeTab));
        });
        youtubeSearchButton.addEventListener('click', searchYoutube);
        youtubeInspectButton.addEventListener('click', inspectYoutubeLink);
        videoUrlInput.addEventListener('input', () => {
            idempotencyKey = null;
            clearSelectedYoutube();
            youtubeInspectStatus.textContent = '';
        });
        youtubeStartSeconds.addEventListener('input', () => { idempotencyKey = null; });
        amountInput.addEventListener('input', () => {
            updateYoutubeChoices();
            updateYoutubeDurationEstimate();
        });
        setYoutubeTab('search');
        if (youtubeRules.videoEnabled || youtubeRules.musicEnabled) {
            setYoutubeCategory(activeYoutubeCategory);
        }

        function updateFeePreview() {
            const requested = Math.max(0, Math.floor(Number(amountInput.value || 0)));
            const configuredRate = paymentMethods[activePaymentMethod]?.fee_rate;
            const hasConfiguredRate = configuredRate !== undefined && configuredRate !== null && configuredRate !== '';
            const mdrRate = hasConfiguredRate ? Number(configuredRate) : 0;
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
            document.getElementById('feeRateLabel').textContent = hasConfiguredRate ? `(${(mdrRate * 100).toLocaleString('id-ID')}%)` : '';
            methodFeeNotice.textContent = hasConfiguredRate
                ? 'Biaya di atas memakai tarif TipPingu yang dikonfigurasi.'
                : 'Tarif metode ini belum dikonfigurasi. MDR merchant Midtrans mengikuti kontrak akun.';
        }

        function showPaymentInstructions(data) {
            const details = data.payment_details || {};
            const method = paymentMethods[details.method] || {};
            const actions = Array.isArray(details.actions) ? details.actions : [];
            paymentInstructions.replaceChildren();
            snapPaymentButton.hidden = true;
            snapPaymentToken = null;
            paymentActionLink.hidden = true;
            paymentActionLink.removeAttribute('href');
            paymentActionLink.textContent = 'Lanjutkan pembayaran';

            if (typeof details.snap_token === 'string' && details.snap_token !== '') {
                snapPaymentToken = details.snap_token;
                qrWrap.hidden = true;
                paymentInstructions.textContent = details.method === 'ovo'
                    ? 'Lanjutkan melalui halaman pembayaran Midtrans, lalu selesaikan persetujuan dari aplikasi OVO.'
                    : 'Lanjutkan ke halaman pembayaran Midtrans untuk menyelesaikan pembayaran DANA.';
                snapPaymentButton.textContent = `Bayar dengan ${method.label || 'e-wallet'}`;
                snapPaymentButton.hidden = false;
                if (typeof details.redirect_url === 'string' && /^https:\/\/app(?:\.sandbox)?\.midtrans\.com\/snap\/v2\/vtweb\//i.test(details.redirect_url)) {
                    paymentActionLink.href = details.redirect_url;
                    paymentActionLink.textContent = 'Buka halaman pembayaran Midtrans';
                    paymentActionLink.hidden = false;
                }
                return;
            }

            if (data.payment_type === 'gopay') {
                const qrAction = actions.find((item) =>
                    item.name === 'generate-qr-code' && /^https:\/\//i.test(item.url || '')
                );
                const qrUrl = qrAction?.url || null;
                const deeplink = actions.find((item) =>
                    item.name === 'deeplink-redirect' && /^https:\/\//i.test(item.url || '')
                );

                qrWrap.hidden = !qrUrl;
                if (qrUrl) {
                    qrImg.src = qrUrl;
                    qrImg.alt = 'Kode QR GoPay';
                    paymentInstructions.textContent = 'Scan QR GoPay ini menggunakan aplikasi GoPay.';
                } else if (deeplink) {
                    paymentInstructions.textContent = 'Lanjutkan pembayaran melalui aplikasi GoPay.';
                } else {
                    paymentInstructions.textContent = 'Instruksi pembayaran GoPay tidak tersedia dari Midtrans.';
                }

                if (deeplink) {
                    paymentActionLink.href = deeplink.url;
                    paymentActionLink.textContent = 'Buka aplikasi GoPay';
                    paymentActionLink.hidden = false;
                }

                return;
            }

            if (data.payment_type === 'qris' && data.payment_url_or_qr) {
                qrWrap.hidden = false;
                qrImg.src = data.payment_url_or_qr;
                qrImg.alt = 'Kode QRIS Pembayaran';
                paymentInstructions.textContent = 'Scan QRIS menggunakan aplikasi pembayaran pilihan Anda.';
                paymentActionLink.hidden = true;
                return;
            }

            qrWrap.hidden = true;
            const rows = [];
            if (details.va_number) rows.push(['Nomor Virtual Account', details.va_number]);
            if (details.bank) rows.push(['Bank', String(details.bank).toUpperCase()]);
            if (details.biller_code) rows.push(['Kode perusahaan', details.biller_code]);
            if (details.bill_key) rows.push(['Bill key', details.bill_key]);
            if (details.payment_code) rows.push([details.store || method.label || 'Kode pembayaran', details.payment_code]);
            rows.forEach(([label, value]) => {
                const row = document.createElement('p');
                row.className = 'rounded-lg border border-sk-border bg-sk-bg p-3';
                row.textContent = `${label}: ${value}`;
                paymentInstructions.append(row);
            });

            const action = actions.find((item) =>
                ['deeplink-redirect', 'web_redirect', 'redirect_url'].includes(item.name) && /^https:\/\//i.test(item.url || '')
            );
            const url = data.payment_url_or_qr || action?.url;
            if (url && /^https:\/\//i.test(url)) {
                paymentActionLink.href = url;
                paymentActionLink.hidden = false;
            } else {
                paymentActionLink.removeAttribute('href');
                paymentActionLink.hidden = true;
            }
            if (!rows.length && paymentActionLink.hidden) {
                paymentInstructions.textContent = method.label
                    ? `Ikuti instruksi ${method.label} pada aplikasi atau halaman pembayaran.`
                    : 'Ikuti instruksi pembayaran dari penyedia.';
            } else if (paymentActionLink.hidden && details.method === 'credit_card') {
                paymentInstructions.textContent = 'Permintaan kartu sedang diproses. Status akan diperbarui otomatis.';
            }
        }

        function tokenizeCard() {
            if (activePaymentMethod !== 'credit_card') return Promise.resolve(null);
            if (!window.MidtransNew3ds || typeof window.MidtransNew3ds.getCardToken !== 'function') {
                return Promise.reject(new Error('Tokenisasi kartu Midtrans tidak tersedia. Periksa Client Key dan koneksi.'));
            }

            return new Promise((resolve, reject) => {
                window.MidtransNew3ds.getCardToken({
                    card_number: document.getElementById('cardNumber').value.replace(/\s+/g, ''),
                    card_exp_month: document.getElementById('cardMonth').value,
                    card_exp_year: document.getElementById('cardYear').value,
                    card_cvv: document.getElementById('cardCvv').value,
                    gross_amount: String(getGrossAmount()),
                    secure: true,
                }, (response) => {
                    document.getElementById('cardNumber').value = '';
                    document.getElementById('cardMonth').value = '';
                    document.getElementById('cardYear').value = '';
                    document.getElementById('cardCvv').value = '';
                    if (String(response?.status_code) === '200' && typeof response.token_id === 'string') {
                        resolve(response.token_id);
                    } else {
                        reject(new Error(response?.status_message || 'Kartu tidak dapat ditokenisasi.'));
                    }
                });
            });
        }

        function getGrossAmount() {
            const requested = Math.max(0, Math.floor(Number(amountInput.value || 0)));
            const configuredRate = paymentMethods[activePaymentMethod]?.fee_rate;
            const rate = configuredRate === undefined || configuredRate === null || configuredRate === '' ? 0 : Number(configuredRate);
            return feeBearer === 'donor' && rate >= 0 && rate < 0.5
                ? Math.ceil(requested / (1 - rate))
                : requested;
        }

        function updateStatusUI(status) {
            const map = {
                pending: ['Menunggu konfirmasi', 'border-sk-pending/40 bg-sk-pending/15 text-[#FDE047]'],
                paid: ['Berhasil', 'border-emerald-500/40 bg-emerald-500/15 text-emerald-300'],
                expired: ['Kedaluwarsa', 'border-sk-border bg-sk-elevated text-sk-secondary'],
                failed: ['Pembayaran Gagal', 'border-sk-danger/50 bg-sk-red/18 text-[#FF8A93]'],
                refunded: ['Dikembalikan (Refund)', 'border-sk-red-bright/45 bg-sk-red/18 text-[#FF8A93]'],
            };
            const [label, cls] = map[status] || [status, 'border-sk-border bg-sk-elevated text-sk-text'];
            statusBadge.textContent = label;
            statusBadge.className = 'mx-auto mb-3 inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold ' + cls;

            if (status !== 'pending') {
                qrWrap.hidden = true;
                snapPaymentButton.hidden = true;
                paymentActionLink.hidden = true;
                paymentInstructions.replaceChildren();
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
            const deadline = expiresAt ? new Date(expiresAt).getTime() : NaN;

            const tick = () => {
                if (!Number.isFinite(deadline)) {
                    countdownText.textContent = '';
                    return;
                }
                const diff = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
                const m = String(Math.floor(diff / 60)).padStart(2, '0');
                const s = String(diff % 60).padStart(2, '0');
                countdownText.textContent = diff > 0 ? `Sisa waktu: ${m}:${s}` : 'Waktu pembayaran habis';
            };
            tick();
            if (Number.isFinite(deadline)) {
                countdownTimer = setInterval(tick, 1000);
            }

            pollTimer = setInterval(async () => {
                try {
                    const res = await fetch(`${donationStatusUrl}/${encodeURIComponent(orderId)}`, {
                        headers: { Accept: 'application/json' },
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    updateStatusUI(data.status);
                } catch (_) {}
            }, 5000);
        }

        snapPaymentButton.addEventListener('click', () => {
            if (!snapPaymentToken || !window.snap || typeof window.snap.pay !== 'function') {
                showToast('Halaman pembayaran Midtrans belum tersedia. Muat ulang halaman lalu coba lagi.');
                return;
            }

            window.snap.pay(snapPaymentToken, {
                onSuccess: () => showToast('Midtrans menerima pembayaran. Status akan diperbarui otomatis.', 'success'),
                onPending: () => showToast('Menunggu konfirmasi pembayaran. Status akan diperbarui otomatis.', 'success'),
                onError: () => showToast('Proses pembayaran belum berhasil. Periksa status transaksi di halaman ini.'),
                onClose: () => showToast('Halaman pembayaran ditutup. Anda masih dapat melanjutkan pembayaran selama transaksi menunggu.'),
            });
        });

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
            document.querySelectorAll('.payment-method').forEach((button) => {
                button.addEventListener('click', () => setPaymentMethod(button.dataset.paymentMethod));
            });
        });

        amountInput.addEventListener('input', () => { idempotencyKey = null; updateFeePreview(); });
        messageInput.addEventListener('input', () => {
            charCount.textContent = `${messageInput.value.length}/${maxMessage}`;
        });

        const formSection = donateForm.closest('section');

        function showPayment(data) {
            formSection.hidden = true;
            paymentCard.hidden = false;
            newDonationBtn.hidden = true;
            orderIdText.textContent = data.order_id;
            payTotalText.textContent = fmtRp(data.gross_amount);
            if (data.status === 'pending') {
                showPaymentInstructions(data);
            } else {
                paymentInstructions.replaceChildren();
            }
            const expiresAt = data.expires_at ? new Date(data.expires_at) : null;
            const validExpiry = expiresAt && Number.isFinite(expiresAt.getTime()) ? expiresAt : null;
            expiryText.textContent = validExpiry
                ? 'Batas waktu pembayaran: ' + validExpiry.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
                : '';
            updateStatusUI(data.status);
            paymentCreated = true;
            submitBtn.disabled = true;
            if (data.status === 'pending') {
                startPolling(data.order_id, validExpiry?.toISOString() ?? null);
            }
        }

        // The order ID lives in the URL so a reload or a return from a payment app keeps the status view.
        async function restorePayment(orderId) {
            formSection.hidden = true;
            try {
                const res = await fetch(`${donationStatusUrl}/${encodeURIComponent(orderId)}`, {
                    headers: { Accept: 'application/json' },
                });
                if (res.status === 404) {
                    history.replaceState(null, '', location.pathname);
                    formSection.hidden = false;
                    return;
                }
                if (!res.ok) throw new Error('status');
                const data = await res.json();
                if (data.creator_username !== username) {
                    location.replace(`/donasi/${encodeURIComponent(orderId)}`);
                    return;
                }
                showPayment(data);
            } catch (_) {
                showToast('Status donasi belum bisa dimuat. Mencoba lagi...');
                setTimeout(() => { toast.hidden = true; restorePayment(orderId); }, 5000);
            }
        }

        newDonationBtn.addEventListener('click', () => {
            history.replaceState(null, '', location.pathname);
            formSection.hidden = false;
            submitBtn.disabled = false;
            submitBtn.textContent = 'Bayar';
            paymentCard.hidden = true;
            paymentCreated = false;
            snapPaymentToken = null;
            donateForm.reset();
            setMediaType('text');
            clearVoiceNote();
            clearAudioUpload();
            clearSelectedYoutube();
            youtubeQuery.value = '';
            videoUrlInput.value = '';
            youtubeResults.replaceChildren();
            youtubeSearchStatus.textContent = '';
            youtubeInspectStatus.textContent = '';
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
            submitBtn.textContent = 'Memproses pembayaran...';

            idempotencyKey ??= makeIdempotencyKey();

            try {
                const fd = new FormData();
                fd.append('username', username);
                fd.append('donor_name', String(document.getElementById('donor_name').value || '').trim());
                fd.append('amount', String(Number(amountInput.value || 0)));
                fd.append('payment_method', activePaymentMethod);
                fd.append('message', String(messageInput.value || ''));
                fd.append('media_type', activeMediaType);
                const cardToken = await tokenizeCard();
                if (cardToken) fd.append('card_token', cardToken);

                const turnstileToken = donateForm.querySelector('[name="cf-turnstile-response"]')?.value || '';
                if (turnstileToken) fd.append('cf-turnstile-response', turnstileToken);

                if (activeMediaType === 'video_link') {
                    if (!selectedYoutube) throw new Error('Cari atau validasi video YouTube terlebih dahulu.');
                    const amount = Math.floor(Number(amountInput.value || 0));
                    if (amount < selectedMinimumAmount) {
                        throw new Error(`Minimal donasi untuk media ini Rp${selectedMinimumAmount.toLocaleString('id-ID')}.`);
                    }
                    const startSeconds = Math.floor(Number(youtubeStartSeconds.value || 0));
                    if (startSeconds < 0 || startSeconds >= Number(selectedYoutube.duration_seconds)) {
                        throw new Error('Detik mulai harus berada di dalam durasi video.');
                    }
                    fd.append('video_url', selectedYoutube.watch_url);
                    fd.append('media_category', activeYoutubeCategory);
                    fd.append('video_start_seconds', String(startSeconds));
                } else if (activeMediaType === 'voice_note') {
                    if (!recordedFile) throw new Error('Rekam atau unggah voice note terlebih dahulu.');
                    fd.append('audio_file', recordedFile, recordedFile.name);
                    if (recordedDuration > 0) fd.append('duration_seconds', String(recordedDuration));
                } else if (activeMediaType === 'audio') {
                    if (!selectedAudioFile) throw new Error('Pilih file audio atau musik terlebih dahulu.');
                    fd.append('audio_file', selectedAudioFile, selectedAudioFile.name);
                    if (selectedAudioDuration > 0) fd.append('duration_seconds', String(selectedAudioDuration));
                }

                const res = await fetch(@json(route('donations.store')), {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token()),
                        'Idempotency-Key': idempotencyKey,
                    },
                    body: fd,
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Gagal membuat donasi.');
                    throw new Error(msg);
                }

                history.replaceState(null, '', `${location.pathname}?order=${encodeURIComponent(data.order_id)}`);
                showPayment(data);
                paymentCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                idempotencyKey = null;
            } catch (err) {
                showToast(err.message || 'Terjadi kesalahan saat memproses donasi.');
                if (window.turnstile) {
                    try { window.turnstile.reset('#turnstile-donate'); } catch (_) {}
                }
            } finally {
                submitBtn.disabled = paymentCreated;
                submitBtn.textContent = paymentCreated ? 'Transaksi dibuat' : 'Bayar';
            }
        });

        setPaymentMethod('qris');
        updateFeePreview();

        const returnedOrderId = new URLSearchParams(location.search).get('order');
        if (returnedOrderId) restorePayment(returnedOrderId);
    })();
    </script>
    @endpush
@endcomponent
