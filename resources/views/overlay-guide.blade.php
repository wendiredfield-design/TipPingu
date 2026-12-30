@component('layouts.app', [
    'title' => 'Panduan Overlay Streaming — TipPingu',
    'pageTitle' => 'Panduan Overlay Streaming',
    'active' => 'overlay',
])
    <div class="mx-auto max-w-4xl space-y-6">
        <section class="sk-card space-y-3 p-5 sm:p-7">
            <x-badge variant="primary" size="xs">Browser overlay</x-badge>
            <h1 class="text-2xl font-bold tracking-tight text-sk-text">Pasang TipPingu di aplikasi streaming</h1>
            <p class="text-sm leading-relaxed text-sk-secondary">
                Overlay TipPingu adalah halaman web transparan. Tambahkan URL rahasia dari Dashboard hanya pada aplikasi yang menyediakan sumber browser atau URL web. Ketersediaan sumber tersebut tidak berarti setiap fitur overlay TipPingu telah diuji di semua versi aplikasi.
            </p>
            <ol class="list-decimal space-y-2 pl-5 text-sm leading-relaxed text-sk-secondary">
                <li>Di Dashboard, buka Streaming Overlay dan salin 3 URL terpisah sesuai kebutuhan: <strong>Alert Teks</strong> (<span class="font-mono text-sk-text">/overlay/{token}</span>), <strong>Mediashare</strong> (<span class="font-mono text-sk-text">/overlay/{token}/mediashare</span>), dan <strong>Musik YouTube</strong> (<span class="font-mono text-sk-text">/overlay/{token}/music</span>).</li>
                <li>Di aplikasi streaming, tambahkan sumber Browser / Web Page / Web Browser terpisah untuk masing-masing URL agar posisi teks, video mediashare, dan musik YouTube bisa diatur bebas.</li>
                <li>Kirim Test Alert dari Dashboard, lalu pastikan alert tampil dan audionya bekerja sebelum siaran.</li>
                <li>Jangan membagikan ketiga URL overlay. Jika URL tersebar, gunakan Ganti Token; seluruh URL lama akan langsung berhenti berfungsi.</li>
            </ol>
            <p class="rounded-xl border border-sk-pending/40 bg-sk-pending/10 p-3 text-xs leading-relaxed text-[#FDE047]">
                URL overlay berfungsi seperti kata sandi tampilan. TipPingu tidak meminta stream key untuk pemasangan ini.
            </p>
        </section>

        <section class="sk-card space-y-4 p-5 sm:p-7">
            <h2 class="text-lg font-semibold text-sk-text">Status berdasarkan dokumentasi resmi</h2>
            <div class="space-y-4">
                <article class="border-b border-sk-border pb-4">
                    <h3 class="font-semibold text-sk-text">OBS Studio — Browser Source terdokumentasi</h3>
                    <p class="mt-1 text-sm text-sk-secondary">Dokumentasi OBS menjelaskan sumber browser berbasis Chromium yang memuat URL, ukuran viewport, FPS, dan latar transparan. Tambahkan Browser Source, tempel URL TipPingu, lalu atur lebar dan tinggi sesuai kanvas. Pemasangan TipPingu belum diuji pada setiap versi OBS.</p>
                    <a href="https://obsproject.com/kb/browser-source" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block text-sm text-[#FF8A93] hover:underline">Dokumentasi Browser Source OBS</a>
                </article>

                <article class="border-b border-sk-border pb-4">
                    <h3 class="font-semibold text-sk-text">Streamlabs Desktop — belum terverifikasi untuk URL eksternal</h3>
                    <p class="mt-1 text-sm text-sk-secondary">Panduan resmi Streamlabs yang ditemukan menjelaskan widget Streamlabs di OBS dan XSplit, tetapi tidak memverifikasi bahwa semua versi Streamlabs Desktop menerima Browser Source URL eksternal. Jika aplikasi Anda menyediakan sumber tersebut, Anda dapat mencoba URL TipPingu dan menguji hasilnya; ini bukan jaminan dukungan.</p>
                    <a href="https://support.streamlabs.com/hc/en-us/articles/217615917-Adding-widgets-to-OBS-Xsplit" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block text-sm text-[#FF8A93] hover:underline">Panduan widget resmi Streamlabs</a>
                </article>

                <article class="border-b border-sk-border pb-4">
                    <h3 class="font-semibold text-sk-text">XSplit Broadcaster — Webpage URL disebut dalam panduan Streamlabs</h3>
                    <p class="mt-1 text-sm text-sk-secondary">Panduan resmi Streamlabs menyebut XSplit Broadcaster dapat menambahkan sumber Webpage URL untuk widget. Dokumentasi XSplit langsung untuk langkah URL tidak berhasil diverifikasi saat panduan ini disusun; kompatibilitas overlay TipPingu tetap belum diuji.</p>
                    <a href="https://support.streamlabs.com/hc/en-us/articles/217615917-Adding-widgets-to-OBS-Xsplit" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block text-sm text-[#FF8A93] hover:underline">Referensi sumber Webpage URL oleh Streamlabs</a>
                </article>

                <article class="border-b border-sk-border pb-4">
                    <h3 class="font-semibold text-sk-text">TikTok LIVE Studio — sumber Link bukan Browser Source yang terverifikasi</h3>
                    <p class="mt-1 text-sm text-sk-secondary">Panduan TikTok mendokumentasikan sumber Link untuk menampilkan pratinjau halaman web, tetapi tidak mengonfirmasi overlay web interaktif, transparansi, audio, atau koneksi real-time. Karena itu TipPingu tidak mengklaim dukungan overlay TikTok LIVE Studio.</p>
                    <a href="https://www.tiktok.com/live/studio/help/article/Get-started-with-your-first-LIVE/Whats-a-source" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block text-sm text-[#FF8A93] hover:underline">Dokumentasi sumber TikTok LIVE Studio</a>
                </article>

                <article class="border-b border-sk-border pb-4">
                    <h3 class="font-semibold text-sk-text">PRISM Live Studio — Web Page / Browser source terdokumentasi</h3>
                    <p class="mt-1 text-sm text-sk-secondary">Dokumentasi PRISM mencantumkan sumber Web Page dan menyebut Browser source untuk menampilkan halaman. PRISM juga mencatat potensi crash pada fitur browser di versi Desktop 6.0; lakukan uji coba lebih dulu dan laporkan masalah ke dukungan PRISM. URL panduan yang lama mungkin sudah dipindahkan.</p>
                    <a href="https://guide.prismlive.com/desktop-classic/guides/sources/add-source/using-add-source" target="_blank" rel="noopener noreferrer" class="mr-3 mt-2 inline-block text-sm text-[#FF8A93] hover:underline">Daftar sumber PRISM</a>
                    <a href="https://guide.prismlive.com/desktop/guides/difference-with-classic/crashes-when-using-browser-features" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block text-sm text-[#FF8A93] hover:underline">Catatan stabilitas browser PRISM</a>
                </article>

                <article>
                    <h3 class="font-semibold text-sk-text">vMix — Web Browser input terdokumentasi</h3>
                    <p class="mt-1 text-sm text-sk-secondary">Panduan vMix menjelaskan input Web Browser untuk URL halaman web, dukungan latar transparan, dan pengaturan ukuran. Tambahkan input tersebut, tempel URL, lalu sesuaikan ukuran/posisi. Overlay TipPingu belum diuji pada setiap versi vMix.</p>
                    <a href="https://www.vmix.com/help24/WebBrowser.html" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block text-sm text-[#FF8A93] hover:underline">Dokumentasi Web Browser vMix</a>
                </article>
            </div>
        </section>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('dashboard') }}" class="sk-btn sk-btn-primary">Kembali ke Dashboard</a>
        </div>
    </div>
@endcomponent
