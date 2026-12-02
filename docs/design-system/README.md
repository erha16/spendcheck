# SpendCheck Design System

Dokumentasi ini menjadi acuan UI/UX untuk pengembangan berikutnya. Arah visual mempertahankan pola yang sudah dipakai, dengan halaman **Arus Kas** sebagai benchmark. Dokumen ini menetapkan standar dan backlog; setelah permintaan standardisasi menyeluruh disetujui pemilik produk, penerapannya dicatat bertahap di [implementation progress](IMPLEMENTATION_PROGRESS.md).

## Mulai di sini

1. Baca [audit UI/UX](UI_UX_AUDIT.md) sebelum mengubah halaman yang sudah ada.
2. Gunakan [moodboard](MOODBOARD.md) dan [token](DESIGN_TOKENS.md) untuk keputusan visual.
3. Pilih pola dari [component library](COMPONENT_LIBRARY.md), lalu ikuti [interaction](INTERACTION_GUIDELINES.md), [responsive](RESPONSIVE_GUIDELINES.md), dan [UX writing](UX_WRITING_GUIDELINES.md).
4. Selesaikan [design checklist](DESIGN_CHECKLIST.md) sebelum menyerahkan perubahan.

## Visual showcase

Jalankan aplikasi lokal dan buka [`/design-system/showcase`](http://127.0.0.1:8000/design-system/showcase). Route hanya didaftarkan di environment `local` dan `testing`; halaman ini memakai aset Vite dan komponen Blade aktual, berisi data contoh fiktif, dan tidak menyimpan data. Referensi ruang kerja pada showcase adalah **Keuangan Sarpras**, termasuk menu role tersebut, dashboard akun kas/tugas/aktivitas/ringkasan periode, dan pola admin data master yang bisa dikelola role itu. Katalog juga mencakup breadcrumb/path, pencarian/filter, tabel, dropdown, form, date picker, serta state field. Showcase bukan halaman navigasi produk.

## Prinsip yang diputuskan

- **Simple but powerful:** satu tindakan utama yang jelas, detail lanjutan saat dibutuhkan.
- **Familiar dan presisi:** bahasa Indonesia yang mudah dimengerti tanpa mengubah makna finansial.
- **Mobile-first:** kontrol mudah disentuh, overlay sesuai viewport, informasi penting tetap terbaca.
- **Konsisten dengan produk:** gunakan palet brand hijau, surface terang, border tipis, tipografi sans-serif, dan komponen yang sudah terbukti.
- **Aman untuk tugas keuangan:** status tidak hanya mengandalkan warna; aksi sensitif mempertahankan alasan, bukti, dan jejak audit.

## Ruang lingkup audit

Audit menilai source aktual: shell dan navigasi, dashboard, Arus Kas, transaksi dan pemeriksaan, bon operasional, laporan, administrasi/master data, autentikasi, komponen Blade, CSS, dan JavaScript. Temuan dinilai sebagai **Keep**, **Improve**, **Replace**, atau **Consolidate**, lalu diprioritaskan berdasarkan dampak dan risiko. Rekomendasi tidak mengubah permission, scope, atau workflow keuangan.

## Perubahan standar

Jika standar ini berubah, perbarui dokumen terkait dan catat alasan. Untuk perubahan global pada tampilan yang sudah berjalan, tunggu persetujuan pemilik produk. Penambahan pola baru harus menyebut kebutuhan yang belum dipenuhi komponen lama.
