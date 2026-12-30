@php
    $mdrRatePercent = rtrim(rtrim(number_format((float) config('donation.mdr_rate', '0.007') * 100, 2, '.', ''), '0'), '.');
@endphp

<section id="obs-overlay" class="border-y border-sk-border/80 bg-sk-sidebar/55">
    <div class="mx-auto w-full max-w-[1440px] px-4 py-16 sm:px-8 sm:py-22 lg:px-12">
        <div class="tp-reveal max-w-2xl">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#FF6B77]">Preview Fitur Interaktif</p>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-sk-text sm:text-3xl">
                Coba Pengalaman <span class="sk-gradient-text">TipPingu</span> Secara Langsung
            </h2>
            <p class="mt-3 text-sm leading-relaxed text-sk-secondary sm:text-base">
                Jelajahi simulasi kartu donasi, pesan dukungan, pemutar audio chime, notifikasi realtime, hingga tampilan Streaming Overlay.
            </p>
        </div>

        <!-- Preview Tabs -->
        <div class="tp-reveal mt-8 flex flex-wrap gap-2" role="tablist" aria-label="Pilih preview fitur">
            <button type="button" role="tab" aria-selected="true" data-tp-preview-tab="card" class="tp-preview-tab sk-btn sk-btn-primary px-4 py-2 text-xs sm:text-sm">
                Kartu Donasi
            </button>
            <button type="button" role="tab" aria-selected="false" data-tp-preview-tab="message" class="tp-preview-tab sk-btn sk-btn-secondary px-4 py-2 text-xs sm:text-sm">
                Pesan Dukungan
            </button>
            <button type="button" role="tab" aria-selected="false" data-tp-preview-tab="audio" class="tp-preview-tab sk-btn sk-btn-secondary px-4 py-2 text-xs sm:text-sm">
                Pemutar Audio
            </button>
            <button type="button" role="tab" aria-selected="false" data-tp-preview-tab="notification" class="tp-preview-tab sk-btn sk-btn-secondary px-4 py-2 text-xs sm:text-sm">
                Notifikasi Donasi
            </button>
            <button type="button" role="tab" aria-selected="false" data-tp-preview-tab="obs" class="tp-preview-tab sk-btn sk-btn-secondary px-4 py-2 text-xs sm:text-sm">
                Streaming Overlay
            </button>
        </div>

        <!-- Preview Stage -->
        <div class="tp-reveal sk-card-elevated mt-5 overflow-hidden p-5 sm:p-7">
            <!-- Panel 1: Kartu Donasi -->
            <div data-tp-preview-panel="card" class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-6">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-lg font-bold text-sk-text">Simulasi Kartu Donasi &amp; Biaya Midtrans</h3>
                        <x-badge variant="primary" size="xs">Demo</x-badge>
                    </div>
                    <p class="text-sm text-sk-secondary">
                        Pilih nominal simulasi dan penanggung biaya untuk melihat cara server TipPingu menghitung estimasi MDR Midtrans ({{ $mdrRatePercent }}%) secara transparan.
                    </p>

                    <div class="flex flex-wrap gap-2">
                        @foreach ([10000, 25000, 50000, 100000] as $preset)
                            <button
                                type="button"
                                data-tp-demo-amount="{{ $preset }}"
                                class="tp-demo-amount sk-btn {{ $preset === 25000 ? 'sk-btn-primary' : 'sk-btn-secondary' }} px-3 py-1.5 text-xs"
                            >
                                Rp{{ number_format($preset, 0, ',', '.') }}
                            </button>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <span class="text-xs text-sk-secondary">Biaya ditanggung:</span>
                        <button type="button" data-tp-fee-bearer="creator" class="tp-fee-bearer sk-btn sk-btn-primary px-3 py-1.5 text-xs">Kreator</button>
                        <button type="button" data-tp-fee-bearer="donor" class="tp-fee-bearer sk-btn sk-btn-secondary px-3 py-1.5 text-xs">Pendukung</button>
                    </div>
                </div>

                <div class="lg:col-span-6">
                    <div class="rounded-2xl border border-sk-red-bright/35 bg-sk-bg p-5">
                        <div class="flex items-center justify-between border-b border-sk-border pb-3">
                            <x-brand-logo size="xs" />
                            <span class="text-[11px] text-sk-muted">Perhitungan Simulasi</span>
                        </div>
                        <div class="mt-4 space-y-2.5 text-sm">
                            <div class="flex justify-between text-sk-secondary">
                                <span>Nominal dipilih</span>
                                <span id="tpDemoNominal" class="font-medium text-sk-text">Rp25.000</span>
                            </div>
                            <div class="flex justify-between text-sk-secondary">
                                <span>Estimasi Midtrans MDR ({{ $mdrRatePercent }}%)</span>
                                <span id="tpDemoFee" class="font-medium text-sk-text">Rp175</span>
                            </div>
                            <div class="sk-metallic-line my-2"></div>
                            <div class="flex justify-between font-bold text-sk-text">
                                <span>Total dibayar pendukung</span>
                                <span id="tpDemoGross" class="text-[#FF8A93]">Rp25.000</span>
                            </div>
                            <div class="flex justify-between text-xs text-emerald-400">
                                <span>Bersih diterima kreator</span>
                                <span id="tpDemoNet">Rp24.825</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel 2: Pesan Dukungan -->
            <div data-tp-preview-panel="message" hidden class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-5">
                    <h3 class="text-lg font-bold text-sk-text">Preview Pesan &amp; Lampiran Media</h3>
                    <p class="text-sm text-sk-secondary">
                        Tulis contoh pesan dan pilih jenis media untuk melihat bagaimana kartu dukungan tampil rapi di dashboard kreator.
                    </p>
                    <div>
                        <label for="tpDemoMsgName" class="mb-1 block text-xs font-medium text-sk-secondary">Nama Pengirim (Contoh)</label>
                        <input id="tpDemoMsgName" type="text" maxlength="40" value="Penggemar Setia" class="sk-input text-sm">
                    </div>
                    <div>
                        <label for="tpDemoMsgBody" class="mb-1 block text-xs font-medium text-sk-secondary">Isi Pesan</label>
                        <textarea id="tpDemoMsgBody" rows="2" maxlength="160" class="sk-input resize-none text-sm">Semangat terus bikin konten keren di TipPingu!</textarea>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" data-tp-msg-type="Teks" class="tp-msg-type sk-btn sk-btn-primary px-3 py-1.5 text-xs">Teks</button>
                        <button type="button" data-tp-msg-type="Link Video" class="tp-msg-type sk-btn sk-btn-secondary px-3 py-1.5 text-xs">Link Video</button>
                        <button type="button" data-tp-msg-type="Voice Note" class="tp-msg-type sk-btn sk-btn-secondary px-3 py-1.5 text-xs">Voice Note</button>
                        <button type="button" data-tp-msg-type="Musik / Audio" class="tp-msg-type sk-btn sk-btn-secondary px-3 py-1.5 text-xs">Musik / Audio</button>
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <div class="rounded-2xl border border-sk-red-bright/40 bg-gradient-to-br from-[#19191C] to-[#0C0C0E] p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl border border-sk-red-bright/45 bg-sk-red/20 text-sm font-bold text-[#FF8A93]" id="tpDemoMsgAvatar">P</span>
                                <div>
                                    <p id="tpDemoMsgNameOut" class="text-sm font-bold text-sk-text">Penggemar Setia</p>
                                    <p class="text-xs text-sk-muted">Simulasi tampilan pesan dukungan</p>
                                </div>
                            </div>
                            <span id="tpDemoMsgBadge" class="inline-flex items-center rounded-full border border-sk-red-bright/45 bg-sk-red/18 px-2.5 py-1 text-xs font-semibold text-[#FF8A93]">Teks</span>
                        </div>
                        <p id="tpDemoMsgBodyOut" class="mt-4 rounded-xl border border-sk-border bg-sk-bg/80 p-4 text-sm leading-relaxed text-sk-text">
                            Semangat terus bikin konten keren di TipPingu!
                        </p>
                        <p id="tpDemoMsgExtra" class="mt-3 text-xs text-sk-secondary">Filter kata terlarang &amp; moderasi otomatis berjalan sebelum alert tampil.</p>
                    </div>
                </div>
            </div>

            <!-- Panel 3: Pemutar Audio -->
            <div data-tp-preview-panel="audio" hidden class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
                <div class="space-y-3 lg:col-span-5">
                    <h3 class="text-lg font-bold text-sk-text">Preview Pemutar Audio &amp; Chime</h3>
                    <p class="text-sm text-sk-secondary">
                        Dengarkan contoh nada notifikasi sintetis khas TipPingu langsung di browser Anda (tanpa perlu mengunduh file eksternal).
                    </p>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <button type="button" id="tpAudioPlayBtn" class="sk-btn sk-btn-primary px-4 py-2 text-xs sm:text-sm">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M8 5.14v14l11-7-11-7Z" />
                            </svg>
                            <span id="tpAudioPlayLabel">Putar Chime Demo</span>
                        </button>
                        <button type="button" id="tpAudioChimeAltBtn" class="sk-btn sk-btn-secondary px-4 py-2 text-xs sm:text-sm">
                            Nada Alert Ceria
                        </button>
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <div id="tpAudioCard" class="rounded-2xl border border-sk-border bg-sk-bg p-5">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ asset('assets/tippingu-logo.png') }}" alt="TipPingu Audio" class="h-10 w-10 rounded-xl">
                                <div>
                                    <p id="tpAudioTrackName" class="text-sm font-semibold text-sk-text">TipPingu Alert Chime (Simulasi)</p>
                                    <p id="tpAudioStatus" class="text-xs text-sk-muted">Siap diputar dengan Web Audio API</p>
                                </div>
                            </div>
                            <span id="tpAudioBadge" class="inline-flex items-center rounded-full border border-sk-border bg-sk-elevated px-2.5 py-1 text-[11px] font-semibold text-sk-secondary">Idle</span>
                        </div>

                        <div class="mt-5 flex h-14 items-end justify-center gap-1.5 rounded-xl border border-sk-border/80 bg-[#0D0D10] px-4 py-3" aria-hidden="true">
                            <span class="tp-eq-bar h-full w-2 rounded-full bg-gradient-to-t from-sk-red to-[#FF6B77]"></span>
                            <span class="tp-eq-bar h-full w-2 rounded-full bg-gradient-to-t from-sk-red to-[#FF6B77]"></span>
                            <span class="tp-eq-bar h-full w-2 rounded-full bg-gradient-to-t from-sk-red to-[#FF6B77]"></span>
                            <span class="tp-eq-bar h-full w-2 rounded-full bg-gradient-to-t from-sk-red to-[#FF6B77]"></span>
                            <span class="tp-eq-bar h-full w-2 rounded-full bg-gradient-to-t from-sk-red to-[#FF6B77]"></span>
                            <span class="tp-eq-bar h-full w-2 rounded-full bg-gradient-to-t from-sk-red to-[#FF6B77]"></span>
                            <span class="tp-eq-bar h-full w-2 rounded-full bg-gradient-to-t from-sk-red to-[#FF6B77]"></span>
                        </div>

                        <p class="mt-3 text-xs text-sk-muted">
                            File voice note dan musik unggahan pendukung disimpan secara privat dan diputar lewat signed URL aman.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Panel 4: Notifikasi Donasi -->
            <div data-tp-preview-panel="notification" hidden class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
                <div class="space-y-3 lg:col-span-5">
                    <h3 class="text-lg font-bold text-sk-text">Simulasi Notifikasi Donasi</h3>
                    <p class="text-sm text-sk-secondary">
                        Tekan tombol di bawah untuk memunculkan toast notifikasi TipPingu persis seperti umpan balik realtime pada aplikasi.
                    </p>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <button type="button" data-tp-toast-demo="success" class="tp-toast-demo sk-btn sk-btn-primary px-4 py-2 text-xs sm:text-sm">
                            Uji Notifikasi Berhasil
                        </button>
                        <button type="button" data-tp-toast-demo="media" class="tp-toast-demo sk-btn sk-btn-secondary px-4 py-2 text-xs sm:text-sm">
                            Uji Alert Voice Note
                        </button>
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <div class="space-y-2.5 rounded-2xl border border-sk-border bg-sk-bg p-5">
                        <div class="flex items-start gap-3 rounded-xl border border-emerald-500/35 bg-[#0D1E14] p-3.5">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-500/20 text-xs text-emerald-300">✓</span>
                            <div>
                                <p class="text-xs font-semibold text-emerald-300">Contoh: Pembayaran Midtrans Terverifikasi</p>
                                <p class="mt-0.5 text-xs text-sk-secondary">Webhook SHA-512 terkonfirmasi dan antrean alert OBS telah dibuat.</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 rounded-xl border border-sk-red-bright/40 bg-[#220C0E] p-3.5">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-sk-red/30 text-xs text-[#FF8A93]">♪</span>
                            <div>
                                <p class="text-xs font-semibold text-[#FF8A93]">Contoh: Dukungan Audio Masuk</p>
                                <p class="mt-0.5 text-xs text-sk-secondary">Notifikasi siap diputar di dashboard maupun overlay streaming.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel 5: Streaming Overlay -->
            <div data-tp-preview-panel="obs" hidden class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
                <div class="space-y-3 lg:col-span-5">
                    <h3 class="text-lg font-bold text-sk-text">Simulasi Streaming Overlay</h3>
                    <p class="text-sm text-sk-secondary">
                        Tampilan transparan bertema Black &amp; Metallic Red dengan kontrol skip, replay, chime audio, serta Text-to-Speech Bahasa Indonesia.
                    </p>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <button type="button" id="tpObsTestBtn" class="sk-btn sk-btn-primary px-4 py-2 text-xs sm:text-sm">
                            Uji Alert OBS
                        </button>
                        <button type="button" id="tpObsSkipBtn" class="sk-btn sk-btn-secondary px-4 py-2 text-xs sm:text-sm">
                            Skip / Sembunyikan
                        </button>
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-sk-border bg-sk-card px-3 py-2 text-xs text-sk-secondary">
                            <input id="tpObsSoundToggle" type="checkbox" checked class="accent-[#E32636]">
                            Suara Chime
                        </label>
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <div class="relative flex min-h-[220px] items-center justify-center overflow-hidden rounded-2xl border border-sk-border bg-[#070709] p-6">
                        <!-- Subtle checkerboard to represent OBS transparent canvas -->
                        <div class="pointer-events-none absolute inset-0 opacity-[0.06]" style="background-image: linear-gradient(45deg, #ffffff 25%, transparent 25%), linear-gradient(-45deg, #ffffff 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #ffffff 75%), linear-gradient(-45deg, transparent 75%, #ffffff 75%); background-size: 20px 20px; background-position: 0 0, 0 10px, 10px -10px, -10px 0;" aria-hidden="true"></div>
                        <span class="absolute top-3 left-3 rounded-md border border-sk-border bg-black/70 px-2 py-0.5 text-[10px] font-medium text-sk-muted">Canvas Transparan OBS (Demo)</span>

                        <div id="tpObsAlertBox" class="relative z-10 w-full max-w-md rounded-2xl border border-sk-red-bright/65 bg-gradient-to-br from-[#19191D]/96 to-[#080808]/96 px-6 py-5 text-center shadow-2xl transition-all duration-300" style="box-shadow: 0 24px 55px rgba(0,0,0,0.8), 0 0 32px -10px rgba(227,38,54,0.55);">
                            <div class="mx-auto mb-2.5 h-[3px] w-16 rounded-full bg-gradient-to-r from-sk-red via-sk-red-bright to-sk-red"></div>
                            <div class="mb-2 inline-flex items-center gap-1.5 text-[10px] font-bold tracking-[0.14em] text-sk-secondary uppercase">
                                <img src="{{ asset('assets/tippingu-logo.png') }}" alt="TipPingu" class="h-4.5 w-4.5 rounded-sm">
                                TipPingu Alert
                            </div>
                            <p id="tpObsAlertHeadline" class="text-lg font-extrabold text-sk-text sm:text-xl">
                                Pendukung Demo • <span class="text-sk-red-bright">Midtrans</span>
                            </p>
                            <p id="tpObsAlertMessage" class="mt-1.5 text-sm text-[#E5E5E5]">"Sukses selalu untuk live streaming hari ini!"</p>
                            <span id="tpObsAlertMediaTag" class="mt-3 inline-block rounded-full border border-sk-red-bright/45 bg-sk-red/20 px-3 py-0.5 text-[10px] font-bold text-[#FF8A93]">Simulasi Voice Note</span>
                        </div>

                        <p id="tpObsIdleText" hidden class="relative z-10 text-xs text-sk-muted">Alert disembunyikan. Klik "Uji Alert OBS" untuk menampilkan kembali.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
