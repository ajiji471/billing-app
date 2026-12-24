<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class DataTableComponentTest extends TestCase
{
    public function test_komponen_menampilkan_pencarian_filter_tabel_kartu_dan_paginasi(): void
    {
        $rows = new LengthAwarePaginator(collect(range(1, 15)), 15, 10, 1, ['path' => '/data']);

        $html = Blade::render(<<<'BLADE'
            <x-data-table
                :rows="$rows"
                :columns="['NAMA', ['label' => 'NILAI', 'align' => 'right']]"
                search-placeholder="Cari data..."
                :filters="['semua' => 'Semua', 'active' => 'Aktif']"
                :active-filter="'active'"
                :counts="['semua' => 15, 'active' => 8]"
            >
                <tr><td>Andi</td><td>1</td></tr>
                <x-slot:cards><div>Kartu Andi</div></x-slot:cards>
            </x-data-table>
        BLADE, ['rows' => $rows]);

        $this->assertStringContainsString('wire:model.live.debounce.300ms="search"', $html);
        $this->assertStringContainsString('placeholder="Cari data..."', $html);
        $this->assertStringContainsString("wire:click=\"\$set('status', 'active')\"", $html);
        $this->assertStringContainsString('wire:key="filter-status-active"', $html);
        $this->assertStringContainsString('Aktif 8', $html);
        $this->assertStringContainsString('NAMA', $html);
        $this->assertStringContainsString('NILAI', $html);
        $this->assertStringContainsString('text-right', $html);
        $this->assertStringContainsString('Andi', $html);
        $this->assertStringContainsString('Kartu Andi', $html);
        $this->assertStringContainsString('page=2', $html);
    }

    public function test_komponen_menampilkan_pesan_kosong_dan_menyembunyikan_tabel(): void
    {
        $rows = new LengthAwarePaginator(collect(), 0, 10, 1);

        $html = Blade::render(<<<'BLADE'
            <x-data-table :rows="$rows" empty-text="Tidak ada data.">
                <tr><td>Baris</td></tr>
                <x-slot:cards><div>Kartu</div></x-slot:cards>
            </x-data-table>
        BLADE, ['rows' => $rows]);

        $this->assertStringContainsString('Tidak ada data.', $html);
        $this->assertStringNotContainsString('<table', $html);
        $this->assertStringNotContainsString('Baris', $html);
        $this->assertStringNotContainsString('Kartu', $html);
        $this->assertStringNotContainsString('type="search"', $html);
    }
}
