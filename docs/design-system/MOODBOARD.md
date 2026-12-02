# Moodboard SpendCheck

## Arah visual

**Simple but powerful.** SpendCheck terasa tenang, rapi, tepercaya, dan praktis untuk pengguna nonteknis. Keakraban berasal dari ringkasan saldo, kartu akun, daftar aktivitas, dan pemilih kontekstual. Arah ini mengambil pola interaksi aplikasi pencatatan keuangan modern tanpa menyalin identitas produk lain.

## Palet yang sudah ada

| Peran | Nilai saat ini | Contoh penggunaan |
|---|---|---|
| Brand 50 | `#eff8f1` | Latar lembut status/aksi brand |
| Brand 100 | `#dcefe0` | Selection dan highlight |
| Brand 200 | `#bee0c5` | Batas brand lembut |
| Brand 600 | `#25834b` | Aksen brand |
| Brand 700 | `#1d6b3d` | Aksi hover/aktif |
| Brand 800 | `#195633` | Tombol utama dan interaksi |
| Brand 900 | `#15472c` | Hero saldo |
| Canvas | `#f6f8f6` | Latar halaman |
| Surface | `#ffffff` | Kartu, form, panel |
| Neutral | Tailwind slate | Teks, border, metadata |
| Semantik | emerald / amber / rose / blue | Status disertai teks |

Nilai di atas mencatat CSS aktif; token target beserta peran dan fallback ada di [Design Tokens](DESIGN_TOKENS.md). Jangan mengubah palet global hanya dari moodboard ini.

## Tipografi dan bentuk

- Instrument Sans adalah font sans utama dari aset font aktif; fallback sans-serif sistem menjaga keterbacaan.
- Heading tegas tetapi tidak dekoratif. Label jelas, metadata lebih kecil dan redup namun tetap terbaca.
- Nominal memakai angka tabular; Rupiah tampil lengkap dan angka rata kanan pada tabel.
- Kartu memakai radius besar (umumnya `rounded-2xl`/`rounded-3xl`); kontrol menggunakan radius lebih kecil (`rounded-xl`).
- Gunakan garis tipis sebagai batas kontrol dan kartu bila batas diperlukan. Elevation lembut hanya untuk panel overlay atau elemen mengambang.

## Fokus moodboard: balance card Keuangan Sarpras

Kartu pada Beranda Keuangan Sarpras menjadi hero ringkasan kas dan referensi utama untuk area saldo. Nilai yang ditampilkan berasal dari ledger. Kartu mengutamakan satu saldo besar, lalu kas masuk dan kas keluar periode sebagai dua panel kaca yang lebih kecil.

| Elemen | Arah visual |
|---|---|
| Latar hero | Gradasi hijau dalam dari brand 900 ke hijau gelap `#103d2b`; gradasi menandai ringkasan saldo utama. |
| Aksen cahaya | Lingkaran tipis dan glow mint transparan di sudut, opacity rendah agar tidak mengganggu angka. |
| Identitas saldo | Ikon dompet di kotak kaca kecil, label “Saldo saat ini”, nominal besar bertabular, lalu konteks “Seluruh akun kas”. |
| Kas masuk/keluar | Dua panel semi transparan dengan label, nominal bertanda, border putih lembut, dan jarak konsisten. |
| Rincian periode | Disclosure di bawah garis pemisah untuk konteks tanggal dan catatan transfer internal. |
| Desktop | Saldo utama di kiri; dua panel arus kas berada sejajar di kanan. |
| Mobile · 390 px | Saldo tetap paling menonjol; tugas tampil sebelum akun kas; panel masuk/keluar tersusun dua kolom; navigasi bawah Beranda, Pemeriksaan, Transaksi, Bon, Lainnya; tombol tambah cepat mengambang. |
| Tablet · 768 px | Saldo dan panel kas masuk/keluar sejajar; tugas, akun kas, dan aktivitas tetap alur satu kolom; navigasi bawah role tetap tampil, sedangkan Tambah/Keluar berada di header. |

Glow dan gradasi hanya digunakan untuk memperjelas hierarki hero saldo. Hindari menerapkannya pada semua card atau menaruh tekstur di belakang teks kecil.

## Papan komponen aktual

Showcase lokal menampilkan swatch, moodboard hero saldo Keuangan Sarpras, preview khusus mobile 390 px, tablet 768 px, dan dashboard desktop 1440 px dengan menu serta widget Keuangan Sarpras, kartu akun, tiga aktivitas terbaru, field row interaktif, amount input, segmented control, pencarian/filter, icon button, alert, empty/loading, pagination, tabel laporan, navigasi, dan contoh breakpoint. Picker dan overlay menggunakan `data-viewport-popover` serta `x-date-picker` yang sudah ada.

| Referensi | Pola SpendCheck |
|---|---|
| Balance card | Hero gradasi brand dengan glow lembut, saldo ledger besar, panel kas masuk/keluar, dan rincian periode |
| Account card | Jenis akun, nama, saldo; kartu dapat dipilih dengan state jelas |
| Transaction list | Judul, referensi/meta, nominal bertanda, tanggal/status |
| Interactive field row | Nilai terlihat, affordance pilihan, label terpisah |
| Amount input | Label nominal, prefix Rupiah, angka tabular, validasi dekat field |
| Picker | Popover desktop; bottom sheet mobile; dialog hanya untuk tugas kompleks |
| Status | Teks plus warna semantik dan ikon opsional |
| Report | Judul/periode, kolom terstruktur, angka rata kanan, scroll mobile |

## Mood visual: Do / Don’t

**Do:** gunakan brand hijau sebagai aksen, white surface di atas canvas lembut, border terlihat untuk kontrol, ruang yang konsisten, dan label finansial eksplisit. Gunakan gradasi/glow hanya untuk memberi hierarki pada hero saldo.

**Don’t:** menambahkan dekorasi tanpa fungsi, membuat semua kartu sama kuat, mengandalkan warna sebagai satu-satunya status, atau mengorbankan informasi dan bukti demi tampilan lebih ringkas.
