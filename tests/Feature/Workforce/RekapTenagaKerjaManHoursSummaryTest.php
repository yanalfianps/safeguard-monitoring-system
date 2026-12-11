<?php

namespace Tests\Feature\Workforce;

use App\Models\DailyWorkCompany;
use App\Models\ManHour;
use App\Models\OperationalUnit;
use App\Models\User;
use App\Models\Workforce;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RekapTenagaKerjaManHoursSummaryTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin.mh.rekap@geodipa.co.id'],
            [
                'name' => 'Admin MH Rekap',
                'password' => bcrypt('password123'),
                'role' => User::ROLE_ADMIN_MANAGEMENT,
                'status' => 'Aktif',
            ]
        );
        $this->admin->update(['role' => User::ROLE_ADMIN_MANAGEMENT, 'status' => 'Aktif']);

        DailyWorkCompany::ensureRequired();
    }

    public function test_rekap_tenaga_kerja_renders_and_calculates_cumulative_man_hours_dynamically(): void
    {
        ManHour::query()->delete();
        Workforce::query()->delete();

        // Tambahkan perusahaan dinamis baru untuk memastikan tidak hardcode
        DailyWorkCompany::firstOrCreate(
            ['name' => 'PT Dinamis Baru'],
            [
                'category' => 'subcon',
                'is_active' => true,
                'sort_order' => 99,
            ]
        );

        // Buat 12 hari data di November 2026 (> 10 batas pagination)
        // Hari 1..10: GDE (Only) = 10 pekerja * 8 jam = 80 jam/hari -> 800 jam
        for ($i = 1; $i <= 10; $i++) {
            Workforce::create([
                'record_date' => sprintf('2026-11-%02d', $i),
                'unit' => 'GDE (Only)',
                'category' => 'GDE (Only)',
                'worker_count' => 10,
                'hours_per_worker' => 8,
            ])->syncManHourRecord();
        }

        // Hari 11: JOTRE (Only) dengan subtotal manual = 1.250 jam (bukan 50 * 8 = 400)
        $jotre = Workforce::create([
            'record_date' => '2026-11-11',
            'unit' => 'JOTRE (Only)',
            'category' => 'JOTRE (Only)',
            'worker_count' => 50,
            'hours_per_worker' => 0,
        ]);
        $mhJotre = $jotre->syncManHourRecord();
        $mhJotre->total_hours = 1250;
        $mhJotre->save();

        // Hari 12: PT Dinamis Baru = 25 pekerja * 8 jam = 200 jam; BISMO = 0 pekerja (0 jam)
        Workforce::create([
            'record_date' => '2026-11-12',
            'unit' => 'PT Dinamis Baru',
            'category' => 'PT Dinamis Baru',
            'worker_count' => 25,
            'hours_per_worker' => 8,
        ])->syncManHourRecord();

        Workforce::create([
            'record_date' => '2026-11-12',
            'unit' => 'BISMO',
            'category' => 'BISMO',
            'worker_count' => 0,
            'hours_per_worker' => 0,
        ])->syncManHourRecord();

        // Data di luar periode (Oktober 2026) -> tidak boleh ikut terhitung pada filter November 2026
        Workforce::create([
            'record_date' => '2026-10-15',
            'unit' => 'GDE (Only)',
            'category' => 'GDE (Only)',
            'worker_count' => 99,
            'hours_per_worker' => 8,
        ])->syncManHourRecord();

        // 1. Cek halaman HTML dengan filter November 2026
        $htmlRes = $this->actingAs($this->admin)->get(route('man-hours.index', [
            'period_type' => 'monthly',
            'filter_month' => '2026-11',
        ]));
        $htmlRes->assertOk();
        $htmlRes->assertSee('recapManhoursSummaryBox', false);
        $htmlRes->assertSee('Total Kumulatif Man Hours', false);
        $htmlRes->assertSee('pieCenterTotal', false);
        // Total = 800 (GDE) + 1250 (JOTRE manual) + 200 (PT Dinamis Baru) + 0 (BISMO) = 2.250
        $htmlRes->assertViewHas('todayTotalManhours', fn ($val) => (int) round($val) === 2250);
        $htmlRes->assertSee('2.250', false);

        // 2. Cek endpoint AJAX JSON saat filter tanggal berubah ke rentang 2026-11-11..2026-11-12
        $ajaxRes = $this->actingAs($this->admin)->getJson(route('man-hours.index', [
            'period_type' => 'custom',
            'start_date' => '2026-11-11',
            'end_date' => '2026-11-12',
        ]));
        $ajaxRes->assertOk();
        // Total pada 11-12 Nov = 1250 + 200 = 1450
        $this->assertEquals(1450, (int) $ajaxRes->json('todayTotalManhours'));
        $this->assertNotEmpty($ajaxRes->json('todayBreakdown'));
        $this->assertGreaterThan(0, (int) $ajaxRes->json('todayTotalWorkers'));
    }
}
