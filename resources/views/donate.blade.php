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
            @if ($creator->avatar_url)
                <img src="{{ $creator->avatar_url }}" alt="{{ $creator->display_name }}" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';" class="mx-auto mb-3.5 h-20 w-20 rounded-2xl object-cover ring-2 ring-sk-red-bright/50 shadow-lg shadow-sk-red/20">
                <div style="display:none" class="sk-gradient-bg mx-auto mb-3.5 h-16 w-16 items-center justify-center rounded-2xl text-2xl font-bold text-sk-text ring-1 ring-white/15">
                    {{ mb_strtoupper(mb_substr($creator->display_name, 0, 1)) }}
                </div>
            @else
                <div class="sk-gradient-bg mx-auto mb-3.5 flex h-16 w-16 items-center justify-center rounded-2xl text-2xl font-bold text-sk-text ring-1 ring-white/15">
                    {{ mb_strtoupper(mb_substr($creator->display_name, 0, 1)) }}
                </div>
            @endif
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
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-sk-secondary select-none">
                            <input id="rememberDonorCheck" type="checkbox" class="h-4 w-4 accent-[#E32636]">
                            <span>Ingat saya</span>
                        </label>
                        <button id="forgetDonorBtn" type="button" hidden class="text-[11px] font-medium text-[#FF8A93] hover:underline">
                            Hapus nama tersimpan
                        </button>
                    </div>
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
                           min="100" max="{{ (int) config('donation.max_amount_global', 1000000000000) }}"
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
                    @php
                        $paymentConfig = config('donation.payment_methods', []);
                        $snapMethodsConfigured = collect($paymentConfig)->contains(fn ($m) => ($m['integration'] ?? null) === 'snap');
                    @endphp
                    @if (! $snapMethodsConfigured)
                        <p class="mt-2 text-[11px] leading-relaxed text-sk-muted">
                            DANA dan OVO menggunakan Midtrans Snap dan hanya ditampilkan setelah diaktifkan pada merchant Midtrans serta <span class="font-mono">MIDTRANS_CLIENT_KEY</span> dan <span class="font-mono">MIDTRANS_SERVER_KEY</span> dikonfigurasi.
                        </p>
                    @endif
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
                        <button type="button" role="tab" data-media-tab="text" aria-selected="true" class="media-tab sk-btn sk-btn-primary px-2 py-2 text-xs">
                            Teks
                        </button>
                        @if ($creator->mediashare_enabled ?? true)
                            <button type="button" role="tab" data-media-tab="video_link" aria-selected="false" class="media-tab sk-btn sk-btn-ghost px-2 py-2 text-xs">
                                Link / Embed
                            </button>
                        @endif
                        @if ($creator->music_enabled ?? true)
                            <button type="button" role="tab" data-media-tab="music" aria-selected="false" class="media-tab sk-btn sk-btn-ghost px-2 py-2 text-xs">
                                Musik YT
                            </button>
                        @endif
                        @if ($creator->mediashare_enabled ?? true)
                            <button type="button" role="tab" data-media-tab="voice_note" aria-selected="false" class="media-tab sk-btn sk-btn-ghost px-2 py-2 text-xs">
                                Voice Note
                            </button>
                            <button type="button" role="tab" data-media-tab="audio" aria-selected="false" class="media-tab sk-btn sk-btn-ghost px-2 py-2 text-xs">
                                Audio
                            </button>
                            <button type="button" role="tab" data-media-tab="image" aria-selected="false" class="media-tab sk-btn sk-btn-ghost px-2 py-2 text-xs">
                                Gambar / GIF
                            </button>
                            <button type="button" role="tab" data-media-tab="video_upload" aria-selected="false" class="media-tab sk-btn sk-btn-ghost px-2 py-2 text-xs">
                                Upload Video
                            </button>
                        @endif
                    </div>
                    <p id="mediaPricingHint" hidden class="mt-2 rounded-lg border border-sk-red-bright/30 bg-sk-red/10 px-3 py-1.5 text-[11px] text-[#FFB3B8]"></p>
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

                <!-- Mediashare Panel (khusus salin/tempel link video dari platform manapun) -->
                <div id="panelVideoLink" hidden class="space-y-3 rounded-xl border border-sk-border bg-sk-bg/70 p-4">
                    <div id="msDurationBox" class="rounded-lg border border-sk-red-bright/30 bg-sk-red/10 px-3.5 py-2.5 text-xs">
                        <p id="msDurationText" class="font-semibold text-[#FFB3B8]">Durasi video akan dihitung otomatis sesuai nominal donasi.</p>
                        <p id="msDurationSub" class="mt-0.5 text-[11px] text-sk-secondary">Ubah nominal di atas untuk menambah atau mengurangi durasi tayang.</p>
                    </div>
                    <div>
                        <label for="videoUrlInput" class="mb-1.5 block text-xs font-medium text-sk-secondary">Tempel link media dari platform manapun (TikTok, Instagram, YouTube, Shorts, Facebook, X, Twitch, Vimeo, Dailymotion, Spotify, SoundCloud, Apple Music, MP4/WebM, MP3, Gambar/GIF, atau link publik)</label>
                        <input id="videoUrlInput" name="video_url" type="url" maxlength="500"
                               placeholder="https://www.tiktok.com/@.../video/... atau https://www.instagram.com/reel/... atau link lainnya"
                               class="sk-input text-xs">
                    </div>
                    <div class="rounded-lg border border-sk-border/80 bg-sk-card/70 p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs font-medium text-sk-secondary">Mulai putar dari menit / detik</p>
                            <span id="videoStartPreviewBadge" class="rounded-full border border-sk-border bg-sk-bg px-2 py-0.5 font-mono text-[10px] font-semibold text-sk-text">Mulai 00:00</span>
                        </div>
                        <div class="mt-2 grid grid-cols-2 gap-2.5">
                            <label class="text-[11px] text-sk-muted">Menit
                                <input id="videoStartMin" type="number" inputmode="numeric" min="0" max="1440" value="0" class="sk-input mt-1 text-xs font-mono">
                            </label>
                            <label class="text-[11px] text-sk-muted">Detik
                                <input id="videoStartSec" type="number" inputmode="numeric" min="0" max="59" value="0" class="sk-input mt-1 text-xs font-mono">
                            </label>
                        </div>
                        <input id="videoStartSecondsInput" name="video_start_seconds" type="hidden" value="0">
                        <p class="mt-1.5 text-[10px] text-sk-muted">Berlaku otomatis untuk YouTube, Vimeo, Dailymotion, Twitch, dan link video MP4/WebM langsung. Link dengan parameter <span class="font-mono">?t=</span> otomatis terisi.</p>
                    </div>
                    <div id="videoPreviewBox" hidden class="overflow-hidden rounded-xl border border-sk-border bg-sk-card">
                        <div id="videoEmbedWrap" hidden class="aspect-video w-full bg-black">
                            <iframe id="videoEmbedFrame" title="Preview video" class="h-full w-full" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen sandbox="allow-scripts allow-same-origin allow-presentation"></iframe>
                        </div>
                        <div id="videoDirectWrap" hidden class="aspect-video w-full bg-black">
                            <video id="videoDirectPlayer" controls playsinline class="h-full w-full"></video>
                        </div>
                        <div class="flex items-center justify-between gap-2 px-3 py-2 text-xs">
                            <span id="videoProviderLabel" class="font-semibold text-[#FF8A93]"></span>
                            <a id="videoExternalLink" href="#" target="_blank" rel="noopener noreferrer nofollow" class="text-sk-secondary underline hover:text-sk-text">Buka tautan ↗</a>
                        </div>
                    </div>
                </div>

                <!-- Musik YT Panel (Song Share bergaya SociaBuzz) -->
                <div id="panelMusicSearch" hidden class="space-y-3 rounded-xl border border-[#E32636]/40 bg-gradient-to-b from-[#181215] to-sk-bg p-4 shadow-inner">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 pb-2.5">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-[#E32636] text-xs font-bold text-white shadow">♪</span>
                            <div>
                                <p class="text-xs font-bold text-sk-text">Song Share · Musik YouTube</p>
                                <p class="text-[10px] text-sk-muted">Pilih 1 lagu favoritmu untuk diputar penuh di stream</p>
                            </div>
                        </div>
                        <span class="rounded-full border border-[#E32636]/50 bg-[#E32636]/15 px-2.5 py-0.5 text-[11px] font-bold text-[#FFB3B8]">
                            Rp{{ number_format((int) ($creator->music_price ?? 20000), 0, ',', '.') }} / Lagu
                        </span>
                    </div>
                    <div class="space-y-2">
                        <label for="ytSearchInput" class="block text-xs font-medium text-sk-secondary">Cari Lagu atau Penyanyi</label>
                        <div class="flex gap-2">
                            <input id="ytSearchInput" type="search" maxlength="100"
                                   placeholder="Ketik judul lagu, penyanyi, atau artis..."
                                   class="sk-input flex-1 text-xs">
                            <button type="button" id="ytSearchBtn" class="sk-btn sk-btn-primary shrink-0 px-4 py-2 text-xs">
                                Cari
                            </button>
                        </div>
                        <p id="ytSearchStatus" class="text-[11px] text-sk-muted">Tekan Enter atau klik Cari untuk memilih lagu dari YouTube.</p>
                        <div id="ytSearchResults" hidden class="max-h-72 space-y-1.5 overflow-y-auto rounded-xl border border-sk-border bg-sk-card/95 p-2"></div>
                    </div>
                    <input id="musicVideoUrlInput" type="hidden" value="">
                    <div id="musicSelectedCard" hidden class="overflow-hidden rounded-xl border border-emerald-500/45 bg-sk-card p-3 shadow-lg">
                        <div class="flex flex-wrap items-center gap-3 sm:flex-nowrap">
                            <img id="musicSelectedThumb" src="" alt="" hidden class="h-14 w-24 shrink-0 rounded-lg object-cover ring-1 ring-white/15">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded bg-emerald-500/20 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-emerald-300">Siap Diputar Full</span>
                                    <span id="musicSelectedDuration" hidden class="rounded bg-white/10 px-1.5 py-0.5 font-mono text-[10px] text-sk-text"></span>
                                </div>
                                <p id="musicSelectedTitle" class="mt-0.5 truncate text-xs font-semibold text-sk-text"></p>
                                <p id="musicSelectedChannel" class="truncate text-[11px] text-sk-muted"></p>
                            </div>
                            <button type="button" id="musicClearBtn" class="sk-btn sk-btn-secondary shrink-0 px-2.5 py-1.5 text-[11px]">Ganti Lagu</button>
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

                <!-- Image / GIF Upload Panel -->
                <div id="panelImage" hidden class="space-y-3 rounded-xl border border-sk-border bg-sk-bg/70 p-4">
                    <div>
                        <label for="imageFileInput" class="mb-1.5 block text-xs font-medium text-sk-secondary">Unggah Gambar / GIF (JPG, JPEG, PNG, WebP, GIF — maks 5 MB)</label>
                        <input id="imageFileInput" type="file" accept=".jpg,.jpeg,.png,.webp,.gif,image/*"
                               class="sk-input cursor-pointer text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-sk-red file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-sk-text hover:file:bg-sk-red-bright">
                    </div>
                    <div id="imagePreviewWrap" hidden class="space-y-2 rounded-xl border border-sk-border bg-sk-card p-3">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span id="imageFileMeta" class="truncate font-medium text-sk-text"></span>
                            <button type="button" id="imageClearBtn" class="shrink-0 text-[#FF8A93] hover:underline">Hapus</button>
                        </div>
                        <img id="imagePreviewEl" alt="Preview gambar" class="mx-auto max-h-60 rounded-lg object-contain">
                    </div>
                </div>

                <!-- Video Upload Panel -->
                <div id="panelVideoUpload" hidden class="space-y-3 rounded-xl border border-sk-border bg-sk-bg/70 p-4">
                    <div>
                        <label for="videoUploadFileInput" class="mb-1.5 block text-xs font-medium text-sk-secondary">Unggah Video Singkat (MP4, WebM, MOV, OGV — maks {{ round((int) config('donation.media_max_kb', 10240) / 1024, 1) }} MB)</label>
                        <input id="videoUploadFileInput" type="file" accept=".mp4,.webm,.mov,.ogv,video/*"
                               class="sk-input cursor-pointer text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-sk-red file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-sk-text hover:file:bg-sk-red-bright">
                    </div>
                    <div id="videoUploadPreviewWrap" hidden class="space-y-2 rounded-xl border border-sk-border bg-sk-card p-3">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span id="videoUploadFileMeta" class="truncate font-medium text-sk-text"></span>
                            <button type="button" id="videoUploadClearBtn" class="shrink-0 text-[#FF8A93] hover:underline">Hapus</button>
                        </div>
                        <video id="videoUploadPreviewEl" controls playsinline class="max-h-60 w-full rounded-lg bg-black"></video>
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
            <button id="snapPaymentButton" type="button" hidden class="sk-btn sk-btn-primary mt-2 inline-flex px-5 py-2.5 text-sm">Bayar Sekarang</button>
            <a id="paymentActionLink" hidden target="_blank" rel="noopener noreferrer" class="sk-btn sk-btn-secondary mt-2 inline-flex px-5 py-2.5 text-xs">Buka Halaman Pembayaran</a>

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
        <script src="https://api.midtrans.com/v2/assets/js/midtrans-new-3ds.min.js"
                data-environment="{{ config('donation.is_production') ? 'production' : 'sandbox' }}"
                data-client-key="{{ config('donation.client_key') }}"></script>
        @if (collect(config('donation.payment_methods', []))->contains(fn ($m) => ($m['integration'] ?? null) === 'snap'))
            <script src="{{ config('donation.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
                    data-client-key="{{ config('donation.client_key') }}"></script>
        @endif
    @endif
    <script>
    (() => {
        const username = @json($creator->username);
        const donationStatusUrl = @json(url('/api/donations'));
        const paymentMethods = @json(config('donation.payment_methods', []));
        const expectedSnapHost = @json((bool) config('donation.is_production', false) ? 'app.midtrans.com' : 'app.sandbox.midtrans.com');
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
        const panelMusicSearch = document.getElementById('panelMusicSearch');
        const panelVoiceNote = document.getElementById('panelVoiceNote');
        const panelAudio = document.getElementById('panelAudio');
        const panelImage = document.getElementById('panelImage');
        const panelVideoUpload = document.getElementById('panelVideoUpload');
        const imageFileInput = document.getElementById('imageFileInput');
        const imagePreviewWrap = document.getElementById('imagePreviewWrap');
        const imagePreviewEl = document.getElementById('imagePreviewEl');
        const imageFileMeta = document.getElementById('imageFileMeta');
        const imageClearBtn = document.getElementById('imageClearBtn');
        const videoUploadFileInput = document.getElementById('videoUploadFileInput');
        const videoUploadPreviewWrap = document.getElementById('videoUploadPreviewWrap');
        const videoUploadPreviewEl = document.getElementById('videoUploadPreviewEl');
        const videoUploadFileMeta = document.getElementById('videoUploadFileMeta');
        const videoUploadClearBtn = document.getElementById('videoUploadClearBtn');
        let selectedImageFile = null;
        let selectedVideoFile = null;
        let selectedVideoDuration = 0;
        const videoUrlInput = document.getElementById('videoUrlInput');
        const videoStartMin = document.getElementById('videoStartMin');
        const videoStartSec = document.getElementById('videoStartSec');
        const videoStartSecondsInput = document.getElementById('videoStartSecondsInput');
        const videoStartPreviewBadge = document.getElementById('videoStartPreviewBadge');
        const msDurationText = document.getElementById('msDurationText');
        const msDurationSub = document.getElementById('msDurationSub');
        const videoPreviewBox = document.getElementById('videoPreviewBox');
        const videoEmbedWrap = document.getElementById('videoEmbedWrap');
        const videoEmbedFrame = document.getElementById('videoEmbedFrame');
        const videoDirectWrap = document.getElementById('videoDirectWrap');
        const videoDirectPlayer = document.getElementById('videoDirectPlayer');
        const videoProviderLabel = document.getElementById('videoProviderLabel');
        const videoExternalLink = document.getElementById('videoExternalLink');
        const musicVideoUrlInput = document.getElementById('musicVideoUrlInput');
        const musicSelectedCard = document.getElementById('musicSelectedCard');
        const musicSelectedThumb = document.getElementById('musicSelectedThumb');
        const musicSelectedTitle = document.getElementById('musicSelectedTitle');
        const musicSelectedChannel = document.getElementById('musicSelectedChannel');
        const musicSelectedDuration = document.getElementById('musicSelectedDuration');
        const musicClearBtn = document.getElementById('musicClearBtn');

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
        const idempotencyStorageKey = `donation-idempotency:${username}`;
        let idempotencyKey = sessionStorage.getItem(idempotencyStorageKey);
        let donationSubmitting = false;
        let lastToastKey = null;
        let snapPayInProgress = false;

        let activeMediaType = 'text';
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

        const shownStatusToasts = new Set();

        function showToast(msg, type = 'error', key = null) {
            if (key && key === lastToastKey) return;
            if (key && key.startsWith('status-') && shownStatusToasts.has(key)) return;
            lastToastKey = key;
            if (key && key.startsWith('status-')) shownStatusToasts.add(key);
            toast.hidden = false;
            toast.dataset.notificationType = type;
            toast.textContent = msg;
            const styles = {
                success: 'border-emerald-500/40 bg-emerald-500/12 text-emerald-300',
                error: 'border-sk-danger/50 bg-sk-red/18 text-[#FF8A93]',
                warning: 'border-sk-pending/45 bg-sk-pending/12 text-[#FDE047]',
                info: 'border-sk-red-bright/40 bg-sk-card text-sk-text',
            };
            toast.className = 'mb-5 rounded-xl border px-4 py-3 text-sm font-medium ' + (styles[type] || styles.error);
        }

        const mediashareRatePerSecond = @json((int) ($creator->mediashare_rate_per_second ?? 56));
        const mediashareMinAmount = @json((int) ($creator->mediashare_min_amount ?? 10000));
        const musicPrice = @json((int) ($creator->music_price ?? 20000));
        const mediaPricingHint = document.getElementById('mediaPricingHint');

        function fmtMediaDur(seconds) {
            const total = Math.max(0, Math.floor(Number(seconds || 0)));
            const h = Math.floor(total / 3600);
            const m = Math.floor((total % 3600) / 60);
            const s = total % 60;
            const parts = [];
            if (h > 0) parts.push(`${h.toLocaleString('id-ID')} jam`);
            if (m > 0) parts.push(`${m} menit`);
            if (s > 0 || parts.length === 0) parts.push(`${s} detik`);
            return parts.join(' ');
        }

        function getVideoStartSeconds() {
            const mins = Math.max(0, Math.min(1440, Math.floor(Number(videoStartMin?.value || 0))));
            const secs = Math.max(0, Math.min(59, Math.floor(Number(videoStartSec?.value || 0))));
            const total = Math.min(86400, mins * 60 + secs);
            if (videoStartSecondsInput) videoStartSecondsInput.value = String(total);
            if (videoStartPreviewBadge) videoStartPreviewBadge.textContent = `Mulai ${fmtDur(total)}`;
            return total;
        }

        function setVideoStartSeconds(totalSeconds) {
            const safe = Math.max(0, Math.min(86400, Math.floor(Number(totalSeconds || 0))));
            if (videoStartMin) videoStartMin.value = String(Math.floor(safe / 60));
            if (videoStartSec) videoStartSec.value = String(safe % 60);
            if (videoStartSecondsInput) videoStartSecondsInput.value = String(safe);
            if (videoStartPreviewBadge) videoStartPreviewBadge.textContent = `Mulai ${fmtDur(safe)}`;
            return safe;
        }

        function fmtClockDur(seconds) {
            const total = Math.max(0, Math.floor(Number(seconds || 0)));
            const h = Math.floor(total / 3600);
            const m = Math.floor((total % 3600) / 60);
            const s = total % 60;
            if (h > 0) return `${h}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
            return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
        }

        function updateMediaPricingHint() {
            const currentAmount = Math.max(0, Number(amountInput?.value || 0));
            if (activeMediaType === 'music') {
                if (mediaPricingHint) {
                    mediaPricingHint.hidden = false;
                    mediaPricingHint.textContent = `Harga khusus Musik YouTube: Rp${musicPrice.toLocaleString('id-ID')} untuk 1 lagu penuh (tidak dipotong tarif Mediashare per detik).`;
                }
            } else if (['video_link', 'voice_note', 'audio', 'image', 'video_upload', 'link'].includes(activeMediaType)) {
                const rawSec = mediashareRatePerSecond > 0 ? Math.floor(currentAmount / mediashareRatePerSecond) : 0;
                const effectiveMin = Math.max(100, mediashareMinAmount, mediashareRatePerSecond);
                const belowMin = currentAmount < effectiveMin || rawSec < 1;
                const durSummary = `${fmtClockDur(rawSec)} (${rawSec.toLocaleString('id-ID')} detik)`;
                if (mediaPricingHint) {
                    mediaPricingHint.hidden = false;
                    mediaPricingHint.textContent = belowMin
                        ? `Minimal nominal Mediashare: Rp${effectiveMin.toLocaleString('id-ID')} · Tarif Mediashare: Rp${mediashareRatePerSecond.toLocaleString('id-ID')}/detik.`
                        : `Nominal Rp ${currentAmount.toLocaleString('id-ID')} = Durasi putar ${durSummary}.`;
                }
                if (msDurationText) {
                    msDurationText.textContent = belowMin
                        ? `Minimal nominal Mediashare yang diperlukan: Rp${effectiveMin.toLocaleString('id-ID')}.`
                        : `Nominal Rp ${currentAmount.toLocaleString('id-ID')} = Durasi putar ${durSummary}`;
                }
                if (msDurationSub) {
                    msDurationSub.textContent = `Tarif Mediashare: Rp${mediashareRatePerSecond.toLocaleString('id-ID')}/detik (${fmtMediaDur(rawSec)}).`;
                }
            } else if (mediaPricingHint) {
                mediaPricingHint.hidden = true;
            }
        }

        function setMediaType(type) {
            activeMediaType = type;
            mediaTypeInput.value = type;

            document.querySelectorAll('.media-tab').forEach((btn) => {
                const active = btn.dataset.mediaTab === type;
                btn.setAttribute('aria-selected', String(active));
                btn.className = 'media-tab sk-btn px-2 py-2 text-xs ' + (active ? 'sk-btn-primary' : 'sk-btn-ghost');
            });

            if (type === 'music') {
                if (amountInput) {
                    amountInput.value = musicPrice;
                    amountInput.readOnly = true;
                    amountInput.classList.add('opacity-80', 'cursor-not-allowed');
                }
                updateFeePreview();
            } else {
                if (amountInput) {
                    amountInput.readOnly = false;
                    amountInput.classList.remove('opacity-80', 'cursor-not-allowed');
                }
                if (['video_link', 'voice_note', 'audio', 'image', 'video_upload', 'link'].includes(type) && Number(amountInput.value || 0) < mediashareMinAmount) {
                    amountInput.value = mediashareMinAmount;
                    updateFeePreview();
                }
            }

            panelVideoLink.hidden = type !== 'video_link';
            if (panelMusicSearch) panelMusicSearch.hidden = type !== 'music';
            panelVoiceNote.hidden = type !== 'voice_note';
            panelAudio.hidden = type !== 'audio';
            if (panelImage) panelImage.hidden = type !== 'image';
            if (panelVideoUpload) panelVideoUpload.hidden = type !== 'video_upload';
            updateMediaPricingHint();
            if (type === 'video_link') getVideoStartSeconds();
        }

        amountInput?.addEventListener('input', updateMediaPricingHint);

        function setPaymentMethod(method) {
            if (!Object.prototype.hasOwnProperty.call(paymentMethods, method)) return;
            activePaymentMethod = method;
            paymentMethodInput.value = method;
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

        function parseTimestampParam(rawVal) {
            const val = String(rawVal || '').trim();
            if (!val) return 0;
            if (/^\d+$/.test(val)) return Math.min(86400, Number(val));
            const m = val.match(/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/i);
            if (!m || !m[0]) return 0;
            return Math.min(86400, (Number(m[1] || 0) * 3600) + (Number(m[2] || 0) * 60) + Number(m[3] || 0));
        }

        function parseVideoPreview(raw, autoExtractStart = false) {
            const urlStr = String(raw || '').trim();
            if (!urlStr) {
                videoPreviewBox.hidden = true;
                videoEmbedFrame.src = 'about:blank';
                if (videoDirectWrap) videoDirectWrap.hidden = true;
                if (videoDirectPlayer) videoDirectPlayer.removeAttribute('src');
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

            if (autoExtractStart) {
                const urlStart = parseTimestampParam(u.searchParams.get('start') || u.searchParams.get('t') || (u.hash.match(/t=([0-9hms]+)/i)?.[1] || ''));
                if (urlStart > 0) setVideoStartSeconds(urlStart);
            }

            const startSeconds = getVideoStartSeconds();
            const host = u.hostname.toLowerCase();
            let embed = null;
            let directVideoUrl = null;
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
                    embed = `https://www.youtube-nocookie.com/embed/${id}?rel=0${startSeconds > 0 ? `&start=${startSeconds}` : ''}`;
                }
            } else if (host.includes('vimeo.com')) {
                label = 'Vimeo';
                const m = u.pathname.match(/\/(?:video\/)?(\d{5,12})/);
                if (m) embed = `https://player.vimeo.com/video/${m[1]}${startSeconds > 0 ? `#t=${startSeconds}s` : ''}`;
            } else if (host.includes('tiktok.com')) {
                label = 'TikTok';
                const m = u.pathname.match(/\/(?:video|v)\/(\d{10,25})/);
                if (m) embed = `https://www.tiktok.com/player/v1/${m[1]}?music_info=1&description=1`;
            } else if (host.includes('instagram.com')) {
                label = 'Instagram';
                const m = u.pathname.match(/^\/(reel|reels|p|tv)\/([A-Za-z0-9_-]{5,30})/i);
                if (m) {
                    const kind = m[1].toLowerCase() === 'reels' ? 'reel' : m[1].toLowerCase();
                    embed = `https://www.instagram.com/${kind}/${m[2]}/embed/`;
                }
            } else if (host.includes('twitch.tv')) {
                label = 'Twitch';
                const parentHost = location.hostname || 'localhost';
                const vod = u.pathname.match(/^\/videos\/(\d{6,15})/);
                const clipSub = host === 'clips.twitch.tv' ? u.pathname.match(/^\/([A-Za-z0-9_-]{4,100})/) : null;
                const clipPath = u.pathname.match(/^\/[^/]+\/clip\/([A-Za-z0-9_-]{4,100})/);
                if (vod) {
                    const h = Math.floor(startSeconds / 3600);
                    const min = Math.floor((startSeconds % 3600) / 60);
                    const sec = startSeconds % 60;
                    embed = `https://player.twitch.tv/?video=${vod[1]}&parent=${encodeURIComponent(parentHost)}${startSeconds > 0 ? `&time=${h}h${min}m${sec}s` : ''}`;
                } else if (clipSub || clipPath) {
                    embed = `https://clips.twitch.tv/embed?clip=${encodeURIComponent((clipSub || clipPath)[1])}&parent=${encodeURIComponent(parentHost)}`;
                }
            } else if (host.includes('dailymotion.com') || host === 'dai.ly') {
                label = 'Dailymotion';
                const m = host === 'dai.ly'
                    ? u.pathname.match(/^\/([A-Za-z0-9]{5,12})/)
                    : u.pathname.match(/^\/(?:video|embed\/video)\/([A-Za-z0-9]{5,12})/);
                if (m) embed = `https://www.dailymotion.com/embed/video/${m[1]}${startSeconds > 0 ? `?start=${startSeconds}` : ''}`;
            } else if (host.includes('streamable.com')) {
                label = 'Streamable';
                const m = u.pathname.match(/^\/(?:e\/)?([A-Za-z0-9]{4,16})/);
                if (m) embed = `https://streamable.com/e/${m[1]}`;
            } else if (host.includes('facebook.com') || host.includes('fb.watch')) {
                label = 'Facebook';
                if (u.protocol === 'https:') {
                    embed = `https://www.facebook.com/plugins/video.php?href=${encodeURIComponent(u.href)}&show_text=false`;
                }
            } else if (u.protocol === 'https:' && /\.(?:mp4|webm|ogg|ogv|mov|m4v)$/i.test(u.pathname)) {
                label = 'Video Langsung';
                directVideoUrl = u.href;
            } else if (host.includes('spotify.com')) {
                label = 'Spotify';
                const m = u.pathname.match(/^\/(?:intl-[a-z-]+\/)?(track|album|playlist|episode|show)\/([A-Za-z0-9]{15,30})/i);
                if (m) embed = `https://open.spotify.com/embed/${m[1].toLowerCase()}/${m[2]}?utm_source=generator&theme=0`;
            } else if (host.includes('soundcloud.com') && !host.includes('on.soundcloud.com')) {
                label = 'SoundCloud';
                if (u.protocol === 'https:') embed = `https://w.soundcloud.com/player/?url=${encodeURIComponent(u.href)}&color=%23E32636&hide_related=true&visual=true`;
            } else if (host.includes('music.apple.com')) {
                label = 'Apple Music';
                if (/^\/[a-z]{2}\/(album|song|playlist)\//i.test(u.pathname)) {
                    embed = `https://embed.music.apple.com${u.pathname}${u.searchParams.get('i') ? `?i=${encodeURIComponent(u.searchParams.get('i'))}` : ''}`;
                }
            } else if (host.includes('x.com') || host.includes('twitter.com')) {
                label = 'X / Twitter';
                const m = u.pathname.match(/\/status\/(\d{10,25})/);
                if (m) embed = `https://platform.twitter.com/embed/Tweet.html?id=${m[1]}&theme=dark`;
            } else if (host.includes('kick.com')) {
                label = 'Kick';
            } else if (host.includes('bilibili.')) {
                label = 'Bilibili';
            } else if (host.includes('rumble.com')) {
                label = 'Rumble';
            }

            videoProviderLabel.textContent = startSeconds > 0 ? `${label} • Mulai ${fmtDur(startSeconds)}` : label;
            videoExternalLink.href = u.href;
            if (directVideoUrl && videoDirectWrap && videoDirectPlayer) {
                videoEmbedWrap.hidden = true;
                videoEmbedFrame.src = 'about:blank';
                videoDirectWrap.hidden = false;
                videoDirectPlayer.src = directVideoUrl;
                videoDirectPlayer.onloadedmetadata = () => {
                    if (startSeconds > 0 && Number.isFinite(videoDirectPlayer.duration)) {
                        videoDirectPlayer.currentTime = Math.min(startSeconds, Math.max(0, videoDirectPlayer.duration - 1));
                    }
                };
            } else if (embed) {
                if (videoDirectWrap) videoDirectWrap.hidden = true;
                if (videoDirectPlayer) videoDirectPlayer.removeAttribute('src');
                videoEmbedWrap.hidden = false;
                videoEmbedFrame.src = embed;
            } else {
                videoEmbedWrap.hidden = true;
                videoEmbedFrame.src = 'about:blank';
                if (videoDirectWrap) videoDirectWrap.hidden = true;
                if (videoDirectPlayer) videoDirectPlayer.removeAttribute('src');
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
        });
        audioClearBtn.addEventListener('click', clearAudioUpload);

        function clearImageUpload() {
            selectedImageFile = null;
            if (imagePreviewWrap) imagePreviewWrap.hidden = true;
            if (imagePreviewEl) imagePreviewEl.removeAttribute('src');
            if (imageFileInput) imageFileInput.value = '';
        }
        function clearVideoUpload() {
            selectedVideoFile = null;
            selectedVideoDuration = 0;
            if (videoUploadPreviewWrap) videoUploadPreviewWrap.hidden = true;
            if (videoUploadPreviewEl) videoUploadPreviewEl.removeAttribute('src');
            if (videoUploadFileInput) videoUploadFileInput.value = '';
        }
        imageFileInput?.addEventListener('change', () => {
            const file = imageFileInput.files?.[0];
            if (!file) { clearImageUpload(); return; }
            selectedImageFile = file;
            if (imageFileMeta) imageFileMeta.textContent = `${file.name} • ${fmtSize(file.size)}`;
            if (imagePreviewEl) imagePreviewEl.src = URL.createObjectURL(file);
            if (imagePreviewWrap) imagePreviewWrap.hidden = false;
        });
        imageClearBtn?.addEventListener('click', clearImageUpload);
        videoUploadFileInput?.addEventListener('change', () => {
            const file = videoUploadFileInput.files?.[0];
            if (!file) { clearVideoUpload(); return; }
            selectedVideoFile = file;
            selectedVideoDuration = 0;
            if (videoUploadFileMeta) videoUploadFileMeta.textContent = `${file.name} • ${fmtSize(file.size)}`;
            if (videoUploadPreviewEl) {
                videoUploadPreviewEl.src = URL.createObjectURL(file);
                videoUploadPreviewEl.onloadedmetadata = () => {
                    if (Number.isFinite(videoUploadPreviewEl.duration)) selectedVideoDuration = Math.round(videoUploadPreviewEl.duration);
                };
            }
            if (videoUploadPreviewWrap) videoUploadPreviewWrap.hidden = false;
        });
        videoUploadClearBtn?.addEventListener('click', clearVideoUpload);

        document.querySelectorAll('.media-tab').forEach((btn) => {
            btn.addEventListener('click', () => setMediaType(btn.dataset.mediaTab));
        });
        videoUrlInput.addEventListener('input', () => {
            parseVideoPreview(videoUrlInput.value, true);
        });
        videoStartMin?.addEventListener('input', () => {
            getVideoStartSeconds();
            if (videoUrlInput.value.trim()) parseVideoPreview(videoUrlInput.value, false);
        });
        videoStartSec?.addEventListener('input', () => {
            getVideoStartSeconds();
            if (videoUrlInput.value.trim()) parseVideoPreview(videoUrlInput.value, false);
        });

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
            paymentActionLink.textContent = 'Buka Halaman Pembayaran';

            if (typeof details.snap_token === 'string' && details.snap_token !== '') {
                snapPaymentToken = details.snap_token;
                qrWrap.hidden = true;
                paymentInstructions.textContent = details.method === 'ovo'
                    ? 'Tekan tombol di bawah untuk membayar melalui OVO.'
                    : 'Tekan tombol di bawah untuk menyelesaikan pembayaran DANA.';
                snapPaymentButton.textContent = `Bayar dengan ${method.label || 'e-wallet'}`;
                snapPaymentButton.hidden = false;
                if (typeof details.redirect_url === 'string' && /^https:\/\/app(?:\.sandbox)?\.midtrans\.com\/snap\/v2\/vtweb\//i.test(details.redirect_url)) {
                    paymentActionLink.href = details.redirect_url;
                    paymentActionLink.textContent = 'Buka di tab baru (jika popup tidak muncul)';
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

        function shouldResetTurnstileAfterError(err, requestDispatched) {
            if (!requestDispatched) return false;
            const validationErrors = err?.data?.errors || err?.errors || {};
            const explicitCaptchaFailure = err?.status === 422 && Boolean(validationErrors['cf-turnstile-response']);
            const networkFailure = !err?.serverResponse;
            return explicitCaptchaFailure || networkFailure;
        }

        function safeDonationError(message) {
            const error = new Error(message);
            error.userSafe = true;
            return error;
        }

        function tokenizeCard() {
            if (activePaymentMethod !== 'credit_card') return Promise.resolve(null);
            if (!window.MidtransNew3ds || typeof window.MidtransNew3ds.getCardToken !== 'function') {
                return Promise.reject(safeDonationError('Tokenisasi kartu tidak tersedia. Pilih metode lain atau coba lagi.'));
            }

            return new Promise((resolve, reject) => {
                const clearCardFields = () => {
                    document.getElementById('cardNumber').value = '';
                    document.getElementById('cardMonth').value = '';
                    document.getElementById('cardYear').value = '';
                    document.getElementById('cardCvv').value = '';
                };
                const timeout = setTimeout(() => {
                    clearCardFields();
                    reject(safeDonationError('Tokenisasi kartu belum merespons. Coba lagi atau pilih metode pembayaran lain.'));
                }, 30000);
                const finish = (callback) => {
                    clearTimeout(timeout);
                    clearCardFields();
                    callback();
                };

                window.MidtransNew3ds.getCardToken({
                    card_number: document.getElementById('cardNumber').value.replace(/\s+/g, ''),
                    card_exp_month: document.getElementById('cardMonth').value,
                    card_exp_year: document.getElementById('cardYear').value,
                    card_cvv: document.getElementById('cardCvv').value,
                    gross_amount: String(getGrossAmount()),
                    secure: true,
                }, {
                    onSuccess: (response) => {
                        if (String(response?.status_code) === '200' && typeof response.token_id === 'string') {
                            finish(() => resolve(response.token_id));
                        } else {
                            finish(() => reject(safeDonationError('Kartu tidak dapat diverifikasi. Periksa data kartu atau pilih metode lain.')));
                        }
                    },
                    onFailure: (response) => {
                        finish(() => reject(safeDonationError('Kartu tidak dapat diverifikasi. Periksa data kartu atau pilih metode lain.')));
                    },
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
                cancel: ['Dibatalkan', 'border-sk-border bg-sk-elevated text-sk-secondary'],
                refunded: ['Dikembalikan (Refund)', 'border-sk-red-bright/45 bg-sk-red/18 text-[#FF8A93]'],
            };
            const [label, cls] = map[status] || [status, 'border-sk-border bg-sk-elevated text-sk-text'];
            statusBadge.textContent = label;
            statusBadge.className = 'mx-auto mb-3 inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold ' + cls;

            if (status === 'pending') {
                showToast('Menunggu konfirmasi pembayaran. Status akan diperbarui otomatis.', 'info', 'status-pending');
            } else {
                qrWrap.hidden = true;
                snapPaymentButton.hidden = true;
                paymentActionLink.hidden = true;
                paymentInstructions.replaceChildren();
                newDonationBtn.hidden = false;
                clearInterval(pollTimer);
                clearInterval(countdownTimer);
                countdownText.textContent = '';
                snapPayInProgress = false;
                if (status === 'paid') {
                    expiryText.textContent = 'Terima kasih atas dukunganmu! Alert sedang dikirim ke kreator.';
                    showToast('Pembayaran berhasil diterima. Terima kasih!', 'success', 'status-paid');
                } else if (status === 'expired') {
                    expiryText.textContent = 'Waktu pembayaran habis. Silakan buat donasi baru jika diperlukan.';
                    showToast('Waktu pembayaran kedaluwarsa. Silakan buat donasi baru.', 'warning', 'status-expired');
                } else if (status === 'cancel') {
                    expiryText.textContent = 'Pembayaran dibatalkan. Silakan buat donasi baru jika diperlukan.';
                    showToast('Pembayaran dibatalkan. Silakan buat donasi baru.', 'warning', 'status-cancel');
                } else if (status === 'refunded') {
                    expiryText.textContent = 'Transaksi telah dikembalikan (refund).';
                    showToast('Transaksi dikembalikan (refund).', 'info', 'status-refunded');
                } else {
                    expiryText.textContent = 'Pembayaran gagal. Silakan buat donasi baru atau coba lagi.';
                    showToast('Pembayaran gagal. Silakan coba lagi atau buat donasi baru.', 'error', 'status-failed');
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
            }, 2500);
        }

        function snapClientReady() {
            if (!snapPaymentToken || /^[A-Za-z0-9\-_]{8,256}$/.test(snapPaymentToken) !== true) return false;
            if (!window.snap || typeof window.snap.pay !== 'function') return false;
            const script = document.querySelector('script[src*="snap.js"]');
            if (!script) return false;
            try {
                return new URL(script.src, window.location.origin).hostname === expectedSnapHost;
            } catch (_) {
                return false;
            }
        }

        async function refreshStatusOnce() {
            const orderId = orderIdText.textContent.trim();
            if (!/^[A-Za-z0-9\-_]{1,64}$/.test(orderId)) return;
            try {
                const res = await fetch(`${donationStatusUrl}/${encodeURIComponent(orderId)}`, {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) return;
                const data = await res.json();
                updateStatusUI(data.status);
            } catch (_) {
                showToast('Status pembayaran belum dapat diverifikasi. Akan diperbarui otomatis.', 'warning', 'status-verify-retry');
            }
        }

        snapPaymentButton.addEventListener('click', () => {
            if (snapPayInProgress) return;
            if (!snapClientReady()) {
                showToast('Halaman pembayaran Midtrans belum tersedia atau tidak sesuai environment. Muat ulang halaman lalu coba lagi.', 'error', 'snap-unavailable');
                return;
            }

            const release = () => {
                snapPayInProgress = false;
                snapPaymentButton.disabled = false;
            };
            snapPayInProgress = true;
            snapPaymentButton.disabled = true;
            try {
                window.snap.pay(snapPaymentToken, {
                    onSuccess: () => {
                        release();
                        snapPaymentButton.hidden = true;
                        paymentActionLink.hidden = true;
                        paymentInstructions.textContent = 'Pembayaran selesai dikirim. Sedang memverifikasi otomatis dengan server...';
                        showToast('Midtrans melaporkan pembayaran selesai. Memverifikasi status dari server...', 'info', 'snap-success');
                        refreshStatusOnce();
                    },
                    onPending: () => {
                        release();
                        showToast('Menunggu konfirmasi pembayaran. Status akan diperbarui otomatis.', 'info', 'snap-pending');
                        refreshStatusOnce();
                    },
                    onError: () => {
                        release();
                        showToast('Proses pembayaran Midtrans belum berhasil. Periksa status transaksi di halaman ini.', 'error', 'snap-error');
                        refreshStatusOnce();
                    },
                    onClose: () => {
                        release();
                        showToast('Halaman pembayaran ditutup. Anda masih dapat melanjutkan pembayaran selama transaksi menunggu.', 'warning', 'snap-close');
                    },
                });
            } catch (err) {
                release();
                showToast('Checkout Midtrans gagal dibuka. Muat ulang halaman lalu coba lagi.', 'error', 'snap-throw');
            }
        });

        function makeIdempotencyKey() {
            if (window.crypto?.randomUUID) return window.crypto.randomUUID();
            return 'don-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12);
        }

        document.querySelectorAll('.preset-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                amountInput.value = btn.dataset.preset;
                updateFeePreview();
            });
        });
        document.querySelectorAll('.payment-method').forEach((button) => {
            button.addEventListener('click', () => setPaymentMethod(button.dataset.paymentMethod));
        });

        amountInput.addEventListener('input', updateFeePreview);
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
                if (data.status === 'pending') {
                    showToast('Status transaksi diverifikasi dari server: menunggu pembayaran.', 'info', 'status-info');
                }
            } catch (_) {
                showToast('Status donasi belum bisa dimuat. Mencoba lagi...', 'warning', 'status-restore-retry');
                setTimeout(() => { toast.hidden = true; restorePayment(orderId); }, 5000);
            }
        }

        const idempotencyFingerprintStorageKey = `${idempotencyStorageKey}:fp`;

        function getDonationFingerprint() {
            const donorName = String(document.getElementById('donor_name').value || '').trim();
            const amount = String(Number(amountInput.value || 0));
            const message = String(messageInput.value || '');
            const videoUrl = activeMediaType === 'video_link'
                ? String(videoUrlInput.value || '').trim()
                : (activeMediaType === 'music' ? String(musicVideoUrlInput?.value || '').trim() : '');
            const startSec = activeMediaType === 'video_link' ? String(getVideoStartSeconds()) : '0';
            const audioFile = activeMediaType === 'voice_note'
                ? recordedFile
                : (activeMediaType === 'audio' ? selectedAudioFile : null);
            const audioSig = audioFile ? `${audioFile.name}:${audioFile.size ?? 0}:${audioFile.lastModified ?? 0}` : '';
            return JSON.stringify([username, donorName, amount, activePaymentMethod, message, activeMediaType, videoUrl, startSec, audioSig]);
        }

        function clearIdempotencyKey() {
            idempotencyKey = null;
            sessionStorage.removeItem(idempotencyStorageKey);
            sessionStorage.removeItem(idempotencyFingerprintStorageKey);
        }

        function launchMidtransImmediately(data) {
            const details = data?.payment_details || {};
            const actions = Array.isArray(details.actions) ? details.actions : [];

            // 1. Midtrans Snap popup or hosted redirect — open immediately without waiting on status screen
            if (typeof details.snap_token === 'string' && details.snap_token !== '') {
                snapPaymentToken = details.snap_token;
                if (snapClientReady()) {
                    snapPaymentButton.click();
                    return true;
                }
                if (typeof details.redirect_url === 'string' && /^https:\/\/app(?:\.sandbox)?\.midtrans\.com\/snap\/v2\/vtweb\//i.test(details.redirect_url)) {
                    try {
                        window.location?.assign?.(details.redirect_url);
                    } catch (_) {}
                    return true;
                }
            }

            // 2. Direct e-wallet redirect / deeplink (ShopeePay / GoPay without QR image)
            if (data?.payment_type === 'shopeepay' || (data?.payment_type === 'gopay' && !data?.payment_url_or_qr)) {
                const redirectAction = actions.find((item) =>
                    ['web_redirect', 'deeplink-redirect', 'redirect_url'].includes(item.name) && /^https:\/\//i.test(item.url || '')
                );
                if (redirectAction?.url) {
                    try {
                        window.location?.assign?.(redirectAction.url);
                    } catch (_) {}
                    return true;
                }
            }

            return false;
        }

        const REMEMBER_DONOR_KEY = 'tippingu_remember_donor_name';
        const donorNameInput = document.getElementById('donor_name');
        const rememberDonorCheck = document.getElementById('rememberDonorCheck');
        const forgetDonorBtn = document.getElementById('forgetDonorBtn');

        function loadRememberedDonor() {
            try {
                const saved = window.localStorage?.getItem?.(REMEMBER_DONOR_KEY) || '';
                if (saved && donorNameInput) {
                    donorNameInput.value = saved;
                    if (rememberDonorCheck) rememberDonorCheck.checked = true;
                    if (forgetDonorBtn) forgetDonorBtn.hidden = false;
                }
            } catch (_) {}
        }

        function syncRememberedDonorOnSubmit() {
            try {
                if (rememberDonorCheck?.checked) {
                    const val = String(donorNameInput?.value || '').trim().slice(0, 50);
                    if (val) {
                        window.localStorage?.setItem?.(REMEMBER_DONOR_KEY, val);
                        if (forgetDonorBtn) forgetDonorBtn.hidden = false;
                    }
                } else {
                    window.localStorage?.removeItem?.(REMEMBER_DONOR_KEY);
                    if (forgetDonorBtn) forgetDonorBtn.hidden = true;
                }
            } catch (_) {}
        }

        rememberDonorCheck?.addEventListener('change', () => {
            if (!rememberDonorCheck.checked) {
                try { window.localStorage?.removeItem?.(REMEMBER_DONOR_KEY); } catch (_) {}
                if (forgetDonorBtn) forgetDonorBtn.hidden = true;
            }
        });

        forgetDonorBtn?.addEventListener('click', () => {
            try { window.localStorage?.removeItem?.(REMEMBER_DONOR_KEY); } catch (_) {}
            if (donorNameInput) donorNameInput.value = '';
            if (rememberDonorCheck) rememberDonorCheck.checked = false;
            forgetDonorBtn.hidden = true;
            donorNameInput?.focus?.();
        });

        loadRememberedDonor();

        newDonationBtn.addEventListener('click', () => {
            history.replaceState(null, '', location.pathname);
            formSection.hidden = false;
            submitBtn.disabled = false;
            submitBtn.textContent = 'Bayar';
            paymentCard.hidden = true;
            paymentCreated = false;
            snapPaymentToken = null;
            snapPayInProgress = false;
            snapPaymentButton.disabled = false;
            donateForm.reset();
            loadRememberedDonor();
            setMediaType('text');
            clearVoiceNote();
            clearAudioUpload();
            clearImageUpload();
            clearVideoUpload();
            parseVideoPreview('');
            setVideoStartSeconds(0);
            if (musicVideoUrlInput) musicVideoUrlInput.value = '';
            if (musicSelectedCard) musicSelectedCard.hidden = true;
            clearIdempotencyKey();
            updateFeePreview();
            charCount.textContent = `0/${maxMessage}`;
            toast.hidden = true;
            if (window.turnstile) {
                try { window.resetTurnstile('#turnstile-donate'); } catch (_) {}
            }
        });

        donateForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (donationSubmitting || paymentCreated) return;
            donationSubmitting = true;
            toast.hidden = true;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses pembayaran...';

            const currentFingerprint = getDonationFingerprint();
            const storedFingerprint = sessionStorage.getItem(idempotencyFingerprintStorageKey);
            if (!idempotencyKey || storedFingerprint !== currentFingerprint) {
                idempotencyKey = makeIdempotencyKey();
                sessionStorage.setItem(idempotencyStorageKey, idempotencyKey);
                sessionStorage.setItem(idempotencyFingerprintStorageKey, currentFingerprint);
            }
            let donationRequestDispatched = false;

            try {
                const fd = new FormData();
                fd.append('username', username);
                fd.append('donor_name', String(document.getElementById('donor_name').value || '').trim());
                fd.append('amount', String(Number(amountInput.value || 0)));
                fd.append('payment_method', activePaymentMethod);
                fd.append('message', String(messageInput.value || ''));
                fd.append('media_type', activeMediaType);

                const turnstileWidget = donateForm.querySelector('.cf-turnstile');
                const turnstileWidgetId = turnstileWidget?.dataset.widgetId;
                const turnstileToken = turnstileWidgetId && window.turnstile
                    ? window.turnstile.getResponse(turnstileWidgetId)
                    : '';
                if (turnstileWidget && !turnstileToken) {
                    const turnstileError = safeDonationError('Silakan selesaikan verifikasi keamanan (CAPTCHA) terlebih dahulu.');
                    turnstileError.status = 422;
                    turnstileError.errors = { 'cf-turnstile-response': [turnstileError.message] };
                    throw turnstileError;
                }
                if (turnstileToken) fd.append('cf-turnstile-response', turnstileToken);

                const cardToken = await tokenizeCard();
                if (cardToken) fd.append('card_token', cardToken);

                if (activeMediaType === 'video_link') {
                    const vUrl = String(videoUrlInput.value || '').trim();
                    if (!vUrl) throw safeDonationError('Masukkan link video terlebih dahulu.');
                    fd.append('video_url', vUrl);
                    const startSec = getVideoStartSeconds();
                    if (startSec > 0) fd.append('video_start_seconds', String(startSec));
                } else if (activeMediaType === 'music') {
                    const mUrl = String(musicVideoUrlInput?.value || '').trim();
                    if (!mUrl) throw safeDonationError('Cari dan pilih lagu YouTube terlebih dahulu.');
                    fd.append('video_url', mUrl);
                } else if (activeMediaType === 'voice_note') {
                    if (!recordedFile) throw safeDonationError('Rekam atau unggah voice note terlebih dahulu.');
                    fd.append('audio_file', recordedFile, recordedFile.name);
                    if (recordedDuration > 0) fd.append('duration_seconds', String(recordedDuration));
                } else if (activeMediaType === 'audio') {
                    if (!selectedAudioFile) throw safeDonationError('Pilih file audio atau musik terlebih dahulu.');
                    fd.append('audio_file', selectedAudioFile, selectedAudioFile.name);
                    if (selectedAudioDuration > 0) fd.append('duration_seconds', String(selectedAudioDuration));
                } else if (activeMediaType === 'image') {
                    if (!selectedImageFile) throw safeDonationError('Pilih file gambar atau GIF terlebih dahulu.');
                    fd.append('media_file', selectedImageFile, selectedImageFile.name);
                } else if (activeMediaType === 'video_upload') {
                    if (!selectedVideoFile) throw safeDonationError('Pilih file video terlebih dahulu.');
                    fd.append('media_file', selectedVideoFile, selectedVideoFile.name);
                    if (selectedVideoDuration > 0) fd.append('duration_seconds', String(selectedVideoDuration));
                }

                donationRequestDispatched = true;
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
                    const fieldErrors = data.errors && typeof data.errors === 'object'
                        ? Object.values(data.errors).flat().filter((v) => typeof v === 'string' && v.trim() !== '')
                        : [];
                    const msg = fieldErrors.length > 0
                        ? fieldErrors.join(' ')
                        : (data.message || 'Gagal membuat donasi.');
                    const error = new Error(msg);
                    error.status = res.status;
                    error.errors = data.errors || null;
                    error.data = data;
                    error.serverResponse = true;
                    error.correlationId = res.headers.get('X-Donation-Correlation-ID');
                    throw error;
                }

                syncRememberedDonorOnSubmit();
                const redirected = launchMidtransImmediately(data);
                history.replaceState(null, '', `${location.pathname}?order=${encodeURIComponent(data.order_id)}`);
                if (redirected) {
                    const isPopup = typeof data?.payment_details?.snap_token === 'string' && data.payment_details.snap_token !== '' && snapClientReady();
                    if (isPopup) {
                        showPayment(data);
                    } else {
                        submitBtn.disabled = true;
                        submitBtn.textContent = 'Mengalihkan ke Midtrans...';
                    }
                    showToast('Transaksi dibuat. Membuka halaman pembayaran Midtrans...', 'info', 'checkout-created');
                } else {
                    showPayment(data);
                    showToast('Transaksi dibuat. Selesaikan pembayaran sebelum waktu habis.', 'info', 'checkout-created');
                    paymentCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            } catch (err) {
                const validationErrors = err?.data?.errors || err?.errors || {};
                const correlationReference = err?.correlationId
                    ? ` Referensi: ${err.correlationId}`
                    : '';
                let errorMessage;
                let toastKey = 'donation-error';
                if (err instanceof TypeError) {
                    errorMessage = 'Kesalahan koneksi ke server. Periksa jaringan sebelum mencoba lagi.';
                    toastKey = 'connection-error';
                } else if (err.status === 409) {
                    if (/sudah digunakan untuk transaksi lain/i.test(err.message || '')) {
                        clearIdempotencyKey();
                        errorMessage = 'Data donasi berbeda dari percobaan sebelumnya. Silakan klik Bayar kembali untuk membuat transaksi baru.';
                    } else {
                        errorMessage = err.message || 'Transaksi sebelumnya masih diproses atau sudah tercatat. Periksa status pembayaran atau mulai donasi baru.';
                    }
                    toastKey = 'checkout-failed';
                } else if (err.status === 419) {
                    errorMessage = 'Sesi donasi kedaluwarsa. Muat ulang halaman lalu selesaikan CAPTCHA kembali.';
                } else if (err.status === 422) {
                    if (validationErrors['cf-turnstile-response']) {
                        errorMessage = 'Verifikasi CAPTCHA gagal atau kedaluwarsa. Selesaikan ulang verifikasi.';
                        toastKey = 'captcha-failed';
                    } else {
                        errorMessage = err.userSafe && err.message
                            ? err.message
                            : 'Data donasi tidak valid. Periksa kembali isian dan lampiran Anda.';
                        toastKey = 'validation-failed';
                    }
                } else if (err.status === 429) {
                    errorMessage = 'Terlalu banyak percobaan. Tunggu sebentar sebelum mencoba lagi.';
                } else if (err.status === 502) {
                    errorMessage = 'Gateway belum mengonfirmasi pembayaran. Tunggu sebentar sebelum mencoba lagi dengan formulir yang sama.';
                    toastKey = 'checkout-failed';
                } else if (err.status === 503) {
                    errorMessage = 'Status pembayaran sebelumnya belum dapat dipastikan. Jangan membuat pembayaran baru; coba lagi sebentar.';
                    toastKey = 'checkout-failed';
                } else if (err.status === 500) {
                    errorMessage = 'Terjadi gangguan sementara. Tunggu sebentar sebelum memeriksa status atau mencoba lagi.';
                    toastKey = 'checkout-failed';
                } else {
                    errorMessage = err.serverResponse
                        ? 'Donasi belum dapat diproses. Tunggu sebentar sebelum mencoba lagi.'
                        : (err.userSafe && err.message
                            ? err.message
                            : 'Terjadi kesalahan saat memproses donasi.');
                }
                const toastType = err.status === 422 && errorMessage.startsWith('Data donasi')
                    ? 'warning'
                    : 'error';
                showToast(`${errorMessage}${correlationReference}`, toastType, toastKey);
                if (window.turnstile && shouldResetTurnstileAfterError(err, donationRequestDispatched)) {
                    try { window.resetTurnstile('#turnstile-donate'); } catch (_) {}
                }
            } finally {
                donationSubmitting = false;
                submitBtn.disabled = paymentCreated;
                submitBtn.textContent = paymentCreated ? 'Transaksi dibuat' : 'Bayar';
            }
        });

        setPaymentMethod('qris');
        updateFeePreview();

        const returnedOrderId = new URLSearchParams(location.search).get('order');
        if (returnedOrderId) restorePayment(returnedOrderId);

        // YouTube Song / Video Search by title
        const ytSearchInput = document.getElementById('ytSearchInput');
        const ytSearchBtn = document.getElementById('ytSearchBtn');
        const ytSearchStatus = document.getElementById('ytSearchStatus');
        const ytSearchResults = document.getElementById('ytSearchResults');

        async function runYouTubeSearch() {
            const q = String(ytSearchInput.value || '').trim();
            if (q.length < 2) {
                ytSearchStatus.textContent = 'Masukkan minimal 2 karakter judul lagu.';
                ytSearchResults.hidden = true;
                ytSearchResults.replaceChildren();
                return;
            }
            ytSearchBtn.disabled = true;
            ytSearchStatus.textContent = 'Mencari di YouTube...';
            ytSearchResults.hidden = true;
            ytSearchResults.replaceChildren();
            try {
                const res = await fetch(`/api/youtube/search?q=${encodeURIComponent(q)}&limit=6`, {
                    headers: { Accept: 'application/json' },
                });
                const payload = await res.json().catch(() => ({}));
                const items = Array.isArray(payload.items) ? payload.items : [];
                if (items.length === 0) {
                    ytSearchStatus.textContent = payload.message || 'Lagu atau video tidak ditemukan.';
                    return;
                }
                ytSearchStatus.textContent = `Ditemukan ${items.length} hasil. Klik untuk memilih:`;
                items.forEach((item) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'flex w-full items-center gap-3 rounded-lg border border-transparent bg-sk-bg/70 p-2 text-left transition hover:border-sk-red-bright/50';
                    if (item.thumbnail) {
                        const img = document.createElement('img');
                        img.src = item.thumbnail;
                        img.alt = '';
                        img.className = 'h-12 w-20 shrink-0 rounded object-cover';
                        btn.appendChild(img);
                    }
                    const info = document.createElement('div');
                    info.className = 'min-w-0 flex-1';
                    const titleEl = document.createElement('p');
                    titleEl.className = 'truncate text-xs font-semibold text-sk-text';
                    titleEl.textContent = item.title || 'Tanpa judul';
                    const chEl = document.createElement('p');
                    chEl.className = 'truncate text-[11px] text-sk-muted';
                    chEl.textContent = (item.channel || 'YouTube') + (item.duration_label ? ` • ${item.duration_label}` : '');
                    info.append(titleEl, chEl);
                    const pickBadge = document.createElement('span');
                    pickBadge.className = 'shrink-0 rounded-full border border-[#E32636]/40 bg-[#E32636]/15 px-2.5 py-1 text-[10px] font-bold text-[#FFB3B8]';
                    pickBadge.textContent = 'Pilih';
                    btn.append(info, pickBadge);
                    btn.addEventListener('click', () => {
                        if (musicVideoUrlInput) musicVideoUrlInput.value = item.url;
                        if (musicSelectedTitle) musicSelectedTitle.textContent = item.title || 'Tanpa judul';
                        if (musicSelectedChannel) musicSelectedChannel.textContent = item.channel || 'YouTube';
                        if (musicSelectedDuration) {
                            if (item.duration_label) {
                                musicSelectedDuration.textContent = item.duration_label;
                                musicSelectedDuration.hidden = false;
                            } else {
                                musicSelectedDuration.hidden = true;
                            }
                        }
                        if (musicSelectedThumb) {
                            if (item.thumbnail) {
                                musicSelectedThumb.src = item.thumbnail;
                                musicSelectedThumb.hidden = false;
                            } else {
                                musicSelectedThumb.hidden = true;
                            }
                        }
                        if (musicSelectedCard) musicSelectedCard.hidden = false;
                        ytSearchStatus.textContent = `Lagu dipilih: ${item.title}`;
                        ytSearchResults.hidden = true;
                    });
                    ytSearchResults.appendChild(btn);
                });
                ytSearchResults.hidden = false;
            } catch (_) {
                ytSearchStatus.textContent = 'Pencarian YouTube gagal. Coba kata kunci lain beberapa saat lagi.';
            } finally {
                ytSearchBtn.disabled = false;
            }
        }

        musicClearBtn?.addEventListener('click', () => {
            if (musicVideoUrlInput) musicVideoUrlInput.value = '';
            if (musicSelectedCard) musicSelectedCard.hidden = true;
            if (ytSearchInput) {
                ytSearchInput.value = '';
                ytSearchInput.focus();
            }
            if (ytSearchStatus) ytSearchStatus.textContent = 'Ketik judul lagu lalu klik Cari untuk memilih lagu.';
        });

        ytSearchBtn?.addEventListener('click', runYouTubeSearch);
        ytSearchInput?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                runYouTubeSearch();
            }
        });
        ytSearchInput?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                runYouTubeSearch();
            }
        });
    })();
    </script>
    @endpush
@endcomponent
