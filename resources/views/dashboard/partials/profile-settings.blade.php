<!-- TAB: PROFIL PENGGUNA -->
<div id="panel-profile" hidden class="space-y-5">
    <div>
        <h2 class="text-base font-semibold text-sk-text">Profil Pengguna</h2>
        <p class="mt-0.5 text-xs text-sk-secondary">Perbarui identitas akun dan nama tampilan halaman donasi Anda.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="sk-card flex flex-col items-center p-6 text-center">
            <div id="profileAvatar" class="sk-gradient-bg flex h-20 w-20 items-center justify-center rounded-2xl text-3xl font-bold text-sk-text">?</div>
            <h3 id="profileCardName" class="mt-4 text-lg font-bold text-sk-text">-</h3>
            <p id="profileCardEmail" class="text-sm text-sk-secondary">-</p>
            <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                <span id="profileCardRole" class="inline-flex items-center rounded-full border border-sk-red-bright/45 bg-sk-red/18 px-3 py-1 text-xs font-semibold text-[#FF8A93]">-</span>
            </div>
            <p id="profileCardUsername" class="mt-4 rounded-xl border border-sk-border bg-sk-bg/80 px-3 py-1.5 font-mono text-xs text-sk-secondary">-</p>
        </section>

        <section class="sk-card p-6 lg:col-span-2">
            <h3 class="mb-4 text-sm font-semibold text-sk-text">Informasi Akun</h3>
            <form id="profileForm" class="space-y-4">
                <x-input id="profName" name="name" type="text" label="Nama Lengkap" minlength="2" maxlength="60" required />
                <div id="profDisplayWrap">
                    <x-input id="profDisplayName" name="display_name" type="text" label="Nama Tampilan Kreator" minlength="2" maxlength="60" hint="Ditampilkan pada halaman donasi publik dan alert OBS" />
                </div>
                <x-input id="profEmail" type="email" label="Email Terdaftar" readonly class="opacity-70" hint="Email digunakan untuk login dan reset password" />
                <div class="flex justify-end pt-2">
                    <x-button id="profSaveBtn" type="submit">Simpan Perubahan Profil</x-button>
                </div>
            </form>
        </section>
    </div>
</div>

<!-- TAB: PENGATURAN AKUN & KEAMANAN -->
<div id="panel-settings" hidden class="space-y-5">
    <div>
        <h2 class="text-base font-semibold text-sk-text">Pengaturan Akun &amp; Halaman Donasi</h2>
        <p class="mt-0.5 text-xs text-sk-secondary">Kelola preferensi halaman donasi kreator dan keamanan password akun Anda.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Creator Donation Settings -->
        <section id="settingsCreatorCard" class="sk-card p-6">
            <h3 class="mb-1 text-sm font-semibold text-sk-text">Preferensi Halaman Donasi</h3>
            <p class="mb-4 text-xs text-sk-secondary">Atur batas nominal, panjang pesan, penanggung biaya QRIS, dan TTS.</p>

            <form id="settingsForm" class="space-y-4">
                <x-input id="setMinAmount" name="min_amount" type="number" inputmode="numeric" label="Minimal Donasi (Rp)" min="1000" max="10000000" required />
                <x-input id="setMaxMsg" name="max_message_length" type="number" inputmode="numeric" label="Panjang Maksimal Pesan (Karakter)" min="20" max="500" required />

                <div class="space-y-1.5">
                    <label for="setFeeBearer" class="block text-sm font-medium text-sk-secondary">Penanggung Biaya QRIS (MDR)</label>
                    <select id="setFeeBearer" name="fee_bearer" class="sk-input">
                        <option value="creator">Kreator (dipotong dari nominal donasi)</option>
                        <option value="donor">Donatur (ditambahkan ke total bayar)</option>
                    </select>
                </div>

                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-sk-border bg-sk-bg/70 px-4 py-3">
                    <div>
                        <p class="text-sm font-medium text-sk-text">Aktifkan Text-to-Speech (TTS)</p>
                        <p class="text-xs text-sk-secondary">Bacakan pesan teks donasi otomatis di overlay OBS.</p>
                    </div>
                    <input id="setTtsEnabled" type="checkbox" class="h-4.5 w-4.5 accent-[#E32636]">
                </label>

                <div class="flex justify-end pt-1">
                    <x-button id="setSaveBtn" type="submit">Simpan Pengaturan</x-button>
                </div>
            </form>
        </section>

        <!-- Change Password Security Card -->
        <section class="sk-card p-6">
            <h3 class="mb-1 text-sm font-semibold text-sk-text">Keamanan &amp; Ganti Password</h3>
            <p class="mb-4 text-xs text-sk-secondary">Setelah mengganti password, seluruh sesi pada perangkat lain akan otomatis dikeluarkan.</p>

            <form id="changePasswordForm" class="space-y-4">
                <x-input id="pwdCurrent" name="current_password" type="password" label="Password Saat Ini" autocomplete="current-password" required />
                <x-input id="pwdNew" name="password" type="password" label="Password Baru" minlength="8" autocomplete="new-password" hint="Minimal 8 karakter, kombinasi huruf dan angka" required />
                <x-input id="pwdConfirm" name="password_confirmation" type="password" label="Konfirmasi Password Baru" minlength="8" autocomplete="new-password" required />

                <div class="flex items-center justify-between gap-3 pt-1">
                    <a href="{{ route('password.request') }}" class="text-xs font-medium text-[#FF6B77] hover:underline">Lupa password saat ini?</a>
                    <x-button id="pwdSaveBtn" type="submit">Ubah Password</x-button>
                </div>
            </form>
        </section>
    </div>
</div>
