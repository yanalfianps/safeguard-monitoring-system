<?php

namespace Tests\Feature\DailyWork;

use App\Models\DailyWork;
use App\Models\DailyWorkCompany;
use App\Models\Sikka;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DailyWorkPdfExportTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin.dw.pdf@geodipa.co.id'],
            [
                'name' => 'Admin DailyWork PDF',
                'password' => bcrypt('password123'),
                'role' => User::ROLE_ADMIN_MANAGEMENT,
                'status' => 'Aktif',
            ]
        );
        $this->admin->update(['role' => User::ROLE_ADMIN_MANAGEMENT, 'status' => 'Aktif']);

        Sikka::ensureDefaults();
        DailyWorkCompany::ensureRequired();
    }

    public function test_daily_work_index_renders_export_pdf_modal_with_company_sika_and_optional_dates(): void
    {
        $res = $this->actingAs($this->admin)->get(route('daily-work.index'));
        $res->assertOk();
        $res->assertSee('modalExportDailyWorkPdf', false);
        $res->assertSee('exportCompanyFilterListContainer', false);
        $res->assertSee('exportSikaFilter', false);
        $res->assertSee('exportStartDate', false);
        $res->assertSee('exportEndDate', false);
        $res->assertSee('Kosongkan tanggal untuk mengekspor seluruh riwayat', false);
        $res->assertSee('Preview PDF', false);
    }

    public function test_daily_work_export_pdf_filters_combinations_validation_and_more_than_10_rows(): void
    {
        DailyWork::query()->delete();

        // Buat 12 data across perusahaan, SIKA, dan tanggal (> 10 pagination limit)
        for ($i = 1; $i <= 6; $i++) {
            DailyWork::create([
                'name' => "Job GDE HotWork {$i}",
                'unit' => 'GDE (Only)',
                'sikka' => 'Hot Work',
                'start_date' => sprintf('2026-10-%02d', $i),
                'end_date' => sprintf('2026-10-%02d', $i),
                'location' => 'Pad 7',
                'status' => 'Berjalan',
            ]);
        }
        for ($i = 1; $i <= 4; $i++) {
            DailyWork::create([
                'name' => "Job BISMO ColdWork {$i}",
                'unit' => 'BISMO',
                'sikka' => 'Cold Work',
                'start_date' => sprintf('2026-11-%02d', $i),
                'end_date' => sprintf('2026-11-%02d', $i),
                'location' => 'Pad 9',
                'status' => DailyWork::STATUS_COMPLETED,
            ]);
        }
        for ($i = 1; $i <= 2; $i++) {
            DailyWork::create([
                'name' => "Job BISMO HotWork {$i}",
                'unit' => 'BISMO',
                'sikka' => 'Hot Work',
                'start_date' => sprintf('2026-11-%02d', 10 + $i),
                'end_date' => sprintf('2026-11-%02d', 10 + $i),
                'location' => 'Pad 28',
                'status' => 'Berjalan',
            ]);
        }

        // 1. Semua Perusahaan + Semua SIKA + tanggal kosong = seluruh 12 riwayat (> 10 baris)
        $resAll = $this->actingAs($this->admin)->get(route('daily-work.export', [
            'date_mode' => 'all',
        ]));
        $resAll->assertOk();
        $this->assertStringStartsWith('%PDF-', $resAll->getContent());
        $this->assertStringContainsString('attachment', (string) $resAll->headers->get('content-disposition'));

        // Verifikasi Preview PDF (inline) menghasilkan PDF valid yang konsisten
        $resPreview = $this->actingAs($this->admin)->get(route('daily-work.export', [
            'date_mode' => 'all',
            'preview' => 1,
        ]));
        $resPreview->assertOk();
        $this->assertStringStartsWith('%PDF-', $resPreview->getContent());
        $this->assertStringContainsString('inline', (string) $resPreview->headers->get('content-disposition'));

        // 2. Perusahaan tertentu (BISMO) + Semua SIKA + tanggal kosong -> 6 data
        $resBismo = $this->actingAs($this->admin)->get(route('daily-work.export', [
            'date_mode' => 'all',
            'company' => 'BISMO',
        ]));
        $resBismo->assertOk();
        $this->assertStringStartsWith('%PDF-', $resBismo->getContent());

        // 3. Semua Perusahaan + SIKA tertentu (Hot Work) + tanggal kosong -> 8 data
        $resHot = $this->actingAs($this->admin)->get(route('daily-work.export', [
            'date_mode' => 'all',
            'sika' => 'Hot Work',
        ]));
        $resHot->assertOk();
        $this->assertStringStartsWith('%PDF-', $resHot->getContent());

        // 4. Perusahaan tertentu + SIKA tertentu + tanggal kosong (BISMO + Hot Work -> 2 data)
        $resBismoHot = $this->actingAs($this->admin)->get(route('daily-work.export', [
            'date_mode' => 'all',
            'company' => 'BISMO',
            'sika' => 'Hot Work',
        ]));
        $resBismoHot->assertOk();
        $this->assertStringStartsWith('%PDF-', $resBismoHot->getContent());

        // 5. Rentang tanggal valid (2026-10-01 s/d 2026-10-31)
        $resOct = $this->actingAs($this->admin)->get(route('daily-work.export', [
            'date_mode' => 'all',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
        ]));
        $resOct->assertOk();
        $this->assertStringStartsWith('%PDF-', $resOct->getContent());

        // 6. Perusahaan tertentu + SIKA tertentu + rentang tanggal
        $resComboDate = $this->actingAs($this->admin)->get(route('daily-work.export', [
            'date_mode' => 'all',
            'company' => 'BISMO',
            'sika' => 'Cold Work',
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
        ]));
        $resComboDate->assertOk();
        $this->assertStringStartsWith('%PDF-', $resComboDate->getContent());

        // 7. Hanya tanggal mulai diisi -> 422
        $resOnlyStart = $this->actingAs($this->admin)->getJson(route('daily-work.export', [
            'date_mode' => 'all',
            'start_date' => '2026-11-01',
        ]));
        $resOnlyStart->assertStatus(422);

        // 8. Hanya tanggal akhir diisi -> 422
        $resOnlyEnd = $this->actingAs($this->admin)->getJson(route('daily-work.export', [
            'date_mode' => 'all',
            'end_date' => '2026-11-30',
        ]));
        $resOnlyEnd->assertStatus(422);

        // 9. Tanggal mulai > tanggal akhir -> 422
        $resInvalidRange = $this->actingAs($this->admin)->getJson(route('daily-work.export', [
            'date_mode' => 'all',
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-05',
        ]));
        $resInvalidRange->assertStatus(422);
    }

    public function test_daily_work_export_view_renders_filtered_records_only(): void
    {
        $records = collect([
            new DailyWork([
                'name' => 'Pekerjaan Terpilih',
                'unit' => 'BISMO',
                'sikka' => 'Hot Work',
                'start_date' => '2026-11-11',
                'end_date' => '2026-11-11',
                'location' => 'Pad 28',
                'status' => 'Berjalan',
            ]),
        ]);

        $html = view('exports.daily-work-pdf', [
            'title' => 'Laporan Daily Work - HSSE Manajemen',
            'reportTitle' => 'LAPORAN DAILY WORK',
            'filterPeriod' => '01 November 2026 s/d 30 November 2026',
            'companyLabel' => 'BISMO',
            'sikaLabel' => 'Hot Work',
            'totalRecords' => 1,
            'records' => $records,
            'userName' => 'Admin Test',
            'generatedAt' => '30 November 2026, 15:00',
        ])->render();

        $this->assertStringContainsString('LAPORAN DAILY WORK', $html);
        $this->assertStringContainsString('Safe Guard Monitoring System', $html);
        $this->assertStringContainsString('HSSE MANAJEMEN', $html);
        $this->assertStringContainsString('Pekerjaan Terpilih', $html);
        $this->assertStringContainsString('BISMO', $html);
        $this->assertStringContainsString('Hot Work', $html);
        $this->assertStringContainsString('1 Pekerjaan', $html);
    }
}
