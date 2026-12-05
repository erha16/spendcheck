# SpendCheck — Laporan Finalisasi MVP

**Checkpoint:** 2 Desember 2026 (Asia/Jakarta)
**Status:** Paket engineering siap untuk persiapan UAT terkontrol, dengan blocker regression penuh pada checkpoint accountability report. Penerimaan MVP dan kesiapan produksi belum disetujui.

## Ringkasan hasil

- **Keamanan:** SEC-01 diperbaiki. Respons JSON saldo awal memakai field eksplisit dan `public_id`; respons cashflow tidak lagi mengirim ID akun internal. Audit sumber terbatas tidak menemukan temuan critical/high lain pada area yang ditinjau. Ini bukan penetration test atau audit hosting.
- **Integritas finansial:** Tidak ditemukan kesalahan formula atau double-count yang terkonfirmasi pada workflow ledger, bon, reimburse mandiri, cashflow, dan laporan yang ditinjau. `cash_movements` tetap menjadi sumber saldo kas; pencairan bon adalah arus kas, item diterima menjadi beban tanpa movement kas kedua, pembayaran reimburse mengurangi kewajiban, dan transfer netral terhadap pendapatan/beban.
- **Concurrency:** Empat race lintas proses OS kini lulus: settlement acceptance, adjustment review, koreksi cash event, dan pembayaran reimburse. Masing-masing memakai database testing MySQL terisolasi; idempotency, efek tunggal, dan rekonsiliasi diperiksa.
- **UI dan workflow:** Sheet filter transaksi tidak lagi terbuka otomatis saat filter aktif atau setelah reload; nilai/query filter tetap bertahan. QA browser role dan overlay memakai akun/data sintetis di server terisolasi.
- **Performa ekspor:** PDF 10.000 transaksi semula gagal pada batas 128 MiB. Perakitan PDF kini memakai temp stream dan melepas halaman yang selesai; hasil 10.000 transaksi lulus pada 120 MiB tanpa perubahan format/API.
- **PDF audit terpadu:** opsi bukti laporan kini menggabungkan JPG, PNG, serta PDF yang didukung ke satu PDF berindeks dengan nomor halaman dan tautan internal. Jika batas resource atau pemeriksaan berkas gagal, paket ZIP yang sudah ada tetap menjadi fallback.
- **Review independen:** Selesai setelah integrasi. Tidak ada temuan critical/high yang belum terselesaikan; dua catatan medium sebelumnya dinyatakan selesai. Review tidak membuktikan perilaku pada MySQL/MariaDB atau beberapa proses aplikasi serentak.
- **UAT dan produksi:** Belum ada hasil UAT, tanda tangan penerimaan, atau verifikasi deployment revisi saat ini.

## Perubahan penting

- `app/Http/Controllers/OpeningBalanceController.php` dan `app/Http/Controllers/CashflowController.php`: respons JSON membatasi data yang diekspos.
- `app/Services/ReimbursementClaimWorkflow.php`: pemeriksaan idempotency ulang setelah lock untuk pembayaran/koreksi klaim.
- `app/Http/Controllers/OpeningBalancePageController.php`, `resources/views/opening-balances/`, dan `routes/web.php`: halaman saldo awal dan routing.
- View serta feature tests terkait diperbarui untuk regressi respons, hak akses, catatan pengembalian, input tanggal, dan retry pembayaran.
- Tidak ada file migration/seeder source baru; instance browser memakai migration dan UAT seeder yang sudah ada pada DB temp.

## Verifikasi

| Pemeriksaan | Hasil |
|---|---|
| Full suite PHP dengan SQLite in-memory setelah integrasi PDF audit | **247 test: 230 lulus, 0 gagal, 17 dilewati; 2.218 assertions** |
| Suite JavaScript | **16 lulus, 0 gagal, 0 dilewati** |
| Suite MySQL khusus pada MySQL 8.0.30 lokal `_testing` | **17 lulus, 0 gagal, 0 dilewati; 77 assertions** |
| Race reimbursement lintas proses OS | **Lulus:** dua worker PHP terpisah mengembalikan transaction ID yang sama; tersimpan tepat satu transaksi dan satu `reimburse_pay` movement. |
| Race settlement acceptance, adjustment review, cash event correction | **Lulus:** tiga race pada dua worker PHP di schema MySQL khusus; settlement/adjustment tersimpan sekali, cash correction menghasilkan satu replacement/revision dan dua movement reversal/replacement. |
| Targeted workflow/authorization SQLite tests | **78/78 lulus; 736 assertions**, termasuk opening balance, correction, object access, settlement, cash events, disbursement. |
| BA-07 due-date form/access test | **15/15 lulus; 135 assertions** (termasuk dalam targeted set); default 14 hari kalender termasuk rollover tahun. |
| `vendor/bin/pint --dirty --format agent` | Lulus setelah integrasi final |
| `git diff --check` | Lulus |
| `composer check-platform-reqs --no-dev` | Lulus pada PHP lokal 8.5.1 |
| Build Vite | Lulus pada Node lokal 24.21.0 setelah integrasi final |
| Browser role dan UI | Enam akun sintetis dan route matrix sebelumnya; workflow browser tambahan membuat/post satu expense sintetis dan menguji lampiran PDF valid 604 B. Wrong-owner detail/preview/download mendapat 404 tanpa isi atau nama file. Ekspor laporan dengan lampiran menghasilkan ZIP XLSX/PDF dan isi diperiksa. Belum merupakan UAT bisnis penuh. |
| Browser ekspor PDF audit | Dialog ekspor dicek pada viewport 341 px dan 1.164 px; pilihan bukti, endpoint PDF/XLSX, target sentuh, overflow, dan console lulus. Browser tidak mengunduh hasil; merge dan link diverifikasi automated. |
| XLSX/PDF pada 100/1.000/5.000/10.000 transaksi | Lulus; MySQL 8.0.30 lokal, output dan seluruh referensi diperiksa. Waktu, peak memory, ukuran dan limit 128 MiB tercatat pada tabel benchmark. |
| MariaDB | **BLOCKED:** tidak tersedia instalasi/proses MariaDB lokal; hanya MySQL 8.0.30 yang terpasang. |

Full regression PHP dijalankan memakai SQLite in-memory; test khusus concurrency dijalankan pada MySQL 8.0.30 lokal dengan database bersuffix `_testing`. Database tersebut sebelumnya memiliki tiga migration aplikasi yang pending; ketiganya diterapkan melalui `migrate` biasa hanya ke DB testing. Tidak ada `.env`, reset, `migrate:fresh`, atau `migrate:refresh`. Tidak ada database development/UAT hosting/production yang digunakan. Hasil lokal tidak membuktikan kompatibilitas host shared hosting atau MariaDB.

Browser UAT menggunakan SQLite baru di `%TEMP%` dengan `APP_ENV=testing`, enam akun dari `SpendCheckUatSeeder::runWithPassword`, serta session/cache/storage/attachment terisolasi lewat `LARAVEL_STORAGE_PATH`. Ekspor memakai schema MySQL lokal khusus `spendcheck_export_tiered_testing`; dua schema benchmark lokal kini berisi data sintetis dan tidak dibersihkan.

Pada awal setup browser, proses `artisan serve` menulis file session ke `storage/framework/sessions` repo karena `LARAVEL_STORAGE_PATH` tidak diwariskan ke child server. Server dihentikan; artefak session yang tertulis dipertahankan dan tidak dihapus. Server kemudian dijalankan lewat router sementara di temp yang mengatur path sebelum bootstrap; session/cache/storage/attachment terverifikasi hanya berada di temp selama pengujian ulang.

Satu batch parsial 500 baris sintetis di schema benchmark baru sempat dihapus saat setup sebelum instruksi no-delete diterima. Schema itu sebelumnya kosong dan seluruh baris tersebut dibuat oleh agent untuk benchmark; tidak ada data aplikasi sebelumnya yang disentuh. Selanjutnya data sintetis lengkap 10.000 transaksi dibangun dan dipertahankan. Tidak ada penghapusan lain.

Perubahan source: `MinimalPdfExporter` mengurangi peak PDF; halaman transaksi menutup sheet setelah apply/reload tanpa menghilangkan filter. Satu assertion feature test diperbarui agar sesuai perilaku tersebut. Tidak ada perubahan kebijakan bisnis atau migration/seeder source.

### Hasil browser sintetis

| Role | Route yang dicek | Hasil |
|---|---|---|
| Keuangan Sarpras | Dashboard, transaksi, saldo awal, bon, reimburse, arus kas, laporan | 7/7 HTTP 200 |
| Kepala Sarpras | 7 route inti yang sama | 7/7 HTTP 200 |
| Divisi Keuangan | 7 route inti yang sama | 7/7 HTTP 200; kontrol baca-saja belum diuji melalui mutasi |
| Petugas Sarpras | Dashboard, transaksi, bon, laporan; saldo awal, reimburse, arus kas | 4 HTTP 200; 3 HTTP 403 sesuai scope |
| Driver | Dashboard, bon, reimburse, laporan; transaksi, saldo awal, arus kas | 4 HTTP 200; 3 HTTP 403 sesuai scope |
| Admin System | Dashboard; enam route finansial | Dashboard 200; enam route HTTP 403 |

Filter Draft menambahkan `status=draft`, menampilkan hitungan 1, tetap tersimpan setelah reload, dan query `status=draft&page=2` dipertahankan saat pagination. Sheet tertutup setelah apply/reload. Actual viewport dari browser extension: mobile 355×767, tablet 698×931, desktop 1309×818. Sheet mobile berukuran sekitar 355×533 px, mengunci scroll ketika terbuka, Escape menutup dan mengembalikan fokus; panel tablet/desktop 672×391 px berada di viewport. Tidak ada horizontal overflow.

### Benchmark ekspor MySQL 8.0.30

Setiap transaksi menghasilkan dua record laporan (cash movement dan expense). XLSX memuat tepat `2N + 5` worksheet rows dan semua N referensi unik; PDF melewati `pdftotext` dan memuat semua N referensi.

| Format | Transaksi | Durasi | Peak memory | Ukuran output |
|---|---:|---:|---:|---:|
| XLSX | 100 | 865 ms | 26 MiB | 9.179 B |
| XLSX | 1.000 | 481 ms | 32 MiB | 66.406 B |
| XLSX | 5.000 | 1.366 ms | 72 MiB | 318.406 B |
| XLSX | 10.000 | 2.228 ms | 118 MiB | 635.577 B |
| PDF | 100 | 299 ms | 26 MiB | 162.434 B |
| PDF | 1.000 | 315 ms | 34 MiB | 1.614.213 B |
| PDF | 5.000 | 1.091 ms | 72 MiB | 8.068.982 B |
| PDF | 10.000 | 2.085 ms | 120 MiB | 16.147.982 B |

PDF 10.000 diulang dengan `memory_limit=128M`: **lulus**, 2.027 ms, 120 MiB, 16.147.982 B, 10.000 referensi valid. Margin sekitar 8 MiB; batas memori/temp aktual pada shared host belum diverifikasi.

### PDF audit gabungan

- Batas server: 100 lampiran, total bukti 32 MiB, 100 halaman bukti impor, 16 megapiksel per gambar, dan maksimum 250 halaman keluaran termasuk laporan serta indeks. File terenkripsi/rusak, MIME/isi tidak cocok, dan input di luar batas diarahkan ke ZIP fallback.
- Benchmark PHP 8.5.1 pada `memory_limit=128M`: 2.150 baris laporan finansial menghasilkan 239 halaman; lima lampiran menghasilkan enam halaman bukti. Total PDF gabungan 246 halaman, 1.936.076 B, peak memory 30 MiB, dan 359 ms. Pada 2.400 baris laporan menghasilkan 267 halaman, sehingga merge ditolak oleh guard dan ZIP fallback dipilih sebelum komposisi.
- Smoke library: FPDI mengimpor PDF dua halaman; FPDF menambahkan JPG/PNG, tautan internal, dan teks Indonesia. Composer dry-run menyatakan tidak ada paket perlu diubah; `composer check-platform-reqs` lulus. PHP 8.5.1, FPDF 1.8, FPDI 2.6.7. GD tersedia; Imagick tidak tersedia dan keduanya bukan requirement ekspor.
- Contoh review sintetis: `release-artifacts/pdf-audit-synthetic-example.pdf` (12.096 B, sembilan halaman, lima tautan internal). Memuat pengeluaran biasa, beberapa bukti transaksi, bon/settlement, reimburse mandiri, gambar JPG/PNG, serta dua PDF bukti multipage.
- Automated `FinancialReportingTest`: **17 test lulus, 0 gagal; 221 assertions**. Full regression: **247 test, 230 lulus, 0 gagal, 17 dilewati; 2.218 assertions**. Pint, `git diff --check`, dan Vite build lulus.
- Hosting tidak diakses atau diubah. Tidak ada extension tambahan yang diwajibkan selain platform package requirements yang sudah dicek; filesystem private/temp yang dapat ditulis tetap dibutuhkan. Limit runtime dan quota aktual harus diverifikasi pada paket hosting.

**Playwright tooling:** Skill terpasang berada di `C:\Users\SIPPM 03\.codex\vendor_imports\skills\skills\.curated\playwright`. CLI wrapper tersedia tetapi `@playwright/cli` tidak ada di cache/global dan fetch `npx` ditolak (`EACCES`) sebelum browser dijalankan. Ekstensi Playwright yang tersedia menolak named isolated context, sehingga smoke test memakai satu default context yang sama dan navigasi eksplisit. Perintah navigasi berhasil; tidak ada instalasi Playwright/Chromium.

## Final policy and UAT readiness checkpoint — 2 Desember 2026

### Kebijakan dan targeted verification

- Pemilik kebutuhan menyetujui BA-01 sampai BA-10 pada 2 Desember 2026 (Asia/Jakarta). `BUSINESS_DECISION_REGISTER.md` kini mencatat status kebijakan APPROVED terpisah dari verifikasi implementasi. Tidak ada keputusan bisnis BA-01..BA-10 yang masih terbuka.
- BA-07 menjadi satu-satunya perubahan implementasi baru: form bon sekarang mengisi default 14 hari kalender dan tetap dapat diedit. Frozen-time test memeriksa pergantian tahun (30 Des 2026 → 13 Jan 2027).
- Targeted authorization/workflow suite lulus **78/78 test, 736 assertions** pada SQLite `:memory:`; suite form/access lulus **15/15 test, 135 assertions**. Ini verifikasi teknis, bukan business UAT.

### Race lintas proses OS

MySQL 8.0.30 lokal telah diverifikasi sebelum menggunakan schema baru `spendcheck_business_final_testing`; schema sebelumnya tidak ada, dibuat kosong, lalu 20 migration diterapkan dengan `migrate` biasa. Tiga workflow memakai proses PHP terpisah dan fixture sintetis:

| Workflow | Hasil proses dan rekonsiliasi |
|---|---|
| Settlement acceptance | Satu proses menerima; proses kedua konflik. Tepat satu audit acceptance, accepted expense 125.00, tanpa movement kas. |
| Review adjustment | Satu proses menyetujui; proses kedua konflik. Tepat satu audit review, accepted expense 90.00, tanpa movement kas. |
| Koreksi cash event | Kedua proses mengembalikan replacement ID yang sama (6). Satu replacement dan satu revision; event asal reversed; return bersih 100.00, outstanding 50.00, status `return_due`, dan tepat dua movement baru untuk reversal/replacement. |

Keempat race process-level termasuk pembayaran reimbursement yang sudah lulus pada checkpoint sebelumnya. Schema dan fixture sintetis dipertahankan. Tidak ada database development, hosting, atau production yang dipakai.

### Browser dan paket lampiran

Browser extension memakai default context dan satu server lokal `127.0.0.1:8137`. Koneksi aktual sebelum aksi diverifikasi sebagai SQLite 3.49.2 pada DB temp; session/cache/storage juga hanya berada di direktori temp. Enam akun sintetis berasal dari instance UAT yang sudah disiapkan.

- Dari UI Keuangan Sarpras dibuat dan diposting satu expense sintetis Rp1.500 dengan item kategori UAT. Halaman menampilkan success dan detail/audit transaksi.
- PDF fixture valid 604 B dilampirkan. Preview dan download mendapat HTTP 200, `application/pdf`, `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`, dan disposition inline/attachment sesuai mode. `pdftotext` mengekstrak teks fixture.
- Petugas bukan pemilik mendapat HTTP 404 pada detail transaksi, preview, dan download; respons tidak mengandung isi PDF atau nama file.
- Ekspor laporan `include_attachments=1` menghasilkan ZIP HTTP 200 untuk XLSX dan PDF. Isi kedua arsip diperiksa: laporan, `Lampiran/L-001/uat-e2e-valid.pdf` berukuran 604 B, daftar lampiran, serta peringatan PDF. Angka laporan tetap hasil ekspor server.
- Hit-test pemilih akun sempat gagal pada klik mouse, tetapi opsi dapat difokuskan dengan Tab dan dipilih dengan Enter. Tidak ada repro clipping/z-index yang mengonfirmasi bug UI; tidak ada perubahan UI.
- Tiga record console error berasal dari fetch 404 yang sengaja dilakukan untuk menguji denial. Browser tidak mengungkap error aplikasi pada aksi yang lulus. Denial lampiran khusus Admin dan akses Head/Divisi Keuangan ke bukti belum dites lewat browser.

Server telah berhenti dan port 8137 tidak mempunyai listener pada pemeriksaan akhir. DB/temp fixture sintetis dipertahankan; tidak ada cleanup destruktif.

### Blocker yang masih berlaku

- **Keputusan bisnis:** tidak ada BA-01..BA-10 yang terbuka. Penerimaan UAT tetap menunggu tester/pemilik bisnis.
- **Teknis:** tidak ditemukan kegagalan implementasi pada targeted tests/races. Browser belum menjalankan seluruh workflow bon, reimburse, saldo awal, income tanpa item, transfer, atau mutasi baca-saja Kepala/Divisi.
- **Environment:** MariaDB lokal tidak tersedia; cPanel tidak diakses. Kompatibilitas MariaDB, PHP web/CLI, HTTPS, privilege/schema, storage/session/cache, upload/temp quota, serta batas memory/time hosting belum diverifikasi. Checklist cPanel ditambahkan ke Phase 3G. Ekspor 10.000 transaksi sebelumnya menggunakan 118 MiB XLSX dan 120 MiB PDF pada limit 128 MiB; target hosting 256 MiB bila paket mendukung perlu dikonfirmasi dan diuji.

## Batasan dan pekerjaan tersisa

1. Browser route smoke, filter persistence, satu expense sampai posted, PDF attachment preview/download dan paket ZIP telah diverifikasi memakai fixture sintetis. Alur bisnis lengkap, aksi baca-saja Divisi Keuangan, dan penerimaan formal tetap belum dilakukan; jalankan skenario F01-F04 dan checklist lanjutan dengan bukti serta rekonsiliasi oleh tester.
2. Lampiran sudah diuji langsung: Petugas yang bukan pemilik mendapat 404 tanpa isi/filename. Akses lampiran browser oleh Admin serta hak baca Kepala/Divisi Keuangan belum diuji khusus. Paket lampiran ekspor XLSX/PDF kini terverifikasi.
3. Kebijakan BA-01 sampai BA-10 kini disetujui pemilik kebutuhan pada 2 Desember 2026 dan diselaraskan dalam register/desain/panduan. Tidak ada keputusan bisnis yang masih terbuka untuk BA-01..BA-10. Verifikasi implementasi targeted dan UAT bisnis tetap terpisah; lihat [BUSINESS_DECISION_REGISTER.md](BUSINESS_DECISION_REGISTER.md).
4. MariaDB tidak terpasang lokal. Verifikasi host tetap diperlukan untuk PHP web/CLI, kompatibilitas MariaDB/migration, HTTPS, permission/quota, batas waktu/memori/temp export, backup/restore, dan rollback. PDF 10k lulus di 128 MiB tetapi hanya menyisakan sekitar 8 MiB headroom; batas host/temp aktual perlu dikonfirmasi. Prosedur deployment dan checklist cPanel tersedia di [PHASE_3G_SHARED_HOSTING_DEPLOYMENT.md](PHASE_3G_SHARED_HOSTING_DEPLOYMENT.md).

Keputusan bisnis dan langkah UAT mengacu pada [PHASE_3A_DESIGN.md](../PHASE_3A_DESIGN.md), [PHASE_3B_DESIGN.md](../PHASE_3B_DESIGN.md), dan [PHASE_3F_UAT_PLAN.md](PHASE_3F_UAT_PLAN.md). Panduan operasional tersedia di [USER_GUIDE.md](USER_GUIDE.md).

## Accountability report enhancement checkpoint — 2 Desember 2026

- Dialog ekspor kini memilih Laporan keuangan, Pertanggungjawaban, atau Arsip transaksi. Filter periode dipertahankan; nama dan ekstensi keluaran dinamis. PDF/Excel standar, PDF audit, dan paket ZIP tetap tersedia. Error 422 ditampilkan dalam dialog tanpa fallback format diam-diam.
- PDF pertanggungjawaban memakai dataset laporan dan collector bukti yang sama, mengelompokkan transaksi langsung/bon/reimburse, menampilkan rincian item, konteks koreksi, jumlah bukti gagal, indeks halaman, tautan internal dan tombol kembali ke ringkasan. Layout adaptif memilih side-by-side/grid/stacked/continuation; layout full menyediakan bukti besar. Perhitungan nominal tetap berasal dari reporting service.
- Guard tetap 100 lampiran, 32 MiB bukti, 100 halaman bukti impor, 16 MP/gambar, 250 halaman keluaran, dengan temporary file pada private storage dan cleanup. Uji benchmark sintetis pada PHP 8.5.1 berhasil di `memory_limit=128M` dan `256M`; puncak batch tertinggi 40 MiB untuk 100 attachment.

| Kasus | Layout | Grup / bukti | Halaman | Waktu 128M / 256M | Peak batch | Ukuran |
|---|---|---:|---:|---:|---:|---:|
| 10 transaksi campuran | Adaptif | 10 / 10 | 13 | 96 / 107 ms | 28 MiB | 187.272 B |
| 10 transaksi campuran | Full | 10 / 10 | 13 | 131 / 96 ms | 28 MiB | 187.245 B |
| 50 transaksi campuran | Adaptif | 50 / 50 | 55 | 554 / 522 ms | 32 MiB | 1.049.087 B |
| 50 transaksi campuran | Full | 50 / 50 | 55 | 540 / 540 ms | 32 MiB | 1.047.684 B |
| 50 grup, 100 gambar | Adaptif | 50 / 100 | 52 | 1.066 / 1.067 ms | 40 MiB | 2.102.781 B |
| 50 grup, 100 gambar | Full | 50 / 100 | 103 | 1.122 / 1.076 ms | 40 MiB | 2.139.091 B |

Campuran 10/50 memuat JPG, PNG, dan PDF bukti tiga halaman. Pada 100 file, 100 halaman impor tepat mencapai guard; PDF multipage tambahan akan menolak ekspor dan meminta Arsip transaksi. Semua bukti dalam benchmark berhasil dirender, tanpa placeholder. Hasil per-limit tersedia di `release-artifacts/accountability-benchmark-128m.json` dan `accountability-benchmark-256m.json`.

Contoh sintetis: `accountability-report-10-transactions-adaptive.pdf`, `accountability-report-10-transactions-full.pdf`, `accountability-report-mixed-evidence.pdf`, dan `accountability-report-bon-and-reimburse.pdf`. Screenshot dialog: `accountability-export-modal-desktop.png` dan `accountability-export-modal-mobile.png`. PDF lama `pdf-audit-10-transactions-reconciled.pdf` tetap tersedia sebagai pembanding; laporan baru menampilkan item, metadata dan bukti terkelompok di dekat halaman tujuan, sedangkan laporan lama berorientasi pada indeks bukti audit.

Playwright lokal memakai salinan SQLite sintetis dan storage terisolasi. Desktop/mobile responsif, pilihan/ekstensi, unduhan pertanggungjawaban HTTP 200, state error 422, Escape/focus return, dan isi PDF yang dirender sudah diperiksa. Screenshot bukan persetujuan Business UAT. Persyaratan hosting tidak berubah: PHP 8.5, GD opsional tersedia untuk verifikasi dimensi; Imagick tidak diperlukan. Private/temp storage yang dapat ditulis tetap dibutuhkan.

## Batas tindakan dan status Git

`.env` dan hosting tidak diubah. Migration biasa dijalankan pada tiga database test lokal baru/terisolasi (SQLite browser, MySQL export); seeder UAT hanya dijalankan pada SQLite temp. Tidak ada reset, `migrate:fresh`, `migrate:refresh`, atau database development/UAT hosting/production yang dipakai. Tidak ada commit atau push baru. Commit lokal sebelumnya `03a60b9` tetap ada; branch lokal `main` tercatat satu commit di depan `origin/main`. Perubahan workspace dan untracked files lain tetap dipertahankan.

## Accountability report enhancement checkpoint (superseded)

The earlier partial report used stale PHPUnit cache output. The recovery results below replace that status.

## Accountability report enhancement - pemulihan 3 Desember 2026

**Status: READY FOR USER VISUAL REVIEW.**

- Baseline regression sebelum patch visual: **254 test, 237 lulus, 0 gagal, 17 dilewati; 2.391 assertions**. Log: `release-artifacts/regression-baseline-2026-12-03.log`; exit code 0.
- Targeted regression terbaru: **32 test, 32 lulus, 0 gagal; 584 assertions**. Log: `release-artifacts/regression-targeted-final-2026-12-03.log`; exit code 0.
- Full regression pascaintegrasi dijalankan satu kali: **262 test, 245 lulus, 0 gagal, 17 dilewati; 2.581 assertions**. Log, JUnit, dan exit code 0: `release-artifacts/regression-full-final-2026-12-03.log`, `.xml`, dan `.exit-code`.
- Temuan PDF lama: total Rp2.597.500 sama dengan lima kali Rp519.500, sementara tiga grup rincian berjumlah Rp1.558.500. Snapshot dataset/generator PDF lama tidak tersedia untuk memastikan apakah duplikasi berasal dari fixture sintetis, builder, atau agregasi. Implementasi sekarang memakai total reporting service, menguji transaksi dengan 0/1/2 attachment, dan menolak ekspor bila total grup tidak cocok dengan realisasi terfilter.
- Benchmark layout adaptif 10/50/100 grup: **4/16/29 halaman**, sekitar **13/39/81 ms**, puncak **62 MiB**; hasil di `release-artifacts/accountability-layout-benchmark-2026-12-03.json`. Benchmark PDF gabungan end-to-end (termasuk staging) di `release-artifacts/accountability-merged-pdf-benchmark-2026-12-03.json`; adaptive dan full 10 transaksi juga lulus pada `memory_limit=128M`, puncak **56/58 MiB**. Guard: 100 attachment, 32 MiB input, 100 halaman bukti impor, 16 MP per gambar, 250 halaman keluaran, dan estimasi kebutuhan memori sebelum staging.
- PDF review terbaru ada di `release-artifacts/visual-review-2026-12-03/`: adaptive 7 halaman, full 11, mixed evidence 7, bon/reimburse 12. Seluruh **37 halaman** dirender di Chromium/Playwright dan ditinjau. Automated test memeriksa tujuan internal link mengarah ke objek halaman PDF yang valid.
- Fixture mencakup JPG/PNG kecil, landscape, invoice PDF multipage, beberapa bukti per transaksi, item settlement/reimburse, bukti pengajuan/pencairan/pengembalian/pembayaran kekurangan, dengan nominal dan nomor pemilik yang sesuai.
- Tidak ada requirement hosting tambahan: PHP 8.5 serta private/temp storage yang writable. GD opsional, Imagick tidak dibutuhkan; tidak ada dependency runtime baru. Tidak ada commit/push.
