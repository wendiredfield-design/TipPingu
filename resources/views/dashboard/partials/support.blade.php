<!-- TAB: CUSTOMER SERVICE (User/Creator Multimedia Support) -->
<div id="panel-support" hidden class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-sk-text">Customer Service Multimedia</h2>
            <p class="mt-0.5 text-xs text-sk-secondary">Kirim pesan teks, link video, voice note, atau file audio/musik dengan aman ke tim Supportku.</p>
        </div>
        <x-button id="csNewTicketOpenBtn" size="sm">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Buat Tiket Baru
        </x-button>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <!-- Ticket List -->
        <section class="sk-card flex flex-col overflow-hidden lg:col-span-4">
            <div class="flex items-center justify-between border-b border-sk-border px-4 py-3">
                <h3 class="text-sm font-semibold text-sk-text">Tiket Saya</h3>
                <button type="button" id="csRefreshBtn" class="text-xs font-medium text-sk-secondary transition hover:text-sk-text">Muat Ulang</button>
            </div>
            <div id="csTicketList" class="max-h-[540px] flex-1 divide-y divide-sk-border overflow-y-auto"></div>
            <div id="csTicketEmpty" hidden class="p-4">
                <x-empty-state
                    title="Belum ada tiket bantuan"
                    description="Buat tiket baru untuk menghubungi tim Customer Service Supportku."
                />
            </div>
        </section>

        <!-- Chat Thread -->
        <section class="sk-card flex min-h-[520px] flex-col overflow-hidden lg:col-span-8">
            <div id="csThreadPlaceholder" class="flex flex-1 flex-col items-center justify-center p-8 text-center">
                <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl border border-sk-border bg-sk-elevated text-sk-red-bright">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                    </svg>
                </div>
                <p class="text-sm font-semibold text-sk-text">Pilih tiket untuk melihat percakapan</p>
                <p class="mt-1 max-w-xs text-xs text-sk-secondary">Klik salah satu tiket di sebelah kiri atau buat tiket baru.</p>
            </div>

            <div id="csThreadWrap" hidden class="flex h-full flex-1 flex-col">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sk-border bg-sk-elevated/40 px-4 py-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span id="csThreadCode" class="font-mono text-[11px] text-sk-muted"></span>
                            <span id="csThreadStatus"></span>
                        </div>
                        <h3 id="csThreadSubject" class="truncate text-sm font-semibold text-sk-text"></h3>
                    </div>
                    <span id="csThreadCategory" class="rounded-full border border-sk-border bg-sk-card px-2.5 py-0.5 text-[11px] capitalize text-sk-secondary"></span>
                </div>

                <!-- Messages -->
                <div id="csMessages" class="max-h-[420px] flex-1 space-y-3 overflow-y-auto bg-sk-bg/50 p-4"></div>

                <!-- Reply Composer -->
                <form id="csReplyForm" class="space-y-3 border-t border-sk-border bg-sk-card p-4">
                    <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Jenis balasan CS">
                        <button type="button" data-cs-reply-type="text" class="cs-reply-tab sk-btn sk-btn-primary px-2.5 py-1 text-xs">Teks</button>
                        <button type="button" data-cs-reply-type="video_link" class="cs-reply-tab sk-btn sk-btn-ghost px-2.5 py-1 text-xs">Link Video</button>
                        <button type="button" data-cs-reply-type="voice_note" class="cs-reply-tab sk-btn sk-btn-ghost px-2.5 py-1 text-xs">Voice Note</button>
                        <button type="button" data-cs-reply-type="audio" class="cs-reply-tab sk-btn sk-btn-ghost px-2.5 py-1 text-xs">Audio / Musik</button>
                    </div>

                    <div id="csReplyTextWrap">
                        <textarea id="csReplyBody" rows="2" maxlength="2000" placeholder="Tulis balasan atau keterangan tambahan..." class="sk-input resize-none text-sm"></textarea>
                    </div>

                    <div id="csReplyVideoWrap" hidden>
                        <input id="csReplyVideoUrl" type="url" maxlength="500" placeholder="https://www.youtube.com/watch?v=..." class="sk-input text-xs">
                    </div>

                    <div id="csReplyVnWrap" hidden class="space-y-2 rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="csVnStartBtn" class="sk-btn sk-btn-primary px-3 py-1.5 text-xs">Mulai Rekam</button>
                            <button type="button" id="csVnStopBtn" hidden class="sk-btn sk-btn-danger px-3 py-1.5 text-xs">Berhenti</button>
                            <label class="sk-btn sk-btn-secondary cursor-pointer px-3 py-1.5 text-xs">
                                Unggah File
                                <input id="csVnFile" type="file" accept=".mp3,.wav,.ogg,.oga,.opus,.m4a,.aac,.flac,.webm,.3gp,audio/*" class="sr-only">
                            </label>
                            <span id="csVnTimer" class="font-mono text-xs text-[#FF8A93]"></span>
                        </div>
                        <div id="csVnPreviewWrap" hidden class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span id="csVnMeta" class="truncate text-sk-secondary"></span>
                                <button type="button" id="csVnClearBtn" class="text-[#FF8A93] hover:underline">Hapus</button>
                            </div>
                            <audio id="csVnAudio" controls class="sk-audio"></audio>
                        </div>
                    </div>

                    <div id="csReplyAudioWrap" hidden class="space-y-2 rounded-xl border border-sk-border bg-sk-bg/70 p-3">
                        <input id="csReplyAudioFile" type="file" accept=".mp3,.wav,.ogg,.oga,.opus,.m4a,.aac,.flac,.webm,audio/*"
                               class="sk-input cursor-pointer text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-sk-red file:px-3 file:py-1 file:text-xs file:font-semibold file:text-sk-text">
                        <div id="csReplyAudioPreviewWrap" hidden class="space-y-1.5">
                            <p id="csReplyAudioMeta" class="text-xs text-sk-secondary"></p>
                            <audio id="csReplyAudioPlayer" controls class="sk-audio"></audio>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <x-button id="csReplySubmitBtn" type="submit" size="sm">Kirim Pesan</x-button>
                    </div>
                </form>
            </div>
        </section>
    </div>
</div>

<!-- Modal: Create New CS Ticket -->
<x-modal id="csNewTicketModal" title="Buat Tiket Customer Service" max-width="max-w-lg">
    <form id="csNewTicketForm" class="space-y-4">
        <x-input id="csNewSubject" name="subject" type="text" label="Subjek" minlength="3" maxlength="150" placeholder="Contoh: Kendala verifikasi pembayaran QRIS" required />

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="space-y-1.5">
                <label for="csNewCategory" class="block text-sm font-medium text-sk-secondary">Kategori</label>
                <select id="csNewCategory" name="category" class="sk-input">
                    <option value="umum">Umum</option>
                    <option value="pembayaran">Pembayaran</option>
                    <option value="payout">Payout</option>
                    <option value="teknis">Teknis / Overlay</option>
                    <option value="akun">Akun &amp; Keamanan</option>
                </select>
            </div>
            <div class="space-y-1.5">
                <label for="csNewPriority" class="block text-sm font-medium text-sk-secondary">Prioritas</label>
                <select id="csNewPriority" name="priority" class="sk-input">
                    <option value="normal">Normal</option>
                    <option value="low">Rendah</option>
                    <option value="high">Tinggi</option>
                </select>
            </div>
        </div>

        <div class="space-y-1.5">
            <label for="csNewType" class="block text-sm font-medium text-sk-secondary">Jenis Pesan Awal</label>
            <select id="csNewType" name="message_type" class="sk-input">
                <option value="text">Pesan Teks</option>
                <option value="video_link">Link Video</option>
                <option value="voice_note">Voice Note</option>
                <option value="audio">File Audio / Musik</option>
            </select>
        </div>

        <div class="space-y-1.5">
            <label for="csNewBody" class="block text-sm font-medium text-sk-secondary">Pesan / Keterangan</label>
            <textarea id="csNewBody" name="body" rows="3" maxlength="2000" placeholder="Jelaskan kendala atau pertanyaan Anda secara singkat..." class="sk-input resize-none"></textarea>
        </div>

        <div id="csNewVideoWrap" hidden class="space-y-1.5">
            <label for="csNewVideoUrl" class="block text-sm font-medium text-sk-secondary">Link Video</label>
            <input id="csNewVideoUrl" name="video_url" type="url" maxlength="500" placeholder="https://www.youtube.com/watch?v=..." class="sk-input text-xs">
        </div>

        <div id="csNewAudioWrap" hidden class="space-y-1.5">
            <label for="csNewAudioFile" class="block text-sm font-medium text-sk-secondary">File Audio / Voice Note (maks 10 MB)</label>
            <input id="csNewAudioFile" name="audio_file" type="file" accept=".mp3,.wav,.ogg,.oga,.opus,.m4a,.aac,.flac,.webm,.3gp,audio/*"
                   class="sk-input cursor-pointer text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-sk-red file:px-3 file:py-1 file:text-xs file:font-semibold file:text-sk-text">
        </div>

        <x-turnstile action="support_ticket" id="turnstile-support-ticket" />
    </form>
    <x-slot:footer>
        <x-button type="button" variant="secondary" data-sk-modal-close>Batal</x-button>
        <x-button id="csNewSubmitBtn" type="submit" form="csNewTicketForm">Kirim Tiket</x-button>
    </x-slot:footer>
</x-modal>
