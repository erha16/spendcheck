# Interaction guidelines

## Entri transaksi

- Mulai dari nominal (amount-first) bila konteks mengizinkan; tampilkan tipe transaksi dan akun yang berdampak pada kas.
- Gunakan nilai default hanya bila aman, diketahui, dan tidak mengubah arti transaksi. Jangan menebak nilai finansial.
- Buka rincian lanjutan dengan progressive disclosure; pilihan/keterangan yang wajib tetap terlihat sebelum kirim.
- Tap pada field row membuka picker dan memperlihatkan pilihan saat ini; sediakan cara membersihkan/mengganti bila aturan memperbolehkan.

## Search dan filter

- Search untuk pencocokan cepat; filter terstruktur untuk status, rentang tanggal, akun, atau kategori.
- Pertahankan query saat pagination dan sediakan reset. Ringkas status filter aktif pada tombol; tampilkan pilihan terstruktur di panel overlay. Hindari chip pilihan pada state tertutup bila jumlah aktif sudah ditunjukkan pada tombol.
- Pertahankan preferensi hanya sesuai perilaku yang sudah disetujui dan tanpa menyimpan data sensitif yang tidak perlu.

## Picker dan overlay

- Desktop: anchored popover untuk pilihan sederhana, auto-flip saat ruang kurang; dialog terpusat untuk keputusan/tugas kompleks.
- Mobile: bottom sheet selebar viewport untuk pilihan sederhana; fullscreen sheet untuk navigasi bertingkat.
- Satu sumber perilaku overlay: viewport positioning, collision, body scroll lock, close, focus return, dan keyboard.
- Overlay bertingkat mengikuti urutan buka: klik di panel turunan tidak menutup induknya, sedangkan Escape dan focus trap hanya ditangani overlay teratas.
- Sheet memakai safe-area dan footer aksi sticky jika ada konfirmasi. Jangan mengandalkan tap di luar sebagai satu-satunya jalan keluar.
- Select searchable harus mendukung panah, Home/End, Enter, dan Escape; fokus tetap terlihat.
- Kalender mendukung panah harian/mingguan, Home/End per minggu, dan PageUp/PageDown per bulan (Shift untuk tahun). Escape menutup kalender saja, menjaga panel induk tetap terbuka, lalu mengembalikan fokus ke pemicu.

## Validasi dan feedback

- Validasi pada field yang salah dan di ringkasan jika perlu; teks menyebut cara memperbaiki.
- Pertahankan nilai input ketika request gagal. Loading menonaktifkan aksi ganda dan menjelaskan progres.
- Sukses singkat memakai status/toast; kegagalan yang perlu tindakan tetap terlihat inline.
- Konfirmasi aksi berisiko menyebut objek, akibat, dan alasan wajib bila workflow meminta. Tidak ada perubahan workflow finansial dari panduan ini.
- Form yang dapat meninggalkan data harus memberi peringatan unsaved changes secara konsisten saat pola tersebut sudah dipakai.

## Keyboard dan focus

- Urutan Tab mengikuti urutan visual dan logis; tidak ada keyboard trap kecuali dialog aktif.
- Dialog memindahkan fokus masuk, menahan fokus ketika terbuka, menutup dengan Escape jika aman, lalu mengembalikan fokus ke pemicu.
- Semua kontrol native diprioritaskan. Kontrol khusus harus punya role, state, label, dan operasi keyboard ekuivalen.
- Fokus terlihat dan tidak ditutup sticky header/footer.

## Hierarki lapisan

Gunakan urutan yang didefinisikan dalam [token](DESIGN_TOKENS.md) dan selaraskan dengan implementasi aktual sebelum migrasi. Hindari angka z-index baru per komponen.
