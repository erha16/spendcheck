# Design tokens

Dokumen ini mencatat token aktif dan migrasi pemakaiannya. Tailwind CSS 4 memakai konfigurasi CSS-first di `resources/css/app.css` melalui `@theme` dan custom properties.

## Token aktif

| Token | Nilai / sumber |
|---|---|
| `font-sans` | Instrument Sans; fallback sans-serif |
| `brand-50` | `#eff8f1` |
| `brand-100` | `#dcefe0` |
| `brand-200` | `#bee0c5` |
| `brand-600` | `#25834b` |
| `brand-700` | `#1d6b3d` |
| `brand-800` | `#195633` |
| `brand-900` | `#15472c` |
| `brand-950` | `#103d2b` |
| `brand-canvas` | `#f6f8f6` |
| Text / neutral | Tailwind `slate-50` sampai `slate-950` |
| Semantic | Tailwind emerald, amber, rose, blue |

## Alias peran yang sudah diterapkan

Alias peran tersedia di `resources/css/app.css` melalui `@theme`; nilai brand tetap mengikuti palet aktif. Gunakan alias pada komponen bersama dan migrasikan view bertahap saat modul disentuh.

| Kelompok | Token aktif |
|---|---|
| Brand | `brand-primary` #195633; `brand-hover`/`brand-strong` #15472c; `brand-subtle` #eff8f1; `brand-border` #bee0c5 |
| Semantic | `success` #15803d, `warning` #b45309, `danger` #be123c, `info` #2563eb; masing-masing memiliki alias text/surface sesuai peran. Success, warning, info, dan danger memakai alias border; error juga menyediakan `danger-strong`/`danger-hover` untuk aksi destructive. |
| Text | `text-primary` #020617, `text-strong` #0f172a, `text-emphasis` #334155, `text-secondary` #475569, `text-muted` #64748b, `text-disabled` #94a3b8, `text-inverse` #fff |
| Surface | `canvas` #f6f8f6, `surface`/`surface-raised` #fff, `surface-sunken` #f8fafc |
| Border / focus | `border-subtle` #e2e8f0, `border-control` #cbd5e1, `border-strong` #94a3b8, `focus-ring` #25834b, `focus-ring-soft` hijau 18% |
| Typography | `text-display` 36/40, `text-page-title` 30/38, `text-section-title` 20/28, `text-body` 16/24, `text-compact` 14/20, `text-caption` 12/16 |
| Spacing | Basis 4 px; skala Tailwind umum 4, 8, 12, 16, 20, 24, 32, 40, 48, 64 px |
| Radius | `rounded-control` 12 px, `rounded-card` 16 px, `rounded-hero` 24 px |
| Elevation | `shadow-control`, `shadow-sticky-footer`, `shadow-overlay`, `shadow-popover`, `shadow-bottom-sheet`, `shadow-bottom-sheet-raised`; surface biasa tetap tanpa shadow dekoratif |
| Overlay | `overlay-backdrop` slate 32%, `popover-backdrop` slate 35% |
| Icon / target sentuh | 16 px compact, 20 px default, 24 px navigasi; target aksi utama minimal 44 × 44 px |
| Container / breakpoint | Token `max-w-app` = 1440 px; Tailwind `sm` 640, `md` 768, `lg` 1024, `xl` 1280, `2xl` 1536 px ditetapkan eksplisit di `@theme`; overlay mobile di bawah 640 px |
| Z-index | `z-sticky` 30, `z-mobile-nav` 40, `z-menu`/overlay 50, popover backdrop 55, popover 60, select menu 70, date picker 80 |
| Motion | `--motion-fast` 150 ms, `--motion-standard` 200 ms; hormati `prefers-reduced-motion` |

## Sumber token CSS-first

Alias aktif disimpan terpusat di `resources/css/app.css` dalam `@theme`, termasuk basis spacing 4 px, breakpoint, dan lebar aplikasi; lapisan motion ada pada `:root`. Nilai warna peran mengikuti brand dan palet semantic Tailwind yang digunakan aplikasi.

```css
/* Gunakan utilities, misalnya bg-brand-primary, text-text-secondary,
   border-border-control, rounded-control, shadow-popover, dan z-popover. */
```

## Aturan penggunaan

- Periksa token aktif sebelum menambahkan nilai warna atau ukuran baru.
- Jangan mengubah nilai brand yang ada sebagai pekerjaan komponen kecil.
- Tambahkan token baru hanya bila ada peran berulang; catat tujuan dan fallback.
- Hindari nilai arbitrer Tailwind untuk pola yang berulang; nilai khusus satu kali harus punya alasan.
- Jangan menetapkan warna semantik hanya lewat hue; pertahankan label/status tekstual.
- Pastikan border field terlihat di permukaan putih dan focus ring dapat dibedakan.
