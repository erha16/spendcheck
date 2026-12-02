# Panduan singkat tester SpendCheck

1. Minta penanggung jawab menyiapkan aplikasi lokal dan database khusus `spendcheck_uat_testing`. Pastikan alamat browser lokal, bukan situs operasional.
2. Jika perlu mulai ulang dari kondisi bersih, minta operator menjalankan `spendcheck:uat-reset` dengan koneksi dan konfirmasi nama database UAT yang tepat. Reset menghapus seluruh data database target serta direktori bukti UAT yang terhubung ke akun sintetis, lalu meminta satu password sementara secara tersembunyi. Jangan jalankan terhadap database atau storage lain.
3. Login memakai alamat akun role yang tercantum pada [rencana UAT](PHASE_3F_UAT_PLAN.md). Gunakan password sementara yang diberikan operator melalui kanal internal. Jangan menulis password ke laporan atau screenshot.
4. Jalankan skenario berurutan F01 sampai F04. Sebelum mengubah status transaksi/bon, cocokkan saldo dan status awal dengan rencana. Gunakan hanya nominal dan bukti sintetis.
5. Jalankan skenario akses A01–A08 dengan logout/login saat berganti role. Catat bila tombol tampil tidak semestinya atau server tetap menerima aksi yang seharusnya ditolak.
6. Jalankan pemeriksaan laporan R01–R02 setelah skenario finansial selesai. Simpan ekspor UAT hanya pada perangkat/lokasi internal dan hapus sesuai kebijakan organisasi.
7. Beri tiap skenario status PASS, FAIL, atau BLOCKED. Untuk temuan, catat langkah reproduksi, role, nomor objek UAT, expected vs actual, tanggal/browser, serta screenshot tersamarkan. Jangan sertakan data atau bukti pengguna asli.
8. Jangan memperbaiki data langsung melalui database. Bila skenario gagal, hentikan skenario terkait dan laporkan ke penanggung jawab UAT. Minta reset database khusus UAT untuk mengulang seluruh siklus.
9. Minta persetujuan pengguna bisnis, Keuangan Sarpras, Kepala Sarpras, Divisi Keuangan, Admin System, dan penanggung jawab UAT pada lembar persetujuan di rencana.

Untuk pemeriksaan otomatis dari terminal proyek:

```powershell
php artisan test --compact
$env:DB_CONNECTION = 'mysql'
$env:DB_DATABASE = 'spendcheck_testing'
php artisan test --compact --filter=MySql
vendor/bin/pint --dirty --format agent
git diff --check
```

Suite MySQL menjalankan fixture uji dan dapat menulis database testing. Gunakan `spendcheck_testing` untuk suite otomatis, bukan `spendcheck_uat_testing` yang menyimpan dataset UAT manual. Pastikan kedua variabel DB menunjuk ke database bersuffix `_testing`; jangan gunakan koneksi utama.
