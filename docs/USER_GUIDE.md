# SpendCheck — Panduan Pengguna

Panduan ringkas untuk pengguna internal. Hak yang tersedia tetap ditentukan oleh permission akun; menu yang tidak muncul atau aksi yang ditolak berarti akun tidak memiliki wewenang tersebut.

## Masuk dan navigasi

Masuk dengan akun yang diberikan administrator. Gunakan menu Beranda untuk melihat ringkasan dan pekerjaan yang menunggu tindakan. Menu yang terlihat mengikuti role dan permission. Keluar setelah selesai, terutama pada perangkat bersama.

## Peran dan tugas umum

| Peran | Tugas utama |
|---|---|
| Petugas Sarpras | Membuat pengeluaran dan mengajukan/mengelola bon dalam scope miliknya. |
| Driver | Mengajukan bon sendiri, mengirim pertanggungjawaban, mencatat pengembalian, dan mengajukan reimburse mandiri bila menggunakan uang pribadi. |
| Keuangan Sarpras | Memeriksa dan mem-posting transaksi, menyetujui/mencairkan bon, memeriksa pertanggungjawaban, mencatat event kas, serta memeriksa dan membayar klaim reimburse. |
| Kepala Sarpras | Membaca dashboard/laporan dan memeriksa saldo awal sesuai permission. |
| Divisi Keuangan | Membaca data finansial dan laporan; tidak melakukan mutasi finansial. |
| Admin System | Mengelola administrasi yang diizinkan; role ini tidak otomatis memperoleh akses finansial. |

## Transaksi dan arus kas

- Buat transaksi melalui menu yang tersedia dan lengkapi tanggal, akun, kategori/rincian, serta bukti yang diminta.
- Transaksi yang menunggu pemeriksaan belum mengubah saldo. Saldo akun dihitung dari ledger setelah pencatatan.
- Transfer memindahkan uang antar akun: saldo kedua akun berubah, tetapi total kas dan beban tidak bertambah.
- Keuangan Sarpras dapat mengoreksi transaksi posted, termasuk transaksi buatannya sendiri, tanpa approval Kepala Sarpras. Koreksi wajib memakai alasan dan alur reversal/replacement dengan audit; jangan mengubah catatan lama secara langsung.
- Tidak ada batas nominal bisnis. Override saldo negatif hanya dapat dilakukan Keuangan Sarpras dengan alasan wajib dan audit trail; validasi angka teknis tetap berlaku.
- Halaman **Arus kas** menunjukkan pergerakan masuk/keluar dan saldo dari ledger. Gunakan filter periode atau akun untuk mempersempit daftar.

## Bon operasional

1. Pemohon mengisi tujuan, nominal, penerima, tanggal pertanggungjawaban, dan dokumen pendukung yang diminta, lalu mengajukan bon. Tanggal jatuh tempo awalnya 14 hari kalender dan dapat diubah.
2. Keuangan Sarpras memeriksa pengajuan. Bon yang disetujui menunggu pencairan penuh.
3. Setelah dana cair, penerima mengirim satu atau beberapa batch pertanggungjawaban. Keuangan Sarpras menerima, meminta revisi, atau menolak item dengan alasan.
4. Pengembalian sisa dan pembayaran penggantian karena pengeluaran lebih besar dicatat sebagai event kas terpisah.
5. Pencairan bon adalah kas keluar, bukan beban final. Hanya item pertanggungjawaban yang diterima menjadi beban.

Keuangan Sarpras dapat mengajukan bon atas mandat dengan mencatat alasan; lampiran mandat tambahan tidak diwajibkan. Overdue ditampilkan sebagai informasi dan tidak menghalangi pengiriman pertanggungjawaban. Bukti setiap item wajib tersedia sebelum item diterima.

## Penggantian biaya (reimburse) mandiri dan saldo awal

- **Penggantian biaya (reimburse) mandiri:** Driver mengajukan klaim dengan item dan bukti. Keuangan Sarpras memeriksa klaim dan melakukan pembayaran sesuai persetujuan. Beban dicatat saat klaim disetujui; pembayaran mengurangi kewajiban dan mencatat kas keluar.
- **Saldo awal:** Keuangan Sarpras mengajukan usulan melalui menu **Saldo awal** pada Arus kas. Kepala Sarpras menyetujui atau menolak; pemohon tidak dapat menyetujui usulannya sendiri. Tidak ada approver pengganti pada MVP, sehingga permintaan tetap pending jika Kepala Sarpras tidak tersedia. Saldo baru berubah setelah persetujuan tercatat pada ledger.

## Laporan, bukti, dan bantuan

- Gunakan halaman Laporan untuk melihat ringkasan yang diizinkan oleh role. Filter berlaku pada layar dan ekspor; periksa periode sebelum mengunduh XLSX/PDF.
- Pada **Ekspor laporan**, pilih **Keuangan** untuk PDF standar/XLSX atau PDF audit gabungan; pilih **Pertanggungjawaban** untuk PDF per grup transaksi; pilih **Arsip transaksi** untuk file ZIP yang berisi laporan PDF/Excel dan bukti asli. Nama keluaran dan ekstensi ditampilkan sebelum ekspor.
- PDF pertanggungjawaban menampilkan ringkasan berindeks dan tautan ke transaksi. Layout **Adaptif** menempatkan bukti di samping metadata jika masih terbaca dan menumpuknya bila perlu; **Lengkap** memberi bukti ruang lebih besar. Bon dikelompokkan bersama settlement dan posisi sisa dana, sementara reimburse dikelompokkan per klaim. Pencairan bon tidak dihitung sebagai beban.
- Bukti yang hilang atau tidak dapat ditampilkan ditandai di PDF dan dihitung pada ringkasan. Periksa ZIP Arsip transaksi bila perlu memeriksa dokumen asli.
- Bukti transaksi, bon, dan reimburse dibuka lewat halaman aplikasi yang berizin. Jangan membagikan file bukti atau ekspor di kanal publik.
- Jika angka atau status terlihat tidak sesuai, hentikan proses terkait dan laporkan nomor transaksi/bon serta tangkapan layar yang disamarkan kepada penanggung jawab. Jangan memperbaiki data langsung di database.

Panduan skenario pengujian internal tersedia terpisah di [Panduan UAT Phase 3F](PHASE_3F_UAT_QUICK_GUIDE.md).
