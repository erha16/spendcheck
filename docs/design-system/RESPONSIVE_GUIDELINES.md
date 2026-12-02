# Responsive layout guidelines

## Breakpoint kerja

Gunakan breakpoint Tailwind yang aktif (`sm` 640, `md` 768, `lg` 1024, `xl` 1280, `2xl` 1536 px). Overlay saat ini menganggap lebar di bawah 640 px sebagai mobile. Uji di sekitar batas breakpoint, bukan hanya tepat pada satu ukuran.

| Viewport | Layout yang disarankan |
|---|---|
| Mobile, <640 px | Satu kolom, padding sisi 16 px (bisa 12 px untuk overlay), bottom navigation, tombol sentuh 44 px, form penuh, picker sebagai sheet. |
| Tablet, 640–1023 px | Konten 1–2 kolom sesuai ruang, navigasi tidak bertabrakan dengan konten, filter dapat wrap, tabel hanya jika kolom tetap terbaca. |
| Desktop, 1024–1439 px | Sidebar dan area kerja dengan lebar konten terukur; dua kolom ringkasan hanya jika membantu perbandingan. |
| Wide desktop, ≥1440 px | Batasi konten utama sekitar 1440 px; hindari melebarkan form dan teks panjang sampai sulit dipindai. |

## Grid dan jarak

- Shell aktif membatasi konten sekitar 1440 px; padding halaman meningkat bertahap dari mobile ke desktop.
- Gunakan grid berbasis kebutuhan: saldo/akun bisa berdampingan di desktop, bertumpuk pada mobile; aktivitas tetap satu daftar scan-friendly.
- Pada summary hero saldo, pertahankan nilai kas masuk/keluar satu baris dan susun dua kolom hanya mulai `xl` (1280 px), ketika lebar kartu cukup untuk nominal panjang.
- Jaga jarak antar-kelompok lebih besar dari jarak label-field; gunakan skala spacing pada token.
- Form panjang dibatasi lebar. Field pasangan boleh menjadi dua kolom di desktop dan satu kolom pada mobile.

## Navigasi dan sticky UI

- Sidebar dipakai pada desktop; navigasi bawah mobile tetap ringkas dengan item utama dan akses “Lainnya” bila perlu.
- Header sticky tidak menutup anchor/fokus. Sticky action footer memakai safe area, punya background solid, dan tidak menutupi field terakhir.
- FAB tidak boleh menimpa bottom navigation, tombol submit, atau konten yang sedang dibaca.
- Gunakan `x-form-action-bar` untuk aksi simpan transaksi/bon pada mobile; bar berada di atas navigasi bawah dan kembali ke alur dokumen pada desktop.
- Untuk Keuangan Sarpras pada lebar di bawah 1024 px, gunakan empat tautan utama di navigasi bawah (Beranda, Pemeriksaan, Transaksi, Bon) lalu `Lainnya` untuk Arus kas, Laporan, dan Data & pengaturan. Tombol FAB tambah cepat hanya tampil di mobile di bawah 640 px; pada tablet, aksi Tambah/Keluar berada di header.

## Tabel dan kartu

- Pilih kartu ringkasan pada layar sempit bila urutan/identitas item tetap jelas.
- Jika tabel penting untuk membandingkan banyak kolom, bungkus dengan scroll horizontal; pertahankan konteks judul, periode, header kolom, dan penanda scroll.
- Angka dan tanggal jangan terpotong; nominal rata kanan dan tabular. Hindari memaksa semua kolom ke viewport kecil.
- Jangan menghilangkan data finansial hanya untuk menghindari scroll.

## Overlay

- Desktop popover diposisikan relatif ke pemicu, auto-flip dan tetap dalam viewport dengan gutter.
- Mobile picker sederhana menjadi sheet dengan tinggi maksimal viewport; daftar internal yang scroll, aksi footer sticky, dan safe-area inset.
- Navigasi bertingkat yang kompleks dapat memakai fullscreen sheet. Kembalikan fokus saat tutup.

## Validasi visual

Periksa 375–390 px, tablet sekitar 768 px, laptop sekitar 1280 px, dan wide desktop sekitar 1440 px. Pastikan tidak ada overflow horizontal yang tak disengaja, label tidak bertabrakan, fokus tidak tertutup, serta halaman tidak memiliki whitespace kosong yang berlebihan.

Moodboard showcase menyediakan preview layar Keuangan Sarpras pada lebar 390 px dan 768 px. Gunakan keduanya untuk membandingkan susunan saldo/arus kas, kartu akun, navigasi, serta kepadatan dashboard; tetap uji halaman pada viewport browser sebenarnya sebelum merilis perubahan.
