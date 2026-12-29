<div class="relative mx-auto w-full max-w-[720px]">
    <!-- Ambient Drifting Metallic Red Glow Behind Phone -->
    <div class="tp-glow-orb tp-drift-orb absolute inset-x-10 top-6 bottom-6 rounded-full" aria-hidden="true"></div>

    <div class="relative z-10 flex flex-col items-center justify-center gap-5 xl:flex-row xl:items-center xl:gap-6">
        <!-- Left Gently-Floating Decorative Cards (cleanly outside phone screen!) -->
        <div class="hidden w-[166px] shrink-0 flex-col gap-5 xl:flex" aria-hidden="true">
            <div class="tp-floating-card tp-float-card-a tp-badge-glow pointer-events-none p-3.5">
                <div class="flex items-start gap-2.5">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border border-emerald-500/40 bg-emerald-500/15 text-emerald-400">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-sk-text">Donasi Berhasil</p>
                        <p class="mt-0.5 text-[10px] leading-snug text-sk-secondary">Webhook SHA-512 terverifikasi</p>
                    </div>
                </div>
            </div>

            <div class="tp-floating-card tp-float-card-b pointer-events-none p-3.5">
                <div class="flex items-start gap-2.5">
                    <img src="{{ asset('assets/tippingu-logo.png') }}" alt="" class="h-8 w-8 shrink-0 object-contain">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-sk-text">Donasi Terbaru</p>
                        <p class="mt-0.5 text-[10px] leading-snug text-sk-secondary">Teks, Voice, Audio &amp; Video</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tall portrait smartphone with one continuous scrollable screen -->
        <div class="tp-phone-shell">
            <div class="tp-phone-frame">
                <div class="tp-phone-screen flex flex-col">
                    <!-- Status Bar + Dynamic Island -->
                    <div class="flex shrink-0 items-center justify-between px-5 pt-2.5 pb-1.5 text-[10px] font-semibold text-sk-text/90">
                        <span id="tpPhoneClock">09:41</span>
                        <span class="flex h-5 w-20 items-center justify-end rounded-full bg-black px-2 ring-1 ring-white/10" aria-hidden="true">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#242429]"></span>
                        </span>
                        <span class="inline-flex items-center gap-1 text-sk-secondary" aria-hidden="true">
                            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M2 18h3v3H2v-3Zm5-4h3v7H7v-7Zm5-4h3v11h-3V10Zm5-4h3v15h-3V6Z" />
                            </svg>
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="2" y="7" width="17" height="10" rx="2" />
                                <path d="M21 10v4" stroke-linecap="round" />
                                <rect x="4" y="9" width="11" height="6" rx="1" fill="currentColor" stroke="none" />
                            </svg>
                        </span>
                    </div>

                    <!-- App Header -->
                    <div class="flex shrink-0 items-center justify-between border-b border-white/10 px-4 py-2">
                        <x-brand-logo size="xs" :show-text="true" />
                        <div class="flex items-center gap-1.5">
                            <span class="inline-flex items-center gap-1 rounded-full border border-sk-red-bright/45 bg-sk-red/20 px-2 py-0.5 text-[8.5px] font-bold tracking-wider text-[#FF8A93] uppercase">
                                <span class="sk-rec-dot h-1.5 w-1.5 rounded-full bg-sk-red-bright"></span>
                                Demo
                            </span>
                            <button
                                type="button"
                                id="tpPhoneBellBtn"
                                class="relative flex h-7 w-7 items-center justify-center rounded-lg border border-white/10 bg-[#18181C] text-sk-secondary transition hover:border-sk-red-bright/50 hover:text-sk-text"
                                aria-label="Tampilkan notifikasi TipPingu"
                            >
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                                </svg>
                                <span id="tpPhoneBellBadge" class="absolute -top-1 -right-1 flex h-3.5 min-w-[14px] items-center justify-center rounded-full bg-sk-red-bright px-1 text-[8px] font-bold text-white">1</span>
                            </button>
                        </div>
                    </div>

                    <!-- One continuous scrollable mobile app feed -->
                    <div id="tpPhoneScroll" class="tp-phone-scroll flex-1 space-y-3 overflow-y-auto p-3 text-left">
                        <!-- Live Incoming Notification Strip -->
                        <button
                            type="button"
                            id="tpPhoneAlertBanner"
                            class="block w-full rounded-xl border border-sk-red-bright/45 bg-gradient-to-r from-[#2A0A0D] to-[#19191D] px-3 py-2 text-left transition hover:border-sk-red-bright"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 text-[9.5px] font-semibold text-[#FF8A93]">
                                    <span class="sk-rec-dot h-1.5 w-1.5 rounded-full bg-sk-red-bright"></span>
                                    TipPingu Alert
                                </span>
                                <span class="text-[8.5px] text-sk-muted">Simulasi</span>
                            </div>
                            <p id="tpPhoneAlertText" class="mt-0.5 truncate text-[10.5px] font-medium text-sk-text">
                                Penonton A • Midtrans QRIS • "Semangat live!"
                            </p>
                        </button>

                        <!-- SECTION: BERANDA / WALLET -->
                        <div id="tpPhoneSecHome" class="rounded-2xl border border-sk-red-bright/35 bg-gradient-to-br from-[#350D12] via-[#1C0E10] to-[#121215] p-3">
                            <div class="flex items-center justify-between text-[10px]">
                                <span class="font-semibold text-sk-text">TipPingu Wallet</span>
                                <span class="rounded bg-white/8 px-1.5 py-0.5 text-[8.5px] text-[#FF8A93]">Simulasi UI</span>
                            </div>
                            <p class="mt-1 text-base font-extrabold tracking-tight text-sk-text">Midtrans &amp; Ledger</p>
                            <p class="mt-0.5 text-[9.5px] leading-snug text-sk-secondary">Saldo asli tampil otomatis di dashboard akun Anda.</p>

                            <div class="mt-2.5 grid grid-cols-4 gap-1.5 text-center">
                                <button type="button" data-tp-phone-jump="send" class="flex flex-col items-center gap-1 rounded-xl border border-white/10 bg-black/30 py-1.5 text-[8.5px] font-semibold text-sk-text transition hover:border-sk-red-bright/60 hover:bg-sk-red/20">
                                    <svg class="h-3.5 w-3.5 text-[#FF8A93]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
                                    Dukung
                                </button>
                                <button type="button" data-tp-phone-jump="history" class="flex flex-col items-center gap-1 rounded-xl border border-white/10 bg-black/30 py-1.5 text-[8.5px] font-semibold text-sk-text transition hover:border-sk-red-bright/60 hover:bg-sk-red/20">
                                    <svg class="h-3.5 w-3.5 text-[#FF8A93]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                    Riwayat
                                </button>
                                <button type="button" data-tp-phone-jump="alert" class="flex flex-col items-center gap-1 rounded-xl border border-white/10 bg-black/30 py-1.5 text-[8.5px] font-semibold text-sk-text transition hover:border-sk-red-bright/60 hover:bg-sk-red/20">
                                    <svg class="h-3.5 w-3.5 text-[#FF8A93]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25"/></svg>
                                    OBS
                                </button>
                                <button type="button" data-tp-phone-jump="profile" class="flex flex-col items-center gap-1 rounded-xl border border-white/10 bg-black/30 py-1.5 text-[8.5px] font-semibold text-sk-text transition hover:border-sk-red-bright/60 hover:bg-sk-red/20">
                                    <svg class="h-3.5 w-3.5 text-[#FF8A93]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                                    Profil
                                </button>
                            </div>
                        </div>

                        <!-- Mascot Promo Banner + Expandable Inline Simulator -->
                        <div id="tpPhoneSecSend" class="rounded-2xl border border-sk-red-bright/30 bg-gradient-to-r from-[#220B0E] via-[#151518] to-[#1A1214] p-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-[10px] font-extrabold leading-tight tracking-wide text-sk-text uppercase">Dukung Kreator Favoritmu!</p>
                                    <p class="mt-0.5 text-[9px] text-sk-secondary">Midtrans • Voice • Video</p>
                                    <button
                                        id="tpPhoneToggleSimBtn"
                                        type="button"
                                        class="sk-btn sk-btn-primary tp-btn-shine mt-2 px-3 py-1.5 text-[9.5px]"
                                        aria-expanded="false"
                                    >
                                        Kirim Simulasi ↓
                                    </button>
                                </div>
                                <img src="{{ asset('assets/tippingu-logo.png') }}" alt="Maskot TipPingu" class="h-14 w-14 shrink-0 object-contain drop-shadow-[0_6px_12px_rgba(227,38,54,0.45)]">
                            </div>

                            <!-- Inline Expandable Simulator (no jarring tab replacement!) -->
                            <div id="tpPhoneSimDrawer" hidden class="mt-3 space-y-2 border-t border-white/10 pt-3">
                                <div class="grid grid-cols-2 gap-1.5">
                                    <button type="button" data-tp-sim-amt="10000" class="tp-sim-amt rounded-lg border border-white/10 bg-[#16161A] py-1 text-[9.5px] font-semibold text-sk-secondary transition">Rp10.000</button>
                                    <button type="button" data-tp-sim-amt="25000" class="tp-sim-amt rounded-lg border border-sk-red-bright bg-sk-red/25 py-1 text-[9.5px] font-semibold text-sk-text transition">Rp25.000</button>
                                    <button type="button" data-tp-sim-amt="50000" class="tp-sim-amt rounded-lg border border-white/10 bg-[#16161A] py-1 text-[9.5px] font-semibold text-sk-secondary transition">Rp50.000</button>
                                    <button type="button" data-tp-sim-amt="100000" class="tp-sim-amt rounded-lg border border-white/10 bg-[#16161A] py-1 text-[9.5px] font-semibold text-sk-secondary transition">Rp100.000</button>
                                </div>
                                <div class="grid grid-cols-4 gap-1">
                                    <button type="button" data-tp-sim-method="QRIS" class="tp-sim-method rounded-md border border-sk-red-bright bg-sk-red/25 py-1 text-[8.5px] font-semibold text-sk-text">QRIS</button>
                                    <button type="button" data-tp-sim-method="E-Wallet" class="tp-sim-method rounded-md border border-white/10 bg-[#16161A] py-1 text-[8.5px] font-semibold text-sk-secondary">Wallet</button>
                                    <button type="button" data-tp-sim-method="VA Bank" class="tp-sim-method rounded-md border border-white/10 bg-[#16161A] py-1 text-[8.5px] font-semibold text-sk-secondary">VA</button>
                                    <button type="button" data-tp-sim-method="Kartu" class="tp-sim-method rounded-md border border-white/10 bg-[#16161A] py-1 text-[8.5px] font-semibold text-sk-secondary">Kartu</button>
                                </div>
                                <input id="tpSimMsgInput" type="text" maxlength="60" value="Mantap banget kontennya!" class="w-full rounded-lg border border-white/10 bg-[#0B0B0D] px-2.5 py-1.5 text-[10px] text-sk-text focus:border-sk-red-bright focus:outline-none">
                                <button id="tpPhoneSupportBtn" type="button" class="sk-btn sk-btn-primary tp-btn-shine w-full py-1.5 text-[10px]">
                                    Proses Simulasi Midtrans
                                </button>
                            </div>
                        </div>

                        <!-- SECTION: RIWAYAT / DONASI TERBARU (tall rich scrollable list!) -->
                        <div id="tpPhoneSecHistory" class="space-y-1.5 rounded-xl p-0.5">
                            <div class="flex items-center justify-between px-0.5">
                                <p class="text-[9.5px] font-bold tracking-wider text-sk-secondary uppercase">Riwayat Dukungan (Demo)</p>
                                <span class="text-[8.5px] text-sk-muted">Klik untuk detail</span>
                            </div>
                            <div id="tpPhoneDonationList" class="space-y-1.5">
                                <button type="button" data-tp-demo-item aria-expanded="false" class="tp-phone-item flex w-full flex-col rounded-xl border border-white/8 bg-[#141417] px-3 py-2 text-left transition hover:border-sk-red-bright/50">
                                    <div class="flex w-full items-center justify-between gap-2">
                                        <p class="truncate text-[10.5px] font-semibold text-sk-text">Penonton A <span class="font-normal text-sk-muted">• QRIS</span></p>
                                        <span class="shrink-0 rounded-full border border-sk-red-bright/35 bg-sk-red/18 px-2 py-0.5 text-[8px] font-semibold text-[#FF8A93]">Teks</span>
                                    </div>
                                    <p class="mt-0.5 truncate text-[9.5px] text-sk-secondary">"Semangat live streamingnya!"</p>
                                    <p class="tp-item-extra border-t border-white/8 text-[9px] text-emerald-300">✓ Terverifikasi Midtrans SHA-512 • Rp25.000</p>
                                </button>
                                <button type="button" data-tp-demo-item aria-expanded="false" class="tp-phone-item flex w-full flex-col rounded-xl border border-white/8 bg-[#141417] px-3 py-2 text-left transition hover:border-sk-red-bright/50">
                                    <div class="flex w-full items-center justify-between gap-2">
                                        <p class="truncate text-[10.5px] font-semibold text-sk-text">Penonton B <span class="font-normal text-sk-muted">• E-Wallet</span></p>
                                        <span class="shrink-0 rounded-full border border-emerald-500/35 bg-emerald-500/12 px-2 py-0.5 text-[8px] font-semibold text-emerald-300">Voice</span>
                                    </div>
                                    <p class="mt-0.5 truncate text-[9.5px] text-sk-secondary">Rekaman suara contoh (00:12)</p>
                                    <p class="tp-item-extra border-t border-white/8 text-[9px] text-emerald-300">✓ Audio privat signed URL • Rp50.000</p>
                                </button>
                                <button type="button" data-tp-demo-item aria-expanded="false" class="tp-phone-item flex w-full flex-col rounded-xl border border-white/8 bg-[#141417] px-3 py-2 text-left transition hover:border-sk-red-bright/50">
                                    <div class="flex w-full items-center justify-between gap-2">
                                        <p class="truncate text-[10.5px] font-semibold text-sk-text">Penonton C <span class="font-normal text-sk-muted">• VA Bank</span></p>
                                        <span class="shrink-0 rounded-full border border-sk-pending/35 bg-sk-pending/12 px-2 py-0.5 text-[8px] font-semibold text-[#FDE047]">Video</span>
                                    </div>
                                    <p class="mt-0.5 truncate text-[9.5px] text-sk-secondary">YouTube Clip Preview</p>
                                    <p class="tp-item-extra border-t border-white/8 text-[9px] text-emerald-300">✓ Link tervalidasi server • Rp100.000</p>
                                </button>
                            </div>
                        </div>

                        <!-- SECTION: MINI OBS ALERT -->
                        <div id="tpPhoneSecAlert" class="rounded-2xl border border-sk-red-bright/50 bg-gradient-to-br from-[#1C1C20] to-[#0B0B0D] p-3 text-center">
                            <div class="mx-auto mb-1.5 h-1 w-10 rounded-full bg-gradient-to-r from-sk-red via-sk-red-bright to-sk-red"></div>
                            <p class="text-[8.5px] font-bold tracking-widest text-sk-muted uppercase">Preview OBS Alert</p>
                            <p id="tpPhoneObsName" class="mt-1 text-[11px] font-bold text-sk-text">Penonton A • Midtrans QRIS</p>
                            <p id="tpPhoneObsMsg" class="mt-0.5 text-[9.5px] text-sk-secondary">"Semangat live streamingnya!"</p>
                            <button type="button" id="tpPhoneMiniObsBtn" class="sk-btn sk-btn-secondary mt-2 w-full py-1.5 text-[9.5px]">
                                Tes Notifikasi TipPingu &amp; Chime
                            </button>
                        </div>

                        <!-- SECTION: PROFIL & PERAN -->
                        <div id="tpPhoneSecProfile" class="rounded-2xl border border-white/10 bg-[#141417] p-3">
                            <div class="flex items-center gap-2.5">
                                <img src="{{ asset('assets/tippingu-logo.png') }}" alt="TipPingu" class="h-9 w-9 shrink-0 object-contain">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold text-sk-text">Ekosistem TipPingu</p>
                                    <p class="text-[9px] text-sk-muted">User • Kreator • Admin</p>
                                </div>
                            </div>
                            <div class="mt-2.5 space-y-1.5 text-[9.5px]">
                                <div class="flex justify-between rounded-lg bg-black/30 px-2.5 py-1.5 text-sk-secondary">
                                    <span>Payment Gateway</span>
                                    <span class="font-semibold text-emerald-400">Midtrans</span>
                                </div>
                                <div class="flex justify-between rounded-lg bg-black/30 px-2.5 py-1.5 text-sk-secondary">
                                    <span>Proteksi Form</span>
                                    <span class="font-semibold text-[#FF8A93]">Turnstile</span>
                                </div>
                                <a href="{{ url('/forum') }}" class="flex justify-between rounded-lg bg-black/30 px-2.5 py-1.5 text-sk-secondary transition hover:text-sk-text">
                                    <span>Forum Pelaporan Bug</span>
                                    <span class="font-semibold text-[#FF8A93]">Buka →</span>
                                </a>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Right Gently-Floating Decorative Cards (cleanly outside phone screen!) -->
        <div class="hidden w-[166px] shrink-0 flex-col gap-5 xl:flex" aria-hidden="true">
            <div class="tp-floating-card tp-float-card-b pointer-events-none p-3.5">
                <div class="flex items-start gap-2.5">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border border-sk-red-bright/45 bg-sk-red/20 text-[#FF8A93]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-sk-text">Midtrans Gateway</p>
                        <p class="mt-0.5 text-[10px] leading-snug text-sk-secondary">QRIS aktif &amp; siap multi-channel</p>
                    </div>
                </div>
            </div>

            <div class="tp-floating-card tp-float-card-a tp-badge-glow pointer-events-none p-3.5">
                <div class="flex items-start gap-2.5">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border border-sk-red-bright/50 bg-sk-red/25 text-sk-red-bright">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-sk-text">OBS Alert Siap</p>
                        <p class="mt-0.5 text-[10px] leading-snug text-sk-secondary">Realtime Echo + TTS id-ID</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-2.5 xl:hidden">
        <div class="tp-floating-card flex items-center gap-2 p-2.5">
            <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-400"></span>
            <span class="truncate text-[11px] font-medium text-sk-text">Midtrans Terverifikasi</span>
        </div>
        <div class="tp-floating-card flex items-center gap-2 p-2.5">
            <span class="h-2 w-2 shrink-0 rounded-full bg-sk-red-bright"></span>
            <span class="truncate text-[11px] font-medium text-sk-text">OBS Alert Siap</span>
        </div>
    </div>

    <p class="mt-3 text-center text-xs text-sk-muted">
        Mockup interaktif — gulir layar ponsel untuk menjelajah alur dan klik kartu untuk melihat animasi &amp; notifikasi <strong class="text-sk-secondary">TipPingu</strong>.
    </p>
</div>
