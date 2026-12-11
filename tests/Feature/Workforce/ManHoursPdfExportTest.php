<?php

namespace Tests\Feature\Workforce;

use App\Models\DailyWorkCompany;
use App\Models\ManHour;
use App\Models\User;
use App\Models\Workforce;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class ManHoursPdfExportTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin.mh.pdf@geodipa.co.id'],
            [
                'name' => 'Admin PDF Test',
                'password' => bcrypt('password123'),
                'role' => User::ROLE_ADMIN_MANAGEMENT,
                'status' => 'Aktif',
            ]
        );
        $this->admin->update(['role' => User::ROLE_ADMIN_MANAGEMENT, 'status' => 'Aktif']);

        DailyWorkCompany::ensureRequired();
    }

    public function test_man_hours_index_renders_export_pdf_period_modal(): void
    {
        $res = $this->actingAs($this->admin)->get(route('man-hours.index'));
        $res->assertOk();
        $res->assertSee('modalExportManHoursPdf', false);
        $res->assertSee('openExportPdfModal()', false);
        $res->assertSee('Preview PDF', false);
        $res->assertSee('Export PDF', false);
    }

    public function test_export_pdf_supports_all_five_period_modes_and_preview_and_multi_page(): void
    {
        ManHour::query()->delete();
        Workforce::query()->delete();

        // Buat 22 hari data (> 10 pagination limit & > 1 halaman PDF) di Oktober-November 2026
        for ($i = 1; $i <= 15; $i++) {
            Workforce::create([
                'record_date' => sprintf('2026-10-%02d', $i),
                'unit' => 'GDE (Only)',
                'category' => 'GDE (Only)',
                'worker_count' => 20 + $i,
                'hours_per_worker' => 8,
            ]);
        }
        for ($i = 1; $i <= 7; $i++) {
            Workforce::create([
                'record_date' => sprintf('2026-11-%02d', $i),
                'unit' => 'BISMO',
                'category' => 'BISMO',
                'worker_count' => 30 + $i,
                'hours_per_worker' => 8,
            ]);
        }

        // 1. Harian
        $resDaily = $this->actingAs($this->admin)->get(route('man-hours.export', [
            'period_type' => 'daily',
            'filter_date' => '2026-10-05',
        ]));
        $resDaily->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resDaily->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $resDaily->getContent());

        // 2. Mingguan (Senin-Minggu mencakup 2026-10-07)
        $resWeekly = $this->actingAs($this->admin)->get(route('man-hours.export', [
            'period_type' => 'weekly',
            'filter_week_date' => '2026-10-07',
        ]));
        $resWeekly->assertOk();
        $this->assertStringStartsWith('%PDF-', $resWeekly->getContent());

        // 3. Bulanan (Oktober 2026 -> 15 hari, tidak dibatasi 10 baris pagination)
        $resMonthly = $this->actingAs($this->admin)->get(route('man-hours.export', [
            'period_type' => 'monthly',
            'filter_month' => '2026-10',
        ]));
        $resMonthly->assertOk();
        $this->assertStringStartsWith('%PDF-', $resMonthly->getContent());

        // 4. Tahunan (2026 -> 22 hari, multi-halaman)
        $resYearly = $this->actingAs($this->admin)->get(route('man-hours.export', [
            'period_type' => 'yearly',
            'filter_year' => '2026',
        ]));
        $resYearly->assertOk();
        $this->assertStringStartsWith('%PDF-', $resYearly->getContent());
        $this->assertStringContainsString('attachment', (string) $resYearly->headers->get('content-disposition'));

        // 5. Rentang Tanggal + Preview PDF (inline)
        $resCustomPreview = $this->actingAs($this->admin)->get(route('man-hours.export', [
            'period_type' => 'custom',
            'start_date' => '2026-10-10',
            'end_date' => '2026-11-05',
            'preview' => 1,
        ]));
        $resCustomPreview->assertOk();
        $this->assertStringStartsWith('%PDF-', $resCustomPreview->getContent());
        $this->assertStringContainsString('inline', (string) $resCustomPreview->headers->get('content-disposition'));

        // 6. Validasi tanggal mulai > tanggal akhir -> ditolak (422 untuk JSON)
        $resInvalid = $this->actingAs($this->admin)->getJson(route('man-hours.export', [
            'period_type' => 'custom',
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-01',
        ]));
        $resInvalid->assertStatus(422);
    }

    public function test_export_pdf_total_workers_period_uses_max_daily_total_and_preserves_cumulative_man_hours(): void
    {
        ManHour::query()->delete();
        Workforce::query()->delete();

        // Data di November 2026 (Senin 2026-11-02 s/d Minggu 2026-11-08) & Desember 2026
        // 2026-11-02: GDE=40, BISMO=20 => total=60, jam=480
        // 2026-11-04: GDE=75, BISMO=15 => total=90, jam=720 (MAX minggu & bulan Nov)
        // 2026-11-15: GDE=30, BISMO=50 => total=80, jam=640
        // 2026-12-03: GDE=25, BISMO=85 => total=110, jam=880 (MAX tahun 2026)
        $seed = [
            ['2026-11-02', 'GDE (Only)', 40],
            ['2026-11-02', 'BISMO', 20],
            ['2026-11-04', 'GDE (Only)', 75],
            ['2026-11-04', 'BISMO', 15],
            ['2026-11-15', 'GDE (Only)', 30],
            ['2026-11-15', 'BISMO', 50],
            ['2026-12-03', 'GDE (Only)', 25],
            ['2026-12-03', 'BISMO', 85],
        ];
        foreach ($seed as [$date, $unit, $workers]) {
            Workforce::create([
                'record_date' => $date,
                'unit' => $unit,
                'category' => $unit,
                'worker_count' => $workers,
                'hours_per_worker' => 8,
            ]);
        }

        $captured = null;
        View::composer('exports.man-hours-pdf', function ($view) use (&$captured) {
            $captured = $view->getData();
        });

        // 1. Harian (2026-11-02) -> total pekerja = 60, man hours = 480
        $this->actingAs($this->admin)->get(route('man-hours.export', [
            'period_type' => 'daily',
            'filter_date' => '2026-11-02',
        ]))->assertOk();
        $this->assertSame(60, $captured['totalWorkers']);
        $this->assertEquals(480.0, $captured['totalManHours']);

        // 2. Mingguan (minggu 2026-11-02..2026-11-08) -> MAX(60, 90) = 90, man hours = 480+720 = 1200
        $this->actingAs($this->admin)->get(route('man-hours.export', [
            'period_type' => 'weekly',
            'filter_week_date' => '2026-11-04',
        ]))->assertOk();
        $this->assertSame(90, $captured['totalWorkers']);
        $this->assertEquals(1200.0, $captured['totalManHours']);

        // 3. Bulanan (November 2026) -> MAX(60, 90, 80) = 90, man hours = 480+720+640 = 1840
        $this->actingAs($this->admin)->get(route('man-hours.export', [
            'period_type' => 'monthly',
            'filter_month' => '2026-11',
        ]))->assertOk();
        $this->assertSame(90, $captured['totalWorkers']);
        $this->assertEquals(1840.0, $captured['totalManHours']);

        // 4. Tahunan (2026) -> MAX(60, 90, 80, 110) = 110, man hours = 480+720+640+880 = 2720
        $this->actingAs($this->admin)->get(route('man-hours.export', [
            'period_type' => 'yearly',
            'filter_year' => '2026',
        ]))->assertOk();
        $this->assertSame(110, $captured['totalWorkers']);
        $this->assertEquals(2720.0, $captured['totalManHours']);

        // 5. Custom date range (2026-11-04 .. 2026-11-15) -> MAX(90, 80) = 90, man hours = 720+640 = 1360
        $this->actingAs($this->admin)->get(route('man-hours.export', [
            'period_type' => 'custom',
            'start_date' => '2026-11-04',
            'end_date' => '2026-11-15',
        ]))->assertOk();
        $this->assertSame(90, $captured['totalWorkers']);
        $this->assertEquals(1360.0, $captured['totalManHours']);

        // 6. Filter perusahaan tertentu (BISMO saja pada 2026-11) -> MAX(20, 15, 50) = 50, man hours = (20+15+50)*8 = 680
        $this->actingAs($this->admin)->get(route('man-hours.export', [
            'period_type' => 'monthly',
            'filter_month' => '2026-11',
            'unit' => ['BISMO'],
        ]))->assertOk();
        $this->assertSame(50, $captured['totalWorkers']);
        $this->assertEquals(680.0, $captured['totalManHours']);

        // Pastikan baris tanggal individual tetap menampilkan jumlah pekerja aktual tanggal tersebut
        $rowNov02 = collect($captured['historyRows'])->firstWhere('date', '2026-11-02');
        $rowNov15 = collect($captured['historyRows'])->firstWhere('date', '2026-11-15');
        $this->assertSame(20, $rowNov02['total_workers']);
        $this->assertSame(50, $rowNov15['total_workers']);
    }

    public function test_export_pdf_computes_gde_and_non_gde_summary_boxes_consistently(): void
    {
        ManHour::query()->delete();
        Workforce::query()->delete();

        // Data di periode Desember 2026:
        // 2026-12-01: GDE (Only) = 30 pekerja, 8 jam -> 240 jam; BISMO = 20 pekerja, 8 jam -> 160 jam (Total hari = 50 pekerja, 400 jam)
        // 2026-12-05: GDE (Only) = 50 pekerja, 0 jam, subtotal manual 600 jam; ADP = 40 pekerja, 8 jam -> 320 jam (Total hari = 90 pekerja, 920 jam)
        // Data di luar periode (2026-11-25): GDE (Only) = 200 pekerja -> tidak boleh ikut terhitung
        $gde1 = Workforce::create([
            'record_date' => '2026-12-01',
            'unit' => 'GDE (Only)',
            'category' => 'GDE (Only)',
            'worker_count' => 30,
            'hours_per_worker' => 8,
        ]);
        $gde1->syncManHourRecord();

        $bismo1 = Workforce::create([
            'record_date' => '2026-12-01',
            'unit' => 'BISMO',
            'category' => 'BISMO',
            'worker_count' => 20,
            'hours_per_worker' => 8,
        ]);
        $bismo1->syncManHourRecord();

        $gde2 = Workforce::create([
            'record_date' => '2026-12-05',
            'unit' => 'GDE (Only)',
            'category' => 'GDE (Only)',
            'worker_count' => 50,
            'hours_per_worker' => 0,
        ]);
        $mhGde2 = $gde2->syncManHourRecord();
        $mhGde2->total_hours = 600; // subtotal manual
        $mhGde2->save();

        $adp2 = Workforce::create([
            'record_date' => '2026-12-05',
            'unit' => 'ADP',
            'category' => 'ADP',
            'worker_count' => 40,
            'hours_per_worker' => 8,
        ]);
        $adp2->syncManHourRecord();

        // Data di luar periode filter Desember 2026
        Workforce::create([
            'record_date' => '2026-11-25',
            'unit' => 'GDE (Only)',
            'category' => 'GDE (Only)',
            'worker_count' => 200,
            'hours_per_worker' => 8,
        ])->syncManHourRecord();

        $captured = null;
        View::composer('exports.man-hours-pdf', function ($view) use (&$captured) {
            $captured = $view->getData();
        });

        $res = $this->actingAs($this->admin)->get(route('man-hours.export', [
            'period_type' => 'monthly',
            'filter_month' => '2026-12',
        ]));
        $res->assertOk();
        $this->assertStringStartsWith('%PDF-', $res->getContent());

        // 4 ringkasan lama tetap konsisten
        $this->assertSame(90, $captured['totalWorkers']);
        $this->assertEquals(1320.0, $captured['totalManHours']);

        // 4 ringkasan baru GDE & Non-GDE
        $this->assertEquals(840.0, $captured['totalManHoursGde']);      // 240 + 600 (manual)
        $this->assertEquals(480.0, $captured['totalManHoursNonGde']);   // 1320 - 840 = 480 (160 + 320)
        $this->assertSame(50, $captured['totalWorkersGde']);            // MAX(30, 50) = 50
        $this->assertSame(40, $captured['totalWorkersNonGde']);         // 90 - 50 = 40

        // Persamaan konsistensi
        $this->assertEquals($captured['totalManHours'], $captured['totalManHoursGde'] + $captured['totalManHoursNonGde']);
        $this->assertSame($captured['totalWorkers'], $captured['totalWorkersGde'] + $captured['totalWorkersNonGde']);

        // Kondisi tidak ada data GDE (filter perusahaan BISMO saja pada Desember 2026)
        $this->actingAs($this->admin)->get(route('man-hours.export', [
            'period_type' => 'monthly',
            'filter_month' => '2026-12',
            'unit' => ['BISMO'],
        ]))->assertOk();

        $this->assertEquals(0.0, $captured['totalManHoursGde']);
        $this->assertEquals(160.0, $captured['totalManHoursNonGde']);
        $this->assertSame(0, $captured['totalWorkersGde']);
        $this->assertSame(20, $captured['totalWorkersNonGde']);
        $this->assertEquals($captured['totalManHours'], $captured['totalManHoursNonGde']);
        $this->assertSame($captured['totalWorkers'], $captured['totalWorkersNonGde']);
    }
}
