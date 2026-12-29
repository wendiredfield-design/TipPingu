# Persiapan STAGING TipPingu di Railway

Dokumen ini menyiapkan konfigurasi lokal untuk project `just-light` dan
Empty Environment bernama `staging`. Dokumen ini bukan bukti bahwa environment
atau resource Railway sudah dibuat. Tidak ada resource, variable Railway,
database persisten, backup, deployment, maupun migration Railway yang diubah
atau dijalankan. Feature test hanya memakai SQLite `:memory:` yang terisolasi.

## Arsitektur yang disetujui

- Satu Empty Environment `staging` di project `just-light`.
- Satu service MySQL baru dan satu volume data khusus STAGING.
- Tidak membuat Redis. Queue, cache, dan session memakai MySQL STAGING.
- Empat service aplikasi terpisah: web, worker, scheduler tunggal, dan Reverb.
- Satu Railway Volume media STAGING, terpasang hanya pada service web.
- Midtrans Sandbox; email menggunakan `log`.
- Auto-deploy nonaktif selama persiapan; migration manual setelah persetujuan
  terpisah. Seeder tidak dijalankan.

Jangan menyalin shared variables dari `production`. Pastikan setiap reference
service hanya menunjuk resource pada environment `staging`.

## Persiapan builder dan migrasi

Repository mensyaratkan PHP `^8.4`; `PHP_VERSION=8.4` pada
[staging.env.example](./staging.env.example) disiapkan sebagai petunjuk versi
Railpack, bukan bukti builder sudah memilih versi tersebut. Pastikan builder
yang dipilih mendukung konfigurasi itu dan cocokkan PHP yang tercetak pada
build log. Jika builder bukan Railpack, periksa cara pinning PHP menurut builder
tersebut sebelum deploy.

Pencegahan migration otomatis:

1. Hook `post-create-project-cmd` Composer tidak lagi menjalankan migration.
   `composer install` juga tidak memanggil migration dari script repository.
2. Jika builder yang terkonfirmasi adalah Railpack, set
   `RAILPACK_SKIP_MIGRATIONS=true` pada setiap service aplikasi yang menjalankan
   build/start Laravel.
3. Repository ini tidak mendefinisikan Dockerfile, entrypoint, atau Railway
   start script untuk menjalankan migration. Tetap periksa command build/start
   aktual di Railway; jangan menganggap builder atau script aktif tanpa bukti.
4. Cari output build/start dan pastikan tidak ada `artisan migrate` yang
   berjalan. Migration hanya boleh dijalankan manual setelah backup STAGING
   berhasil dan persetujuan terpisah diberikan.

Manual migration command untuk tahap yang memerlukan persetujuan:

```text
php artisan migrate --force
```

Jangan gunakan `migrate:fresh`, `db:wipe`, atau seeder.

## Service dan proses

| Service | Start command / konfigurasi | Catatan |
| --- | --- | --- |
| Web | Gunakan runtime/start command yang dihasilkan builder setelah builder dan port terverifikasi. Repository tidak menetapkan web server Railway. | Proses harus bind ke `0.0.0.0` dan port yang dirutekan Railway; health endpoint aplikasi adalah `/up`. Jangan mengasumsikan command Railpack sebelum melihat build plan. |
| Worker | `php artisan queue:work database --tries=5 --timeout=30` | Satu worker service, `QUEUE_CONNECTION=database`; jalankan setelah schema STAGING dimigrasikan manual. |
| Scheduler | `php artisan schedule:work` | Tepat satu replica. Jangan jalankan scheduler kedua di web/supervisor. |
| Reverb | `php artisan reverb:start --host=0.0.0.0 --port=8080` | Public domain diarahkan ke port 8080; periksa port target Railway sebelum mengaktifkan domain. |
| MySQL | Service database Railway khusus STAGING | Tidak memakai service, volume, atau credential MySQL production. |

`deploy/supervisor.conf` memakai `queue:work` tanpa menentukan driver sehingga
mengikuti `QUEUE_CONNECTION`: STAGING memakai database dan deployment yang
secara eksplisit memilih Redis tetap dapat memakai konfigurasi Redis. File
Supervisor yang ada juga menjalankan scheduler dan Reverb; jangan gunakan
konfigurasi gabungan itu untuk service Railway terpisah. Sebelum konfigurasi
Supervisor ini diterapkan di luar STAGING, verifikasi bahwa environment yang
memerlukan Redis menetapkan `QUEUE_CONNECTION=redis`; sebelumnya command
Supervisor memaksa Redis walau variable tersebut tidak ada. Tidak ada variable
production yang diperiksa atau diubah dalam persiapan lokal ini.

### Variabel dan pemisahan per service

Gunakan [staging.env.example](./staging.env.example) sebagai daftar nama,
bukan untuk menyalin satu set variable ke semua service.

- **Web, worker, scheduler:** `APP_ENV`, `APP_DEBUG`, `APP_KEY`, `APP_URL`,
  `LOG_CHANNEL`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`,
  `DB_USERNAME`, `DB_PASSWORD`, `QUEUE_CONNECTION`, `CACHE_STORE`,
  `SESSION_DRIVER`, `QUEUE_FAILED_DRIVER`, `BROADCAST_CONNECTION`,
  `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME`, `REVERB_APP_ID`,
  `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `MIDTRANS_IS_PRODUCTION`,
  `MIDTRANS_BASE_URL`, `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`,
  `MAIL_MAILER`, `FILESYSTEM_DISK`, `MEDIA_STORAGE_DISK`, dan
  `RAILPACK_SKIP_MIGRATIONS` jika Railpack.
- **Web build:** semua variable di atas yang diperlukan web, ditambah
  `VITE_REVERB_APP_KEY`, `VITE_REVERB_HOST`, `VITE_REVERB_PORT`, dan
  `VITE_REVERB_SCHEME`. Variable `VITE_*` harus sudah tersedia sebelum build
  Vite; perubahan setelah build memerlukan build ulang.
- **Scheduler:** variable aplikasi dan database yang sama. Scheduler hanya
  satu replica.
- **Reverb:** `APP_ENV`, `APP_DEBUG`, `APP_KEY`, `LOG_CHANNEL`,
  `REVERB_SERVER_HOST`, `REVERB_SERVER_PORT`, `REVERB_HOST`, `REVERB_PORT`,
  `REVERB_SCHEME`, dan `REVERB_APP_ID`/`REVERB_APP_KEY`/`REVERB_APP_SECRET`.
  Samakan tiga variable kredensial Reverb dengan aplikasi STAGING saja.
- **MySQL:** kredensial service dibuat oleh Railway; referensikan hanya dari
  environment `staging`. Jangan salin nilai ke dokumen atau chat.

Semua service Laravel STAGING memakai `APP_KEY` STAGING yang sama satu sama
lain dan berbeda dari production. `APP_URL` menunjuk domain web STAGING.
`DB_URL` harus tidak diset; jika ada dari variable bersama/inherited, hapus.
Jangan membuat Redis variable atau service pada tahap ini.

Untuk koneksi Reverb server-side, `REVERB_HOST` adalah host private service
Reverb STAGING dan `REVERB_PORT` adalah port internal yang sama dengan port
service. Untuk browser, `VITE_REVERB_HOST` adalah hostname public Reverb
STAGING tanpa skema, dengan port `443` dan skema `https`. Jangan gunakan
hostname/credential Reverb production.

`REVERB_ALLOWED_ORIGINS` menerima hostname/IP dipisahkan koma, tanpa skema,
port, path, atau wildcard. Default kode mengambil hostname dari `APP_URL`,
sehingga origin canonical STAGING dibatasi tanpa konfigurasi tambahan.
Tambahkan hostname STAGING lain secara eksplisit bila browser memang memuat
aplikasi dari host tambahan. Reverb v1.15 mencocokkan host dari header Origin
dan mendukung pola wildcard; konfigurasi aplikasi menolak wildcard.
Pemeriksaan bawaan Reverb hanya membandingkan hostname: skema dan port pada
Origin masuk tidak diperiksa. Parser menolak skema/port pada daftar konfigurasi,
tetapi pembatasan skema/port secara runtime memerlukan pemeriksaan handshake
atau proxy tambahan dan belum diterapkan di repository ini.

## Media dan persistensi

Kode menyimpan media pada disk `MEDIA_STORAGE_DISK` (default `local`) dan
controller mengirim file menggunakan path lokal dari disk. Root disk lokal
di konfigurasi Laravel adalah `storage/app/private`; volume harus dipasang
pada path absolut hasil `storage_path('app/private')` di runtime container,
bukan pada path tebakan seperti `/app` atau `/var/www`.

Path absolut itu harus dikonfirmasi dari service web yang benar sebelum
mount. Railway Volume media hanya untuk STAGING dan hanya pada web service;
jangan pasang volume production atau gunakan media storage S3 tanpa perubahan
kode karena controller menggunakan `disk()->path()` dan
`response()->file()`. Tanpa mount, media lokal dapat hilang saat deployment
atau container dibuat ulang. Database metadata media dan file harus dipulihkan
bersama agar konsisten.

Log diarahkan ke `stderr`; cache framework dan file sementara bukan storage
persisten. Worker/scheduler tidak memerlukan volume media untuk alur saat ini;
jika kelak ada job yang membaca file upload, evaluasi kebutuhan volume bersama
sebelum menambah service/volume.

## Midtrans, email, dan scheduler

- Set `MIDTRANS_IS_PRODUCTION=false` dan
  `MIDTRANS_BASE_URL=https://api.sandbox.midtrans.com`; gunakan credential
  Sandbox yang diisi pemilik melalui dashboard.
- Pertahankan `MAIL_MAILER=log`; gunakan akun uji dan batasi akses log karena
  notifikasi reset password dapat menulis link reset ke log.
- Scheduler menjalankan `donations:retry` setiap lima menit dan
  `donations:reconcile` setiap jam. Keduanya dapat mengantrekan
  `ProcessPaidDonation`, yang memeriksa status transaksi Midtrans dan
  memperbarui data lokal. Tidak ada charge/payout baru dari perintah tersebut,
  tetapi worker hanya boleh aktif setelah target MySQL dan credential Sandbox
  terverifikasi.
- `donations:reconcile` juga memeriksa ledger STAGING. Jangan jalankan
  scheduler terhadap database production atau database yang belum diverifikasi.

## Backup dan pemulihan

Sebelum migration yang disetujui secara terpisah:

1. Pastikan database adalah MySQL STAGING dan catat identitas resource tanpa
   mencatat credential.
2. Ambil backup database STAGING menggunakan prosedur Railway yang tersedia;
   backup harus berhasil dan dapat diidentifikasi sebelum lanjut.
3. Pastikan snapshot/backup volume media STAGING tersedia bila ada file media.
   Jika backup gagal sementara data sudah ada, berhenti dan jangan migration.
4. Simpan backup pada lokasi aman yang terpisah dari production dan verifikasi
   bahwa restore dapat dilakukan pada resource STAGING terisolasi.
5. Setelah persetujuan migration: jalankan satu migration manual, verifikasi
   schema dan endpoint, lalu ambil backup pascamigration.

Rollback hanya pada STAGING: hentikan worker/scheduler, deploy ulang versi
STAGING sebelumnya atau pulihkan snapshot database dan volume STAGING ke
resource STAGING terpisah, lalu verifikasi `/up` dan integritas media. Jangan
pernah restore STAGING ke production atau sebaliknya.

## Checklist isolasi sebelum deploy/migration

- [ ] Environment bernama `staging` di project `just-light`; target jelas bukan
  `production`.
- [ ] MySQL dan volume baru khusus STAGING; identitas keduanya berbeda dari
  resource production.
- [ ] Tidak ada `DB_URL`; `DB_HOST`/database/user/password mereferensikan
  MySQL STAGING saja.
- [ ] Tidak ada Redis atau Redis URL/host inherited.
- [ ] `APP_KEY` STAGING sama antar service STAGING tetapi berbeda dari
  production; `APP_URL` dan semua domain mengarah ke staging.
- [ ] `APP_DEBUG=false`, `MAIL_MAILER=log`,
  `MIDTRANS_IS_PRODUCTION=false`; endpoint dan credentials Midtrans adalah
  Sandbox.
- [ ] `REVERB_HOST` private dan `VITE_REVERB_HOST` public keduanya milik
  STAGING; allowed origins memuat host web STAGING saja.
- [ ] Volume terpasang hanya ke service web STAGING pada path absolut yang
  dikonfirmasi dari `storage_path('app/private')`.
- [ ] Auto-deploy nonaktif selama persiapan; commit yang akan diuji diverifikasi
  sebelum deployment manual.
- [ ] Builder/start command diperiksa dan build log menunjukkan PHP 8.4.
- [ ] Tidak ada migration otomatis di build/start log; untuk Railpack,
  `RAILPACK_SKIP_MIGRATIONS=true` aktif pada setiap service yang relevan.
- [ ] Backup/restore STAGING tersedia dan berhasil diverifikasi sebelum
  migration.
- [ ] Worker dan scheduler belum berjalan sampai database, sandbox, dan
  migration STAGING disetujui.

## Deployment manual (hanya setelah persetujuan)

1. Di Railway pilih project `just-light`, lalu environment `staging` dan
   service web STAGING. Verifikasi nama environment sebelum tindakan apa pun.
2. Pastikan auto-deploy masih nonaktif, source branch/commit yang dipilih
   sesuai persetujuan, dan service variables hanya mengarah ke resource STAGING.
3. Pastikan variable `VITE_REVERB_*` sudah diisi sebelum build. Jalankan deploy
   manual untuk web dan service aplikasi lain dari commit yang sama; jangan
   memilih service/environment production.
4. Periksa build log untuk commit dan PHP 8.4. Pastikan tidak ada migration
   otomatis; verifikasi web melalui `/up`.
5. Jangan aktifkan worker atau scheduler sebelum backup berhasil, migration
   mendapat persetujuan dan selesai, dan koneksi MySQL/Sandbox diverifikasi.
6. Setelah itu aktifkan worker dan tepat satu scheduler, lalu verifikasi log
   dan koneksi Reverb STAGING. Catat bukti untuk setiap langkah QA di bawah.

## QA setelah deploy

Semua langkah berikut **BELUM DIUJI** karena environment dan service STAGING
belum dibuat. Jalankan satu per satu hanya setelah deployment dan migration
disetujui:

1. **Migration:** pastikan backup STAGING berhasil; jalankan migration manual,
   lalu verifikasi tabel/versi migration di database STAGING.
2. **URL overlay UUID lama:** uji URL yang sudah dipakai kreator sebelum
   perubahan token; pastikan tetap membuka overlay yang benar.
3. **Rotasi token:** buat/rotasi token pada akun uji, pastikan token baru
   berhasil dan token lama ditolak; jangan salin token ke log/chat.
4. **Test alert:** kirim test alert dan pastikan tidak ada transaksi donasi,
   saldo, statistik pendapatan, atau pembayaran baru.
5. **Isolasi kreator:** uji dua akun kreator dan pastikan setting, URL, serta
   event masing-masing tidak terlihat oleh akun lain.
6. **Reconnect Reverb:** putuskan koneksi Reverb sementara, pulihkan koneksi,
   pastikan indikator pulih dan alert tidak terduplikasi; uji polling fallback.
7. **Preview vs OBS:** bandingkan preview dashboard dengan Browser Source OBS,
   termasuk audio, posisi, durasi, dan tampilan alert.

Catat setiap langkah `LULUS` atau `GAGAL` hanya berdasarkan bukti/output
aktual; langkah yang belum dijalankan tetap `BELUM DIUJI`.

## Komponen dan biaya yang perlu diperiksa

Rencana memerlukan empat service aplikasi (web, worker, scheduler, Reverb),
satu MySQL STAGING, satu volume data MySQL, satu volume media, serta domain
web dan domain public Reverb. Tidak ada Redis. Angka biaya tidak ditetapkan di
sini karena plan Railway, ukuran volume/backup, runtime service, trafik
Reverb, dan egress STAGING belum diverifikasi. Sebelum membuat resource,
periksa harga saat ini untuk uptime empat service, MySQL, kedua volume,
backup/snapshot, domain/egress, dan biaya build; minta persetujuan biaya
setelah perkiraan dashboard tersedia.

## Perintah uji lokal yang aman

Gunakan PHP 8.4 dan dependency yang sudah terpasang. Jangan menjalankan
`artisan migrate`, `migrate:fresh`, `db:wipe`, atau seeder untuk persiapan ini.

```text
php -v
php artisan test --testsuite=Unit
php artisan view:cache
npm.cmd run build
git diff --check
```

Feature test repository memakai `RefreshDatabase`, sehingga jangan menjalankan
full Feature suite dalam sesi persiapan yang melarang migration.

## Status dan risiko yang masih terbuka

Builder, domain, service/resource IDs, variables, backup support, actual
Railway port routing, dan build/start command belum diverifikasi di Railway.
Dokumen ini tidak membuat asumsi bahwa builder adalah Railpack atau bahwa
STAGING sudah tersedia. Sebelum kode dengan allowlist origin diterapkan ke
production, pastikan semua host browser production tercantum; fallback baru
mengizinkan hostname `APP_URL`, bukan seluruh domain.

Persetujuan terpisah tetap diperlukan untuk pembuatan resource/biaya,
pengisian variables melalui dashboard, backup, deployment, dan migration.
