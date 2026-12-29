@component('layouts.guest', [
    'title' => 'Forum Pelaporan Bug & Feedback — TipPingu',
    'description' => 'Laporkan bug, kendala pembayaran Midtrans, masalah OBS Overlay, atau kirim saran fitur di Forum Komunitas TipPingu.',
])
    <x-landing.navbar />

    <main class="mx-auto w-full max-w-[1440px] px-4 py-10 sm:px-8 sm:py-14 lg:px-12">
        <!-- Header -->
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-sk-border pb-8">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-sk-red-bright/40 bg-sk-red/16 px-3 py-1 text-[11px] font-semibold tracking-wider text-[#FF8A93] uppercase">
                    Komunitas &amp; Pelaporan
                </span>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-sk-text sm:text-4xl">
                    Forum Pelaporan Bug &amp; <span class="sk-gradient-text">Saran Fitur</span>
                </h1>
                <p class="mt-2 text-sm leading-relaxed text-sk-secondary sm:text-base">
                    Temukan bug tampilan, kendala Midtrans, masalah OBS Overlay, atau punya ide fitur baru? Laporkan di sini agar dapat dipantau bersama oleh komunitas dan tim Admin TipPingu.
                </p>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <a href="{{ url('/support') }}" class="sk-btn sk-btn-secondary px-4 py-2.5 text-sm">
                    Customer Service Privat
                </a>
                <button type="button" id="tpOpenBugModalBtn" class="sk-btn sk-btn-primary px-5 py-2.5 text-sm">
                    + Buat Laporan Baru
                </button>
            </div>
        </div>

        <!-- Flash Messages -->
        @if (session('status'))
            <div role="status" class="mt-6 rounded-xl border border-emerald-500/40 bg-emerald-500/12 px-4 py-3 text-sm text-emerald-300">
                {{ session('status') }}
            </div>
        @endif
        @if (session('error'))
            <div role="alert" class="mt-6 rounded-xl border border-sk-danger/45 bg-sk-red/18 px-4 py-3 text-sm text-[#FF8A93]">
                {{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-xl border border-sk-danger/45 bg-sk-red/18 px-4 py-3 text-sm text-[#FF8A93]">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (! $tableReady)
            <div class="mt-6 rounded-2xl border border-sk-pending/40 bg-[#1B170A] p-5 text-sm text-[#FDE047]">
                <p class="font-semibold">Database Forum Belum Dimigrasi</p>
                <p class="mt-1 text-xs text-sk-secondary">
                    Jalankan perintah <code class="rounded bg-black/50 px-1.5 py-0.5 text-sk-text">php artisan migrate</code> pada folder <code class="rounded bg-black/50 px-1.5 py-0.5 text-sk-text">donasi/</code> untuk mengaktifkan penyimpanan forum pelaporan bug secara penuh.
                </p>
            </div>
        @endif

        <!-- Quick Stats -->
        <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="sk-card p-4">
                <p class="text-xs font-medium text-sk-muted">Total Laporan Publik</p>
                <p class="mt-1 text-2xl font-bold text-sk-text">{{ number_format($counts['total']) }}</p>
            </div>
            <div class="sk-card p-4">
                <p class="text-xs font-medium text-sk-muted">Status Terbuka</p>
                <p class="mt-1 text-2xl font-bold text-[#FDE047]">{{ number_format($counts['open']) }}</p>
            </div>
            <div class="sk-card p-4">
                <p class="text-xs font-medium text-sk-muted">Sedang Ditinjau</p>
                <p class="mt-1 text-2xl font-bold text-[#FF8A93]">{{ number_format($counts['reviewing']) }}</p>
            </div>
            <div class="sk-card p-4">
                <p class="text-xs font-medium text-sk-muted">Selesai Diperbaiki</p>
                <p class="mt-1 text-2xl font-bold text-emerald-400">{{ number_format($counts['resolved']) }}</p>
            </div>
        </div>

        <!-- Filters -->
        <form method="GET" action="{{ route('forum.index') }}" class="sk-card mt-6 grid grid-cols-1 gap-3 p-4 md:grid-cols-12">
            <div class="md:col-span-5">
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari judul bug, kode laporan, atau kata kunci..." class="sk-input">
            </div>
            <div class="md:col-span-3">
                <select name="category" class="sk-input">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $k => $label)
                        <option value="{{ $k }}" @selected($filters['category'] === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="status" class="sk-input">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $k => $label)
                        <option value="{{ $k }}" @selected($filters['status'] === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2 md:col-span-2">
                <button type="submit" class="sk-btn sk-btn-primary w-full py-2.5 text-sm">Filter</button>
                @if ($filters['q'] !== '' || $filters['category'] !== '' || $filters['status'] !== '')
                    <a href="{{ route('forum.index') }}" class="sk-btn sk-btn-secondary px-3 py-2.5 text-xs">Reset</a>
                @endif
            </div>
        </form>

        <!-- Main Forum Grid -->
        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Report List -->
            <div class="space-y-3 lg:col-span-7">
                @if ($tableReady && $reports->count() > 0)
                    @foreach ($reports as $item)
                        @php
                            $isSelected = $selectedReport && $selectedReport->report_code === $item->report_code;
                            $statusStyle = match ($item->status) {
                                'resolved' => 'border-emerald-500/40 bg-emerald-500/12 text-emerald-300',
                                'reviewing' => 'border-sk-red-bright/45 bg-sk-red/18 text-[#FF8A93]',
                                'closed' => 'border-sk-border bg-sk-elevated text-sk-secondary',
                                default => 'border-sk-pending/40 bg-sk-pending/12 text-[#FDE047]',
                            };
                        @endphp
                        <a
                            href="{{ route('forum.index', array_merge($filters, ['report' => $item->report_code])) }}"
                            class="sk-card-interactive block p-5 {{ $isSelected ? 'border-sk-red-bright/70 bg-[#1B1213]' : '' }}"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-mono text-sk-muted">{{ $item->report_code }}</span>
                                    <span class="rounded-full border border-sk-border bg-sk-bg px-2.5 py-0.5 text-[11px] font-medium text-sk-secondary">
                                        {{ $categories[$item->category] ?? $item->category }}
                                    </span>
                                    <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $statusStyle }}">
                                        {{ $statuses[$item->status] ?? $item->status }}
                                    </span>
                                </div>
                                <span class="text-xs text-sk-muted">{{ $item->replies_count }} balasan</span>
                            </div>

                            <h2 class="mt-2.5 text-base font-bold text-sk-text">{{ $item->title }}</h2>
                            <p class="mt-1 line-clamp-2 text-sm text-sk-secondary">{{ $item->description }}</p>

                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-sk-muted">
                                <span>Oleh <strong class="font-medium text-sk-text">{{ $item->reporter_name }}</strong></span>
                                <span>{{ $item->created_at?->diffForHumans() }}</span>
                            </div>
                        </a>
                    @endforeach

                    <div class="pt-2">
                        {{ $reports->links() }}
                    </div>
                @else
                    <div class="sk-card p-8">
                        <x-empty-state
                            title="Belum ada laporan bug di forum"
                            description="Jadilah yang pertama melaporkan kendala, bug tampilan, atau mengusulkan fitur baru untuk TipPingu."
                        />
                        <div class="mt-4 flex justify-center">
                            <button type="button" data-tp-open-bug-modal class="sk-btn sk-btn-primary px-5 py-2.5 text-sm">
                                Buat Laporan Pertama
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Thread Detail / Reply Column -->
            <div class="lg:col-span-5">
                @if ($selectedReport)
                    <div class="sk-card sticky top-24 space-y-5 p-6">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono text-xs text-sk-muted">{{ $selectedReport->report_code }}</span>
                                <span class="rounded-full border border-sk-red-bright/45 bg-sk-red/18 px-2.5 py-0.5 text-[11px] font-semibold text-[#FF8A93]">
                                    {{ $categories[$selectedReport->category] ?? $selectedReport->category }}
                                </span>
                            </div>
                            <h2 class="mt-2 text-xl font-bold text-sk-text">{{ $selectedReport->title }}</h2>
                            <p class="mt-1 text-xs text-sk-muted">
                                Dilaporkan oleh <strong class="text-sk-text">{{ $selectedReport->reporter_name }}</strong> • {{ $selectedReport->created_at?->format('d M Y, H:i') }}
                                • Prioritas: <span class="capitalize text-sk-secondary">{{ $severities[$selectedReport->severity] ?? $selectedReport->severity }}</span>
                            </p>
                        </div>

                        <div class="rounded-xl border border-sk-border bg-sk-bg/80 p-4 text-sm leading-relaxed whitespace-pre-line text-sk-text">{{ $selectedReport->description }}</div>

                        @if ($selectedReport->page_url)
                            <p class="text-xs text-sk-muted">Lokasi halaman: <span class="font-mono text-sk-secondary">{{ $selectedReport->page_url }}</span></p>
                        @endif

                        <!-- Replies -->
                        <div class="space-y-3 border-t border-sk-border pt-4">
                            <h3 class="text-sm font-semibold text-sk-text">Diskusi &amp; Tanggapan ({{ $selectedReport->replies->count() }})</h3>
                            @forelse ($selectedReport->replies as $reply)
                                <div class="rounded-xl border {{ $reply->author_role === 'admin' ? 'border-sk-red-bright/50 bg-[#210D0F]' : 'border-sk-border bg-sk-bg/60' }} p-3.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span class="font-semibold text-sk-text">
                                            {{ $reply->author_name }}
                                            @if ($reply->author_role === 'admin')
                                                <span class="ml-1.5 rounded-full border border-sk-red-bright/50 bg-sk-red/30 px-2 py-0.5 text-[10px] text-[#FF8A93]">Admin TipPingu</span>
                                            @elseif ($reply->author_role === 'creator')
                                                <span class="ml-1.5 rounded-full border border-emerald-500/40 bg-emerald-500/15 px-2 py-0.5 text-[10px] text-emerald-300">Kreator</span>
                                            @endif
                                        </span>
                                        <span class="text-sk-muted">{{ $reply->created_at?->diffForHumans() }}</span>
                                    </div>
                                    <p class="mt-2 whitespace-pre-line text-sm text-sk-secondary">{{ $reply->body }}</p>
                                </div>
                            @empty
                                <p class="text-xs text-sk-muted">Belum ada tanggapan. Tambahkan informasi tambahan atau solusi di bawah.</p>
                            @endforelse
                        </div>

                        <!-- Reply Form -->
                        <form method="POST" action="{{ route('forum.reply', ['code' => $selectedReport->report_code]) }}" class="space-y-3 border-t border-sk-border pt-4">
                            @csrf
                            <input type="text" name="author_name" required maxlength="80" value="{{ old('author_name', auth()->user()?->name) }}" placeholder="Nama Anda" class="sk-input text-sm">
                            <textarea name="body" required rows="3" maxlength="2000" placeholder="Tulis balasan, langkah reproduksi tambahan, atau konfirmasi..." class="sk-input resize-none text-sm"></textarea>
                            <button type="submit" class="sk-btn sk-btn-primary w-full py-2.5 text-sm">Kirim Balasan</button>
                        </form>
                    </div>
                @else
                    <div class="sk-card sticky top-24 space-y-4 p-6">
                        <h2 class="text-base font-bold text-sk-text">Panduan Pelaporan yang Efektif</h2>
                        <ul class="space-y-2.5 text-xs leading-relaxed text-sk-secondary">
                            <li class="flex gap-2.5"><span class="text-[#FF8A93]">1.</span> Tulis judul singkat yang menggambarkan bug atau saran.</li>
                            <li class="flex gap-2.5"><span class="text-[#FF8A93]">2.</span> Sebutkan browser/perangkat (misal Chrome Desktop, Firefox, Android).</li>
                            <li class="flex gap-2.5"><span class="text-[#FF8A93]">3.</span> Jangan pernah membagikan password, API key, atau data pribadi sensitif di forum publik.</li>
                            <li class="flex gap-2.5"><span class="text-[#FF8A93]">4.</span> Untuk kendala pembayaran pribadi atau akun, gunakan <a href="{{ url('/support') }}" class="font-semibold text-[#FF8A93] underline">Customer Service Privat</a>.</li>
                        </ul>
                        <div class="border-t border-sk-border pt-4">
                            <p class="text-xs font-semibold text-sk-text">Kirim Laporan Privat ke Admin</p>
                            <p class="mt-1 text-xs text-sk-secondary">Laporan ini tidak tampil di forum publik.</p>
                            <a href="{{ url('/#kontak-admin') }}" class="sk-btn sk-btn-secondary mt-3 w-full py-2 text-xs">Buka Form Hubungi Admin</a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </main>

    <!-- Create Bug Report Modal -->
    <x-modal id="tpBugReportModal" title="Buat Laporan Bug / Saran Baru" max-width="max-w-xl">
        <form id="tpBugReportForm" method="POST" action="{{ route('forum.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-input name="reporter_name" type="text" label="Nama Pelapor" :value="old('reporter_name', auth()->user()?->name)" minlength="2" maxlength="80" required />
                <x-input name="reporter_email" type="email" label="Email (Opsional)" :value="old('reporter_email', auth()->user()?->email)" maxlength="160" hint="Tidak ditampilkan ke publik" />
            </div>

            <x-input name="title" type="text" label="Judul Laporan" :value="old('title')" minlength="4" maxlength="160" placeholder="Contoh: Tombol menu ganda pada desktop Chrome" required />

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <label for="bugCat" class="block text-sm font-medium text-sk-secondary">Kategori</label>
                    <select id="bugCat" name="category" class="sk-input">
                        @foreach ($categories as $k => $label)
                            <option value="{{ $k }}" @selected(old('category') === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label for="bugSev" class="block text-sm font-medium text-sk-secondary">Tingkat Dampak</label>
                    <select id="bugSev" name="severity" class="sk-input">
                        @foreach ($severities as $k => $label)
                            <option value="{{ $k }}" @selected(old('severity', 'normal') === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <x-input name="page_url" type="text" label="URL / Bagian Halaman (Opsional)" :value="old('page_url')" maxlength="255" placeholder="Contoh: /dashboard tab Profil atau /#obs-overlay" />

            <div class="space-y-1.5">
                <label for="bugDesc" class="block text-sm font-medium text-sk-secondary">Deskripsi &amp; Langkah Reproduksi</label>
                <textarea id="bugDesc" name="description" rows="4" minlength="10" maxlength="3000" required placeholder="Jelaskan masalah yang terjadi, browser yang dipakai, dan hasil yang diharapkan..." class="sk-input resize-none">{{ old('description') }}</textarea>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="sk-btn sk-btn-secondary px-4 py-2 text-sm" data-tp-bug-close>Batal</button>
            <button type="submit" form="tpBugReportForm" class="sk-btn sk-btn-primary px-5 py-2 text-sm">Kirim ke Forum</button>
        </x-slot:footer>
    </x-modal>

    @push('scripts')
        <script>
            (() => {
                const modal = document.getElementById('tpBugReportModal');
                const openModal = () => {
                    if (!modal) return;
                    modal.hidden = false;
                    document.body.classList.add('overflow-hidden');
                };
                const closeModal = () => {
                    if (!modal) return;
                    modal.hidden = true;
                    document.body.classList.remove('overflow-hidden');
                };
                document.getElementById('tpOpenBugModalBtn')?.addEventListener('click', openModal);
                document.querySelectorAll('[data-tp-open-bug-modal]').forEach((b) => b.addEventListener('click', openModal));
                modal?.querySelectorAll('[data-sk-modal-close], [data-tp-bug-close]').forEach((b) => b.addEventListener('click', closeModal));

                // Mobile menu
                const menuBtn = document.getElementById('sk-landing-menu-btn');
                const mobileMenu = document.getElementById('sk-landing-mobile-menu');
                const iconOpen = document.getElementById('tp-menu-icon-open');
                const iconClose = document.getElementById('tp-menu-icon-close');
                menuBtn?.addEventListener('click', () => {
                    const open = mobileMenu.hidden;
                    mobileMenu.hidden = !open;
                    menuBtn.setAttribute('aria-expanded', String(open));
                    iconOpen?.classList.toggle('hidden', open);
                    iconClose?.classList.toggle('hidden', !open);
                });
            })();
        </script>
    @endpush
@endcomponent
