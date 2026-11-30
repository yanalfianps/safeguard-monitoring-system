<?php

namespace Tests\Feature\Exports;

use App\Models\Incident;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class IncidentPdfExportTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin.incident.pdf@geodipa.co.id'],
            [
                'name' => 'Admin Incident PDF',
                'password' => bcrypt('password123'),
                'role' => User::ROLE_ADMIN_MANAGEMENT,
                'status' => 'Aktif',
            ]
        );
        $this->admin->update(['role' => User::ROLE_ADMIN_MANAGEMENT, 'status' => 'Aktif']);
    }

    public function test_incident_index_renders_export_modal_with_all_filters(): void
    {
        $res = $this->actingAs($this->admin)->get(route('incident.index'));
        $res->assertOk();
        $res->assertSee('modalExportIncidentPdf', false);
        $res->assertSee('exportIncidentKategoriUmum', false);
        $res->assertSee('exportIncidentKategoriEbtke', false);
        $res->assertSee('exportIncidentArea', false);
        $res->assertSee('exportIncidentStatus', false);
        $res->assertSee('exportIncidentStartDate', false);
        $res->assertSee('exportIncidentEndDate', false);
        $res->assertSee('Semua Tag Umum', false);
        $res->assertSee('Semua Tag EBTKE', false);
        $res->assertSee('Semua Area', false);
        $res->assertSee('Semua Status', false);
        $res->assertSee('Preview PDF', false);
    }

    public function test_incident_export_filters_validation_multipage_and_preview_vs_download(): void
    {
        $umumPool = [
            'LTI (Lost Time Injury)',
            'Medical Treatment Case',
            'First Aid Case',
            'Near Miss (Hampir Celaka)',
            'Property Damage',
        ];
        $ebtkePool = [
            'Kecelakaan Berat',
            'Kecelakaan Ringan',
            'Kejadian Berbahaya',
            'Penyakit Akibat Kerja',
            'Kecelakaan Mati',
        ];

        for ($i = 1; $i <= 24; $i++) {
            $day = str_pad((string) (($i % 25) + 1), 2, '0', STR_PAD_LEFT);
            Incident::create([
                'nomor_insiden' => sprintf('INC-TEST-2026-%03d', $i),
                'title' => "Insiden Uji PDF #{$i} - Evaluasi Keselamatan Area Operasi",
                'tanggal_waktu' => "2026-02-{$day} 09:30:00",
                'hari' => 'Senin',
                'klasifikasi_area' => $i % 2 === 0 ? 'Kecelakaan Panas Bumi' : 'Kecelakaan Non-Panas Bumi',
                'lokasi_kejadian' => "Wellpad Test {$i}",
                'komponen_terkait' => 'Unit Dieng',
                'kategori_umum' => [$umumPool[($i - 1) % count($umumPool)]],
                'kategori_ebtke' => [$ebtkePool[($i - 1) % count($ebtkePool)]],
                'status_laporan' => $i % 2 === 0 ? 'Final' : 'Preliminary',
                'jumlah_hari_hilang' => $i % 5 === 0 ? 3 : 0,
                'penanggung_jawab' => 'Tim HSSE',
                'deskripsi_kejadian' => 'Deskripsi kejadian pengujian PDF multi halaman.',
            ]);
        }

        // Validasi tanggal tidak lengkap & terbalik
        $this->actingAs($this->admin)
            ->getJson(route('incident.export', ['start_date' => '2026-02-01']))
            ->assertStatus(422);

        $this->actingAs($this->admin)
            ->getJson(route('incident.export', ['end_date' => '2026-02-28']))
            ->assertStatus(422);

        $this->actingAs($this->admin)
            ->getJson(route('incident.export', ['start_date' => '2026-02-20', 'end_date' => '2026-02-05']))
            ->assertStatus(422);

        // 1. Seluruh tag & semua status (tanggal kosong) -> multi halaman (> 1 halaman)
        $allPreview = $this->actingAs($this->admin)->get(route('incident.export', ['preview' => 1]));
        $allPreview->assertOk();
        $this->assertStringContainsString('inline', strtolower((string) $allPreview->headers->get('content-disposition')));
        $allContent = $allPreview->getContent();
        $this->assertStringStartsWith('%PDF-1.', $allContent);
        $pageCount = preg_match_all('/\/Type\s*\/Page[^s]/', $allContent);
        $this->assertGreaterThan(1, $pageCount, 'Expected multi-page PDF for 24+ incident records');

        // 2. Tag Umum tertentu
        $this->actingAs($this->admin)->get(route('incident.export', [
            'kategori_umum' => 'LTI (Lost Time Injury)',
        ]))->assertOk();

        // 3. Tag EBTKE tertentu
        $this->actingAs($this->admin)->get(route('incident.export', [
            'kategori_ebtke' => 'Kecelakaan Berat',
        ]))->assertOk();

        // 4. Masing-masing klasifikasi area
        $this->actingAs($this->admin)->get(route('incident.export', [
            'klasifikasi_area' => 'Kecelakaan Panas Bumi',
        ]))->assertOk();

        $this->actingAs($this->admin)->get(route('incident.export', [
            'klasifikasi_area' => 'Kecelakaan Non-Panas Bumi',
        ]))->assertOk();

        // 5. Status Preliminary & Final
        $this->actingAs($this->admin)->get(route('incident.export', [
            'status_laporan' => 'Preliminary',
        ]))->assertOk();

        $this->actingAs($this->admin)->get(route('incident.export', [
            'status_laporan' => 'Final',
        ]))->assertOk();

        // 6. Kombinasi seluruh filter dengan rentang tanggal terisi (Preview & Download)
        $comboParams = [
            'kategori_umum' => 'Medical Treatment Case',
            'kategori_ebtke' => 'Kecelakaan Ringan',
            'klasifikasi_area' => 'Kecelakaan Panas Bumi',
            'status_laporan' => 'Final',
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-28',
        ];

        $comboDownload = $this->actingAs($this->admin)->get(route('incident.export', $comboParams));
        $comboDownload->assertOk();
        $this->assertStringContainsString('attachment', strtolower((string) $comboDownload->headers->get('content-disposition')));
        $this->assertStringStartsWith('%PDF-1.', $comboDownload->getContent());

        $comboPreview = $this->actingAs($this->admin)->get(route('incident.export', array_merge($comboParams, ['preview' => 1])));
        $comboPreview->assertOk();
        $this->assertStringContainsString('inline', strtolower((string) $comboPreview->headers->get('content-disposition')));
        $this->assertStringStartsWith('%PDF-1.', $comboPreview->getContent());
    }
}
