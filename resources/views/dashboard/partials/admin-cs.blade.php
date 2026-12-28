<!-- TAB: ADMIN CUSTOMER SERVICE -->
<div id="panel-admin-cs" hidden class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-sk-text">Manajemen Tiket Customer Service (Admin)</h2>
            <p class="mt-0.5 text-xs text-sk-secondary">Tinjau tiket pengguna, ubah status, dan balas menggunakan teks, video, atau audio.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <select id="adminCsFilterStatus" class="sk-input w-auto min-w-[150px]" aria-label="Filter status tiket CS">
                <option value="">Semua status</option>
                <option value="open">Open</option>
                <option value="in_progress">Diproses</option>
                <option value="resolved">Selesai</option>
                <option value="closed">Ditutup</option>
            </select>
            <x-button id="adminCsRefreshBtn" variant="secondary" size="sm">Muat Ulang</x-button>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <section class="sk-card flex flex-col overflow-hidden lg:col-span-5">
            <div class="border-b border-sk-border px-4 py-3">
                <h3 class="text-sm font-semibold text-sk-text">Daftar Tiket Masuk</h3>
            </div>
            <div id="adminCsTicketList" class="max-h-[540px] flex-1 divide-y divide-sk-border overflow-y-auto"></div>
            <div id="adminCsTicketEmpty" hidden class="p-4">
                <x-empty-state title="Tidak ada tiket" description="Belum ada tiket Customer Service yang sesuai filter." />
            </div>
        </section>

        <section class="sk-card flex min-h-[520px] flex-col overflow-hidden lg:col-span-7">
            <div id="adminCsPlaceholder" class="flex flex-1 flex-col items-center justify-center p-8 text-center">
                <p class="text-sm font-semibold text-sk-text">Pilih tiket untuk menangani percakapan</p>
                <p class="mt-1 text-xs text-sk-secondary">Admin dapat membalas dengan teks, link video, voice note, atau audio.</p>
            </div>

            <div id="adminCsThreadWrap" hidden class="flex h-full flex-1 flex-col">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-sk-border bg-sk-elevated/40 px-4 py-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span id="adminCsCode" class="font-mono text-[11px] text-sk-muted"></span>
                            <span id="adminCsUserEmail" class="text-[11px] text-sk-secondary"></span>
                        </div>
                        <h3 id="adminCsSubject" class="truncate text-sm font-semibold text-sk-text"></h3>
                    </div>
                    <div class="flex items-center gap-2">
                        <select id="adminCsStatusSelect" class="sk-input w-auto py-1 text-xs" aria-label="Ubah status tiket">
                            <option value="open">Open</option>
                            <option value="in_progress">Diproses</option>
                            <option value="resolved">Selesai</option>
                            <option value="closed">Ditutup</option>
                        </select>
                        <x-button id="adminCsSaveStatusBtn" variant="secondary" size="sm">Simpan</x-button>
                    </div>
                </div>

                <div id="adminCsMessages" class="max-h-[400px] flex-1 space-y-3 overflow-y-auto bg-sk-bg/50 p-4"></div>

                <form id="adminCsReplyForm" class="space-y-2.5 border-t border-sk-border bg-sk-card p-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <select id="adminCsReplyType" class="sk-input w-auto py-1 text-xs">
                            <option value="text">Teks</option>
                            <option value="video_link">Link Video</option>
                            <option value="audio">Audio / Voice Note</option>
                        </select>
                        <input id="adminCsReplyVideo" type="url" hidden placeholder="https://www.youtube.com/watch?v=..." class="sk-input min-w-[200px] flex-1 text-xs">
                        <input id="adminCsReplyFile" type="file" hidden accept=".mp3,.wav,.ogg,.oga,.opus,.m4a,.aac,.flac,.webm,.3gp,audio/*" class="sk-input min-w-[200px] flex-1 text-xs">
                    </div>
                    <textarea id="adminCsReplyBody" rows="2" maxlength="2000" placeholder="Tulis balasan resmi tim Supportku..." class="sk-input resize-none text-sm"></textarea>
                    <div class="flex justify-end">
                        <x-button id="adminCsReplySubmitBtn" type="submit" size="sm">Kirim Balasan Admin</x-button>
                    </div>
                </form>
            </div>
        </section>
    </div>
</div>
