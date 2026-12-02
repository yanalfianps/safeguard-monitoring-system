<?php

namespace Tests\Feature;

use App\Models\GasMonitoring;
use App\Models\Incident;
use App\Models\InventoryItem;
use App\Models\ManHour;
use App\Models\User;
use App\Models\WellPad;
use App\Models\Workforce;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class StandardPaginationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin.pagination@geodipa.co.id'],
            [
                'name' => 'Admin Pagination Test',
                'password' => bcrypt('password123'),
                'role' => User::ROLE_ADMIN_MANAGEMENT,
                'status' => 'Aktif',
            ]
        );
        $this->admin->update(['role' => User::ROLE_ADMIN_MANAGEMENT, 'status' => 'Aktif']);
    }

    public function test_standard_pagination_view_renders_five_page_window_and_jump_to_page(): void
    {
        $items = collect(range(1, 80));

        // Halaman 1 dari 8: tampil 1 2 3 4 5, tidak tampil 6
        $p1 = new LengthAwarePaginator($items->slice(0, 10), 80, 10, 1, ['path' => '/test']);
        $html1 = view('components.standard-pagination', ['paginator' => $p1])->render();

        $this->assertStringContainsString('Menampilkan <strong>1</strong>–<strong>10</strong>', $html1);
        $this->assertStringContainsString('Halaman <strong>1</strong> dari <strong>8</strong>', $html1);
        $this->assertStringContainsString('standard-jump-form', $html1);
        $this->assertStringContainsString('Pergi', $html1);
        $this->assertStringContainsString('data-page="5"', $html1);
        $this->assertStringNotContainsString('data-page="6"', $html1);

        // Halaman 4 dari 8: tampil 2 3 4 5 6 (window 5 halaman bergeser)
        $p4 = new LengthAwarePaginator($items->slice(30, 10), 80, 10, 4, ['path' => '/test']);
        $html4 = view('components.standard-pagination', ['paginator' => $p4])->render();

        $this->assertStringContainsString('Halaman <strong>4</strong> dari <strong>8</strong>', $html4);
        $this->assertStringContainsString('data-page="2"', $html4);
        $this->assertStringContainsString('data-page="6"', $html4);
        $this->assertStringNotContainsString('data-page="1"', $html4);
        $this->assertStringNotContainsString('data-page="7"', $html4);
    }

    public function test_man_hours_history_table_paginates_10_per_page_and_clamps_out_of_bounds(): void
    {
        ManHour::query()->delete();
        Workforce::query()->delete();

        // Buat 15 hari berbeda
        for ($i = 1; $i <= 15; $i++) {
            $date = sprintf('2026-10-%02d', $i);
            Workforce::create([
                'record_date' => $date,
                'unit' => 'GDE (Only)',
                'category' => 'GDE (Only)',
                'worker_count' => 10 + $i,
                'hours_per_worker' => 8,
            ]);
        }

        // Halaman 1: maksimal 10 baris
        $res1 = $this->actingAs($this->admin)->get(route('man-hours.index'));
        $res1->assertOk();
        $res1->assertViewHas('historyPaginator', function ($pag) {
            return $pag->perPage() === 10
                && $pag->count() === 10
                && $pag->total() === 15
                && $pag->lastPage() === 2;
        });
        $res1->assertSee('standard-jump-form', false);

        // Halaman melebihi batas (99) otomatis diarahkan ke halaman terakhir (2) dengan 5 baris
        $res99 = $this->actingAs($this->admin)->getJson('/man-hours?history_page=99');
        $res99->assertOk();
        $this->assertCount(5, $res99->json('historyTableRows'));
        $this->assertStringContainsString('Halaman <strong>2</strong> dari <strong>2</strong>', $res99->json('historyPaginationHtml'));
    }

    public function test_gas_monitoring_paginates_10_per_page_and_clamps_page(): void
    {
        GasMonitoring::query()->delete();
        WellPad::ensureDefaultsSeeded();
        $wp7 = WellPad::where('name', 'Well Pad 7')->firstOrFail();

        for ($i = 1; $i <= 13; $i++) {
            GasMonitoring::create([
                'measurement_date' => sprintf('2026-05-%02d', $i),
                'well_pad_id' => $wp7->id,
                'well_pad' => 'Well Pad 7',
                'co_level' => 5.0,
                'o2_level' => 20.8,
            ]);
        }

        $res = $this->actingAs($this->admin)->get(route('gas-detector.index', [
            'section' => 'semua_riwayat',
            'history_period_type' => 'monthly',
            'history_month' => 5,
            'history_year' => 2026,
            'history_well_pad' => 'Well Pad 7',
        ]));
        $res->assertOk();
        $res->assertViewHas('historyTableRecords', function ($pag) {
            return $pag->perPage() === 10 && $pag->count() === 10 && $pag->total() === 13;
        });

        // Page 999 di-clamp ke halaman 2 (3 record)
        $resClamp = $this->actingAs($this->admin)->getJson(route('gas-detector.history-chart', [
            'history_period_type' => 'monthly',
            'history_month' => 5,
            'history_year' => 2026,
            'history_well_pad' => 'Well Pad 7',
            'history_page' => 999,
        ]));
        $resClamp->assertOk();
        $this->assertStringContainsString('Halaman <strong>2</strong> dari <strong>2</strong>', $resClamp->json('tableHtml'));
    }

    public function test_inventory_incident_and_users_paginate_10_per_page_and_export_stays_full(): void
    {
        $prefix = 'PAG-' . substr((string) time(), -4);
        for ($i = 1; $i <= 12; $i++) {
            InventoryItem::create([
                'kode_barang' => sprintf('%s-%02d', $prefix, $i),
                'nama_barang' => "Barang Pagination {$prefix} {$i}",
                'kategori' => 'APD (Alat Pelindung Diri)',
                'satuan' => 'Box',
                'stock_warehouse' => 5,
                'stock_hsse' => 0,
            ]);
        }

        $invRes = $this->actingAs($this->admin)->get(route('inventory.index'));
        $invRes->assertOk();
        $invRes->assertViewHas('items', fn ($pag) => $pag->perPage() === 10 && $pag->count() === 10 && $pag->total() >= 12);
        $invRes->assertSee('standard-jump-form', false);

        // Export CSV Inventory tetap mengekspor seluruh data (termasuk semua 12 item baru, bukan hanya 10)
        $csvRes = $this->actingAs($this->admin)->get(route('inventory.export', ['type' => 'master', 'format' => 'csv']));
        $csvRes->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString("{$prefix}-01", $csvContent);
        $this->assertStringContainsString("{$prefix}-12", $csvContent);

        // Users table <= 10 per page
        $usersRes = $this->actingAs($this->admin)->get(route('users.index'));
        $usersRes->assertOk();
        $usersRes->assertViewHas('users', fn ($pag) => $pag->perPage() === 10 && $pag->count() <= 10);

        // Incidents table <= 10 per page
        $incRes = $this->actingAs($this->admin)->get(route('incident.index'));
        $incRes->assertOk();
        $incRes->assertViewHas('incidents', fn ($pag) => $pag->perPage() === 10 && $pag->count() <= 10);
    }

    public function test_pagination_preserves_scroll_position_across_modules(): void
    {
        // Pastikan layout global memiliki mekanisme simpan & pulihkan posisi scroll pagination
        $dashRes = $this->actingAs($this->admin)->get(route('dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('hsse_pagination_scroll', false);
        $dashRes->assertSee('history.scrollRestoration', false);

        // Pastikan komponen standard-pagination menyimpan scroll (full-page) dan mempertahankan scroll (AJAX MutationObserver)
        $invPrefix = 'SCR-' . substr((string) time(), -4);
        for ($i = 1; $i <= 12; $i++) {
            InventoryItem::create([
                'kode_barang' => sprintf('%s-%02d', $invPrefix, $i),
                'nama_barang' => "Scroll Test {$invPrefix} {$i}",
                'kategori' => 'APD (Alat Pelindung Diri)',
                'satuan' => 'Box',
                'stock_warehouse' => 5,
                'stock_hsse' => 0,
            ]);
        }

        $invRes = $this->actingAs($this->admin)->get(route('inventory.index'));
        $invRes->assertOk();
        $invRes->assertSee('saveFullPagePaginationScroll', false);
        $invRes->assertSee('preserveAjaxContainerScroll', false);

        // Pastikan Daily Work mempertahankan scrollY di goToPage() dan perPage change
        $dwRes = $this->actingAs($this->admin)->get(route('daily-work.index'));
        $dwRes->assertOk();
        $dwRes->assertSee('const savedY = window.scrollY;', false);
        $dwRes->assertSee('window.scrollTo({ top: savedY, left: 0, behavior: \'instant\' })', false);
    }
}
