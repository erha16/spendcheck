<?php

namespace Tests\Feature;

use Tests\TestCase;

class DesignSystemShowcaseTest extends TestCase
{
    public function test_local_design_system_showcase_is_available_without_authentication(): void
    {
        $response = $this->withoutVite()->get('/design-system/showcase');

        $response->assertOk()
            ->assertSee('Design system')
            ->assertSee('Moodboard balance card Keuangan Sarpras')
            ->assertSee('390 px')
            ->assertSee('768 px')
            ->assertSee('Dashboard desktop Keuangan Sarpras')
            ->assertSee('to-brand-950')
            ->assertSee('aria-label="Pilih periode"', false)
            ->assertSee('Navigasi bawah Keuangan Sarpras pada mobile')
            ->assertSee('Navigasi bawah Keuangan Sarpras pada tablet')
            ->assertSee('Pemeriksaan')
            ->assertSee('Lainnya')
            ->assertSee('Bagian Keuangan Sarpras')
            ->assertSee('Menu dan submenu Keuangan Sarpras')
            ->assertSee('Diajukan oleh Anda')
            ->assertSee('data-custom-selects')
            ->assertSee('Form tambah data master')
            ->assertSee('Sticky action footer')
            ->assertSee('data-form-action-bar-preview', false)
            ->assertSee('absolute inset-x-0 bottom-0 z-sticky border-t border-border-subtle bg-surface/95 shadow-sticky-footer', false)
            ->assertSee('Filter cepat')
            ->assertSee('aria-label="Filter cepat transaksi"', false)
            ->assertSee('data-popover-panel role="dialog" aria-label="Filter cepat transaksi" tabindex="-1" hidden', false)
            ->assertSee('Buka filter transaksi')
            ->assertSee('Buka filter transaksi, 2 filter aktif')
            ->assertSee('left-3.5 top-1/2 size-4', false)
            ->assertDontSee('aria-label="Filter transaksi aktif"', false)
            ->assertDontSee('aria-label="Hapus filter Bulan ini"', false)
            ->assertDontSee('aria-label="Hapus filter Pengeluaran"', false)
            ->assertSee('Cari transaksi, lalu buka filter saat diperlukan.')
            ->assertDontSee('Tombol Filter saat tertutup')
            ->assertDontSee('2 pilihan aktif')
            ->assertSee('grid grid-cols-1 gap-5 xl:grid-cols-[minmax(240px,0.8fr)_minmax(0,1.7fr)]', false)
            ->assertSee('flex flex-col items-start gap-3 text-sm sm:flex-row sm:items-center sm:justify-between', false)
            ->assertSee('data-popover-backdrop', false)
            ->assertSee('app-overlay-close', false)
            ->assertSee('Terapkan filter')
            ->assertDontSee('aria-label="Filter aktif"', false)
            ->assertSee('data-popover-mobile="sheet"', false)
            ->assertSee('flex min-w-0 items-center gap-2.5 sm:gap-3', false)
            ->assertSee('Metode pembayaran')
            ->assertSee('Popover, bottom sheet, dan dialog')
            ->assertSee('rounded-3xl border border-border-subtle bg-surface', false)
            ->assertSee('aria-label="Contoh tabel laporan, dapat digulir horizontal"', false)
            ->assertDontSee('Contoh desktop · area kerja')
            ->assertDontSee('Contoh mobile · 375 px');
    }
}
