# UX writing guidelines

## Suara SpendCheck

Gunakan Bahasa Indonesia yang langsung, tenang, sopan, dan mudah dipahami. Beri instruksi konkret; jangan menyalahkan pengguna atau menggunakan istilah internal jika istilah familiar tersedia. Ketepatan finansial lebih penting daripada pemendekan label.

## Pola teks

- **Judul halaman:** nama tugas/data, misalnya “Kategori”, “Tambah kategori”, “Arus kas”.
- **Deskripsi:** satu kalimat tentang tujuan, bila membantu.
- **Label:** nama objek yang jelas (“Akun kas”, “Sumber dana”, “Metode pembayaran”). Jangan mengandalkan placeholder sebagai label.
- **Tombol:** kata kerja spesifik seperti “Simpan”, “Ajukan pemeriksaan”, “Unduh Excel”. Gunakan “Ya”/“OK” hanya jika konteks sudah eksplisit.
- **Placeholder:** contoh format atau petunjuk singkat, tidak mengulang semua instruksi label.
- **Status:** pertahankan arti proses—contoh “Diajukan”, “Perlu diperiksa”, “Tercatat”, “Ditolak”—dan jangan menukar istilah kas dengan beban.
- **Tanggal/waktu:** tampilkan lokal `id-ID`, konsisten per halaman; jelaskan zona waktu bila relevan.
- **Rupiah:** awalan `Rp`, pemisah ribuan titik, tanpa desimal kecuali aturan data memerlukan; gunakan angka tabular.

## Validasi dan empty state

- Jelaskan field dan tindakan perbaikan: “Kata sandi minimal 12 karakter.”
- Kesamaan konfirmasi disebut jelas: “Kata sandi cocok” atau “Kata sandi belum sama.” Jangan menampilkan sukses bila salah satu masih kosong/tidak valid.
- Empty state menyebut kondisi dan langkah berikut, misalnya “Belum ada transaksi yang perlu diperiksa.”
- Error menyebut apa yang gagal dan apa yang dapat dilakukan, tanpa membocorkan detail teknis atau data sensitif.
- Konfirmasi menyebut objek dan akibat: “Batalkan transaksi EXP/…? Tindakan ini akan dicatat.” Jangan mengubah makna atau kontrol yang diwajibkan workflow.

## Istilah finansial

Bedakan **arus kas masuk/keluar**, **realisasi pengeluaran**, **pencairan bon**, dan **pertanggungjawaban**. Pencairan bon bukan beban final; hindari label yang menyatukannya. Transfer antar rekening bukan pendapatan/pengeluaran. Gunakan istilah sesuai keputusan bisnis dan label yang telah ada.
