# Phase 3G — Persiapan Deployment Shared Hosting UAT

**Status: panduan persiapan untuk revisi workspace ini. Revisi ini belum diverifikasi ter-deploy.** Pemilik proyek melaporkan bahwa SpendCheck pernah berjalan di cPanel dengan PHP 8.5 dan MariaDB 11.4. Riwayat tersebut tidak diverifikasi secara independen pada audit ini dan tidak membuktikan bahwa source, migration, maupun aset workspace terbaru sama dengan yang sedang terpasang. Tidak ada akses hosting, upload, migration, reset, seeder, atau perubahan `.env` pada pekerjaan ini. Nilai database dan user cPanel tidak disalin ke dokumen ini; masukkan nilainya hanya di konfigurasi hosting yang dilindungi. Jangan pernah menyalin password ke repository, Git, URL, shell history, atau tiket.

## 1. Target dan hasil audit

| Hal | Diketahui | Status |
|---|---|---|
| Hostname UAT | `dev-spendcheck.sippm.id` | Belum diuji dari luar |
| Document root yang dilaporkan | `/public_html/dev-spendcheck.sippm.id` | Perlu dikonfirmasi di cPanel Domains; jangan menaruh seluruh proyek Laravel di sini |
| PHP web handler | PHP 8.5 pada cPanel pernah digunakan menurut laporan pemilik proyek | Versi handler/CLI, ekstensi, dan penerapan pada revisi workspace ini belum diverifikasi |
| Database | MariaDB 11.4 pernah digunakan menurut laporan pemilik proyek; schema UAT memakai prefix akun cPanel | Koneksi dan privileges belum diverifikasi; kompatibilitas migration revisi ini dengan MariaDB belum diuji dalam finalisasi ini |
| Database user | User khusus yang diberikan untuk UAT | Pastikan hanya mendapat akses ke schema UAT; belum diverifikasi |

Repository menggunakan Laravel Framework 13.43.0 dari `composer.lock`, `php ^8.3`, Blade, Tailwind 4, dan Vite. PHP 8.5 memenuhi constraint Composer. Migration memakai transaksi, row locking, indeks, dan constraint `CHECK`. Dokumen lama menargetkan MySQL 8.0.16+ dengan InnoDB; laporan penggunaan MariaDB 11.4 menjadi konteks kompatibilitas yang perlu diverifikasi terhadap migration revisi ini, bukan bukti kompatibilitas.

Di mesin lokal, PHP 8.5.1, Composer platform requirements produksi, `pdo_mysql`, `zip`, `fileinfo`, `openssl`, `dom`, dan berkas `public/build/manifest.json` tersedia. `ZipArchive` (`ext-zip`) diperiksa langsung oleh eksportir XLSX. `composer check-platform-reqs --no-dev` lulus secara lokal; hasil itu tidak membuktikan ekstensi ea-php85 di hosting. Node lokal 24.21.0 tersedia dan Vite production build berhasil dijalankan secara lokal; hasil ini tidak memverifikasi environment hosting.

**Blocker sebelum redeployment revisi ini:** verifikasi target database dan engine, pemetaan document root, HTTPS, ekstensi PHP web dan CLI, quota/permission storage, kemampuan Composer/Artisan, serta hak user database. Jangan menebak nilai tersebut atau menganggap konfigurasi pada deployment terdahulu masih sama.

## 2. Susunan direktori yang direkomendasikan

Pilihan terbaik adalah menaruh seluruh aplikasi di luar `public_html` dan mengubah document root domain ke folder `public` milik release:

```text
<HOME_CPanel>/apps/spendcheck-uat/current/       # source, vendor, .env, bootstrap, storage
<HOME_CPanel>/apps/spendcheck-uat/current/public # satu-satunya bagian yang di-web
```

Jika cPanel tidak mengizinkan document root di luar lokasi yang dilaporkan, simpan source aplikasi di luar `public_html`, lalu tempatkan **isi folder Laravel `public/` saja** pada `/public_html/dev-spendcheck.sippm.id`. Dalam pola kedua, ubah tiga path relatif pada `public/index.php` (maintenance marker, Composer autoloader, dan `bootstrap/app.php`) agar menunjuk ke app root di luar webroot. Jangan menyalin seluruh project root ke folder domain.

Di kedua pola:

- Webroot boleh memuat `index.php`, `.htaccess`, `build/`, dan aset publik yang memang dipakai. Jangan menaruh `.env`, `.git`, `vendor`, `app`, `bootstrap`, `config`, `database`, `resources`, `routes`, `storage`, dump SQL, arsip backup, atau log di bawah webroot.
- `public/.htaccess` saat ini memakai Apache `mod_rewrite` dan mematikan directory listing bila `mod_negotiation` aktif. Pastikan Apache/cPanel mengaktifkan rewrite dan directory listing nonaktif. Jangan mengandalkan `.htaccess` untuk melindungi source yang sudah berada di document root.
- `.env` harus berada di app root di luar webroot dan hanya dapat dibaca oleh akun PHP/owner yang perlu. Pastikan file dot tidak dapat diunduh. Uji URL untuk `/.env`, `/.git/`, `/vendor/`, `/storage/`, `/bootstrap/`, `/database/`, `/composer.json`, dan `/composer.lock`; respons tidak boleh berisi isi file atau directory listing.
- `storage/app/private` dan `storage/logs` harus tetap di luar document root. Tidak ada penggunaan `Storage::disk('public')` untuk bukti yang ditemukan. `public/storage`, bila kelak dibuat, hanya memetakan `storage/app/public`; jangan pernah menghubungkannya ke `storage/app/private`.
- Tidak ditemukan penggunaan URL sementara atau public URL untuk disk privat. Bukti transaksi, bon, dan settlement disimpan pada disk `local` di `storage/app/private`, lalu disajikan lewat route autentikasi yang mengecek parent/permission, memakai `nosniff` dan `private, no-store`.

## 3. PHP, Composer, aset, dan permission

1. Pada cPanel MultiPHP Manager, pilih PHP 8.5 (`ea-php85`) untuk domain. Di Terminal cPanel, verifikasi `php -v` memakai versi yang sama; shared hosting dapat menyediakan binary CLI berbeda. Gunakan hanya path binary PHP 8.5 yang dikonfirmasi provider.
2. Pastikan ekstensi web dan CLI aktif: minimal `pdo_mysql`, `zip`, `fileinfo`, `openssl`, `ctype`, `filter`, `hash`, `json`, `mbstring` atau kompatibilitas polyfill yang lulus Composer, `session`, `tokenizer`, `dom`/XML, dan `zlib`. `ext-zip` wajib untuk XLSX; `pdo_mysql` wajib untuk MySQL walau tidak ditandai Composer sebagai requirement package. Jangan menganggap hasil PHP lokal sama dengan ea-php85 hosting.
3. Gunakan `composer.lock`; install dependency production dengan `composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader` di host atau build Linux yang memakai PHP 8.5 dan konfigurasi production-compatible. Jangan mengunggah `vendor` hasil instalasi Windows tanpa validasi platform.
4. **Jangan jalankan `composer run setup` di hosting.** Script tersebut dapat membuat `.env`, membuat APP_KEY baru, menjalankan `migrate --force`, memasang npm, dan membangun aset. `public/build/manifest.json` sudah ada di repository. Deploy build Vite yang sudah ditinjau; Node/npm tidak perlu berjalan permanen di hosting.
5. Beri PHP read/execute pada source dan write hanya pada `storage/` dan `bootstrap/cache/`. Gunakan owner/group atau mode yang direkomendasikan cPanel (umumnya direktori 750/755 dan file 640/644 bergantung handler). Jangan gunakan `777`; verifikasi dengan upload bukti, tulis log, session/cache, dan ekspor di domain UAT.
6. Konfirmasi batas `open_basedir`, kapasitas disk, direktori temporary PHP, dan hak tulis `sys_get_temp_dir()`. XLSX dibuat sebagai temporary file di direktori itu lalu dihapus setelah respons. Pastikan file temp tidak berada di lokasi yang dapat dilayani web atau dibaca user hosting lain.

## 4. Konfigurasi runtime yang harus diisi manual

Masukkan melalui mekanisme konfigurasi hosting yang terlindungi. Jika shared hosting tidak menyediakan environment variable untuk proses PHP, letakkan `.env` di app root di luar webroot dengan permission terbatas. Contoh berikut hanya nama setting dan placeholder, bukan kredensial siap pakai:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://dev-spendcheck.sippm.id

DB_CONNECTION=mysql
DB_HOST=<host yang dikonfirmasi cPanel>
DB_PORT=<port yang dikonfirmasi cPanel>
DB_DATABASE=<schema khusus UAT yang dikonfirmasi cPanel>
DB_USERNAME=<user khusus UAT yang dikonfirmasi cPanel>
# DB_PASSWORD hanya diisi langsung pada konfigurasi rahasia hosting.
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci

FILESYSTEM_DISK=local
CACHE_STORE=database
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
QUEUE_CONNECTION=sync
MAIL_MAILER=array
LOG_CHANNEL=stack
LOG_STACK=daily
LOG_DAILY_DAYS=14
LOG_LEVEL=info
```

Panduan pengisian:

- Jangan mengisi `DB_HOST=localhost` atau port default sebelum cPanel/provider mengonfirmasinya. Database user harus dipetakan hanya ke schema UAT; jangan pakai user/schema utama atau database bersama produksi.
- Runtime user cukup memiliki hak `SELECT`, `INSERT`, `UPDATE`, dan `DELETE` pada schema UAT. Untuk deployment yang disetujui dan migration yang memang pending, berikan hak DDL yang diperlukan hanya pada schema UAT, idealnya lewat akun migration terpisah/temporer; cabut kembali setelah migration. Jangan memberi grant global.
- Gunakan APP_KEY UAT yang stabil, unik, dan dibuat sekali melalui cara aman. Jangan membuat ulang pada setiap deploy. Jangan menyimpan nilai key di Git atau dokumen.
- `APP_ENV=production` dan `APP_DEBUG=false` tetap wajib meskipun hostname untuk UAT. `SESSION_SECURE_COOKIE=true` wajib setelah HTTPS aktif. Biarkan cookie scope terbatas ke hostname ini; jangan gunakan domain cookie induk tanpa kebutuhan.
- `CACHE_STORE=database` dan `SESSION_DRIVER=database` kompatibel tanpa Redis/daemon, tetapi memerlukan tabel `cache`, `cache_locks`, dan `sessions` pada schema UAT. Status migration hosting belum diperiksa.
- Aplikasi tidak ditemukan memanggil Mail/Notification secara langsung. Untuk mencegah pengiriman ke penerima produksi, UAT harus memakai `MAIL_MAILER=array` dan tidak diberi SMTP/API mail credential. Jangan mengaktifkan SMTP produksi.
- Queue default repository adalah `database`; tidak ditemukan job/notifikasi yang membutuhkan worker permanen. Gunakan `QUEUE_CONNECTION=sync` untuk UAT sampai ada kebutuhan yang disetujui.
- Logging default repository berotasi harian 14 file, namun environment dapat mengganti `LOG_STACK`. Tetapkan eksplisit `LOG_STACK=daily`, `LOG_DAILY_DAYS=14`, `LOG_LEVEL=info` dan pantau quota. Pastikan log tidak berada pada webroot.
- Tidak ada cron wajib untuk alur sekarang; status overdue dihitung saat halaman/laporan dibuka.

## 5. Kebijakan reset UAT hosting

Command `spendcheck:uat-reset` **tetap nonaktif untuk hosting ini**:

1. Command saat ini menolak `APP_ENV=production`; jangan menonaktifkan atau mengakali pemeriksaan tersebut dengan menjalankan command pada environment `local`/`testing` yang menunjuk database hosting.
2. Command memerlukan nama schema berformat `spendcheck_uat..._testing`. Nama cPanel target memiliki prefix akun sehingga tidak cocok dengan allowlist yang sekarang; target juga belum dapat dibuktikan lewat koneksi karena host belum dikonfirmasi.
3. Reset menjalankan migration fresh dan menghapus seluruh schema target serta direktori bukti UAT yang terkait. Itu terlalu berisiko untuk diaktifkan pada akun hosting tanpa bukti identitas deployment dan isolasi schema/storage.
4. Jangan menjalankan reset, seeder, atau migration di hosting pada fase persiapan ini. Database UAT hosting dibiarkan tidak berubah. Akun lokal pada UAT plan bukan bukti akun sudah tersedia di hosting.

Jika kelak reset hosted UAT benar-benar diperlukan, desain terpisah harus tetap mempertahankan `APP_ENV=production` dan meminta semua pemeriksaan berikut sebelum reset: marker deployment eksplisit khusus UAT, allowlist nama schema cPanel yang tepat, koneksi yang benar-benar mengarah ke host/database yang diverifikasi operator, konfirmasi interaktif dengan nama target penuh, penolakan jika production/main identifier cocok, serta bukti backup dan storage scope UAT. Penambahan marker saja tidak cukup karena nilai konfigurasi dapat salah disalin. Sampai host/schema/storage dapat diverifikasi dan guard diuji, command tetap ditolak di hosting.

## 6. Prosedur deploy yang disiapkan (belum dijalankan)

1. **Preflight:** pastikan document root dan app root existing, HTTPS, PHP web/CLI 8.5, extension, Composer, MariaDB version/InnoDB, privilege/schema, `open_basedir`, quota/temp, dan timeout. Catat hasil tanpa password atau secret.
2. **Isolasi dan kondisi existing:** pastikan domain, app root, schema, user DB, storage, `APP_KEY`, session/cache, dan mailer memang terpisah dari production. Catat release aktif, file publik, migration status, serta permission sebelum perubahan.
3. **Backup sebelum perubahan:** salin source existing dan konfigurasi (`.env` bila dipakai) ke direktori privat di luar webroot; backup database UAT; backup seluruh `storage/app/private` dan bukti. Batasi permission dan jangan tampilkan secret atau dump ke terminal.
4. **Verifikasi backup:** pastikan arsip source/config/storage dapat dibaca, ukuran/hash cocok, dan file database dump tidak kosong serta berasal dari schema target yang telah diverifikasi. Jangan menguji restore ke database live; rehearsal hanya ke target uji terpisah.
5. **Stage release:** unggah ZIP berdasarkan release manifest, verifikasi SHA-256 sebelum extract, dan extract ke direktori release baru. Pertahankan app root dan document root existing. `vendor/` tidak termasuk paket; jalankan `composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader` hanya setelah PHP CLI dan platform requirements terverifikasi.
6. **Konfigurasi dan asset:** pertahankan konfigurasi rahasia existing yang valid; jangan menimpa `.env` atau membuat APP_KEY baru. Sinkronkan `public/build` dari paket dan verifikasi semua path pada manifest Vite. Jangan jalankan npm di hosting.
7. **Migration:** verifikasi ulang koneksi dan `migrate:status` terhadap database UAT yang benar. Perbandingan terhadap paket UAT yang disiapkan 2 Desember 2026 tidak menemukan migration baru/perubahan migration. Status hosting tetap harus diperiksa read-only; jika ada migration pending, hentikan prosedur dan minta review SQL serta persetujuan operator setelah backup. Jangan gunakan `migrate:fresh`, `migrate:refresh`, `db:wipe`, rollback, `composer setup`, atau seeder pada database existing.
8. **Cache dan permission:** setelah migration yang disetujui, refresh cache config/route/view sesuai dukungan CLI; jangan membawa cached config dari release lain. Pastikan hanya `storage/` dan `bootstrap/cache/` writable oleh PHP, session/cache berfungsi, dan tidak ada file privat dalam webroot.
9. **Smoke test terbatas:** periksa HTTPS, file sensitif, login role sintetis, penolakan mutasi read-only, transaksi/ledger, attachment authorization, laporan dan ekspor. Jangan jalankan UAT seeder sampai database terbukti khusus UAT sintetis dan persetujuan eksplisit tercatat.

## 7. Pemeriksaan kebocoran dan lampiran

Sebelum UAT dibuka, dari browser tanpa login dan dengan login role yang tidak berwenang, pastikan:

- Permintaan URL `.env`, `.git`, `vendor`, `storage`, `bootstrap`, `database`, `routes`, `composer.*`, file backup/log, dan dotfile tidak mengembalikan konten atau directory listing.
- Upload/download bukti hanya melewati route aplikasi yang memerlukan autentikasi dan otorisasi objek; akses lampiran milik bon/transaksi lain harus ditolak.
- Bukti tetap di `storage/app/private`, bukan `storage/app/public` atau `public/storage`. Tidak ada direct URL, temporary URL, atau symbolic link dari webroot menuju disk privat.
- Respons file memuat `X-Content-Type-Options: nosniff` dan `Cache-Control: private, no-store`; preview hanya untuk MIME yang diizinkan aplikasi. Uji download PDF/gambar dan berkas format tidak didukung.
- Path `/storage/` tidak boleh mengungkap bukti. Bila `storage:link` dipakai untuk aset publik, isinya hanya `storage/app/public`; proyek saat ini tidak memerlukan bukti bon di disk tersebut.

## 8. Smoke test setelah deployment

Jangan tandai siap UAT sebelum akun sintetis enam role sudah diprovisikan dengan aman di schema UAT dan tidak satu pun merupakan akun produksi. Gunakan [rencana UAT Phase 3F](PHASE_3F_UAT_PLAN.md) dan [panduan tester](PHASE_3F_UAT_QUICK_GUIDE.md); password disampaikan internal, tidak dicatat di checklist.

- **Login enam role:** Petugas Sarpras, Driver, Keuangan Sarpras, Kepala Sarpras, Divisi Keuangan, dan Admin System. Verifikasi HTTPS, cookie Secure/HttpOnly, logout, throttling, dan akses tanpa session.
- **RBAC:** Driver/Petugas hanya data sendiri; Keuangan Sarpras melakukan workflow sesuai tugas; Kepala Sarpras/Divisi Keuangan read-only; Admin System tidak otomatis mendapat hak finansial; self-approval bon ditolak.
- **Lampiran:** upload file dummy, preview/download role authorized, tolak akses tanpa login/wrong owner/wrong parent, dan uji URL langsung pada `public/storage`/path file.
- **Transaksi:** pemasukan, pengeluaran, transfer; cocokkan satu movement atau dua leg transfer dan saldo ledger. Jangan memakai nilai/data sungguhan.
- **Bon:** ajukan, review, approve, payout; batch parsial, revisi/reject, return, reimbursement, koreksi dan status settled. Cocokkan cashflow, realisasi beban, serta kewajiban dengan tabel angka Phase 3F tanpa double counting.
- **Dashboard/laporan/ekspor:** filter periode dan role, bandingkan angka layar terhadap XLSX/PDF. Lakukan ekspor kecil dahulu lalu rentang representatif UAT sambil memantau memory, waktu respons, dan file temporary.
- **Konfigurasi aman:** pastikan tidak ada email/notifikasi yang terkirim, error page tidak menampilkan stack trace, log berotasi, dan storage/log/temp tidak dapat diakses melalui HTTP.

## 9. Batas memory dan execution time ekspor

Implementasi membangun `exportRows()` sebagai array seluruh hasil terfilter. XLSX membuat worksheet XML di memori dan mengemasnya dengan `ZipArchive`. Ekspor PDF dengan bukti mencoba menggabungkan PDF laporan, indeks, dan bukti JPG/PNG/PDF menjadi satu PDF. Batas gabungannya 100 lampiran, 32 MiB total lampiran, 100 halaman bukti impor, 16 megapiksel per gambar, dan 250 halaman keluaran total. Di luar batas atau bila parsing gagal, aplikasi mempertahankan fallback ZIP laporan dan berkas asli. Ekspor besar tetap dapat menyentuh `memory_limit`, `max_execution_time`, quota temp, atau batas response/proxy; uji ukuran dan durasi di bawah limit paket hosting.

FPDI memerlukan PHP 8.5 yang didukung paket, Composer platform requirements termasuk `ext-zlib`, serta filesystem private yang dapat ditulis untuk file kerja sementara. FPDF 1.8 menggunakan shim kompatibilitas kecil untuk fungsi PHP lama yang dihapus. GD dan Imagick tidak diwajibkan untuk ekspor gambar JPG/PNG.

Benchmark lokal PHP 8.5.1 pada `memory_limit=128M` untuk laporan PDF finansial gabungan sebelumnya menggabungkan 2.150 baris finansial dan 246 halaman; angka ini berbeda jenis workload dari accountability PDF. Benchmark accountability terbaru: 10 grup/10 lampiran menjadi 7 halaman adaptif atau 11 halaman lengkap, peak 58?60 MiB; 3 grup/11 lampiran menjadi 10 halaman, peak sekitar 62 MiB. Batas aplikasi tetap 100 lampiran, 32 MiB bukti, 100 halaman impor, 16 MP/gambar, dan 250 halaman output. Bukan jaminan hosting; uji target setelah akses tersedia dan jangan menaikkan limit tanpa benchmark.

## 10. Rollback dan pemulihan

- Pertahankan release/source, konfigurasi, database, dan `storage/app/private` versi existing di backup privat terverifikasi. Jangan menimpa backup sampai smoke test rilis baru lulus.
- Jika gagal sebelum migration, hentikan akses UAT dan pulihkan source/public assets dari backup atau kembalikan pointer ke release lama sesuai struktur existing; pertahankan data/runtime storage.
- Jika migration sudah berjalan, jangan rollback migration atau mengembalikan source lama tanpa menilai kompatibilitas. Hentikan UAT dan siapkan forward fix; database restore hanya setelah identitas schema/backup diverifikasi, rehearsal restore berhasil pada target uji terpisah, dan operator memberi persetujuan.
- Tidak ada backup/restore atau rollback hosting yang dijalankan dalam persiapan lokal ini.

## 11. Hasil verifikasi dan status pekerjaan

- Full PHP regression pada SQLite `:memory:` setelah integrasi PDF audit: **247 tests: 230 passed, 0 failed, 17 skipped; 2,218 assertions**.
- Targeted workflow/authorization tests: **78/78 passed, 736 assertions**; BA-07 date default test: **15/15 passed, 135 assertions** (included in targeted set).
- Release preflight: Composer audit, lock/vendor/platform check, Vite build, and `git diff --check` are recorded under `release-artifacts/release-preflight-summary-2026-12-03.md`. No source code was changed during this release-preparation pass.
- Race OS-process settlement acceptance, adjustment review, dan cash-event correction lulus pada MySQL 8.0.30 di schema baru `spendcheck_business_final_testing`; reimbursement race juga lulus di checkpoint sebelumnya. DB dibuat hanya setelah diverifikasi tidak ada, lalu 21 migration aplikasi dijalankan dengan `migrate` biasa; status lokal seluruh 21 migration `Ran`. Fixture sintetis dipertahankan.
- Browser extension/default context: DB SQLite, session, cache, storage, dan lampiran diverifikasi berada di temp. Enam role sintetis tersedia. Browser mem-post satu expense sintetis Rp1.500 dan membuktikan preview/download PDF 604 B, wrong-owner 404 tanpa isi/filename, serta paket ekspor XLSX/PDF ZIP. Ini bukan business UAT penuh.
- Browser ekspor PDF audit pada akun sintetis: dialog, pilihan bukti, route PDF/XLSX, dan respons layout dicek di 341 px serta 1.164 px; tidak ada overflow atau error/warning console. Browser download hasil gabungan belum dijalankan; merge, nomor halaman, dan tautan internal dibuktikan oleh feature test dan contoh PDF sintetis.
- MariaDB tidak tersedia secara lokal; kompatibilitas MariaDB untuk revisi ini belum diverifikasi.
- Hosting/cPanel tidak diakses atau diubah. Tidak ada perubahan `.env`, reset, `migrate:fresh`, `migrate:refresh`, deployment, backup/restore, atau smoke test hosting. Tidak ada migration/seeder source baru.
- UAT reset guard tetap tidak diubah; larangan hosted reset dan isolasi schema/storage UAT tetap berlaku.

## Gate deployment yang belum diverifikasi

1. Sebelum deployment: verifikasi DB host/port/engine dan privilege, document root aktual, HTTPS, serta isolasi schema UAT.
2. Sebelum deployment: verifikasi PHP 8.5 web+CLI, extension, execution time, memory, upload/post limit, `open_basedir`, temp directory, dan quota.
3. Belum ada akses ke akun sintetis/schema UAT pada domain untuk smoke test hosting; jalankan checklist setelah approval dan backup.
4. Reset UAT tetap ditolak pada APP_ENV production/schema ber-prefix; tidak diperlukan untuk incremental deployment dan tidak boleh dipakai.
5. Backup dan rollback cPanel belum direhearsal; ikuti prosedur non-destructive pada bagian 13 sebelum upload.

## 12. Checklist preflight cPanel untuk revisi ini

Isi nilai/bukti pada salinan internal setelah akses resmi tersedia. Status deployment hosting **belum diverifikasi**; tidak ada pemeriksaan atau perubahan hosting dalam release preparation.

| Pemeriksaan | Bukti yang harus dicatat | Status |
|---|---|---|
| PHP web dan CLI | PHP version dan SAPI untuk domain serta CLI; keduanya PHP 8.5. | BLOCKED |
| Ekstensi dan Composer | `pdo_mysql`, `zip`, `fileinfo`, `openssl`, `mbstring`/dukungan platform, `dom`/XML, `zlib`, `session`; jalankan `composer check-platform-reqs --no-dev` pada environment release. | BLOCKED |
| MariaDB/MySQL | Versi server, InnoDB, dukungan constraint/check dan migration revisi ini; jangan menganggap laporan MariaDB 11.4 sebelumnya sebagai verifikasi revisi saat ini. | BLOCKED |
| Migration pending | Identitas koneksi/schema UAT yang diverifikasi, backup teruji, hasil `migrate:status`, setiap migration pending ditinjau sebelum `migrate --force`. Tidak melakukan reset. | BLOCKED |
| Runtime configuration | `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, timezone, DB host/port/schema/user, `APP_KEY` UAT stabil, filesystem private, session/cache, queue sync, mail array. Jangan catat secret. | BLOCKED |
| Document root dan private app root | Path cPanel aktual; hanya `public/` web-accessible; source, `.env`, `vendor`, `storage`, dan backup berada di luar webroot. | BLOCKED |
| Lampiran privat | Upload sintetis; file berada di `storage/app/private`; route preview/download authorized; anonymous dan cross-owner ditolak tanpa bocor isi/metadata. | BLOCKED |
| Session dan cache | Driver serta tabel/config yang diperlukan tersedia; uji login/logout, session persistence, dan cache write pada domain UAT. | BLOCKED |
| HTTPS | Sertifikat valid, redirect HTTPS, cookie `Secure`/`HttpOnly`, dan URL aset tanpa mixed content. | BLOCKED |
| Permission, quota, temporary storage | Hak tulis minimum untuk `storage/` dan `bootstrap/cache/`; `open_basedir`, disk quota, `sys_get_temp_dir()` path/permission dan file temp tidak publik. | BLOCKED |
| Upload limit | `upload_max_filesize`, `post_max_size`, batas aplikasi 10 MiB per file, dan request multi-file; pastikan batas server tidak lebih kecil dari skenario yang disetujui. | BLOCKED |
| Memory dan execution time | Catat PHP web/CLI `memory_limit` dan `max_execution_time`. Guard PDF: 250 halaman total, 100 lampiran, 32 MiB bukti, 100 halaman impor, 16 MP/gambar. Accountability benchmark lokal 128 MiB: 10 grup/10 bukti peak 58?60 MiB (7 halaman adaptif/11 lengkap); 3 grup/11 bukti peak sekitar 62 MiB (10 halaman). Belum diuji pada hosting; jangan naikkan limit tanpa benchmark. | BELUM DIUJI |
| Deploy dan pemulihan | Composer release, manifest aset, backup UAT di luar webroot, dan rehearsal restore/rollback ke target uji terpisah. | BLOCKED |


## 13. Feature freeze dan paket UAT 3 Desember 2026

Perbandingan dilakukan terhadap **paket yang terakhir disiapkan**, `release-artifacts/SpendCheck-UAT-03a60b9-20261202.zip`, bukan terhadap cPanel. Apakah paket tersebut benar-benar menjadi release aktif belum diketahui. Daftar incremental dan SHA-256 tiap file ada di `release-artifacts/deployment-manifest-2026-12-03.json`; manifest ini hanya untuk review lokal dan tidak ikut deployment.

Delta deployment berisi 21 file runtime: PHP aplikasi baru/berubah, `composer.json`/`composer.lock`, route, Blade/CSS/JS laporan, dan tiga file `public/build` terbaru. Tidak ada delta migration atau konfigurasi environment. Dua aset lama `app-IeYFNvRW.css` dan `app-RAzZnxSK.js` tidak ada di build lokal terbaru; jangan hapus dari hosting selama rollback window karena manifest lama bisa masih merujuk ke sana. Paket penuh belum dibuat ulang.

Preflight lokal: lock dan vendor cocok (FPDF 1.8, FPDI 2.6.7, Symfony HttpKernel 8.1.13); Composer dry-run production dan `composer check-platform-reqs --no-dev` lulus pada PHP 8.5.1; Vite build lulus; `composer audit --locked` tidak menemukan advisory; database testing MySQL terisolasi menunjukkan 21/21 migration berstatus Ran. Ini tidak membuktikan platform, DB, atau migration status cPanel. GD dan Imagick tidak diperlukan untuk ekspor PDF. Hosting perlu PHP 8.5 untuk web dan CLI serta `pdo_mysql`, `zip`, `fileinfo`, `openssl`, `dom`/XML, `zlib`, dan semua requirement Composer. XLSX/ZIP memerlukan `ext-zip` dan direktori temporary writable.

### Backup sebelum upload

Jalankan hanya setelah operator memverifikasi app root, document root, dan schema UAT. Taruh backup di luar webroot dengan permission privat. Contoh bash cPanel; ganti placeholder dari konfigurasi aman dan jangan masukkan password ke argumen atau shell history:

```bash
umask 077
BACKUP_ROOT="<direktori-privat-di-luar-webroot>/pre-uat-<timestamp>"
APP_ROOT="<app-root-yang-sudah-diverifikasi>"
DB_NAME="<schema-UAT-yang-sudah-diverifikasi>"
mkdir -p "$BACKUP_ROOT"
chmod 700 "$BACKUP_ROOT"
mysqldump --single-transaction --routines --triggers --default-character-set=utf8mb4 "$DB_NAME" > "$BACKUP_ROOT/database.sql"
gzip -9 "$BACKUP_ROOT/database.sql"
tar -czpf "$BACKUP_ROOT/application.tar.gz" -C "$APP_ROOT" --exclude='./storage/app/private' --exclude='./bootstrap/cache' .
tar -czpf "$BACKUP_ROOT/private-storage.tar.gz" -C "$APP_ROOT/storage/app" private
gzip -t "$BACKUP_ROOT/database.sql.gz" "$BACKUP_ROOT/application.tar.gz" "$BACKUP_ROOT/private-storage.tar.gz"
sha256sum "$BACKUP_ROOT"/*.gz > "$BACKUP_ROOT/SHA256SUMS"
```

`.env` hanya boleh berada dalam arsip aplikasi privat dengan akses terbatas; jangan cetak nilainya. Pastikan arsip tidak kosong, dapat dibaca, berada di luar webroot, dan schema cocok dengan target terverifikasi. Jika `mysqldump` tidak tersedia, ekspor structure + data UTF-8 melalui phpMyAdmin dan verifikasi ukuran/hash. Jangan menguji restore pada database aktif.

### Deploy incremental non-destructive

1. Verifikasi UAT terisolasi, release aktif, PHP web/CLI dan backup. Berhenti jika app root, schema, atau backup belum jelas.
2. Stage di luar webroot. Cocokkan SHA-256 dengan manifest lokal, lalu unggah 21 file ke path yang sesuai; upload aset hash baru lebih dulu dan `manifest.json` terakhir. Jangan menimpa `.env`, `storage/`, database, atau `bootstrap/cache/`, dan jangan hapus file lama.
3. Dari app root, pada PHP CLI 8.5 yang sudah diverifikasi, jalankan:

   ```bash
   composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
   php artisan migrate:status --no-interaction
   php artisan optimize:clear
   ```

   Tidak ada migration pada delta; jangan menjalankan migration otomatis. Jika status menunjukkan pending, hentikan untuk review SQL dan persetujuan setelah backup. Jangan jalankan `composer update`, `composer run setup`, atau seeder.
4. Pastikan hanya `storage/` dan `bootstrap/cache/` writable oleh PHP. Bangun config cache hanya setelah `.env` dikonfirmasi benar; jangan membawa cached config dari mesin build.
5. Persetujuan visual empat PDF Accountability Report telah diberikan pada 3 Desember 2026. Jalankan post-deployment smoke checklist dan catat hasil; buka UAT setelah seluruh smoke checks lulus.

### Rollback

Hentikan sementara akses tester, pulihkan source dari backup/release sebelumnya dan `public/build/manifest.json` lama. Pertahankan aset hash lama selama rollback window, lalu jalankan `php artisan optimize:clear`. Jangan pulihkan private storage/database jika tidak ada kerusakan data yang terbukti. Delta release ini tidak membawa migration sehingga rollback kode tidak memerlukan rollback schema. Jika ditemukan perbedaan schema atau migration, berhenti dan eskalasi; restore database hanya setelah backup dan target diverifikasi serta disetujui operator. Persetujuan visual empat PDF Accountability Report diterima pada 3 Desember 2026. Tidak ada akses hosting, upload, deployment, atau rollback yang dilakukan pada persiapan ini.

### Batas ekspor dan smoke checklist

Merged PDF memiliki guard aplikasi: maksimal 100 lampiran, 32 MiB total bukti, 100 halaman PDF sumber yang diimpor, 16 MP per gambar, dan 250 halaman keluaran. Benchmark sintetis lokal pada `memory_limit=128M`: 10 grup/10 lampiran menghasilkan 7 halaman (adaptif) atau 11 (lengkap), peak 58?60 MiB dan sekitar 90?120 ms; 3 grup/11 lampiran menghasilkan 10 halaman, peak sekitar 62 MiB. Host, resolusi gambar, disk, dan timeout dapat berbeda; 128 MiB adalah batas bawah benchmark lokal, bukan jaminan kapasitas hosting. Jangan menaikkan batas tanpa benchmark target. Ekspor juga membutuhkan temporary storage writable. GD/Imagick tidak diperlukan.

Post-deployment: login/logout; cek izin dan penolakan untuk Keuangan Sarpras, Petugas/Driver sesuai scope, Kepala, Divisi Keuangan read-only, serta Admin tanpa hak finansial otomatis; transaksi pemasukan/pengeluaran/transfer; bon sampai settlement/pengembalian/pembayaran kekurangan; reimburse sampai dibayar; upload/preview/download lampiran dan wrong-owner denial; filter periode; ekspor PDF standar, PDF audit gabungan, XLSX, XLSX + lampiran ZIP, arsip transaksi ZIP, serta pertanggungjawaban adaptif dan lengkap. Cocokkan nominal layar/PDF/XLSX, indeks bukti, dan internal links. Checklist lengkap ada di `docs/UAT_EXECUTION_CHECKLIST.md`.
