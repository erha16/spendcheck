# Component library

Inventaris pola Blade aktif dan kontrak pemakaiannya. Contoh render lengkap tersedia pada `/design-system/showcase` di local/testing. Komponen reusable baru sebaiknya masuk ke `resources/views/components`; perilaku interaktif memakai vanilla JavaScript yang sudah ada.

| Komponen/pola | Fungsi dan anatomi | State/ukuran/responsif | Aksesibilitas dan penggunaan |
|---|---|---|---|
| App shell | Header, navigasi desktop, konten, bottom nav, aksi cepat | Sidebar desktop; bottom navigation mobile; shell max 1440 px | Tautan memakai named route dan mengikuti izin; state aktif diumumkan; jangan menyalin shell untuk halaman dalam. |
| Page / section header | Breadcrumb, judul, penjelas, aksi | Aksi pindah ke baris berikut pada layar sempit | Heading berurutan; satu judul H1; hindari beberapa CTA setara. |
| Button | Primary `.app-quick-action`, secondary/outline, destructive, text; close overlay `.app-overlay-close` | Tinggi/target minimum 44 px; close overlay 44×44 px; disabled/loading jelas | Gunakan `<button>` untuk aksi, link untuk navigasi; teks aksi spesifik. |
| Icon button / FAB | Aksi ikon atau quick action | Touch target 44 px; FAB tidak menutupi aksi/footer | Wajib accessible name; FAB hanya untuk satu aksi utama kontekstual. |
| Card / balance hero | Mengelompokkan ringkasan; `x-summary-hero` memakai brand gelap | Card `rounded-2xl/3xl`; hero bernilai besar dan ringkas | Jangan jadikan dekorasi sebagai satu-satunya pembeda. |
| Account card | `x-account-card`: tipe, nama, saldo, state terpilih/nonaktif | Responsive grid; saldo dapat membungkus | Seluruh kartu dapat dituju; nama dan nominal tidak terpotong secara ambigu. |
| Transaction/activity row | `x-activity-feed-row`: ikon, judul, metadata, nominal, waktu/status | Row minimum 48 px; mobile mengatur ulang alignment bila perlu | Nilai debit/kredit menyebut tanda dan teks yang cukup; target link jelas. |
| Form field row | `x-transaction-field-row`: label, pilihan/nilai, affordance | Border jelas, ukuran target minimum 44 px | Label programatik; invalid/help text berhubungan dengan field; gunakan untuk navigasi/picker, bukan input tersembunyi. |
| Amount input | Nilai Rupiah, prefix, nilai tabular, helper/error | Lebar penuh; angka tidak mengecil; locale Indonesia | Label nominal, validasi inline, jangan menebak nominal atau mengubah makna. |
| Segmented control | Pilihan sedikit dan saling eksklusif | Kontrol sejajar, wrap atau scroll terarah pada mobile | Radio group/aria yang benar; jangan untuk daftar panjang. |
| Search / filter | Input pencarian, trigger berikon dengan jumlah filter aktif, filter lanjutan di panel | Lebar fleksibel; filter kompleks menjadi sheet di mobile dan popover desktop | Tampilkan pilihan di dalam panel; chip penghapusan hanya bila alur memerlukannya dan jangan jadikan bagian state tertutup default. Sediakan reset; hasil kosong menjelaskan cara pulih. |
| Picker | Pilihan searchable, recent/frequent bila tersedia | `data-viewport-popover`: popover desktop, sheet mobile | Keyboard, focus trap/return, escape, scroll lock; pertahankan konteks hirarki. Overlay turunan seperti date picker menjaga induknya tetap terbuka; Escape hanya menutup overlay paling atas. Custom select mempertahankan nama kontrol dari `aria-label` atau label yang terhubung saat select native disembunyikan. |
| Modal / popover / bottom sheet | Dialog tugas singkat/kompleks | Auto-flip/collision desktop; sheet selebar viewport mobile; fullscreen untuk hirarki kompleks | `role=dialog`, accessible name, close eksplisit; jangan menyembunyikan pilihan yang dibutuhkan. |
| Date/time picker | Pilih tanggal/waktu tanpa kalender inline panjang | Overlay viewport-aware; sheet mobile; state invalid memakai border danger dan pesan inline | Dialog bernama; navigasi panah/Home/End/PageUp/PageDown; tanggal fokus berbeda dari tanggal terpilih; Escape hanya menutup kalender dan mengembalikan fokus. Field tanggal opsional kosong tidak menandai hari ini sebagai pilihan. Saat error, trigger kalender menerima `aria-invalid` dan `aria-describedby` yang menunjuk ke pesan validasi. |
| Badge / status | Status teks dan warna semantik | Pill ringkas dengan kontras cukup | Teks selalu menyampaikan status tanpa mengandalkan warna/ikon saja. |
| Alert / toast | Konfirmasi, kesalahan, peringatan, sukses | Inline untuk kesalahan yang perlu tindakan; toast untuk sukses singkat; feedback menggunakan token semantic success, warning, info, dan danger beserta soft surface dan border | `role=alert/status`; jangan menghilangkan detail error kritis terlalu cepat. |
| Empty / skeleton | Menjelaskan belum ada data atau sedang memuat | Empty berisi judul dan langkah berikut; skeleton meniru bentuk konten | Loading memakai status; empty state tidak disamarkan sebagai error. |
| Pagination / data table | Navigasi kumpulan dan detail multi-kolom | Desktop tabel; layar kecil card atau scroll horizontal terlabel | Header kolom semantik, angka rata kanan, pagination mempertahankan filter. |
| Sticky action footer | `x-form-action-bar`: simpan/kirim dan tindakan utama form | Fixed di atas bottom navigation pada mobile, memakai safe-area, token `z-sticky`, `border-subtle`, `surface`, dan `shadow-sticky-footer`; kembali ke alur normal mulai desktop | Gunakan slot untuk aksi tiap form; sediakan ruang scroll agar field terakhir tidak tertutup. |
| File attachment | Nama/tipe file, preview/download, status | Thumbnail atau baris kompak | Tampilkan status unggah, kesalahan, dan aksi; pertahankan kontrol izin yang ada. |
| Confirmation dialog | Konfirmasi aksi berisiko beserta konsekuensi/alasan | Dialog desktop; fullscreen/sheet sesuai kompleksitas mobile | Sebut objek/dampak, default aman, fokus ke pilihan aman; jangan ubah workflow. |

## Contoh penggunaan

**Benar:** satu primary action per konteks; field menunjukkan border, label, pilihan sekarang, dan fokus; nominal, waktu, status, serta referensi terkelompok; tabel mobile mendapat konteks dan overflow yang terlihat.

**Hindari:** input tanpa batas yang terlihat; icon button tanpa nama; popover buatan per halaman dengan z-index berbeda; warna status tanpa teks; atau menyajikan setiap pilihan hirarkis sekaligus.

## Implementasi yang sudah ada

- Blade: `x-app-icon`, `x-summary-hero`, `x-account-card`, `x-activity-feed-row`, `x-transaction-field-row`, `x-form-action-bar`, `x-overlay-panel`, `x-date-picker`, dan pemilih tanggal/waktu transaksi.
- Showcase memakai mode `preview` pada `x-form-action-bar` di dalam frame lokal; implementasi form tetap memakai mode fixed mobile dan normal-flow desktop.
- CSS: `resources/css/app.css` memiliki alias warna, type scale, radius, shadow, motion, dan z-index; nav/quick-action serta overlay/date-picker/select menggunakan token bersama. Migrasi utility view dilanjutkan per modul.
- JavaScript: `viewport-popover.js`, `transaction-selects.js`, dan `transaction-date-picker.js` menangani overlay/picker tanpa dependency tambahan.
- Ikon: `x-app-icon` memakai SVG inline dari pustaka ikon internal.
