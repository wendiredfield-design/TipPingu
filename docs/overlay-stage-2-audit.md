# TipPingu Streaming Overlay — Tahap 2

## A. Kondisi repository sebelum perubahan

- Branch: `fix/audit-reverb-mobile-nav`
- HEAD: `c4c2b808041cacf65753e3a35245bf2ab7eea2e1` (`Merge pull request #2 from wendiredfield-design/fix/midtrans-payment-status`)
- Worktree sudah memiliki perubahan lokal Tahap 1 dan sebagian Tahap 2. Perubahan tersebut dipertahankan; tidak ada reset, commit, push, merge, deploy, atau perubahan `.env`.
- Setelah pekerjaan ini, perubahan terdiri dari 21 file terlacak yang dimodifikasi dan 3 file sumber baru, ditambah laporan ini.

## B. Temuan audit dan penyelesaian

Audit awal menemukan token UUID tersimpan tanpa hash, API dan kontrol pengaturan overlay belum lengkap, preview/test alert belum tuntas, konfigurasi tampilan belum tersedia, serta panduan aplikasi streaming membuat klaim dukungan yang belum diverifikasi. Payload publik juga menggunakan ID antrean internal.

Perubahan sekarang menyimpan hash SHA-256 untuk verifikasi dan ciphertext Laravel untuk menampilkan URL kepada pemilik. Token baru dibuat dari 32 byte acak; token lama berbentuk UUID tetap dapat digunakan sampai kreator meregenerasinya. Regenerasi mengganti token aktif. Payload publik memakai UUID publik antrean dan allowlist field tampilan.

## C. File yang berubah

**Backend dan event**

- `app/Events/DonationAlertDispatched.php`
- `app/Events/OverlayControlSkip.php`
- `app/Events/OverlayTestAlert.php` (baru)
- `app/Http/Controllers/CreatorController.php`
- `app/Http/Controllers/OverlayController.php`
- `app/Models/Creator.php`
- `app/Models/OverlayQueue.php`
- `database/migrations/2026_12_29_000010_add_overlay_settings_and_secure_tokens.php` (baru)
- `routes/api.php`
- `routes/web.php`

**Dashboard, overlay, dan panduan**

- `resources/js/echo.js`
- `resources/views/components/landing/interactive-preview.blade.php`
- `resources/views/components/landing/navbar.blade.php`
- `resources/views/components/sidebar.blade.php`
- `resources/views/dashboard.blade.php`
- `resources/views/dashboard/partials/profile-settings.blade.php`
- `resources/views/dashboard/partials/scripts.blade.php`
- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/guest.blade.php`
- `resources/views/overlay.blade.php`
- `resources/views/overlay-guide.blade.php` (baru)
- `resources/views/welcome.blade.php`

**Pengujian dan laporan**

- `tests/Feature/CreatorTest.php`
- `tests/Feature/OverlayAndRealtimeTest.php`
- `docs/overlay-stage-2-audit.md` (baru)

## D. Fitur yang diselesaikan

- Pengaturan pemilik untuk posisi, durasi, minimum donasi, tema, warna aksen, ukuran teks, nama/nominal/pesan, animasi, suara, dan volume, dengan validasi server.
- Dashboard overlay responsif yang memuat URL, salin URL, regenerasi token, preview, test alert, panduan, dan status koneksi.
- Test alert memakai event/cache khusus, tidak membuat donasi atau mengubah saldo/pendapatan.
- Polling hanya mengambil alert donasi berstatus `paid` yang memenuhi batas minimum; pengaturan dan ID publik digunakan overlay.
- Endpoint health minimal; cache privat/no-store; escaping tampilan menggunakan Blade; Echo/Reverb dan polling fallback tetap didukung.
- Test mencakup akses pemilik, isolasi kreator, migrasi URL UUID lama, rotasi token, allowlist payload, preview privat, validasi, test alert, polling, serta broadcast.
- Panduan terpisah menyebutkan batas bukti kompatibilitas dan menghapus klaim landing page yang belum diverifikasi.

## E. Belum selesai / batas cakupan

- Tidak ada pengujian runtime overlay langsung di OBS, Streamlabs, XSplit, TikTok LIVE Studio, PRISM, atau vMix. Kompatibilitas di panduan hanya menyatakan kemampuan sumber yang dibuktikan dokumentasi, bukan jaminan bahwa TipPingu sudah teruji.
- Belum ada pengujian migrasi di database staging/produksi atau verifikasi deployment Railway.
- Dukungan aktual bergantung versi aplikasi streaming, izin autoplay audio, browser engine, serta konfigurasi Reverb di lingkungan pengguna.
- Runtime produksi tidak dipin pada konfigurasi repository/deploy yang tersedia. `composer.json` meminta PHP `^8.4`; verifikasi terbaru memakai PHP 8.4.29 portable. Kecocokan dengan runtime Railway yang sebenarnya tetap perlu dikonfirmasi.

## F. Hasil verifikasi aktual

`composer.json` meminta PHP `^8.4`; `composer.lock` memasang Laravel `v12.78.0`. Karena repository/deploy tidak mem-pin versi PHP produksi, exact runtime Railway masih perlu dikonfirmasi. PHP 8.4.29 NTS x64 dipasang terpisah dari XAMPP di `C:\Users\Axioo\AppData\Local\Programs\PHP-8.4.29-portable` dari arsip resmi PHP Windows. SHA-256 arsip diverifikasi: `ed349675f2a8d34dd19867285465ee594e24157c4969c1fe7538366892f0eaa6`. `php.ini` portable mengaktifkan `mbstring`, `openssl`, `pdo_sqlite`, `sqlite3`, `pdo_mysql`, `curl`, `fileinfo`, dan `zip`; `bcmath` tersedia sebagai modul bawaan.

### Runtime PHP yang digunakan

Output asli `php -v`:

```text
PHP 8.4.29 (cli) (built: Dec 15 2026 21:31:14) (NTS Visual C++ 2022 x64)
Copyright (c) The PHP Group
Built by The PHP Group
Zend Engine v4.4.29, Copyright (c) Zend Technologies
```

Exit code: `0`. Pemeriksaan modul juga memastikan `mbstring`, `openssl`, `pdo_sqlite`, `sqlite3`, `bcmath`, dan `pdo_mysql` aktif. APP_KEY untuk Artisan dibuat sementara di environment proses; `.env`, XAMPP, kode aplikasi, vendor, dan manifest Composer tidak diubah oleh pemasangan portable.

### Reinstall framework

- Perintah: `composer reinstall laravel/framework --no-interaction`
- Exit code: `0`
- Composer menghapus dan memasang ulang `laravel/framework (v12.78.0)`; `package:discover` selesai. Shim session sementara tidak ada setelah reinstall.
- Reinstall ini dijalankan sebelum runtime portable disiapkan, dengan PHP 8.6.1; output berisi deprecation `spl_object_hash()` dari dependency.

### Full test suite — hasil final dengan PHP 8.4.29

- Perintah: `PHP 8.4.29 php artisan test`
- Exit code: `0`
- Ringkasan output asli: `Tests: 108 passed (695 assertions)`; durasi `30.49s`.

Sebagai konteks historis, run sebelumnya pada PHP 8.6.1 gagal di `Tests\Feature\AuthTest > creator can register and receives scoped expiring token`, dengan error bahwa `ArraySessionHandler` belum mengimplementasikan `create_sid()`. Kegagalan itu tidak terulang pada PHP 8.4.29 portable tanpa shim vendor.

### Kompilasi view — hasil final dengan PHP 8.4.29

- Perintah: `PHP 8.4.29 php artisan view:cache`
- Exit code: `0`
- Ringkasan output asli: `INFO Blade templates cached successfully.`

### Build frontend dan pemeriksaan lain

- `npm.cmd run build`: exit code `0`; Vite `v6.4.6`, 68 modules transformed, build selesai dalam 535 ms.
- PHP lint untuk 92 file, route list 65 route, sintaks JavaScript inline overlay/dashboard, dan `git diff --check` sebelumnya berhasil.
- Perbandingan baseline Tahap 1: **98 test / 621 assertions**; hasil terbaru **108 / 695**.

## G. Status aplikasi streaming berdasarkan dokumentasi

| Aplikasi | Bukti yang diperiksa | Status yang dinyatakan |
|---|---|---|
| OBS Studio | [Browser Source resmi](https://obsproject.com/kb/browser-source) | Browser Source URL dan transparansi terdokumentasi; TipPingu belum diuji langsung. |
| Streamlabs Desktop | [Panduan widget resmi Streamlabs](https://support.streamlabs.com/hc/en-us/articles/217615917-Adding-widgets-to-OBS-Xsplit) | URL browser eksternal di Streamlabs Desktop belum terverifikasi. |
| XSplit Broadcaster | Panduan Streamlabs di atas menyebut sumber Webpage URL; dokumentasi langsung XSplit belum berhasil diverifikasi. | Belum diverifikasi langsung dan TipPingu belum diuji. |
| TikTok LIVE Studio | [Dokumentasi sumber TikTok](https://www.tiktok.com/live/studio/help/article/Get-started-with-your-first-LIVE/Whats-a-source) | Sumber Link/pratinjau web disebutkan; overlay interaktif, transparansi, audio, dan real-time tidak terkonfirmasi. |
| PRISM Live Studio | [Daftar sumber PRISM](https://guide.prismlive.com/desktop-classic/guides/sources/add-source/using-add-source) dan [catatan stabilitas browser](https://guide.prismlive.com/desktop/guides/difference-with-classic/crashes-when-using-browser-features) | Web Page/Browser source terdokumentasi; PRISM mencatat potensi crash browser pada Desktop 6.0. TipPingu belum diuji. |
| vMix | [Web Browser input resmi](https://www.vmix.com/help24/WebBrowser.html) | Input browser URL dan transparansi terdokumentasi; TipPingu belum diuji langsung. |

## H. Risiko keamanan yang tersisa

- URL overlay adalah capability URL: siapa pun yang memilikinya dapat melihat alert yang memang dipublikasikan untuk overlay. Kreator harus merahasiakannya dan melakukan regenerasi bila bocor.
- Path URL dapat tercatat oleh access log infrastruktur atau riwayat browser. Respons halaman menetapkan `Referrer-Policy: no-referrer`, tetapi aplikasi tidak dapat menjamin kebijakan logging infrastruktur.
- Ciphertext token memerlukan `APP_KEY` tetap; rotasi key tanpa rencana re-enkripsi dapat membuat URL aktif tidak dapat dibaca.
- Payload tetap memuat nama/pesan/nominal yang dipilih untuk tampilan, dan signed URL media berumur pendek. Kreator perlu mengatur tampilan sesuai kebutuhan privasi.
- Tidak ditemukan bukti kebocoran email, nomor telepon, informasi pembayaran, atau token dashboard pada payload publik overlay yang diuji.

## I. Persiapan deployment Railway

1. Buat backup dan uji migration pada salinan database staging serta engine database yang sama dengan deployment.
2. Pastikan `APP_KEY` yang saat ini aktif dipertahankan. Jangan menggantinya; migration mengenkripsi token lama dengan key tersebut.
3. Jalankan migration hanya pada staging terlebih dahulu, verifikasi URL lama, dashboard, test alert, polling, dan rotasi token. Jangan gunakan `migrate:fresh`/`db:wipe`.
4. Verifikasi konfigurasi Reverb, antrean/broadcast, HTTPS, dan pembersihan URL capability pada log setelah deploy staging.
5. Full suite lokal telah lulus pada PHP 8.4.29 portable. Pastikan versi runtime Railway yang sebenarnya, lalu jalankan ulang smoke test di staging sebelum deployment.
6. Belum ada perubahan konfigurasi Railway dan belum ada migration/deployment yang dijalankan.

## J. Kesiapan project

**Full test dan Blade cache lulus dengan PHP 8.4.29 portable; siap untuk QA staging dengan prasyarat verifikasi migrasi dan runtime Railway.** Versi PHP produksi belum dipin di repository, sehingga kesesuaian runtime produksi harus dikonfirmasi sebelum deployment. Belum ada commit, push, merge PR #3, atau deployment. Patch ZIP hanya berisi file perubahan dan laporan; tidak berisi `vendor` atau output build.
