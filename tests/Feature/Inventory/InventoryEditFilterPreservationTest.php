<?php

namespace Tests\Feature\Inventory;

use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class InventoryEditFilterPreservationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin.inv.filter@geodipa.co.id'],
            [
                'name' => 'Admin Inventory Filter',
                'password' => bcrypt('password123'),
                'role' => User::ROLE_ADMIN_MANAGEMENT,
                'status' => 'Aktif',
            ]
        );
        $this->admin->update(['role' => User::ROLE_ADMIN_MANAGEMENT, 'status' => 'Aktif']);
    }

    public function test_edit_save_preserves_apd_category_search_location_dates_pic_and_pagination(): void
    {
        $item = InventoryItem::create([
            'kode_barang' => 'APD-TEST-' . substr((string) time(), -4),
            'nama_barang' => 'Helm Safety Test',
            'kategori' => 'APD (Alat Pelindung Diri)',
            'satuan' => 'Unit',
            'stock_warehouse' => 10,
            'stock_hsse' => 5,
            'location' => 'Warehouse',
            'description' => 'Helm standar SNI',
            'keterangan' => 'Helm standar SNI',
        ]);

        $filteredUrl = route('inventory.index', [
            'tab' => 'master',
            'kategori' => 'APD (Alat Pelindung Diri)',
            'lokasi' => 'Warehouse',
            'search' => 'Helm Safety',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'pic' => 'Budi',
            'master_page' => 2,
        ]);

        // Pastikan halaman filter merender hidden return_url pada form edit
        $indexRes = $this->actingAs($this->admin)->get($filteredUrl);
        $indexRes->assertOk();
        $indexRes->assertSee('id="editMasterReturnUrl"', false);
        $indexRes->assertSee('APD', false);

        // Simpan edit dengan return_url -> redirect mempertahankan seluruh filter & pagination
        $updateRes = $this->actingAs($this->admin)->put(route('inventory.update', $item->id), [
            'barang_id' => $item->kode_barang,
            'nama_barang' => 'Helm Safety Test Updated',
            'kategori' => 'APD (Alat Pelindung Diri)',
            'satuan' => 'Unit',
            'stock_warehouse' => 12,
            'stock_hsse' => 5,
            'keterangan' => 'Helm standar SNI terupdate',
            'return_url' => $filteredUrl,
        ]);

        $updateRes->assertRedirect($filteredUrl);
        $updateRes->assertSessionHas('success');

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'nama_barang' => 'Helm Safety Test Updated',
            'stock_warehouse' => 12,
        ]);
    }

    public function test_open_redirect_is_blocked_and_validation_error_preserves_filter_context(): void
    {
        $item = InventoryItem::create([
            'kode_barang' => 'APD-SEC-' . substr((string) time(), -4),
            'nama_barang' => 'Sarung Tangan Safety',
            'kategori' => 'APD (Alat Pelindung Diri)',
            'satuan' => 'Pasang',
            'stock_warehouse' => 5,
            'stock_hsse' => 2,
            'description' => 'Sarung tangan kulit',
            'keterangan' => 'Sarung tangan kulit',
        ]);

        // 1. Open redirect eksternal harus ditolak dan fallback ke inventory.index?tab=master
        $extRes = $this->actingAs($this->admin)->put(route('inventory.update', $item->id), [
            'barang_id' => $item->kode_barang,
            'nama_barang' => 'Sarung Tangan Safety',
            'kategori' => 'APD (Alat Pelindung Diri)',
            'satuan' => 'Pasang',
            'stock_warehouse' => 5,
            'stock_hsse' => 2,
            'keterangan' => 'Sarung tangan kulit',
            'return_url' => 'https://evil.example/phish?kategori=APD',
        ]);
        $extRes->assertRedirect(route('inventory.index', ['tab' => 'master']));

        // 2. Validasi gagal tetap kembali ke halaman berfilter dengan errors & old input
        $filteredUrl = route('inventory.index', [
            'tab' => 'master',
            'kategori' => 'APD (Alat Pelindung Diri)',
            'search' => 'Sarung Tangan',
        ]);

        $failRes = $this->actingAs($this->admin)
            ->from($filteredUrl)
            ->put(route('inventory.update', $item->id), [
                'barang_id' => $item->kode_barang,
                'nama_barang' => '', // invalid required
                'kategori' => 'APD (Alat Pelindung Diri)',
                'satuan' => 'Pasang',
                'keterangan' => '',
                'return_url' => $filteredUrl,
            ]);

        $failRes->assertRedirect($filteredUrl);
        $failRes->assertSessionHasErrors(['nama_barang', 'keterangan']);
    }
}
