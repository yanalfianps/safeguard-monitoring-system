<?php

namespace Tests\Feature\Exports;

use App\Models\Event;
use App\Models\GasMonitoring;
use App\Models\IssueFollowUp;
use App\Models\User;
use App\Models\WellPad;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class Wave1PdfExportTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin.wave1.pdf@geodipa.co.id'],
            [
                'name' => 'Admin Wave 1 PDF',
                'password' => bcrypt('password123'),
                'role' => User::ROLE_ADMIN_MANAGEMENT,
                'status' => 'Aktif',
            ]
        );
        $this->admin->update(['role' => User::ROLE_ADMIN_MANAGEMENT, 'status' => 'Aktif']);
    }

    public function test_events_index_and_export_pdf_preview_download_validation_and_all_rows(): void
    {
        $indexRes = $this->actingAs($this->admin)->get(route('events.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('modalExportPdf', false);
        $indexRes->assertSee('exportEventStartDate', false);
        $indexRes->assertSee('exportEventEndDate', false);
        $indexRes->assertSee('Preview PDF', false);

        for ($i = 1; $i <= 12; $i++) {
            Event::create([
                'title' => "Wave1 Event Test #{$i}",
                'safeguard_function' => 'Health & Safety',
                'company' => 'PT Test Wave1',
                'event_date' => '2026-02-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'status' => $i % 2 === 0 ? 'Selesai' : 'Direncanakan',
            ]);
        }

        $invalidSingle = $this->actingAs($this->admin)
            ->getJson(route('events.export', ['start_date' => '2026-02-01']));
        $invalidSingle->assertStatus(422);

        $invalidRange = $this->actingAs($this->admin)
            ->getJson(route('events.export', ['start_date' => '2026-02-15', 'end_date' => '2026-02-01']));
        $invalidRange->assertStatus(422);

        $downloadRes = $this->actingAs($this->admin)->get(route('events.export', [
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-28',
            'companies' => ['PT Test Wave1'],
        ]));
        $downloadRes->assertOk();
        $this->assertStringContainsString('attachment', strtolower((string) $downloadRes->headers->get('content-disposition')));
        $this->assertStringStartsWith('%PDF-1.', $downloadRes->getContent());

        $previewRes = $this->actingAs($this->admin)->get(route('events.export', [
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-28',
            'companies' => ['PT Test Wave1'],
            'preview' => 1,
        ]));
        $previewRes->assertOk();
        $this->assertStringContainsString('inline', strtolower((string) $previewRes->headers->get('content-disposition')));
        $this->assertStringStartsWith('%PDF-1.', $previewRes->getContent());
    }

    public function test_issue_follow_up_index_and_export_pdf_preview_download_validation_and_all_rows(): void
    {
        $indexRes = $this->actingAs($this->admin)->get(route('issue-follow-up.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('exportPdfModal', false);
        $indexRes->assertSee('exportIfuStartDate', false);
        $indexRes->assertSee('exportIfuEndDate', false);
        $indexRes->assertSee('exportIfuStatus', false);
        $indexRes->assertSee('exportIfuCategory', false);
        $indexRes->assertSee('Semua Sumber Temuan', false);
        $indexRes->assertSee('Preview PDF', false);
        $indexRes->assertDontSee('Export Seluruh Fungsi (Sesuai Filter Saat Ini)', false);

        // Create diverse records (>10) across divisions, statuses, categories, and dates
        $divisions = ['safety', 'security', 'environment', 'social'];
        for ($i = 1; $i <= 12; $i++) {
            IssueFollowUp::create([
                'title' => "Wave1 Issue Test #{$i}",
                'hsse_division' => $divisions[($i - 1) % 4],
                'location' => 'Area Test',
                'reported_date' => '2026-02-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'description' => "Deskripsi temuan wave 1 #{$i}",
                'category' => $i <= 6 ? 'Audit GLMS' : 'Safety Inspection',
                'status' => $i % 2 === 0 ? 'Closed' : 'Open',
            ]);
        }

        // 1. Validasi tanggal tidak lengkap & terbalik
        $this->actingAs($this->admin)
            ->getJson(route('issue-follow-up.export', ['end_date' => '2026-02-28']))
            ->assertStatus(422);

        $this->actingAs($this->admin)
            ->getJson(route('issue-follow-up.export', ['start_date' => '2026-02-10']))
            ->assertStatus(422);

        $this->actingAs($this->admin)
            ->getJson(route('issue-follow-up.export', ['start_date' => '2026-02-20', 'end_date' => '2026-02-05']))
            ->assertStatus(422);

        // 2. Semua fungsi + All status + Semua sumber + tanggal kosong
        $allRes = $this->actingAs($this->admin)->get(route('issue-follow-up.export', [
            'hsse_divisions' => $divisions,
            'status' => '',
            'category' => '',
        ]));
        $allRes->assertOk();
        $this->assertStringContainsString('attachment', strtolower((string) $allRes->headers->get('content-disposition')));
        $this->assertStringStartsWith('%PDF-1.', $allRes->getContent());

        // 3. Satu fungsi + All status
        $oneDivRes = $this->actingAs($this->admin)->get(route('issue-follow-up.export', [
            'hsse_divisions' => ['safety'],
            'status' => '',
            'preview' => 1,
        ]));
        $oneDivRes->assertOk();
        $this->assertStringContainsString('inline', strtolower((string) $oneDivRes->headers->get('content-disposition')));
        $this->assertStringStartsWith('%PDF-1.', $oneDivRes->getContent());

        // 4. Beberapa fungsi sekaligus
        $multiDivRes = $this->actingAs($this->admin)->get(route('issue-follow-up.export', [
            'hsse_divisions' => ['safety', 'environment'],
            'preview' => 1,
        ]));
        $multiDivRes->assertOk();
        $this->assertStringStartsWith('%PDF-1.', $multiDivRes->getContent());

        // 5. Status Open & Closed
        $this->actingAs($this->admin)->get(route('issue-follow-up.export', [
            'hsse_divisions' => $divisions,
            'status' => 'Open',
        ]))->assertOk();

        $this->actingAs($this->admin)->get(route('issue-follow-up.export', [
            'hsse_divisions' => $divisions,
            'status' => 'Closed',
        ]))->assertOk();

        // 6. Sumber temuan tertentu
        $this->actingAs($this->admin)->get(route('issue-follow-up.export', [
            'hsse_divisions' => $divisions,
            'category' => 'Audit GLMS',
        ]))->assertOk();

        // 7. Kombinasi seluruh filter (fungsi + status + sumber + rentang tanggal terisi)
        $comboDownload = $this->actingAs($this->admin)->get(route('issue-follow-up.export', [
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-28',
            'hsse_divisions' => ['safety', 'security'],
            'status' => 'Open',
            'category' => 'Audit GLMS',
        ]));
        $comboDownload->assertOk();
        $this->assertStringContainsString('attachment', strtolower((string) $comboDownload->headers->get('content-disposition')));
        $this->assertStringStartsWith('%PDF-1.', $comboDownload->getContent());

        $comboPreview = $this->actingAs($this->admin)->get(route('issue-follow-up.export', [
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-28',
            'hsse_divisions' => ['safety', 'security'],
            'status' => 'Open',
            'category' => 'Audit GLMS',
            'preview' => 1,
        ]));
        $comboPreview->assertOk();
        $this->assertStringContainsString('inline', strtolower((string) $comboPreview->headers->get('content-disposition')));
        $this->assertStringStartsWith('%PDF-1.', $comboPreview->getContent());
    }

    public function test_gas_monitoring_index_and_export_pdf_preview_download_validation_and_all_rows(): void
    {
        $pad = WellPad::firstOrCreate(
            ['name' => 'Well Pad Wave1'],
            ['code' => 'WP-WAVE1', 'sort_order' => 99, 'is_active' => true]
        );

        $indexRes = $this->actingAs($this->admin)->get(route('gas-detector.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('modalExportGasPdf', false);
        $indexRes->assertSee('exportGasPeriodType', false);
        $indexRes->assertSee('exportGasStartDate', false);
        $indexRes->assertSee('exportGasEndDate', false);
        $indexRes->assertSee('Preview PDF', false);

        for ($i = 1; $i <= 12; $i++) {
            GasMonitoring::create([
                'well_pad_id' => $pad->id,
                'well_pad' => $pad->name,
                'measurement_date' => '2026-02-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'co_level' => 1.5,
                'o2_level' => 20.9,
                'h2s_level' => 0.0,
                'lel_level' => 0.0,
                'pressure' => 12.0,
                'overall_status' => 'Sesuai',
                'recorded_by' => 'Tester',
            ]);
        }

        $invalidSingle = $this->actingAs($this->admin)
            ->getJson(route('gas-detector.measurements.export', ['start_date' => '2026-02-01']));
        $invalidSingle->assertStatus(422);

        $invalidRange = $this->actingAs($this->admin)
            ->getJson(route('gas-detector.measurements.export', [
                'period_type' => 'custom',
                'start_date' => '2026-02-15',
                'end_date' => '2026-02-01',
            ]));
        $invalidRange->assertStatus(422);

        $downloadRes = $this->actingAs($this->admin)->get(route('gas-detector.measurements.export', [
            'period_type' => 'all',
            'well_pad' => [$pad->name],
        ]));
        $downloadRes->assertOk();
        $this->assertStringContainsString('attachment', strtolower((string) $downloadRes->headers->get('content-disposition')));
        $this->assertStringStartsWith('%PDF-1.', $downloadRes->getContent());

        $previewRes = $this->actingAs($this->admin)->get(route('gas-detector.measurements.export', [
            'period_type' => 'custom',
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-28',
            'well_pad' => [$pad->name],
            'preview' => 1,
        ]));
        $previewRes->assertOk();
        $this->assertStringContainsString('inline', strtolower((string) $previewRes->headers->get('content-disposition')));
        $this->assertStringStartsWith('%PDF-1.', $previewRes->getContent());
    }
}
