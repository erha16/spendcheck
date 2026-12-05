# SpendCheck — Checklist Eksekusi UAT

Checklist ini melengkapi [Rencana UAT Phase 3F](PHASE_3F_UAT_PLAN.md) dan panduan tester. Gunakan database serta lampiran sintetis yang terisolasi. Jangan menjalankan reset atau test terhadap database development, UAT hosting, atau production.

**Status:** UAT bisnis formal dan persetujuan belum dilakukan. Kolom verifikasi teknis berisi bukti engineering saja dan tidak membuat kolom Business UAT PASS.

## Persiapan

- [x] Verifikasi aplikasi dan koneksi memakai database testing lokal terisolasi; tidak memakai UAT/production.
- [x] Gunakan enam akun role sintetis dan fixture UAT.
- [x] BA-01 sampai BA-10 disetujui pemilik kebutuhan pada 2 Desember 2026; persetujuan kebijakan dicatat terpisah dari hasil UAT di [register keputusan bisnis](BUSINESS_DECISION_REGISTER.md).
- [ ] Catat versi aplikasi, tanggal, browser, pelaksana, dan bukti yang sudah disamarkan.
- [ ] Jangan isi tanda tangan penerimaan sebelum seluruh kriteria business UAT terpenuhi.

## Skenario inti

Untuk setiap baris, isi pelaksana/tanggal dan tautan bukti internal yang disamarkan. Gunakan expected result rinci pada rencana Phase 3F. **Business UAT tetap “Belum dilakukan” sampai tester bisnis menjalankan skenario dan mencatat bukti.**

| ID | Skenario | Verifikasi teknis | Business UAT | Pelaksana / tanggal | Bukti / temuan |
|---|---|---|---|---|---|
| F01 | Pemasukan, pengeluaran, dan transfer | Parsial: browser membuat dan mem-post satu expense sintetis Rp1.500 beserta PDF. Income tanpa item dan transfer belum dijalankan lewat browser. | Belum dilakukan |  | Lihat `MVP_FINALIZATION_REPORT.md`. |
| F02 | Bon parsial, revisi item, bukti, dan pengembalian sisa | Feature tests ada; workflow browser lengkap belum dijalankan. | Belum dilakukan |  | Gunakan angka dan langkah di Phase 3F UAT-F02. |
| F03 | Bon overspend dan pembayaran kekurangan | Feature/MySQL workflow tests ada; workflow browser lengkap belum dijalankan. | Belum dilakukan |  | Gunakan Phase 3F UAT-F03. |
| F04 | Koreksi transaksi posted dan adjustment bon | Automated correction/adjustment tests dan MySQL process race lulus; koreksi browser lintas periode belum dilakukan. | Belum dilakukan |  | BA-01/02 disetujui; bukti teknis di laporan finalisasi. |
| A01 | Petugas Sarpras: hak dan scope objek | Automated object-scope/denial tests lulus; browser wrong-owner attachment denial diuji untuk Petugas lain. | Belum dilakukan |  | `OperationalAdvanceAccessTest`, `TransactionWorkflowTest`. |
| A02 | Driver: hak, scope, dan self-review | Automated scope/self-review tests lulus; browser route smoke role pernah lulus. | Belum dilakukan |  | `OperationalAdvanceAccessTest`, settlement tests. |
| A03 | Keuangan Sarpras: pemrosesan serta larangan self-approval | Automated authorization, correction reason/audit, dan opening-balance separation tests lulus. | Belum dilakukan |  | Targeted tests 78/78. |
| A04 | Kepala Sarpras menyetujui/menolak saldo awal; Divisi Keuangan read-only | Automated permission tests mencakup approval saldo awal dan denial mutasi lain. Route smoke halaman baca lulus; percobaan mutasi browser khusus kedua role belum dilakukan. | Belum dilakukan |  | Kepala tidak mendapat mutasi finansial lain; Divisi Keuangan tidak memiliki write. |
| A05 | Admin System tidak memiliki akses finansial otomatis | Browser route smoke memberi dashboard 200 dan enam route finansial 403; automated permission tests lulus. | Belum dilakukan |  | Denial lampiran browser khusus Admin masih belum diuji. |
| A06 | Lampiran privat, otorisasi, MIME, dan ukuran | PDF valid 604 B preview/download 200; Petugas bukan pemilik mendapat 404 tanpa isi/nama file. Paket XLSX/PDF ZIP dan isinya diverifikasi. Akses lampiran Admin/Head/Divisi belum diuji browser. | Belum dilakukan |  | Header `nosniff`, `private, no-store`; detail di laporan. |
| A07 | Pembatalan bon draft dan larangan membatalkan setelah pencairan | Automated workflow regression tersedia; browser end-to-end belum dilakukan. | Belum dilakukan |  | Catat status dan audit event. |
| A08 | Overdue, bukti, revisi berulang, batch parsial, dan item rejected | Automated settlement tests tersedia; overdue submission browser dan semua state visual belum dilakukan. | Belum dilakukan |  | Item tanpa bukti harus ditolak; overdue tidak memblokir pertanggungjawaban. |
| R01 | Rekonsiliasi dashboard, saldo, beban, dan kewajiban | Ledger/reconciliation tests dan process races lulus; business UAT belum mencocokkan semua angka layar. | Belum dilakukan |  | Pastikan payout bukan beban dan item accepted tidak membuat movement kedua. |
| R02 | Filter laporan serta kesesuaian layar, XLSX, dan PDF | Filter persistence dan benchmark ekspor sintetis lulus; rekonsiliasi angka layar-ekspor UAT belum dilakukan. | Belum dilakukan |  | Rincian benchmark di `MVP_FINALIZATION_REPORT.md`. |
| R03 | PDF audit terpadu, indeks bukti, nomor halaman, tautan internal, dan fallback ZIP | Otomatis: JPG/PNG dan PDF multipage, indeks/tujuan internal, 10 transaksi dengan hash identik, attachment berbeda tetap dipetakan terpisah, rekonsiliasi nominal dan fallback teruji. Browser merender dan meninjau seluruh halaman empat PDF sintetik; tujuan tautan internal menunjuk objek halaman yang valid. Business UAT dan unduhan dari hosting belum dilakukan. | Belum dilakukan |  | PDF terbaru ada di `release-artifacts/visual-review-2026-12-03/`; skenario bisnis tetap UAT-R03. |
| I01 | Retry/idempotency tanpa event atau beban ganda | Automated idempotency tests lulus; UAT bisnis belum dilakukan. | Belum dilakukan |  | Pembayaran reimbursement memakai idempotency key. |
| I02 | Concurrency pada database MySQL testing terpisah | Empat race OS-process lulus: settlement, adjustment, cash correction, dan reimbursement payment. | Belum dilakukan |  | Schema `spendcheck_business_final_testing`; jangan jalankan di hosting. |

## Verifikasi kesiapan UAT tambahan

Kolom teknis tidak menggantikan sign-off bisnis. Jika ada skenario terhambat, tandai penyebabnya **teknis**, **environment**, atau **keputusan bisnis**. BA-01 sampai BA-10 sudah disetujui; jangan menandai kebijakan tersebut sebagai blocker terbuka.

| ID | Skenario dan hasil yang diharapkan | Verifikasi teknis | Business UAT | Pelaksana / tanggal | Bukti / temuan |
|---|---|---|---|---|---|
| OB01 | Keuangan Sarpras mengusulkan saldo awal; Kepala Sarpras menyetujui/menolak; movement tercatat satu kali setelah approval. | Workflow/page feature tests lulus; browser belum menjalankan seluruh transisi. | Belum dilakukan |  | BA-05 disetujui. |
| OB02 | Self-approval ditolak; jika Kepala tidak tersedia, request tetap pending tanpa fallback. | Automated self-approval regression lulus. | Belum dilakukan |  | Tidak ada fallback pada MVP. |
| RI01 | Driver membuat klaim reimburse mandiri; Keuangan Sarpras review dan membayar. | Automated lifecycle tests lulus; browser create/review/pay end-to-end belum dilakukan. | Belum dilakukan |  | BA-10 disetujui. |
| RI02 | Koreksi reimbursement posted dan retry idempotent menjaga satu transaksi/movement serta histori. | Automated workflow dan race pembayaran dua proses lulus. | Belum dilakukan |  | Koreksi bisnis via reversal/replacement. |
| MN01 | Keuangan Sarpras mengajukan bon atas mandat tanpa lampiran mandat tambahan; alasan wajib dan diaudit. | Automated authorization/reason/audit regression lulus. | Belum dilakukan |  | BA-08 disetujui. |
| OD01 | Override saldo negatif hanya Keuangan Sarpras, dengan alasan wajib dan audit; nominal tetap divalidasi secara teknis. | Automated finance-only override/reason tests lulus. | Belum dilakukan |  | BA-04 disetujui; tanpa limit nominal bisnis. |
| ATT01 | Uji URL langsung, preview/download, paket laporan, akses owner, Kepala, Divisi Keuangan, Admin, dan wrong-owner. | Owner dan wrong-owner Petugas diuji; ZIP XLSX/PDF berisi laporan, PDF 604 B, indeks, dan peringatan PDF. Role Admin/Head/Divisi untuk file masih perlu diuji. | Belum dilakukan |  | Wrong-owner mendapat 404 tanpa body/filename. |
| UX01 | Uji saldo awal, transaksi, bon, reimburse, dashboard, laporan, modal dan responsive layout. | Route smoke dan overlay/filter responsive sebelumnya lulus; expense + lampiran diuji. Tidak ditemukan overlay defect; hit-test akun berhasil lewat keyboard. | Belum dilakukan |  | Viewport aktual sebelumnya: mobile 355 x 767; tablet 698 x 931; desktop 1309 x 818. |
| FP01 | Filter/pagination tetap berlaku pada layar dan ekspor. | Filter `status=draft` bertahan sesudah apply/reload/page 2; kesesuaian angka belum jadi business UAT. | Belum dilakukan |  | Catat filter serta row count di bukti. |
| EXP01 | Benchmark XLSX/PDF dan paket lampiran pada volume serta limit hosting yang disetujui. | Benchmark lama XLSX/PDF dan benchmark PDF gabungan sintetis pada 128 MiB lulus; hosting belum diuji. | Belum dilakukan |  | Penggabungan dibatasi maksimal 250 halaman total, 100 lampiran, 32 MiB bukti, 100 halaman impor dan 16 MP/gambar; detail di `MVP_FINALIZATION_REPORT.md`. |
| EXP02 | Ekspor Keuangan (PDF, PDF audit, Excel), Pertanggungjawaban (adaptif/full), dan Arsip transaksi (PDF/Excel dalam ZIP); nama, ekstensi, filter, loading/error, keyboard, dan download sesuai pilihan. | Playwright lokal: desktop/mobile, kombinasi keluaran, download pertanggungjawaban HTTP 200, state 422, Escape/focus return; PDF sintetis dirender dan ditinjau. | Belum dilakukan |  | Screenshot dan empat PDF sintetis di `release-artifacts/`; browser smoke teknis bukan business UAT. |
| EXP03 | Cocokkan nomor, tanggal, item/nominal, bukti, halaman indeks, tautan internal, multipage, dan placeholder pada PDF pertanggungjawaban. | Automated reconciliation, evidence ownership, wrapping, planner geometry, dan link-destination tests lulus. Browser memeriksa seluruh 37 halaman dari empat PDF sintetis; transaksi, setiap item bon/reimburse, dan nominal nota sesuai fixture. | Belum dilakukan |  | Gunakan empat PDF pada `release-artifacts/visual-review-2026-12-03/`; Business UAT tetap memerlukan reviewer. |
| BA07 | Due date bon default 14 hari kalender, dapat diedit; overdue tidak memblokir settlement. | Default/rollover test lulus; browser overdue submission belum diuji. | Belum dilakukan |  | `OperationalAdvanceAccessTest`. |

## Rekonsiliasi finansial

- [ ] Catat saldo awal dan saldo akhir tiap akun kas.
- [ ] Cocokkan kas masuk/keluar dan transfer dengan `cash_movements`.
- [ ] Cocokkan beban final dengan expense posted, item bon accepted, adjustment yang disetujui, dan klaim reimburse yang disetujui.
- [ ] Pastikan payout bon bukan beban, return/reimburse payable bukan beban baru, dan transfer tidak mengubah total kas.
- [ ] Rekam seluruh selisih sebagai FAIL; jangan memperbaiki data langsung di database untuk memaksa cocok.

## Penerimaan

UAT hanya diterima pemilik bisnis setelah skenario wajib lulus, selisih ditangani, rekonsiliasi cocok, dan bukti ditinjau. Belum ada business UAT PASS yang dicatat.

| Peran persetujuan | Nama | Tanggal | Status / catatan |
|---|---|---|---|
| Pengguna bisnis Sarpras |  |  | Belum dilakukan |
| Keuangan Sarpras |  |  | Belum dilakukan |
| Kepala Sarpras |  |  | Belum dilakukan |
| Divisi Keuangan |  |  | Belum dilakukan |
| Admin System |  |  | Belum dilakukan |
| Penanggung jawab UAT |  |  | Belum dilakukan |


## Feature freeze dan minor UAT feedback

Feature freeze ditetapkan pada 3 Desember 2026. Persetujuan visual atas empat PDF Accountability Report (bon/reimburse, mixed evidence, adaptif, dan lengkap) telah diberikan sebelum persetujuan deployment UAT. Tidak ada perubahan source yang dibuat untuk catatan minor berikut; catat sebagai feedback UAT dan evaluasi setelah UAT sesuai prioritas:

- Pengulangan nominal pada transaksi single-item.
- Istilah ?Item settlement? belum sepenuhnya berbahasa Indonesia.
- Ukuran bukti landscape pada layout berdampingan.
- Keterbacaan nota asli.
- Konsistensi status reimburse dengan pembayaran tercatat.

## Smoke test post-deployment cPanel

Jalankan hanya setelah release disetujui dan backup diverifikasi. Gunakan akun serta data sintetis UAT; jangan masukkan data keuangan asli. Isi status, waktu, pelaksana, dan bukti tersamarkan pada kolom.

| Area | Langkah dan expected result | Status / waktu | Bukti / temuan |
|---|---|---|---|
| Login/session | Login, reload, logout; session bertahan dan cookie hanya melalui HTTPS. | Belum diuji | |
| RBAC | Keuangan Sarpras dapat menjalankan wewenangnya; Petugas/Driver hanya scope sendiri; Kepala dan Divisi Keuangan read-only sesuai izin; Admin tidak otomatis mendapat akses finansial. Uji satu akses salah-owner ditolak. | Belum diuji | |
| Transaksi | Buat pemasukan, pengeluaran, dan transfer sintetis; verifikasi saldo ledger dan transfer tidak menambah pendapatan/beban. | Belum diuji | |
| Bon | Uji persetujuan/pencairan, item settlement diterima, pengembalian sisa, dan pembayaran kekurangan; cocokkan posisi kas, beban, dan status. | Belum diuji | |
| Reimburse | Buat klaim mandiri, review, persetujuan, pembayaran, dan cek laporan; pastikan payout bukan beban kedua. | Belum diuji | |
| Lampiran | Upload JPG/PNG/PDF, preview/download via aplikasi, dan pastikan akses pengguna salah ditolak tanpa membocorkan nama/konten. | Belum diuji | |
| Filter | Terapkan periode/status/akun pada laporan; ekspor mengikuti filter aktif. | Belum diuji | |
| Ekspor | Unduh PDF standar; PDF audit gabungan dengan index/link; XLSX; XLSX + lampiran ZIP; arsip transaksi ZIP; laporan pertanggungjawaban adaptif dan lengkap. Pastikan format/nama/isi sesuai. | Belum diuji | |
| Rekonsiliasi | Cocokkan transaksi, kas, beban final, settlement, reimburse, jumlah bukti, nomor halaman dan indeks pada layar serta ekspor. | Belum diuji | |
| Keamanan hosting | Pastikan URL `.env`, `.git`, `vendor`, `storage`, dump/backup ditolak dan directory listing tidak aktif. | Belum diuji | |

**Gate:** seluruh langkah teknis harus lulus dan persetujuan visual PDF harus tercatat sebelum status UAT dibuka. Jika ada selisih, akses yang keliru, ekspor gagal, atau kebocoran berkas, tandai FAIL dan hentikan smoke test terkait.
