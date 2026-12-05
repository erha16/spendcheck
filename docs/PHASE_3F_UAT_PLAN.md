# Phase 3F — Rencana Uji Coba Internal (UAT)

## Tujuan dan aturan keselamatan

Paket ini memvalidasi alur transaksi, bon, akses, saldo kas, pertanggungjawaban, dan laporan menggunakan **database serta bukti sintetis**. Jangan gunakan akun, rekening, transaksi, bon, atau bukti asli. Jangan arahkan reset ke database utama atau produksi.

Reset hanya tersedia melalui `php artisan spendcheck:uat-reset`. Command tersebut mensyaratkan koneksi MySQL yang nama databasenya cocok `spendcheck_uat..._testing`, nama database diketik ulang dengan tepat, environment bukan production, dan password sementara dimasukkan melalui prompt tersembunyi. Reset menghapus direktori lampiran yang terhubung ke akun UAT, menjalankan ulang migration, dan menghapus seluruh isi database khusus UAT. Pastikan database itu memang khusus UAT sebelum menjalankan command. Jangan arahkan aplikasi UAT ke storage bersama dengan data produksi.

## Persiapan dan data awal

1. Siapkan database MySQL kosong bernama `spendcheck_uat_testing` dengan user database lokal/testing yang tidak dapat menulis database utama. Jangan memakai koneksi production.
2. Dari terminal proyek PowerShell, arahkan proses Artisan ke database UAT tanpa mengedit `.env`:

   ```powershell
   $env:APP_ENV = 'local'
   $env:DB_CONNECTION = 'mysql'
   $env:DB_DATABASE = 'spendcheck_uat_testing'
   php artisan spendcheck:uat-reset --database=mysql --confirm-database=spendcheck_uat_testing
   ```

3. Masukkan password sementara minimal 12 karakter pada prompt tersembunyi. Password yang sama dipasang pada keenam akun; gunakan hanya untuk UAT dan jangan mencatatnya di dokumen temuan.
4. Jalankan aplikasi lokal dengan environment proses dan koneksi database yang sama. Verifikasi alamat browser lokal sebelum masuk. Jangan publikasikan aplikasi UAT ke internet.
5. Cocokkan saldo awal: **UAT Kas Tunai Rp10.000.000** dan **UAT Rekening Bank Rp10.000.000**, total **Rp20.000.000**. Belum ada transaksi/bon, sehingga realisasi beban Rp0.

Seeder membuat enam akun berikut dengan role aktual dari `AccessControlSeeder`:

| Akun login | Role | Tujuan uji |
|---|---|---|
| `uat.petugas@uat.spendcheck.invalid` | Petugas Sarpras | Transaksi pengeluaran yang diizinkan; bon sendiri; batas akses pemilik |
| `uat.driver@uat.spendcheck.invalid` | Driver | Pengajuan/pertanggungjawaban bon sendiri; tidak membuat transaksi ledger biasa |
| `uat.keuangan@uat.spendcheck.invalid` | Keuangan Sarpras | Review, posting transaksi, bon, settlement, return, reimbursement |
| `uat.kepala@uat.spendcheck.invalid` | Kepala Sarpras | Membaca laporan/dashboard tanpa mutasi finansial |
| `uat.divkeuangan@uat.spendcheck.invalid` | Divisi Keuangan | Membaca laporan/dashboard tanpa mutasi finansial |
| `uat.admin@uat.spendcheck.invalid` | Admin System | Administrasi sistem; memastikan tidak memiliki permission finansial |

Data master sintetis: kategori `UAT Operasional`, subkategori `UAT Alat Tulis`, kegiatan `UAT Kegiatan Operasional`, vendor dan sumber dana UAT, metode pembayaran bawaan, dua akun kas di atas, dan dua cash movement `opening_balance`. Bukti UAT harus dibuat sendiri sebagai file dummy tanpa informasi asli.

## Cara menjalankan dan mencatat hasil

- Jalankan semua skenario pada database yang baru direset, berurutan sesuai nomor. Skenario lanjutan memakai saldo akhir skenario sebelumnya.
- Catat pelaksana, tanggal, browser, nomor transaksi/bon publik, status, saldo sebelum/sesudah, hasil yang diharapkan, hasil aktual, PASS/FAIL/BLOCKED, dan tautan/screenshot yang sudah disamarkan.
- Untuk validasi peran, logout sebelum berganti akun. Gunakan tautan yang terlihat pada UI; untuk IDOR, salin URL objek UAT lalu buka ketika login sebagai role lain.
- **PASS** bila setiap langkah mencapai hasil dan angka yang tercatat sama dengan ekspektasi, tidak ada akses tanpa izin, serta tidak ada movement atau beban ganda. **FAIL** bila perilaku aktual menyimpang. **BLOCKED** bila environment atau hak akses uji menghalangi skenario; sertakan bukti dan jangan mengubah data untuk memaksa lulus.
- Jika perlu mengulang seluruh siklus, lakukan reset hanya melalui command dengan database UAT khusus dan konfirmasi persis. Jangan menghapus baris manual.

## Skenario keuangan end-to-end

Semua nilai dalam Rupiah. Kolom saldo menampilkan total dua akun; transfer internal tidak mengubah total. Realisasi beban hanya berasal dari transaksi expense posted dan item bon accepted beserta adjustment yang disetujui.

### UAT-F01 — Pemasukan, pengeluaran, dan transfer

| Tahap | Nilai awal | Langkah | Hasil akhir yang diharapkan |
|---|---|---|---|
| Pemasukan | Kas Rp10.000.000; Bank Rp10.000.000; beban Rp0 | Keuangan Sarpras buat pemasukan Rp500.000 tanpa rincian item, simpan dan post ke UAT Rekening Bank dengan sumber dana UAT. | Satu transaksi posted, satu movement inflow Rp500.000. Rincian item boleh kosong; total dihitung server-side. Kas Rp10.000.000; Bank Rp10.500.000; total Rp20.500.000; beban tetap Rp0. |
| Pengeluaran | Kas Rp10.000.000; Bank Rp10.500.000; beban Rp0 | Petugas Sarpras buat dan ajukan pengeluaran Rp250.000 dari UAT Kas Tunai, kategori/subkategori UAT, bukti sintetis; Keuangan Sarpras post transaksi yang diajukan. | Satu transaksi expense posted dan satu movement outflow. Kas Rp9.750.000; Bank Rp10.500.000; total Rp20.250.000; realisasi beban Rp250.000. |
| Transfer | Kas Rp9.750.000; Bank Rp10.500.000; beban Rp250.000 | Keuangan Sarpras transfer Rp1.000.000 dari Kas Tunai ke Rekening Bank. | Satu transaksi transfer dan dua leg movement yang saling sama. Kas Rp8.750.000; Bank Rp11.500.000; total tetap Rp20.250.000; beban tetap Rp250.000. |

### UAT-F02 — Bon parsial, revisi item, bukti, dan pengembalian sisa

| Tahap | Nilai awal | Langkah | Hasil akhir yang diharapkan |
|---|---|---|---|
| Ajukan dan cairkan | Kas Rp8.750.000; Bank Rp11.500.000; beban Rp250.000 | Driver mengajukan bon Rp1.000.000 untuk kegiatan UAT dengan due date dan bukti dummy. Keuangan Sarpras menyetujui, lalu mencairkan penuh dari Kas Tunai. | Bon approved lalu disbursed. Tepat satu transaksi `advance_payout` dan satu cash outflow Rp1.000.000; Kas Rp7.750.000, Bank Rp11.500.000, total Rp19.250.000. Beban tetap Rp250.000; kewajiban bon Rp1.000.000. |
| Batch pertama dan revisi berulang | Saldo Rp19.250.000; beban Rp250.000; kewajiban Rp1.000.000 | Driver ajukan item A Rp400.000 dan item B Rp200.000. Keuangan Sarpras terima A, minta revisi B dengan alasan. Driver kirim versi pengganti B dengan bukti dummy; Keuangan Sarpras terima versi baru. | Histori item lama dan versi pengganti tetap ada. Hanya A dan versi B yang diterima dihitung: realisasi bon kumulatif Rp600.000. Tidak ada cash movement settlement. Bon `return_due`, sisa wajib kembali Rp400.000. |
| Batch kedua dan item ditolak | Saldo Rp19.250.000; beban Rp250.000; realisasi bon Rp600.000 | Driver ajukan batch berikutnya saat `return_due`, item C Rp250.000 dan item D Rp50.000. Keuangan menerima C dan menolak D dengan alasan. | Batch berikutnya diterima sesuai aturan status. Realisasi bon kumulatif Rp850.000, bukan Rp900.000. Item D dan versi revisi lama tidak dihitung. Bon `return_due`; sisa wajib kembali Rp150.000. Kas tetap Rp7.750.000; Bank Rp11.500.000. |
| Pengembalian | Kas Rp7.750.000; Bank Rp11.500.000; beban Rp250.000; realisasi bon Rp850.000 | Driver mencatat pengembalian Rp150.000; Keuangan Sarpras memverifikasi/menerima ke rekening bank. | Satu transaksi `advance_return` dan satu inflow Rp150.000. Kas Rp7.750.000; Bank Rp11.650.000; total Rp19.400.000. Bon `settled`, kewajiban Rp0. Beban total Rp1.100.000 (expense normal Rp250.000 + accepted bon Rp850.000); pencairan Rp1.000.000 tidak ditambahkan ke beban. |

### UAT-F03 — Bon overspend dan pembayaran kekurangan

| Tahap | Nilai awal | Langkah | Hasil akhir yang diharapkan |
|---|---|---|---|
| Cairkan | Kas Rp7.750.000; Bank Rp11.650.000; beban Rp1.100.000 | Petugas Sarpras ajukan bon kedua Rp500.000. Keuangan Sarpras review, setujui, dan cairkan penuh dari rekening bank. | Bank Rp11.150.000; Kas Rp7.750.000; total Rp18.900.000. Beban tetap Rp1.100.000; kewajiban bon baru Rp500.000. |
| Terima overspend | Saldo Rp18.900.000; beban Rp1.100.000; bon cair Rp500.000 | Ajukan item accepted Rp600.000 dan item lain Rp50.000 yang ditolak. Keuangan Sarpras menerima item Rp600.000. | Realisasi bon bertambah Rp600.000; item ditolak tidak masuk. Kewajiban organisasi Rp100.000 dan status `reimbursement_due`. Tidak ada cash movement atau beban tambahan saat review. Beban total Rp1.700.000. |
| Bayar kekurangan | Saldo Rp18.900.000; kewajiban organisasi Rp100.000 | Keuangan Sarpras menyetujui dan membayar Rp100.000 dari UAT Kas Tunai kepada penerima. | Satu transaksi `advance_repay` dan satu outflow Rp100.000. Kas Rp7.650.000; Bank Rp11.150.000; total Rp18.800.000. Beban tetap Rp1.700.000; bon `settled`; kewajiban Rp0. Pembayaran bukan beban baru. |

### UAT-F04 — Koreksi posted dan adjustment bon

| Nilai awal | Langkah | Hasil akhir yang diharapkan |
|---|---|---|
| Kas Rp7.650.000; Bank Rp11.150.000; total Rp18.800.000; beban Rp1.700.000 | Keuangan Sarpras mem-post transaksi expense Rp100.000, termasuk memakai akun pembuat transaksi, lalu mengoreksi menjadi Rp80.000 dengan alasan. Ulangi untuk transaksi pada periode kalender sebelumnya. Jangan meminta approval Kepala Sarpras. | Setelah post: Kas Rp7.550.000, beban Rp1.800.000. Setelah koreksi: reversal inflow Rp100.000 dan replacement outflow Rp80.000; Kas Rp7.570.000, total Rp18.720.000, beban Rp1.780.000. Histori, alasan, dan audit trail tersedia. Laporan MVP tetap dinamis dan koreksi lintas periode melalui reversal/replacement tercermin tanpa mengedit transaksi asli. |
| Bon pertama sudah settled; beban bon Rp850.000 dan pengembalian Rp150.000 | Driver mengajukan koreksi item accepted Rp200.000 menjadi Rp180.000 melalui adjustment reversal/replacement dan melampirkan alasan. Keuangan Sarpras meninjau serta menyetujui. | Tidak dibuat movement kas saat adjustment. Realisasi bon turun Rp20.000 menjadi Rp830.000; kewajiban return terbuka kembali Rp20.000 dan status `return_due`. Penerima mengembalikan Rp20.000; satu inflow, saldo total Rp18.740.000, bon kembali `settled`. Beban total akhir Rp1.760.000. |

**Rekonsiliasi kumulatif akhir setelah F01–F04:** saldo kas total **Rp18.740.000**; kas masuk bruto **Rp770.000** (pemasukan Rp500.000 + pengembalian bon Rp170.000 + reversal expense Rp100.000); kas keluar bruto **Rp2.030.000** (expense normal Rp250.000 + payout Rp1.500.000 + pembayaran kekurangan Rp100.000 + expense awal Rp100.000 + replacement expense Rp80.000). Net kas turun Rp1.260.000 dari saldo awal Rp20.000.000. Realisasi beban **Rp1.760.000** (expense normal Rp250.000 + bon pertama setelah adjustment Rp830.000 + bon overspend Rp600.000 + expense replacement Rp80.000). Saldo tanggung jawab bon **Rp0**. Transfer tidak mengubah total kas; payout bukan beban; return dan reimbursement bukan pendapatan/beban baru.

## Skenario akses, status, dan lampiran

| ID | Role/langkah | Hasil yang diharapkan |
|---|---|---|
| UAT-A01 | Petugas membuat pengeluaran dan bon miliknya; coba buka bon pengguna lain dan melakukan review/post | Hanya objek sendiri yang terlihat; operasi review/post ditolak. |
| UAT-A02 | Driver mengajukan bon dan batch miliknya; mencoba membuat pemasukan/pengeluaran ledger biasa, membuka bon orang lain, atau menerima sendiri | Hanya bon sendiri; operasi finansial di luar izin dan self-review mendapat 403/404 sesuai pola aplikasi. |
| UAT-A03 | Keuangan Sarpras memproses bon pengguna lain; coba menyetujui bon yang diajukan/diterima oleh dirinya sendiri | Operasi lintas pemohon yang diizinkan berhasil; self-approval/self-review tetap ditolak. |
| UAT-A04 | Kepala Sarpras dan Divisi Keuangan membuka dashboard/laporan, lalu mencoba mutasi finansial. Kepala juga mencoba setujui/tolak saldo awal yang diajukan Keuangan Sarpras. | Divisi Keuangan hanya membaca; Kepala hanya memiliki aksi persetujuan saldo awal dan tidak memperoleh mutasi finansial lain. Pengajuan saldo awal tetap pending sampai keputusan Kepala. |
| UAT-A05 | Admin System membuka administrasi user/master data lalu mencoba route transaksi, cashflow, approval, payout, dan settlement | Administrasi sesuai permission berfungsi; akses finansial ditolak tanpa permission khusus. |
| UAT-A06 | Unggah bukti dummy yang didukung, akses lewat akun berizin; coba URL tanpa login, akun lain, parent bon/item yang salah, dan path `/storage/...` | Hanya akses authorized melalui route attachment. File privat tidak memiliki URL publik. Format/ukuran invalid ditolak. |
| UAT-A07 | Batalkan bon draft sebelum pencairan; coba membatalkan bon setelah disbursed | Draft dapat dibatalkan sesuai hak; bon yang sudah dicairkan tidak dihapus/dibatalkan seolah tidak terjadi. |
| UAT-A08 | Periksa bon overdue, kirim pertanggungjawaban, coba submit item tanpa bukti, revisi A→B→C, batch parsial, dan item rejected | Overdue tidak memblokir pertanggungjawaban. Item tanpa bukti tidak dapat diajukan/diterima. Riwayat append-only; hanya versi aktif yang accepted masuk realisasi. |
| UAT-A09 | Buat bon baru dan ubah tanggal jatuh tempo; uji akhir bulan/tahun | Default 14 hari kalender dari tanggal pembuatan, dapat diubah, dan batas tanggal yang tersimpan cocok dengan input. |
| UAT-A10 | Keuangan Sarpras mengajukan bon atas mandat tanpa lampiran surat mandat | Alasan mandat wajib dan tercatat dalam audit; lampiran mandat tambahan tidak diwajibkan. |
| UAT-A11 | Saldo kas tidak cukup; Keuangan Sarpras post expense dengan override dan alasan, lalu coba tanpa alasan dan dari role lain | Override negatif hanya untuk Keuangan Sarpras dan alasan wajib; audit trail tercatat. Nominal tetap lolos validasi teknis tipe data; tidak ada limit nominal bisnis tambahan. |
| UAT-A12 | Kepala Sarpras tidak tersedia saat saldo awal diajukan; coba login sebagai pengaju untuk menyetujui sendiri | Request tetap pending; self-approval ditolak; tidak ada fallback approver pada MVP. |

## Dashboard, laporan, ekspor, duplikasi, dan concurrency

| ID | Nilai awal / langkah | Hasil yang diharapkan |
|---|---|---|
| UAT-R01 | Setelah tiap skenario F01–F04, bandingkan kartu saldo akun, total kas, cash-in/out, expense, payout, return, repay, status dan kewajiban | Angka dashboard merekonsiliasi dengan tabel expected pada F01–F04. Payout tidak masuk expense; accepted item tidak membuat movement kedua; transfer tidak mengubah total. |
| UAT-R02 | Terapkan filter periode, orang, kategori/subkategori, kegiatan, akun kas, status bon, dan jenis transaksi; ekspor XLSX dan PDF | Dataset dan ringkasan yang diekspor sama dengan layar dan filter; nilai angka/tanggal tetap terbaca; akses mengikuti role. |
| UAT-R03 | Ekspor laporan dengan bukti; sertakan transaksi biasa dengan beberapa bukti, settlement bon, reimburse mandiri, JPG/PNG, dan PDF multipage. Uji pula 10 transaksi berbeda dengan hash file identik, serta satu transaksi yang tampil pada arus kas dan realisasi beban. Buka indeks, ikuti tautan internal, lalu cek nomor halaman terhadap bukti. Sertakan berkas tidak didukung/rusak untuk memicu fallback. | PDF gabungan memuat laporan terfilter, indeks bukti, referensi transaksi, nomor halaman dan tujuan tautan yang cocok. Setiap attachment berbeda tetap memiliki halaman bukti walau hash-nya sama; kemunculan transaksi di dua section memakai referensi yang sama tanpa menggandakan lampiran. Jika input melewati batas atau tidak dapat diparse, unduhan tetap ZIP dengan laporan, berkas asli, indeks dan catatan; hasil finansial dan scope akses tidak berubah. |
| UAT-I01 | Klik ulang submit/post/accept/return/reimburse dengan idempotency key yang sama; ulangi via refresh/back bila aman | Tidak ada transaksi, movement, batch, item accepted, atau audit event finansial yang terduplikasi. UI menunjukkan hasil yang sudah tercatat atau pesan validasi. |
| UAT-I02 | Jalankan suite `MySql*` pada database MySQL testing terpisah; jangan simulasi concurrency dengan klik manual pada database utama | Row lock dan unique constraint mencegah pencairan/event kas ganda, menjaga saldo dan atomicity. Hasil test dilampirkan. |

Untuk UAT-R01 catat nilai layar dan ekspor. Perbedaan angka, status yang belum direkonsiliasi, atau baris bon yang terduplikasi adalah **FAIL** dan harus ditriase sebelum uji disetujui.

## Kriteria keseluruhan dan persetujuan

UAT siap disetujui bila:

- Semua skenario F01–F04 lulus dan aritmetika saldo/realisasi sesuai angka ekspektasi.
- Semua role dapat melakukan aksi yang diizinkan dan tidak dapat melampaui izin/scope-nya.
- Tidak ada akses publik ke attachment privat, double counting, duplicate movement, atau kehilangan histori koreksi.
- Hasil dashboard, laporan terfilter, XLSX, dan PDF konsisten.
- Suite feature dan MySQL/concurrency yang dirujuk lulus; seluruh temuan FAIL memiliki pemilik dan rencana perbaikan.
- Backup/restore lokal telah diuji untuk database/file sintetis; prosedur dan batasannya ditinjau penanggung jawab operasi.

| Persetujuan | Nama | Tanggal | Status/komentar |
|---|---|---|---|
| Pengguna bisnis Sarpras |  |  |  |
| Keuangan Sarpras |  |  |  |
| Kepala Sarpras |  |  |  |
| Divisi Keuangan |  |  |  |
| Admin System |  |  |  |
| Penanggung jawab UAT |  |  |  |

## Form temuan

Untuk tiap temuan catat ID skenario, severity (blocker/high/medium/low), role, langkah reproduksi, data/nomor objek UAT, hasil diharapkan, hasil aktual, lampiran/screenshot yang disamarkan, versi aplikasi, dan status tindak lanjut. Jangan lampirkan password, data personal asli, session cookie, atau file bukti produksi.
