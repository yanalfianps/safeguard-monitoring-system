<?php

namespace Tests\Feature\Workforce;

use App\Models\DailyWorkCompany;
use App\Models\ManHour;
use App\Models\User;
use App\Models\Workforce;
use Illuminate\Foundation\Testing\DatabaseTransactions;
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
}
