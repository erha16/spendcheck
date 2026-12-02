# Rencana UX/UI Redesign SpendCheck

**Prinsip produk:** **Simple but Powerful**. Mengadaptasi filosofi ringkas dan berorientasi aktivitas dari Wallet by BudgetBakers untuk keuangan operasional organisasi, tanpa menyalin aset/desain persis.  
**Status:** Tahap 0 dan Tahap 1 disetujui secara visual. Tahap 2 telah diharmonisasikan dengan visual benchmark UX 2.0. Halaman Arus Kas menjadi acuan visual yang disetujui untuk implementasi modul berikutnya.  
**Teknologi:** Blade, Tailwind CSS 4, Vite dan JavaScript yang tersedia; tanpa dependency atau layanan berbayar baru. Target tetap ringan dan cocok untuk shared hosting.

Eksekusi standardisasi UI/UX menyeluruh yang diminta pemilik produk dicatat pada [IMPLEMENTATION_PROGRESS.md](design-system/IMPLEMENTATION_PROGRESS.md). Dokumen itu menjadi checkpoint modul, route/view, QA, test, dan blocker; keputusan bisnis di rencana ini tetap berlaku.

## 1. Design system

### Penyempurnaan yang disetujui

- **Unified Quick Action (+):** satu pintu aksi lintas halaman. Tampilkan hanya aksi yang boleh dilakukan berdasarkan permission efektif: pengeluaran, pemasukan, transfer, dan pengajuan bon. Gunakan named route yang sudah ada; backend tetap mengotorisasi aksi.
- **Account Cards:** kartu ringkas per akun kas berisi nama akun, saldo hasil ledger dan tren/pergerakan ringkas bila tersedia. Gunakan label yang jelas, perbedaan saldo/pergerakan yang mudah dipahami, dan visual hijau secukupnya. Terinspirasi oleh kejelasan kartu akun Wallet dengan bahasa/hirarki SpendCheck, bukan menyalin aset. Hanya tampil dengan cashflow.view; saldo tidak pernah berasal dari input editable.
- **Task Inbox:** pusat pekerjaan untuk pemeriksaan transaksi, bon, item pertanggungjawaban dan kewajiban yang menunggu tindakan. Setiap item membawa konteks, status, tenggat/pelaku dan satu tindakan berikut. Inbox terpadu masuk tahap dashboard/tugas; Tahap 1 hanya menampilkan route pemeriksaan yang tersedia.
- **Smart defaults aman:** tanggal hari ini dan pengguna aktif dapat diusulkan serta dikoreksi. Akun, jumlah, kategori, penerima dan keputusan finansial tidak ditebak; backend tetap memvalidasi.
- **Navigasi mobile:** maksimal empat menu utama ditambah “Lainnya”. Menu Lainnya berisi tujuan sekunder, Data & pengaturan, identitas pengguna dan keluar. Prioritas menu mengikuti permission efektif.
- **Multi-role:** UI dibangun dari gabungan permission efektif, bukan nama satu role. Pengguna multi-role mendapat satu navigasi gabungan tanpa tautan duplikat; least privilege dan scope backend tetap berlaku.
- **Bahasa:** Bahasa Indonesia sederhana, singkat, natural dan konsisten. Istilah teknis hanya ditampilkan di detail/audit saat diperlukan.

### Quick Entry transaksi

- Form transaksi memakai pola amount-first, field row yang dapat dipilih, progressive disclosure, dan footer simpan draft yang tetap mudah dijangkau. Implementasi mengikuti benchmark Arus Kas dan memakai picker viewport-aware yang sudah tersedia.
- Pengeluaran dibuka dalam mode cepat: satu item dibentuk dari keperluan, kategori/subkategori, jumlah satu, satuan paket, dan nominal. Mode rincian mendukung banyak item dan perpindahan mode meminta konfirmasi sebelum menggabungkan data.
- Picker kategori menampilkan kategori aktif dan subkategori, pencarian, serta maksimal delapan pilihan yang sering dipakai oleh pengguna saat ini. Hitungan hanya memakai transaksi pengeluaran milik pengguna itu; kategori nonaktif dan transaksi pengguna lain tidak ikut.
- Picker akun hanya menunjukkan saldo untuk pengguna dengan `cashflow.view`. Scope dan validitas akun tetap ditentukan oleh aturan backend.
- Sumber dana dicatat pada pemasukan. Pengeluaran dan transfer tidak memerlukan sumber dana. Kolom nullable tetap dipakai agar histori transaksi lama utuh; pemasukan baru wajib memilih sumber dana aktif sebelum diajukan atau diposting.
- Bukti dapat dipreview dan dihapus sebelum submit. Kewajiban bukti pengeluaran tetap berlaku saat posting, tidak saat simpan draft.
- Komponen field row dan picker dapat dipakai kembali saat form pemasukan, transfer, dan bon menjalani tahap desain berikutnya. Workflow, scope, izin, perhitungan server, dan aturan ledger tetap menjadi sumber kebenaran.

### Prinsip

1. **Tugas dahulu:** beranda menjawab apa yang perlu dilakukan dan memberi aksi relevan bagi role.
2. **Ringkas dahulu, detail saat diminta:** ringkasan mudah dipindai; audit, filter, detail item dan opsi jarang dipakai muncul secara kontekstual.
3. **Aktivitas sebagai riwayat:** transaksi, movement kas dan perubahan bon memakai feed/list kronologis; detail tetap dapat dibuka.
4. **Input cepat dengan default aman:** isi nilai yang diketahui dari pengguna/konteks; nominal, akun dan tanggal berdampak ledger harus dikonfirmasi dan divalidasi server.
5. **Bahasa manusia:** “Perlu diperiksa”, “Sudah dicairkan”, “Beban yang diterima”, “Sisa yang perlu dikembalikan”. Istilah teknis tetap dapat dibuka di detail.
6. **Warna fungsional:** hijau untuk identitas/aksi utama dan arus masuk; merah untuk penolakan/koreksi; amber untuk perhatian; abu-abu untuk netral. Status tidak bergantung pada warna saja.
7. **Konsisten lintas role:** pola tombol, status, form, filter, timeline dan feedback sama; konten/tindakan mengikuti permission.
8. **Kontrol internal bagian dari UX:** bukti, alasan, pemisahan tugas, review, reversal, validasi dan audit tidak dihilangkan demi mengurangi klik.

### Visual dan komponen

| Elemen | Rancangan |
|---|---|
| Warna | Pertahankan hijau SpendCheck untuk aksi utama/link aktif. Kanvas slate sangat muda, kartu putih, teks slate gelap, border lembut. Konsolidasikan token saat implementasi. |
| Status | Hijau: selesai/disetujui; biru: informasi/menunggu langkah; amber: perlu tindakan/revisi; merah: ditolak/gagal/koreksi; abu-abu: draft/netral. Selalu sertakan label teks. |
| Tipografi | Instrument Sans/system yang sudah ada. Heading jelas, nominal mudah dipindai, helper singkat; hindari label kapital panjang. |
| Bentuk | Sudut halus, elevasi minimal, whitespace untuk hierarki; hindari kotak dekoratif berulang. |
| Ikon | Inline SVG sederhana atau aset yang sudah tersedia. Periksa proyek sebelum mempertimbangkan paket ikon. Tombol tetap memiliki label aksesibel. |
| Responsif | Mobile-first; feed/kartu menggantikan tabel lebar di ponsel; menu ringkas, target sentuh memadai; desktop memakai sidebar dan konten lapang. |
| Shell | Logo, nav sesuai permission, halaman aktif, identitas pengguna/unit, keluar. Mobile memakai menu dengan fokus aksesibel. |
| Page header | Judul singkat, konteks seperlunya, satu aksi utama. |
| Summary card | Label, angka, periode/sumber; batasi kartu utama di area awal. |
| Task item | Tugas, status, orang/tenggat/nominal relevan, satu CTA ke detail. |
| Activity row | Jenis, deskripsi, tanggal, nilai bertanda semantik, status dan tautan detail. |
| Form | Wajib lebih dulu; optional/lanjutan progresif; label jelas, error dekat field. |
| Filter | Pencarian/status/periode di awal; “Filter lainnya” membuka filter sekunder; query bertahan saat pagination. |
| Timeline | Aktor, waktu, keputusan, alasan dan referensi record append-only. |
| Feedback | Empty state menyarankan langkah; error spesifik; sukses konsisten; status terbaca screen reader. |

Bahasa UI yang disarankan: “Arus kas” untuk Cashflow; “Sudah dicatat” untuk posted; “Pembayaran yang masih menjadi hak penerima” untuk payable; “Pembalikan transaksi” untuk reversal; “Pertanggungjawaban bon” untuk settlement; “Perlu diperiksa” untuk review queue. Istilah ledger/reversal dapat muncul dalam detail audit.

### Visual benchmark: Arus Kas (SpendCheck UX 2.0)

Halaman `resources/views/cashflow/index.blade.php` adalah visual benchmark resmi untuk SpendCheck UX 2.0. Pertahankan tampilan yang telah disetujui dan gunakan pola berikut untuk halaman dashboard serta modul berikutnya:

- **Header halaman:** judul ringkas, hierarki heading 3xl, tanpa sapaan dekoratif atau subtitle teknis. Konteks periode atau tindakan diletakkan sebagai kontrol sekunder.
- **Hero Card:** bidang brand-900 dengan radius 3xl; padding p-5, sm:p-6, lg:p-7; saldo utama memakai 3xl/4xl dan angka tabular. Ringkasan pendukung berada dalam kartu inset putih transparan. Rincian periode dan konteks ledger dibuka secara progresif.
- **Account Cards:** kartu putih radius 2xl, padding p-3/sm:p-4, tipe akun dan ikon di bagian atas, nama dan saldo ledger di bawahnya. Kartu menggunakan komponen Blade `x-account-card` di halaman Arus Kas dan dashboard.
- **Activity Feed:** daftar putih radius 2xl dengan pembatas halus. Baris memakai ikon 9x9, judul semibold, metadata sekunder, nominal tabular rata kanan, dan waktu/status di bawahnya. Dashboard memakai `x-activity-feed-row`; jenis transaksi, referensi, pelaku, status, tautan dan scope tetap berasal dari data asal.
- **Kotak tugas:** tetap menjadi fokus tindakan, tetapi padat; kartu putih radius 3xl dengan padding p-4/sm:p-5 dan item yang mempertahankan referensi, tenggat, nominal, status serta tautan.
- **Analitik:** tetap memakai progressive disclosure. Chart arus kas dan tren beban tidak dipindahkan ke hero atau ditampilkan terbuka secara default.
- **Token visual:** gunakan Instrument Sans, palet brand/slate yang ada, ikon `x-app-icon`, radius 2xl/3xl dan jarak berbasis kelipatan 4/6. Status tetap memiliki label teks dan warna semantik.

Dashboard boleh menampilkan konteks tugas, ringkasan beban dan analitik yang relevan dengan permission. Jangan menyalin filter, saldo akhir periode, rincian mutasi atau perilaku khusus Arus Kas jika konteks modul tidak memerlukannya. Benchmark menetapkan bahasa visual, bukan menyamakan fungsi domain.

## 2. Navigasi minimalis per role

Semua tautan hanya tampil sesuai permission. Backend tetap menjadi sumber otorisasi; menyembunyikan tombol bukan pengganti Gate/scope.

| Role | Navigasi utama | Aksi utama |
|---|---|---|
| **Admin System** | Beranda · Pengguna · Unit kerja · Data aplikasi · Audit aktivitas | Tambah pengguna; kelola konfigurasi yang diizinkan. Tanpa menu finansial kecuali ada permission eksplisit. |
| **Petugas Sarpras** | Beranda · Bon saya · Transaksi saya · Laporan saya | Ajukan bon; buat draft pengeluaran. Tanpa pemeriksaan, posting atau arus kas. |
| **Driver** | Beranda · Bon saya · Laporan saya | Ajukan bon; lanjutkan pertanggungjawaban sendiri. |
| **Keuangan Sarpras** | Beranda · Tugas pemeriksaan · Transaksi · Bon operasional · Arus kas · Laporan · Data & pengaturan | Pemeriksaan dan pencatatan sesuai permission; aksi per status. |
| **Kepala Sarpras** | Beranda · Ringkasan keuangan · Bon operasional · Arus kas · Laporan · Persetujuan saldo awal (jika ada) | Pantau read-only; setujui saldo awal sesuai permission. |
| **Divisi Keuangan** | Beranda · Transaksi · Arus kas · Bon operasional · Laporan | Lihat, periksa dan ekspor sesuai izin; tanpa mutasi data. |

Controller saat ini membatasi daftar transaksi Petugas ke transaksi yang dibuat olehnya; daftar bon Petugas/Driver mengikuti requester atau responsible user. Laporan juga dapat diakses role dengan permission view yang sesuai dan harus tetap memakai scope query yang berlaku. Label “saya” harus selalu mencerminkan pembatasan tersebut.

## 3. Rancangan dashboard tiap role

Susunan umum: sapaan/konteks → tugas yang perlu tindakan → aksi utama → aktivitas terbaru → analitik sekunder bila diizinkan. Tanpa angka finansial untuk role yang tidak berhak.

| Role | Isi beranda |
|---|---|
| **Admin System** | Tugas administrasi yang benar-benar tersedia, pintasan pengguna/unit/data aplikasi/audit, ringkasan akun/unit bila berguna. Tanpa saldo/transaksi. |
| **Petugas Sarpras** | Bon sendiri yang perlu diajukan/direvisi/diselesaikan; draft pengeluaran; tombol Ajukan bon dan Buat pengeluaran; aktivitas/laporan milik sendiri. |
| **Driver** | Bon sendiri, tenggat, item perlu perbaikan, progres batch dan sisa dana sesuai scope; tombol Ajukan bon dan Tambah pertanggungjawaban; laporan bon sendiri. |
| **Keuangan Sarpras** | Tugas transaksi, bon, item pertanggungjawaban, return dan reimbursement; aksi cepat pengeluaran/pemasukan/transfer/bon; saldo per akun kecil dan tren sekunder. Tegaskan payout bon adalah kas keluar, bukan beban final. |
| **Kepala Sarpras** | Persetujuan saldo awal menunggu; ringkasan bon open/overdue, kas dan beban; aktivitas/laporan read-only. |
| **Divisi Keuangan** | Ringkasan read-only arus kas/beban final, aktivitas terbaru, akses laporan/transaksi/bon. Tanpa CTA mutasi. |

Feed baru hanya boleh menggabungkan data dalam scope role, meniru scope modul sumber, memakai pagination/batas hasil dan tidak membocorkan ID internal.

## 4. Penyederhanaan user journey

### Catat pengeluaran

1. Mulai dari “Buat pengeluaran” di dashboard/quick action yang diizinkan.
2. Tampilkan inti lebih dulu: tanggal (default hari ini, dapat diubah), deskripsi, akun/metode/sumber dana sesuai aturan, penanggung jawab default bila diperbolehkan, kategori, nominal dan bukti wajib.
3. Item tambahan mudah diulang; subkategori/kegiatan/vendor bersifat kontekstual. Jangan mengisi nilai finansial otomatis tanpa konfirmasi.
4. Tampilkan ringkasan total; backend tetap menghitung dan memvalidasi.
5. Simpan draft/ajukan sesuai workflow. Posting tetap aksi terpisah oleh Keuangan Sarpras.
6. Detail setelah simpan menampilkan status, langkah berikut, item, bukti dan timeline.

### Pemeriksaan transaksi

1. Dashboard menampilkan jumlah tugas per jenis.
2. Daftar menampilkan nomor, jenis, deskripsi, pengaju, tanggal, jumlah, status dan bukti.
3. “Periksa” membuka ringkasan, item, bukti, history dan keputusan relevan.
4. Revisi/penolakan memerlukan alasan; posting tetap aksi eksplisit terpisah. Tampilkan pemohon dan batas segregation of duties.

### Ajukan dan selesaikan bon

1. Pemohon memulai dari dashboard; pemohon/penerima default ke dirinya sendiri. Mandat hanya muncul saat mengajukan untuk orang lain dan bagi role berwenang.
2. Isi tujuan, jumlah, tenggat, akun rencana, kegiatan opsional dan lampiran; jelaskan singkat kewajiban pertanggungjawaban.
3. Pemohon melihat progres/alasan revisi; Keuangan melihat antrean keputusan.
4. Persetujuan dan pencairan penuh adalah tahap terpisah. Pencairan merupakan kas keluar, bukan beban final.
5. Penerima membuat batch dengan item dan bukti per item; pengulangan item mudah di ponsel.
6. Keuangan memutuskan per item. Item diterima menjadi beban final tanpa movement kas kedua; revisi membuat versi baru dan menjaga histori.
7. Return/reimbursement adalah event kas terpisah. Bon selesai setelah syarat domain terpenuhi.

### Koreksi transaksi posted

1. Aksi hanya tampil untuk permission/status yang sesuai.
2. Jelaskan bahwa koreksi membuat pembalikan dan pengganti; minta alasan dan bukti baru sesuai aturan.
3. Tampilkan konfirmasi “transaksi lama → pembalikan → pengganti”.
4. Timeline menyimpan aktor, waktu, alasan dan referensi; record lama tidak tampak diedit.

### Aktivitas dan laporan

1. Feed hanya memuat data dalam scope role.
2. Filter utama sederhana; kategori/orang/akun/jenis/status bon dibuka bila dibutuhkan.
3. Detail membedakan arus kas, beban final dan pertanggungjawaban.
4. Ekspor sesuai permission. Transfer tidak dihitung sebagai pemasukan/pengeluaran.

### Administrasi

Pengguna ditemukan lewat pencarian/filter; detail role menjelaskan akses; perubahan role/status jelas dan tercatat. Data master dikelompokkan dan relasinya diterangkan. Audit log read-only membantu menelusuri tindakan.

## 5. Wireframe tekstual halaman utama

### Desktop

~~~text
┌──────────────┬───────────────────────────────────────────────────────────┐
│ SpendCheck   │ Nama halaman                         Profil / Keluar     │
│ Beranda      ├───────────────────────────────────────────────────────────┤
│ Tugas        │ Sapaan / konteks periode                                  │
│ Aktivitas    │ [Kartu ringkasan inti]                                    │
│ Bon          │ [Yang perlu dilakukan]                  [Aksi utama]       │
│ Laporan      │ Aktivitas terbaru                         [Lihat semua]   │
│ Pengaturan   │ Jenis · deskripsi · tanggal · status · jumlah             │
└──────────────┴───────────────────────────────────────────────────────────┘
~~~

### Mobile

~~~text
┌───────────────────────────────────┐
│ [Menu] SpendCheck          Profil │
├───────────────────────────────────┤
│ Beranda · sapaan + periode        │
│ [Kartu ringkas, satu kolom]       │
│ Yang perlu dilakukan              │
│ [Tugas + CTA]                     │
│ [Aksi utama lebar penuh]          │
│ Aktivitas terbaru                 │
│ [Feed row; detail saat dibuka]    │
└───────────────────────────────────┘
~~~

### Dashboard operasional

~~~text
[Selamat pagi, Nama]                 [Ajukan bon]
[Bon yang perlu Anda lanjutkan: N]
[Perlu revisi] Tujuan · tenggat · Lanjutkan
[Bon berjalan] Tujuan · progres · status · Buka
[Draft pengeluaran] deskripsi · tanggal · Lanjutkan (petugas bila boleh)
Aktivitas saya
~~~

### Dashboard Keuangan Sarpras

~~~text
[Ringkasan periode]                              [Pilih periode]
[Kas saat ini] [Kas masuk] [Kas keluar] [Beban final]
[Transaksi perlu diperiksa] [Bon menunggu] [Item bon menunggu]
[Tugas berikutnya: pengaju · jumlah · umur · Periksa]
[Pengeluaran] [Pemasukan] [Transfer] [Ajukan bon]
[Arus kas ringkas]        [Aktivitas keuangan terbaru]
~~~

### Activity feed transaksi

~~~text
[Transaksi]                                  [Buat transaksi ▾]
[Cari] [Status] [Periode] [Filter lainnya]
Hari ini
[ikon] Pembelian perlengkapan       -Rp 250.000 · Sudah dicatat
       TRX-… · unit/pelaku · tanggal                    [Buka]
Kemarin
[ikon] Dana kegiatan masuk          +Rp 1.000.000 · Perlu diperiksa
       TRX-… · pengaju · tanggal                      [Periksa]
[Pagination]
~~~

Transfer memakai identitas terpisah, bukan tampilan pemasukan/pengeluaran.

## 6. Tahapan implementasi

### Baseline Tahap 0 (25 November 2026)

- Inventaris Blade, route dan matriks permission enam role diperiksa. Shell memakai permission efektif per tautan, bukan pemilihan berdasarkan satu role.
- Scope terverifikasi: daftar transaksi Petugas dibatasi ke transaksi yang dibuatnya; bon Petugas/Driver mengikuti requester atau responsible user; laporan mengikuti permission/scope service.
- Route pemeriksaan transaksi tersedia. Belum ada satu route Task Inbox yang menggabungkan pemeriksaan transaksi, bon, item pertanggungjawaban dan kewajiban. Tahap shell tidak menambahkan tautan palsu; Inbox tetap tahap dashboard/tugas.
- Arus kas hanya tersedia untuk cashflow.view dan saldo berasal dari ledger. Account Cards menjadi komponen dashboard tahap berikutnya, bukan input saldo.
- Working tree telah memiliki perubahan aplikasi dan artefak lokal sebelum redesign. Perubahan itu dipertahankan; implementasi dibatasi pada shell/aset bersama dan dokumen.
- PHPUnit dikonfigurasi dengan SQLite in-memory. Test MySQL locking menggunakan database test terpisah dan tidak relevan untuk shell ini.

| Tahap | Cakupan | Hasil review |
|---|---|---|
| 0. Baseline — selesai | Konfirmasi route, permission, scope query, data UAT dan alur tiap role. | Matriks akses dan baseline tercatat di bagian ini dan UX_AUDIT.md. |
| 1. System dan shell - selesai, disetujui visual | Token warna, tipografi, tombol, field, badge, feedback, sidebar desktop, mobile bottom nav, pusat pengaturan dan Unified Quick Action. | Shell permission-aware untuk enam role; dashboard dan formulir belum dirombak pada tahap ini. |
| 2. Dashboard dan tugas - disetujui secara visual, harmonisasi UX 2.0 | Beranda permission-aware, Account Cards, Kotak tugas, feed aktivitas terbatas scope, ringkasan minimal dan tren sekunder. | Header, Hero Card, Account Cards dan Activity Feed mengikuti benchmark Arus Kas; analytic disclosure dan aturan tiap domain dipertahankan. |
| 3. Transaksi dan kas - selesai lokal, menunggu review visual | Feed aktivitas berkelompok tanggal, filter progresif, quick entry pemasukan/pengeluaran/transfer, detail/timeline dan arus kas. | Validasi, posting, ledger, audit, lampiran dan reversal tetap memakai workflow yang ada. |
| 4. Bon dan pertanggungjawaban | List, form bon, progres, batch, review item, return/reimbursement/correction. | Status, bukti dan alasan tetap ada; mobile lebih mudah. |
| 5. Laporan dan admin | Ringkasan/filter/export, pengguna, unit, master data, audit log. | Read-only dan least privilege terjaga. |
| 6. UAT dan rilis | Uji role, perangkat, aksesibilitas, regresi domain, deployment shared hosting. | Persetujuan pemilik produk sebelum rilis. |

Perubahan query hanya dilakukan bila feed/dashboard memerlukannya dan harus menjaga scope. Hindari migrasi skema kecuali perlu dan disetujui.

## 7. File terdampak

Daftar dampak lintas tahapan. Tahap 1 mengubah shell/aset bersama; Tahap 2 mengubah dashboard, agregasi/feed dan regression test; Tahap 3 mengubah pengalaman transaksi dan arus kas tanpa mengubah skema/workflow.

- Shell/design system: resources/views/layouts/app.blade.php, resources/views/components/app-icon.blade.php, resources/css/app.css, resources/js/app.js; partial/component Blade baru bila sesuai pola.
- Dashboard/feed: resources/views/dashboard.blade.php, app/Http/Controllers/DashboardController.php, app/Services/FinancialReportService.php bila ringkasan/feed belum tersedia.
- Transaksi/kas: view transaksi (index, review-queue, form, transfer-form, show) dan resources/views/cashflow/index.blade.php; controller/service hanya bila data/interaksi perlu.
- Bon: resources/views/operational-advances/* dan settlements/*; controller/workflow hanya bila antrean/scope baru diperlukan.
- Laporan: resources/views/reports/financial.blade.php, FinancialReportController.php, FinancialReportService.php.
- Admin: resources/views/admin/users/*, departments/*, master-data/*, audit-logs/* dan controller terkait bila perlu.
- Regression test existing untuk auth, permission, transaction, transfer, correction, cashflow, bon, settlement, opening balance, audit, laporan dan user management.
- Tahap 1 menambah tests/Feature/AppShellNavigationTest.php untuk permission efektif, quick action dan kombinasi multi-role.

## 8. Acceptance criteria

### UX/UI

- Keenam role memiliki nav/beranda sesuai tugas; Admin System tak melihat finansial tanpa permission; dashboard read-only tidak menawarkan mutasi.
- Pengguna menemukan aksi terpenting dari beranda tanpa menelusuri menu panjang.
- Feed transaksi/bon mudah dipindai di desktop/ponsel; informasi inti tidak butuh scroll horizontal.
- Form mendahulukan input penting, memakai default aman yang bisa diedit, menunjukkan error per field dan ringkasan nominal.
- Filter lanjutan progresif dan dipertahankan saat pagination/kembali dari detail.
- Status memiliki label teks; warna bukan satu-satunya pembeda. Keyboard, label field, fokus dan target sentuh dapat digunakan.
- Empty state, error, sukses, konfirmasi dan feedback submit konsisten.

### Bisnis, keamanan dan integritas

- Semua fitur lama tetap dapat dicapai melalui alur yang jelas.
- Backend tetap memeriksa permission/scope; menyembunyikan tombol bukan otorisasi.
- Petugas/Driver hanya melihat scope bonnya; Divisi Keuangan read-only; Kepala hanya menyetujui saldo awal sesuai izin; Admin tak mendapat hak finansial implisit.
- Segregation of duties untuk pengajuan, review, posting, pencairan dan pemeriksaan bon tetap berlaku.
- Saldo tetap dari cash_movements; transfer bukan pendapatan/beban; payout bon bukan beban final; item diterima tak membuat movement kedua.
- Koreksi posted tetap reversal/replacement. Actor, waktu, alasan, bukti, histori dan audit dapat ditelusuri.
- Validasi, constraint, locking, idempotency, transaksi, CSRF dan otorisasi lampiran tidak melemah.
- Tidak mengekspos ID internal baru melalui URL/API.

## 9. Regression testing dan evaluasi

### Uji fungsional per role

- Login/logout, akun aktif/nonaktif, menu permission-aware, akses URL langsung dan respons 403/404.
- **Petugas:** draft pengeluaran sesuai hak, bon sendiri, tanpa posting/review.
- **Driver:** bon sendiri, lampiran, pertanggungjawaban/revisi; tidak mengakses bon orang lain.
- **Keuangan Sarpras:** review/post transaksi, transfer, koreksi, review/approve/disburse bon, review item, return/reimbursement; cegah review diri sendiri.
- **Kepala:** data read-only; persetujuan saldo awal hanya sesuai izin.
- **Divisi Keuangan:** lihat/filter/ekspor sesuai izin; aksi mutasi ditolak.
- **Admin System:** pengelolaan akses/konfigurasi/audit tanpa hak finansial implisit.

### Uji regresi domain

Gunakan feature test yang ada, termasuk FinancialPermissionTest, OperationalAdvanceAccessTest, transaction/transfer/correction, CashflowTest, settlement/cash-event/disbursement, OpeningBalanceWorkflowTest, AuditLogTest, FinancialReportingTest dan UserManagementTest. Jalankan kasus terkait lebih dulu dan suite penuh saat subfase selesai. Locking/concurrency memakai MySQL test terpisah; jangan menguji database development/production.

### Uji visual/usability

- Viewport ponsel 360–390 px, tablet sekitar 768 px, desktop 1280 px ke atas; feed/form/tugas tanpa overflow horizontal.
- Satu akun per role dan data UAT; pengguna menemukan tugas berikut dan menyelesaikan transaksi/bon tanpa panduan.
- Periksa keyboard, label, urutan tab, kontras, target sentuh, error dan status teks.
- Ukur waktu/klik/kesalahan sebelum-sesudah tugas inti; tetapkan target pada UAT bersama pemilik produk.
- Build Vite saat aset frontend berubah; tanpa dependency baru; pastikan proses aset statis shared hosting tetap berjalan.

## Keputusan sebelum implementasi

Rekomendasi default:

1. Feed dashboard hanya memuat aktivitas dalam scope role/modul yang diizinkan.
2. Saldo ringkas tampil untuk Keuangan Sarpras karena permission cashflow.view; role baca lain melihat sesuai izin sekarang.
3. Redesign visual tidak mengubah scope transaksi/bon dari query saat ini. Label “Transaksi saya” hanya dipakai bila query memang membatasi data.

Perubahan scope/hak akses membutuhkan keputusan bisnis terpisah dan tidak diasumsikan sebagai bagian dari redesign.
