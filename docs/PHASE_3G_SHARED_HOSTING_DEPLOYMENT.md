# Phase 3G — Persiapan Deployment Shared Hosting UAT

**Status: panduan persiapan saja. Deployment belum dilakukan.** Tidak ada koneksi ke cPanel/hosting, database hosting, upload file, migration, reset, seeder, atau perubahan `.env` pada pekerjaan ini. Nilai database dan user cPanel tidak disalin ke dokumen ini; masukkan nilainya hanya di konfigurasi hosting yang dilindungi. Jangan pernah menyalin password ke repository, Git, URL, shell history, atau tiket.

## 1. Target dan hasil audit

| Hal | Diketahui | Status |
|---|---|---|
| Hostname UAT | `dev-spendcheck.sippm.id` | Belum diuji dari luar |
| Document root yang dilaporkan | `/public_html/dev-spendcheck.sippm.id` | Perlu dikonfirmasi di cPanel Domains; jangan menaruh seluruh proyek Laravel di sini |
| PHP web handler | cPanel `ea-php85` | Versi CLI/handler dan ekstensi belum diverifikasi di hosting |
| Database | Schema UAT dengan prefix akun cPanel; nilai persis tidak direproduksi di panduan | Host belum dikonfirmasi; versi MySQL dan privileges belum diverifikasi |
| Database user | User khusus yang diberikan untuk UAT | Pastikan hanya mendapat akses ke schema UAT; belum diverifikasi |

Repository menggunakan Laravel Framework 13.43.0 dari `composer.lock`, `php ^8.3`, Blade, Tailwind 4, dan Vite. PHP 8.5 memenuhi constraint Composer. Laravel/MySQL migrations memakai transaksi, row locking, indeks, dan constraint MySQL `CHECK`; target wajib MySQL 8.0.16 atau lebih baru dengan tabel InnoDB. Versi/engine database hosting belum diketahui.

Di mesin lokal, PHP 8.5.1, Composer platform requirements produksi, `pdo_mysql`, `zip`, `fileinfo`, `openssl`, `dom`, dan berkas `public/build/manifest.json` tersedia. `ZipArchive` (`ext-zip`) diperiksa langsung oleh eksportir XLSX. `composer check-platform-reqs --no-dev` lulus secara lokal; hasil itu tidak membuktikan ekstensi ea-php85 di hosting. Node lokal 24.21.0 tersedia, tetapi build tidak dijalankan pada fase dokumentasi ini.

**Blocker sebelum deployment:** konfirmasi database host/port, versi MySQL/InnoDB, pemetaan document root, sertifikat HTTPS, ekstensi PHP web dan CLI, quota/permission storage, kemampuan menjalankan Composer/Artisan, serta privileges user database. Jangan menebak nilai tersebut.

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

1. **Preflight cPanel:** verifikasi document root, sertifikat HTTPS, PHP web+CLI 8.5, ekstensi, MySQL version/InnoDB, host/port, nama schema/user, privilege user, quota, `open_basedir`, dan Composer/Terminal tersedia. Simpan hasil di checklist internal, tanpa password.
2. **Isolasi:** buat/pastikan schema dan user khusus UAT. Pastikan user tidak punya grant pada database utama. Pastikan domain UAT tidak memakai storage path, `APP_KEY`, mailer, atau kredensial dari deployment produksi.
3. **Siapkan release:** buat backup snapshot pada UAT sesuai prosedur pemilik hosting; staging build Linux PHP 8.5 dengan `composer.lock`, dependency `--no-dev`, dan `public/build`. Jangan backup ke webroot.
4. **Upload SFTP:** upload source ke app root di luar document root, dan hanya isi `public/` ke document root bila cPanel tidak bisa memetakan docroot langsung. Verifikasi path `public/index.php`, static build assets, `.htaccess`, dan permission sebelum membuka domain.
5. **Set konfigurasi rahasia di cPanel:** set environment sesuai §4. Password database dimasukkan langsung pada kolom environment rahasia; jangan melewatkannya sebagai argumen command atau menyalinnya ke terminal/Git/dokumen. Verifikasi `.env` (bila digunakan) tetap di luar webroot.
6. **Database:** pada Phase 3G tidak menjalankan `migrate:status`, migration, reset, atau seeder pada hosting. Sebelum deployment operasional berikutnya, operator yang berwenang harus memastikan target koneksi adalah schema UAT, membuat backup, memeriksa migration status, meninjau setiap migration pending, lalu menjalankan hanya `php artisan migrate --force` setelah persetujuan. Jangan gunakan `migrate:fresh`, `migrate:refresh`, rollback, atau `composer setup`.
7. **Cache:** setelah konfigurasi valid dan migrasi yang diperlukan selesai, jalankan cache optimize sesuai dukungan CLI cPanel. Rebuild cache setelah perubahan konfigurasi; jangan membawa cached config dari environment lain. Jika CLI tidak tersedia atau env hosting tidak masuk ke proses Artisan, hentikan dan minta bantuan provider.
8. **HTTPS dan akses:** aktifkan sertifikat/redirect HTTPS pada domain. Lakukan pemeriksaan file sensitif §7 dari browser eksternal sebelum tester login. Jangan mengaktifkan akun tester sebelum data sintetis serta izin role diverifikasi.
9. **Smoke test:** jalankan checklist §8 pada akun UAT sintetis setelah proses provisioning akun mendapat persetujuan. Jangan memakai akun/password produksi.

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

Implementasi sekarang membangun `exportRows()` sebagai array seluruh hasil terfilter. XLSX kemudian membuat worksheet XML penuh sebagai string dan mengemasnya dengan `ZipArchive`; PDF membangun baris, halaman, object PDF, dan string final di memori. Karena rentang tanggal tidak dibatasi ukuran dataset, ekspor besar dapat mencapai `memory_limit`, `max_execution_time`, quota temp, atau batas response/proxy pada shared hosting. XLSX memerlukan ruang tulis di `sys_get_temp_dir()`; PDF menggunakan memori lebih besar seiring jumlah halaman.

Hosting tidak memberikan nilai limit dan belum ada load test terhadapnya. Uji dengan data sintetis mendekati volume pemakaian yang disetujui. Jangan memperbesar limit atau melonggarkan pembatasan tanpa mengetahui quota paket. Jika ekspor rentang wajar gagal, anggap blocker UAT: kecilkan rentang melalui filter atau siapkan optimasi ekspor terpisah sebelum go-live; jangan menambahkan daemon/worker sebagai jalan pintas.

## 10. Rollback dan pemulihan

- Simpan release sebelumnya di luar webroot dan pertahankan storage persisten. Bila hanya kode/aset berubah dan schema kompatibel, arahkan document root kembali ke release sebelumnya atau pulihkan public files/index path.
- Migration forward dapat membuat release lama tidak kompatibel. Jangan menjalankan rollback migration untuk memaksa kode lama. Tinjau kompatibilitas terlebih dahulu; jika tidak kompatibel, gunakan forward fix yang ditinjau.
- Backup database dan `storage/app/private`/`storage/app/public` harus berasal dari target UAT, tersimpan di luar webroot, dan restore rehearsal dilakukan hanya ke database/direktori uji baru. Tidak ada backup/restore hosting yang diuji pada Phase 3G.
- Jika restore database dibutuhkan, hentikan UAT, verifikasi kembali identitas schema dan backup, lalu minta persetujuan operator. Jangan restore ke database utama atau mengganti schema hanya berdasarkan kemiripan nama.

## 11. Hasil verifikasi dan status pekerjaan

- `composer check-platform-reqs --no-dev`: lulus pada local PHP 8.5.1.
- Local PHP: 8.5.1; Laravel: 13.43.0; local Node: 24.21.0; Vite build manifest tersedia.
- Pemeriksaan source: attachment disimpan pada local/private dan dilayani via authenticated routes; tidak ditemukan panggilan Mail/Notification langsung atau pemakaian public disk untuk bukti.
- UAT reset guard: source mengharuskan MySQL, nama database `spendcheck_uat..._testing`, konfirmasi nama persis, password interaktif, dan menolak `APP_ENV=production`. Prefix schema cPanel yang diberikan tidak cocok allowlist saat ini. Tidak diubah.
- Tidak menjalankan test suite, Vite build, migration status, migration, reset, seeder, deployment, atau smoke test hosting pada tugas dokumentasi ini. Tidak mengubah database utama/UAT, `.env`, atau file source aplikasi.

## Blocker deployment

1. DB host/port, MySQL version/InnoDB, document root aktual, sertifikat HTTPS, dan privilege database UAT belum dikonfirmasi.
2. PHP 8.5 web+CLI extensions (khususnya `pdo_mysql` dan `zip`), execution time, memory limit, upload/post limits, `open_basedir`, temp directory, dan disk quota belum diverifikasi.
3. Database hosting dan akun role UAT tidak boleh diubah/di-seed pada fase ini, jadi smoke test login enam role belum dapat dijalankan di domain.
4. Reset UAT tetap ditolak pada APP_ENV production dan schema prefixed; jangan aktifkan reset hosted UAT sampai ada guard UAT-specific, verifikasi koneksi/schema/storage, dan persetujuan terpisah.
5. Belum ada bukti bahwa backup/restore cPanel dan SFTP rollback dapat dijalankan oleh pemegang akun; lakukan rehearsal setelah akses resmi tersedia.
