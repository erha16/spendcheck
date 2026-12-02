# Audit UI/UX SpendCheck

## Ringkasan

Audit ini membaca implementasi Blade, CSS, JavaScript, shell, dan rencana desain yang ada. Arus Kas merupakan contoh paling matang: ringkasan saldo, akun, dan daftar aktivitas memakai hirarki yang mudah dipindai; filter memakai overlay responsif. Beberapa area lain sudah mengadopsi pola tersebut, tetapi masih ada perbedaan kepadatan, border, ukuran kontrol, dan adaptasi tabel. Audit source tidak mengklaim sebagai pengujian usability dengan pengguna.

Standardisasi menyeluruh sedang dijalankan sesuai brief pemilik produk. Status halaman, route, pengujian, dan blocker diperbarui pada [implementation progress](IMPLEMENTATION_PROGRESS.md); backlog di bawah menjadi urutan kerja, bukan klaim seluruhnya sudah selesai.

### Update implementasi 30 November 2026

Temuan P0 tentang border field telah ditangani pada kontrol form yang terdeteksi di seluruh Blade: warna border kini disertai utility ketebalan border. Perubahan mencakup pencarian/filter transaksi, subkategori, kegiatan, vendor, akun kas, sumber dana, metode pembayaran, form settlement dan aksi bon, serta filter arus kas dan laporan. Daftar unit kerja dan pengguna kini beralih dari kartu pada mobile/tablet ke tabel pada layar lebar, mengikuti pola master data dan audit log, dengan hak aksi yang sama. Tombol tutup overlay kini memakai target 44×44 px terpusat. Regression assertion memastikan field transaksi utama merender markup dengan border, daftar admin merender breakpoint responsif, dan showcase memakai close control bersama. QA visual lintas viewport dan role masih berlangsung; lihat checkpoint untuk status dan hasil test terbaru.

## Inventaris dan penilaian

| Area | Keputusan | Temuan |
|---|---|---|
| Application shell, sidebar, header, bottom navigation | Keep / Improve | Navigasi menyesuaikan izin dan ruang layar. Pertahankan shell; jaga label ringkas, state aktif/fokus, dan ruang konten pada breakpoint tablet. |
| Arus Kas | Keep | Benchmark utama: summary hero, akun kas, grup aktivitas, dan filter kontekstual. Pertahankan angka tabular, signifikasi arus, dan keterbacaan referensi. |
| Dashboard | Improve | Kotak tugas, saldo, ringkasan periode, dan aktivitas dapat bersaing dalam satu layar. Batasi aktivitas terbaru menjadi tiga dan jaga kotak tugas berbasis daftar pekerjaan yang benar-benar perlu tindakan, termasuk tugas yang disubmit sendiri untuk Keuangan Sarpras sesuai keputusan produk. |
| Daftar transaksi dan antrian pemeriksaan | Keep / Improve | Kartu/row kronologis dan aksi ringkas lebih cocok untuk layar kecil dibanding tabel umum. Pastikan filter, status, waktu, nominal, serta aksi tetap mudah dibedakan. |
| Form transaksi / Quick Entry | Improve / Consolidate | Amount-first, pemilihan akun/kategori, dan progressive disclosure mengurangi beban; form panjang tetap berisiko terasa padat. Gunakan field row dan satu pola validasi/fokus yang konsisten. |
| Account Picker dan Category Picker | Keep / Consolidate | Gunakan overlay viewport-aware yang sama, cari dalam daftar panjang, dan pertahankan konteks pilihan. Hindari setiap halaman membuat modal khusus sendiri. |
| Pemeriksaan dan bon operasional | Improve | Status dan sejarah proses penting, tetapi detail dan aksi dapat menumpuk. Kelompokkan menurut keputusan yang dibutuhkan; jangan menyembunyikan alasan, bukti, atau konsekuensi kas. Tabel bon yang lebar menjadi isu prioritas mobile. |
| Laporan | Keep / Improve | Filter dan ekspor berbasis overlay; tabel padat tetap berguna untuk verifikasi. Kartu ringkasan/section memakai border luar, dan tabel desktop lebar mempunyai pembungkus scroll horizontal berlabel yang dapat difokuskan keyboard. QA pada viewport/data panjang tetap diperlukan. |
| Data, pengaturan, admin | Improve / Consolidate | Form dan daftar unit/pengguna/master data/audit sudah memakai border serta pola kartu mobile dan tabel desktop. Pencarian unit, pengguna, master data, dan audit log memakai pola search/filter konsisten; audit log mendukung filter modul/rentang tanggal dan pagination mempertahankan query. Lanjutkan pemeriksaan pagination, empty state, dan aksi baris pada route serta role yang tersisa. |
| Autentikasi | Keep / Improve | Login sederhana dan dukungan tampilkan sandi membantu. Pertahankan label, status error terhubung ke field, dan target kontrol yang dapat disentuh. |
| Blade components, CSS, JavaScript | Consolidate | Sudah ada komponen ringkasan, akun, aktivitas, field row, picker, dan utilitas overlay. Sebagian warna, radius, spacing, serta stacking masih diulang/hardcoded; sentralisasi bertahap setelah disetujui. |

## Temuan lintas layar

- **Warna:** brand hijau dan surface terang sudah dikenali. Success, warning, info/transfer, dan danger di Blade kini memakai alias semantik terpusat; utility violet khusus untuk status yang dibayar juga dikonsolidasikan ke success. Neutral slate tetap utility Tailwind agar skala abu mudah dibaca.
- **Tipografi dan hierarki:** sans-serif dan angka tabular cocok untuk aplikasi kas. Sejumlah halaman belum konsisten membedakan judul halaman, judul bagian, metadata, dan label kolom.
- **Spacing dan komponen:** kartu membulat dan padding lega terasa bersih. Kontrol shell, disclosure saldo/ledger, filter/form transaksi, picker tanggal/waktu, dan tombol aksi utama kini memakai tinggi minimum 44 px; lanjutkan audit komponen lain dengan viewport sebenarnya.
- **Border dan batas field:** ada input/select yang batasnya kurang jelas di latar putih. Border perlu kontras cukup, termasuk pada subkategori, kegiatan, vendor, akun kas, sumber dana, dan metode pembayaran.
- **Kepadatan:** halaman detail dan laporan memuat banyak informasi yang memang diperlukan. Gunakan pengelompokan dan progressive disclosure, bukan menghilangkan data yang diperlukan untuk keputusan finansial.
- **Responsive:** overlay memiliki perilaku popover desktop dan sheet mobile. Tabel bon/laporan masih memerlukan scroll horizontal; selalu berikan konteks dan header yang tetap bisa dipahami.
- **Aksesibilitas:** lanjutkan focus ring, label eksplisit, aria untuk dialog, keyboard navigation, status teks, dan reduced motion bila animasi ditambahkan.
- **Konsistensi interaksi:** date picker dan select khusus menggunakan positioning sendiri. Pertahankan satu hierarki z-index, scroll lock, focus return, dan perilaku tutup yang seragam.

## Backlog ketidakkonsistenan

| Prioritas | Isu | Tindakan yang disarankan |
|---|---|---|
| P0 | Border field/select di beberapa form kurang kentara | Audit semua kontrol termasuk field bertingkat; gunakan border kontras dan ring fokus yang konsisten. |
| P0 | Task box harus akurat untuk tugas pemeriksaan, termasuk transaksi yang disubmit sendiri oleh Keuangan Sarpras | Pertahankan aturan yang sudah disetujui dan uji semua role; jangan hitung transaksi yang tidak membutuhkan tindakan. |
| P1 | Tabel bon operasional terlalu lebar untuk viewport kerja | Kartu per item sudah dipakai di bawah breakpoint desktop lebar; tabel lengkap tetap tersedia dan kini berada dalam region scroll horizontal aksesibel. Verifikasi visual pada layar 2xl dan data panjang masih diperlukan. |
| P1 | Token warna, radius, shadow, spacing, z-index tersebar | Sentralisasi bertahap setelah persetujuan global; mulai dari komponen bersama. |
| P1 | Form transaksi dan detail bon padat | Perjelas kelompok, default yang aman, dan tahap input; jangan mengubah urutan bisnis. |
| P1 | Pencarian, filter, empty/error, dan pagination admin belum seragam sepenuhnya | Pencarian unit, pengguna, master data, dan audit log sudah memiliki filter berlabel/clear action serta empty state; lanjutkan review route admin lain yang belum tercakup. |
| P2 | Tabel log audit perlu scanability/filter yang lebih baik | Kartu mobile dan tabel desktop tersedia; pencarian meliputi aktor/aksi/modul/deskripsi, filter modul dan rentang tanggal, serta pagination yang mempertahankan query. Log tetap append-only/read-only. |
| P2 | Icon button dan aksi sekunder kadang hanya dibedakan oleh warna | Tambahkan label aksesibel, tooltip jika sesuai, dan target sentuh memadai. |
| P2 | Breakpoint, dimensi komponen, dan motion belum menjadi token | Dokumentasikan dan uji saat pekerjaan UI berikutnya menyentuh komponen tersebut. |

## Klasifikasi

- **Keep:** Arus Kas sebagai benchmark, akun/aktivitas berbentuk kartu, navigasi berdasarkan izin, amount-first, status teks, dan overlay yang menyesuaikan viewport.
- **Improve:** dashboard padat, border field, form panjang, tabel lebar, hierarchy laporan, dan feedback validasi.
- **Replace:** tidak ada penggantian besar yang direkomendasikan sebelum validasi interaksi; ganti hanya kontrol yang terbukti tidak aksesibel/tidak terbaca.
- **Consolidate:** picker, field rows, buttons, status, alert/empty state, search/filter, dan token styling yang berulang.

## Metode dan batas audit

Pemeriksaan kode mencakup `resources/views`, komponen Blade, `resources/css/app.css`, modul JavaScript, `layouts/app`, dan `docs/UX_REDESIGN_PLAN.md`. Showcase menyediakan contoh source-rendered yang dapat dibuka pada viewport berbeda. Temuan visual lintas halaman perlu ditinjau ulang saat implementasi global dimulai; audit ini tidak mencakup wawancara, telemetry, atau audit kontras otomatis semua kombinasi.
