# Design checklist

Gunakan daftar ini sebelum menyelesaikan perubahan UI. Tandai **N/A** bila tidak relevan.

## Konsistensi visual

- [ ] Sudah membaca [audit](UI_UX_AUDIT.md) dan benchmark Arus Kas?
- [ ] Menggunakan token dan komponen existing; alasan pola baru terdokumentasi?
- [ ] Border input, select, date picker, dan field row terlihat pada surface putih?
- [ ] Hierarki judul, label, nilai, metadata, dan aksi jelas?
- [ ] State aktif, hover, focus, disabled, loading, error, dan sukses konsisten?

## Interaksi dan aksesibilitas

- [ ] Label terhubung ke kontrol; error/help text terkait ke field?
- [ ] Ikon aksi punya nama yang dapat dibaca screen reader?
- [ ] Status menyertakan teks dan bukan warna saja?
- [ ] Keyboard/fokus berfungsi untuk dialog, picker, dan kontrol khusus?
- [ ] Overlay auto-position, bisa ditutup, mengunci scroll bila perlu, lalu mengembalikan fokus?
- [ ] Target sentuh utama setidaknya 44 × 44 px?
- [ ] Loading mencegah submit ganda; error mempertahankan input?

## Responsive

- [ ] Diperiksa pada mobile, tablet, desktop, dan wide desktop?
- [ ] Tidak ada overflow atau sticky element yang menutupi isi?
- [ ] Table scroll punya konteks; nominal/tanggal tetap terbaca?
- [ ] Sheet menghormati safe area dan memiliki area scroll/aksi yang jelas?
- [ ] Desktop menggunakan ruang untuk perbandingan/hirarki, bukan sekadar membesarkan mobile?

## Produk dan teks

- [ ] Istilah sesuai UX writing dan makna finansial tidak berubah?
- [ ] Permission, scope, audit, bukti, dan workflow existing tetap utuh?
- [ ] Data contoh/demo jelas dan tidak dianggap data nyata?
- [ ] Tidak ada data sensitif yang ikut masuk ke showcase atau pesan error?

## Handover

- [ ] Dokumentasi design system diperbarui bila standar berubah?
- [ ] Frontend build dan verifikasi yang relevan berhasil?
- [ ] Perubahan tetap dalam ruang lingkup, tanpa dependency baru yang tak perlu?
