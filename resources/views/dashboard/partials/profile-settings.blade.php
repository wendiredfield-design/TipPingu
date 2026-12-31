<!-- TAB: PROFIL PENGGUNA -->
<div id="panel-profile" hidden class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-sk-text">Profil Pengguna &amp; Peran Akun</h2>
            <p class="mt-0.5 text-xs text-sk-secondary">Kelola identitas akun, halaman donasi kreator, serta lihat hak akses peran Anda.</p>
        </div>
        <a href="{{ url('/forum') }}" class="sk-btn sk-btn-secondary px-3.5 py-2 text-xs">
            Forum Pelaporan Bug &amp; Saran
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Summary Profile Card -->
        <section class="sk-card flex flex-col items-center p-6 text-center">
            <div class="relative">
                <div id="profileAvatar" class="sk-gradient-bg flex h-24 w-24 items-center justify-center overflow-hidden rounded-2xl text-3xl font-bold text-sk-text ring-2 ring-sk-border">?</div>
                <img id="profileAvatarImg" src="" alt="Foto profil" hidden class="h-24 w-24 rounded-2xl object-cover ring-2 ring-sk-red-bright/60">
            </div>
            <div id="profileAvatarUploadWrap" class="mt-3 flex flex-col items-center gap-1.5">
                <label class="sk-btn sk-btn-secondary cursor-pointer px-3 py-1.5 text-xs">
                    Ganti Foto Profil
                    <input id="profileAvatarInput" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only">
                </label>
                <p id="profileAvatarStatus" class="text-[11px] text-sk-muted">JPG, PNG, atau WEBP maks 5 MB</p>
            </div>
            <h3 id="profileCardName" class="mt-4 text-lg font-bold text-sk-text">-</h3>
            <p id="profileCardEmail" class="text-sm text-sk-secondary">-</p>
            <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                <span id="profileCardRole" class="inline-flex items-center rounded-full border border-sk-red-bright/45 bg-sk-red/18 px-3 py-1 text-xs font-semibold text-[#FF8A93]">-</span>
            </div>
            <p id="profileCardUsername" class="mt-4 rounded-xl border border-sk-border bg-sk-bg/80 px-3 py-1.5 font-mono text-xs text-sk-secondary">-</p>

            <!-- Creator Donate URL shortcut -->
            <div id="profileDonateUrlWrap" hidden class="mt-4 w-full space-y-1.5 rounded-xl border border-sk-border bg-sk-bg/70 p-3 text-left">
                <p class="text-[10px] font-semibold tracking-wider text-sk-muted uppercase">Tautan Halaman Donasi</p>
                <div class="flex items-center gap-2">
                    <input id="profileDonateUrl" type="text" readonly class="sk-input py-1.5 font-mono text-[11px]">
                    <button type="button" id="profileCopyUrlBtn" class="sk-btn sk-btn-secondary shrink-0 px-2.5 py-1.5 text-xs">Salin</button>
                </div>
            </div>
        </section>

        <!-- Edit Account Info Form -->
        <section class="sk-card p-6 lg:col-span-2">
            <h3 class="mb-1 text-sm font-semibold text-sk-text">Informasi Akun</h3>
            <p class="mb-4 text-xs text-sk-secondary">Perubahan nama akan langsung tampil pada navbar, profil, dan halaman donasi Anda.</p>

            <form id="profileForm" class="space-y-4">
                <x-input id="profName" name="name" type="text" label="Nama Lengkap" minlength="2" maxlength="60" required />
                <div id="profDisplayWrap">
                    <x-input id="profDisplayName" name="display_name" type="text" label="Nama Tampilan Kreator" minlength="2" maxlength="60" hint="Ditampilkan pada halaman donasi publik dan alert OBS" />
                </div>
                <x-input id="profEmail" type="email" label="Email Terdaftar" readonly class="opacity-70" hint="Email digunakan untuk login, notifikasi, dan reset password" />
                <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                    <p id="profileRoleDesc" class="text-xs text-sk-muted">-</p>
                    <x-button id="profSaveBtn" type="submit">Simpan Perubahan Profil</x-button>
                </div>
            </form>
        </section>
    </div>

    <!-- Clear Explanation of Active Role & All Platform Roles -->
    <section class="sk-card p-6">
        <div class="mb-4">
            <h3 class="text-sm font-semibold text-sk-text">Penjelasan Peran Akun (User, Kreator, Admin)</h3>
            <p class="mt-0.5 text-xs text-sk-secondary">Hak akses ditentukan oleh server agar data keuangan dan dukungan tetap aman.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-sk-border bg-sk-bg/70 p-4">
                <span class="inline-flex rounded-full border border-emerald-500/40 bg-emerald-500/12 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-300">User / Pendukung</span>
                <ul class="mt-3 space-y-1.5 text-xs leading-relaxed text-sk-secondary">
                    <li>• Mengirim dukungan lewat Midtrans</li>
                    <li>• Mengirim pesan, voice note, audio &amp; link video</li>
                    <li>• Mengelola profil &amp; password akun</li>
                    <li>• Menghubungi CS &amp; melapor di Forum Bug</li>
                </ul>
            </div>

            <div class="rounded-xl border border-sk-red-bright/40 bg-[#1B1011] p-4">
                <span class="inline-flex rounded-full border border-sk-red-bright/45 bg-sk-red/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#FF8A93]">Kreator</span>
                <ul class="mt-3 space-y-1.5 text-xs leading-relaxed text-sk-secondary">
                    <li>• Semua hak akses User / Pendukung</li>
                    <li>• Halaman donasi publik <span class="font-mono text-sk-text">/u/username</span></li>
                    <li>• Riwayat donasi, Wallet &amp; Liability ledger</li>
                    <li>• Pengajuan Payout &amp; Streaming Overlay + TTS</li>
                </ul>
            </div>

            <div class="rounded-xl border border-sk-pending/40 bg-[#1B180E] p-4">
                <span class="inline-flex rounded-full border border-sk-pending/45 bg-sk-pending/15 px-2.5 py-0.5 text-[11px] font-semibold text-[#FDE047]">Admin</span>
                <ul class="mt-3 space-y-1.5 text-xs leading-relaxed text-sk-secondary">
                    <li>• Menangani &amp; membalas tiket CS multimedia</li>
                    <li>• Meninjau, menyetujui, atau menolak Payout</li>
                    <li>• Memoderasi &amp; menanggapi Forum Bug</li>
                    <li>• Mengawasi keamanan operasional platform</li>
                </ul>
            </div>
        </div>
    </section>
</div>

<!-- TAB: PENGATURAN AKUN & KEAMANAN -->
<div id="panel-settings" hidden class="space-y-6">
    <div>
        <h2 class="text-lg font-semibold text-sk-text">Pengaturan Akun &amp; Halaman Donasi</h2>
        <p class="mt-0.5 text-xs text-sk-secondary">Atur preferensi halaman donasi, metode pembayaran Midtrans, TTS, dan keamanan password akun Anda.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Creator Donation Settings -->
        <section id="settingsCreatorCard" class="sk-card p-6">
            <h3 class="mb-1 text-sm font-semibold text-sk-text">Preferensi Halaman Donasi (Kreator)</h3>
            <p class="mb-4 text-xs text-sk-secondary">Atur batas nominal, panjang pesan, penanggung biaya Midtrans (QRIS/MDR), dan TTS overlay.</p>

            <form id="settingsForm" class="space-y-4">
                <x-input id="setMinAmount" name="min_amount" type="number" inputmode="numeric" label="Minimal Donasi Teks (Rp)" min="1000" max="10000000" hint="Antara Rp1.000 hingga Rp10.000.000" required />

                <!-- Pengaturan Mediashare (Video, Voice Note, Audio) -->
                <div class="space-y-3 rounded-xl border border-sk-border bg-sk-bg/60 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold text-sk-text">Pengaturan Mediashare (Video / Audio / Voice Note)</p>
                            <p class="mt-0.5 text-[11px] text-sk-muted">Atur tarif per 1 detik (perak), minimal nominal, dan durasi maksimal video.</p>
                        </div>
                        <label class="inline-flex shrink-0 cursor-pointer items-center gap-2 text-xs text-sk-secondary">
                            <input id="setMediashareEnabled" type="checkbox" class="h-4 w-4 accent-[#E32636]" checked>
                            <span>Aktif</span>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <x-input id="setMediashareRate" name="mediashare_rate_per_second" type="number" inputmode="numeric" label="Rp / 1 Detik" min="1" max="100000" value="56" hint="Boleh mulai Rp1/dtk" required />
                        <x-input id="setMediashareMinAmount" name="mediashare_min_amount" type="number" inputmode="numeric" label="Minimal (Rp)" min="1000" max="10000000" value="10000" hint="Default Rp10.000" required />
                        <x-input id="setMediashareMaxDuration" name="mediashare_max_duration_seconds" type="number" inputmode="numeric" label="Maks Durasi (detik)" min="10" max="1800" value="180" hint="180 dtk = 3 menit" required />
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="mr-1 text-[10px] font-semibold tracking-wider text-sk-muted uppercase">Preset cepat:</span>
                        <button type="button" data-ms-preset="56:10000:180" class="rounded-lg border border-sk-border bg-sk-card px-2 py-1 text-[10px] font-medium text-sk-secondary transition hover:border-sk-red-bright hover:text-sk-text">10K ≈ 3 mnt (56/dtk)</button>
                        <button type="button" data-ms-preset="83:10000:180" class="rounded-lg border border-sk-border bg-sk-card px-2 py-1 text-[10px] font-medium text-sk-secondary transition hover:border-sk-red-bright hover:text-sk-text">10K ≈ 2 mnt (83/dtk)</button>
                        <button type="button" data-ms-preset="100:10000:300" class="rounded-lg border border-sk-border bg-sk-card px-2 py-1 text-[10px] font-medium text-sk-secondary transition hover:border-sk-red-bright hover:text-sk-text">10K = 100 dtk (100/dtk)</button>
                    </div>
                    <p id="mediashareCalcPreview" class="rounded-lg border border-sk-red-bright/25 bg-sk-red/10 px-3 py-1.5 text-[11px] text-[#FFB3B8]">Simulasi: Rp10.000 = 2 menit 58 detik (maks 3 menit 0 detik)</p>
                </div>

                <!-- Pengaturan Musik YouTube -->
                <div class="space-y-3 rounded-xl border border-sk-border bg-sk-bg/60 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold text-sk-text">Pengaturan Musik YouTube (1 Lagu Full Durasi)</p>
                            <p class="mt-0.5 text-[11px] text-sk-muted">Donatur langsung search lagu dari YouTube dan diputar full di overlay musik.</p>
                        </div>
                        <label class="inline-flex shrink-0 cursor-pointer items-center gap-2 text-xs text-sk-secondary">
                            <input id="setMusicEnabled" type="checkbox" class="h-4 w-4 accent-[#E32636]" checked>
                            <span>Aktif</span>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <x-input id="setMusicPrice" name="music_price" type="number" inputmode="numeric" label="Harga 1 Musik Full Durasi (Rp)" min="1000" max="10000000" value="20000" hint="Default Rp20.000 per lagu" required />
                        <x-input id="setMusicMaxDuration" name="music_max_duration_seconds" type="number" inputmode="numeric" label="Maks Durasi 1 Lagu (detik)" min="30" max="1200" value="360" hint="360 dtk = 6 mnt (maks 20 mnt)" required />
                    </div>
                    <p id="musicCalcPreview" class="rounded-lg border border-emerald-500/25 bg-emerald-500/10 px-3 py-1.5 text-[11px] text-emerald-300">Simulasi: 1 lagu YouTube = Rp20.000 (diputar full maks 6 menit 0 detik)</p>
                </div>

                <x-input id="setMaxMsg" name="max_message_length" type="number" inputmode="numeric" label="Panjang Maksimal Pesan (Karakter)" min="20" max="500" hint="Antara 20 hingga 500 karakter" required />

                <div class="space-y-3 rounded-xl border border-sk-border bg-sk-bg/60 p-4">
                    <div>
                        <p class="text-xs font-semibold text-sk-text">Rekening / E-Wallet Penarikan Otomatis</p>
                        <p class="mt-0.5 text-[11px] text-sk-muted">Jika diisi dan diaktifkan, penarikan langsung diproses tanpa menunggu konfirmasi admin.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label for="setDefaultBank" class="block text-xs font-medium text-sk-secondary">Bank / E-Wallet</label>
                            <select id="setDefaultBank" name="default_bank_code" class="sk-input text-xs">
                                <option value="">— Belum diatur —</option>
                                @foreach (config('donation.banks', []) as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <x-input id="setDefaultAccountNumber" name="default_account_number" type="text" inputmode="numeric" label="Nomor Rekening / E-Wallet" maxlength="20" placeholder="0812... / 1234..." />
                    </div>
                    <x-input id="setDefaultAccountHolder" name="default_account_holder" type="text" label="Nama Pemilik Rekening / Akun" maxlength="100" placeholder="Sesuai akun bank / e-wallet" />
                    <label class="flex cursor-pointer items-center justify-between gap-3 pt-1">
                        <span class="text-xs font-medium text-sk-secondary">Aktifkan Penarikan Otomatis (tanpa konfirmasi admin)</span>
                        <input id="setAutoPayout" type="checkbox" class="h-4 w-4 accent-[#E32636]" checked>
                    </label>
                </div>

                <div class="space-y-1.5">
                    <label for="setFeeBearer" class="block text-sm font-medium text-sk-secondary">Penanggung Biaya Payment Gateway (Midtrans / MDR)</label>
                    <select id="setFeeBearer" name="fee_bearer" class="sk-input">
                        <option value="creator">Kreator (dipotong dari nominal donasi)</option>
                        <option value="donor">Pendukung / Donatur (ditambahkan ke total bayar)</option>
                    </select>
                </div>

                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-sk-border bg-sk-bg/70 px-4 py-3">
                    <div>
                        <p class="text-sm font-medium text-sk-text">Aktifkan Text-to-Speech (TTS)</p>
                        <p class="text-xs text-sk-secondary">Bacakan pesan teks donasi otomatis di Streaming Overlay (id-ID).</p>
                    </div>
                    <input id="setTtsEnabled" type="checkbox" class="h-4.5 w-4.5 accent-[#E32636]">
                </label>

                <div class="flex justify-end pt-1">
                    <x-button id="setSaveBtn" type="submit">Simpan Pengaturan</x-button>
                </div>
            </form>
        </section>

        <!-- Notice for pure User without Creator Profile -->
        <section id="settingsNoCreatorCard" hidden class="sk-card p-6">
            <h3 class="text-sm font-semibold text-sk-text">Preferensi Halaman Donasi</h3>
            <p class="mt-2 text-xs leading-relaxed text-sk-secondary">
                Pengaturan nominal donasi, biaya Midtrans, dan TTS hanya tersedia untuk akun dengan peran <strong class="text-sk-text">Kreator</strong>. Saat ini akun Anda memiliki akses sebagai <strong class="text-sk-text">User / Admin</strong>.
            </p>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ url('/support') }}" class="sk-btn sk-btn-secondary px-3.5 py-2 text-xs">Hubungi CS</a>
                <a href="{{ url('/forum') }}" class="sk-btn sk-btn-primary px-3.5 py-2 text-xs">Forum Laporan Bug</a>
            </div>
        </section>

        <!-- Change Password Security Card -->
        <section class="sk-card p-6">
            <h3 class="mb-1 text-sm font-semibold text-sk-text">Keamanan &amp; Ganti Password</h3>
            <p class="mb-4 text-xs text-sk-secondary">Setelah mengganti password, seluruh sesi pada perangkat lain akan otomatis dikeluarkan.</p>

            <form id="changePasswordForm" class="space-y-4">
                <x-input id="pwdCurrent" name="current_password" type="password" label="Password Saat Ini" autocomplete="current-password" required />
                <x-input id="pwdNew" name="password" type="password" label="Password Baru" minlength="8" autocomplete="new-password" hint="Minimal 8 karakter, kombinasi huruf dan angka" required />
                <x-input id="pwdConfirm" name="password_confirmation" type="password" label="Konfirmasi Password Baru" minlength="8" autocomplete="new-password" required />

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <a href="{{ route('password.request') }}" class="text-xs font-medium text-[#FF6B77] hover:underline">Lupa password saat ini?</a>
                    <x-button id="pwdSaveBtn" type="submit">Ubah Password</x-button>
                </div>
            </form>
        </section>
    </div>

    <!-- Payment & Support Info Strip -->
    <section class="sk-card flex flex-wrap items-center justify-between gap-4 p-5">
        <div>
            <h3 class="text-sm font-semibold text-sk-text">Metode Pembayaran &amp; Bantuan Teknis</h3>
            <p class="mt-0.5 text-xs text-sk-secondary">Seluruh transaksi diproses melalui gateway Midtrans (webhook SHA-512). Menemukan bug atau ingin melapor ke Admin?</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" data-sk-tab="support" class="sk-btn sk-btn-secondary px-3.5 py-2 text-xs">Buka Customer Service</button>
            <a href="{{ url('/forum') }}" class="sk-btn sk-btn-primary px-3.5 py-2 text-xs">Lapor Bug di Forum</a>
        </div>
    </section>
</div>
