# Audit UX/UI SpendCheck

**Tanggal audit:** 25 November 2026  
**Cakupan:** seluruh halaman Blade, route/controller terkait, enam role pada `AccessControlSeeder`, dan batas bisnis Phase 3A/3B. Audit ini tidak mengubah perilaku aplikasi.

**Status dokumen:** snapshot historis pada tanggal di atas; temuan dan rekomendasi di bawah bukan penilaian atas kondisi UI terbaru. Lihat [audit UI/UX terbaru](design-system/UI_UX_AUDIT.md), [progres implementasi](design-system/IMPLEMENTATION_PROGRESS.md), dan panduan [design system](design-system/README.md) untuk pola serta perubahan berikutnya.

## Ringkasan

SpendCheck sudah memiliki fondasi kontrol yang kuat: permission backend, scope bon milik sendiri, workflow posting, koreksi posted dengan reversal/replacement, serta audit trail. Enam role juga didefinisikan eksplisit. Semua ini harus dipertahankan.

Pengalaman visual masih terasa seperti kumpulan halaman administrasi. Navigasi global menampilkan banyak tautan permission dalam satu daftar dan menjadi deret horizontal di mobile. Dashboard memuat banyak angka dan grafik sekaligus, tetapi belum mengutamakan “apa yang harus saya lakukan sekarang”. Daftar transaksi, pemeriksaan, bon, cashflow, pengguna, dan master data didominasi tabel lebar. Form transaksi dan pertanggungjawaban meminta banyak keputusan dalam satu halaman.

Arah redesign: beranda per role menjadi pintu masuk tugas dan aktivitas; pencatatan dimulai dari aksi yang jelas; daftar kerja menjadi feed/list yang mudah dipindai; filter dan detail lanjutan dibuka saat diperlukan. Kesederhanaan tampilan tidak boleh menghapus bukti, alasan, status workflow, pemisahan tugas, audit, atau konfirmasi finansial.

## Metode dan batas audit

- Memetakan view di `resources/views`, route di `routes/web.php`, role/permission dari `database/seeders/AccessControlSeeder.php`, dan controller/workflow terkait.
- Mengelompokkan halaman berdasarkan tugas pengguna, bukan nama file saja.
- Menjadikan `PHASE_3A_DESIGN.md`, `PHASE_3B_DESIGN.md`, dan `AGENTS.md` sebagai batas bisnis dan keamanan.
- Tidak melakukan usability test, pengukuran aksesibilitas otomatis, atau inspeksi browser di berbagai ukuran layar. Prioritas adalah hipotesis untuk divalidasi pada UAT.

## Temuan audit

### Dampak tinggi

1. **Navigasi tidak berorientasi role/tugas.** `layouts/app.blade.php` merender tautan permission dalam satu daftar. Role operasional melihat istilah yang tidak relevan; role dengan permission luas mendapat menu panjang. Di ponsel nav menjadi deret horizontal yang dapat overflow dan lokasi halaman kurang jelas.
2. **Dashboard terasa seperti laporan ringkas.** `dashboard.blade.php` memuat periode tanggal, beberapa KPI, grafik dan breakdown. Tugas tertunda, draft yang perlu diteruskan, atau kewajiban bon belum menjadi fokus visual. Saldo kas, beban final dan pencairan bon memerlukan pembedaan label/konteks agar tak disalahartikan.
3. **Transaksi dan antrean pemeriksaan berpusat pada tabel.** `transactions/index.blade.php` dan `review-queue.blade.php` memakai kolom padat; pengguna perlu membaca banyak kolom untuk memahami nilai, status, pelaku dan tindakan. Pada layar kecil tabel perlu digeser.
4. **Form pengeluaran meminta banyak input sekaligus.** `transactions/form.blade.php` memuat metadata, rincian item, bukti dan kondisi koreksi. Form transfer terpisah, tetapi bahasa dan pola antarform perlu konsisten. Quick entry/template belum tampak.
5. **Bon menggabungkan banyak status dan aksi.** Daftar bon menampilkan banyak nominal per baris. Detail bon dapat memuat histori, rekonsiliasi, lampiran, pemeriksaan, pencairan dan koreksi dalam satu halaman. Informasi lengkap dibutuhkan, tetapi ringkasan dan tindakan berikutnya perlu lebih menonjol.
6. **Pertanggungjawaban berulang terasa berat.** Form batch berisi item dan bukti dalam tampilan panjang. Review per item, revisi dan histori perlu tetap jelas tanpa membuat pengguna mengulang konteks.

### Dampak menengah

7. **Bahasa belum seragam.** Ada campuran “Cashflow”, “posted”, “payable”, “reversal”, “settlement” dan istilah teknis lain. Label utama sebaiknya sederhana; istilah teknis tetap tersedia di detail audit.
8. **Filter lanjutan selalu terbuka.** Halaman transaksi, bon dan laporan menampilkan banyak filter sekaligus. Cari/status/periode cukup menjadi filter awal; yang lain dapat dibuka saat dibutuhkan.
9. **Halaman admin memakai pola tabel generik.** Pengguna, unit, master data dan audit log membutuhkan pencarian, aksi per baris dan layout berbeda sesuai tugas. Audit log lebih mudah dipahami sebagai kronologi.
10. **Belum ada sistem komponen yang eksplisit.** Hijau sudah menjadi identitas, tetapi status, tombol, kartu, form, tipografi, spacing, empty state dan pola aksi perlu distandardisasi. Ikon sistematis belum tampak pada shell.
11. **Progressive disclosure belum menjadi pola umum.** Informasi koreksi, override, filter rinci dan detail item sering berada di alur utama. Opsi jarang dipakai dapat dikelompokkan; kontrol berdampak finansial tetap jelas saat relevan.
12. **Feedback dan kondisi kosong perlu konsisten.** Pesan kosong sudah ada pada beberapa view, tetapi belum selalu menyarankan langkah berikutnya. Error perlu spesifik dan dekat dengan field/aksi.

## Inventaris halaman

| Halaman/kelompok | Temuan | Arah redesign |
|---|---|---|
| `auth/login`, `welcome` | Login sudah sederhana; panel promosi desktop kurang membantu tugas harian. | Pertahankan login ringkas, fokus field/error, layout mobile sederhana; welcome tetap entry/redirect. |
| `layouts/app` | Nav panjang berbasis permission, mobile overflow, breadcrumb generik. | Nav per role/tugas, active state, menu mobile aksesibel, profil dan keluar dalam satu area. |
| `dashboard` | Banyak metrik, tindakan dan tugas bukan prioritas pertama. | Ringkasan inti, tugas, aksi cepat, aktivitas; analitik sekunder. |
| `transactions/index` | Tabel lebar, filter banyak, beberapa tombol create. | Feed transaksi, pencarian/status/periode, filter lanjutan tersembunyi, quick entry sesuai permission. |
| `transactions/review-queue` | Antrean berupa tabel dan konteks pemeriksaan terpisah dari tindakan. | Daftar tugas dengan pengaju, jumlah, umur/status, bukti dan tombol Periksa. |
| `transactions/form`, `transfer-form` | Banyak field dan item sekaligus. | Form dikelompokkan progresif, default aman, ringkasan; jelaskan transfer bukan beban/pendapatan. |
| `transactions/show` | Status, item, bukti, workflow, koreksi dan audit perlu dipindai bersama. | Ringkasan, tindakan sesuai permission, timeline; rincian teknis dapat dibuka. |
| `cashflow/index` | Ledger penting tetapi istilah/filter/kolom terasa teknis. | Feed movement dengan saldo berjalan; filter lanjutan; saldo tetap dari `cash_movements`. |
| `reports/financial` | Filter analitis dan ekspor berguna, tetapi kompleks untuk kerja harian. | Ringkasan intuitif, filter detail progresif, pemisahan kas/beban/bon. |
| `operational-advances/index` | Banyak nominal/status per baris, sulit di layar kecil. | Kartu/list bon: tujuan, nilai utama, tenggat, status, satu aksi berikutnya. |
| `operational-advances/form` | Pemohon, penerima, mandat, tujuan, nominal, tenggat, akun, kegiatan, lampiran. | Default pemohon/penerima sesuai izin; mandat hanya saat diperlukan; inti lebih dulu. |
| `operational-advances/show`, `reconciliation` | Banyak tahap lifecycle dan aksi dalam detail yang panjang. | Ringkasan + progres + tindakan utama; detail dan histori bertahap. |
| `settlements/create/revise/history` | Input item/bukti dan review berulang; informasi tersebar. | Item berulang yang mudah di ponsel, ringkasan batch, status/alasan per item, timeline. Item accepted tetap immutable. |
| `admin/users/*`, `role-fields` | Pengelolaan role/status sensitif dan tabel kurang terarah. | Pencarian, detail permission terbaca, konfirmasi perubahan; tidak menambahkan hak finansial implisit. |
| `admin/departments/*` | CRUD sederhana tetapi pola generik. | List/form ringkas; konfirmasi perubahan status. |
| `admin/master-data/*` | Satu UI mencakup kategori, kegiatan, vendor, akun kas, sumber dana, metode. | Pusat pengaturan terkelompok; jelaskan relasi/nonaktif; saldo akun bukan input editable. |
| `admin/audit-logs/index` | Tabel kronologis tanpa filter yang tampak. | Timeline/filter aktor, tanggal, modul; tetap read-only. |

## Enam role dan kebutuhan UX

| Role | Tujuan utama | Batas yang harus tercermin di UI |
|---|---|---|
| `admin_system` | Akun, role, unit dan konfigurasi aplikasi. | Tidak memiliki akses finansial otomatis. |
| `petugas_sarpras` | Draft pengeluaran dan bon miliknya. | Tidak posting/review; scope bon sendiri. |
| `driver` | Bon operasional/perjalanan miliknya. | Tidak melihat bon orang lain, transaksi umum atau kas organisasi. |
| `keuangan_sarpras` | Review/posting transaksi, kas, bon dan master finansial. | Permission terpisah; segregation of duties dan audit tetap jelas. |
| `kepala_sarpras` | Memantau laporan/bon/transaksi; menyetujui saldo awal. | Read-only selain persetujuan saldo awal yang diizinkan. |
| `divisi_keuangan` | Melihat/memeriksa data finansial sesuai penugasan. | Read-only; tidak membuat, mengubah, posting atau mengoreksi transaksi. |

## Kesimpulan

Mulai redesign dari shell navigasi, dashboard role-based, daftar tugas dan feed transaksi/bon. Lanjutkan dengan quick entry, detail/timeline, laporan dan administrasi. Tidak ada rekomendasi untuk menghapus permission, audit, bukti, status, alasan, approval, atau kontrol ledger.

## Lampiran: inventaris view yang tercakup

- resources/views/layouts/app.blade.php, dashboard.blade.php, welcome.blade.php, auth/login.blade.php
- transactions/index.blade.php, review-queue.blade.php, form.blade.php, transfer-form.blade.php, show.blade.php
- cashflow/index.blade.php, reports/financial.blade.php
- operational-advances/index.blade.php, form.blade.php, show.blade.php, reconciliation.blade.php
- operational-advances/settlements/create.blade.php, revise.blade.php, history.blade.php
- admin/users/index.blade.php, show.blade.php, create.blade.php, edit.blade.php, form.blade.php, role-fields.blade.php
- admin/departments/index.blade.php, create.blade.php, edit.blade.php, form.blade.php
- admin/master-data/index.blade.php, show.blade.php, form.blade.php
- admin/audit-logs/index.blade.php

Seluruh view tersebut juga diperiksa sebagai bagian dari komponen bersama; partial form dan include seperti rekonsiliasi serta histori bon dinilai bersama halaman pemanggilnya.
# Status dokumen

Dokumen ini adalah audit baseline lama dan bukan lagi acuan terkini. Untuk temuan dan backlog setelah revisi UI, lihat [`docs/design-system/UI_UX_AUDIT.md`](design-system/UI_UX_AUDIT.md); entry point standar ada di [`docs/design-system/README.md`](design-system/README.md).

