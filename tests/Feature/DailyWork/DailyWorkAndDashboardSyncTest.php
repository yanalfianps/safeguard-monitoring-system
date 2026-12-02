<?php

namespace Tests\Feature\DailyWork;

use App\Models\DailyWork;
use App\Models\DailyWorkCompany;
use App\Models\Sikka;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DailyWorkAndDashboardSyncTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin.dw.dash.sync@geodipa.co.id'],
            [
                'name' => 'Admin DW Dash Sync',
                'password' => bcrypt('password123'),
                'role' => User::ROLE_ADMIN_MANAGEMENT,
                'status' => 'Aktif',
            ]
        );
        $this->admin->update(['role' => User::ROLE_ADMIN_MANAGEMENT, 'status' => 'Aktif']);

        Sikka::ensureDefaults();
        DailyWorkCompany::ensureRequired();
    }

    public function test_semua_riwayat_sorts_by_latest_created_at_and_id_desc_even_with_search_and_filter(): void
    {
        DailyWork::query()->delete();

        $baseTime = Carbon::now('Asia/Jakarta')->subHours(5);

        // Input pertama: nama berawalan A (jika abjad akan paling atas, tapi input terlama)
        $oldest = DailyWork::create([
            'name' => 'Alpha Pekerjaan Terlama',
            'unit' => 'GDE (Only)',
            'location' => 'Pad A',
            'sikka' => 'SIKA Panas',
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-02',
            'status' => DailyWork::STATUS_COMPLETED,
        ]);
        DailyWork::where('id', $oldest->id)->update(['created_at' => $baseTime->copy()->addMinutes(1)]);

        // Input kedua & ketiga: timestamp sama, ID lebih baru harus lebih atas
        $sameTime = $baseTime->copy()->addMinutes(10);
        $midOlderId = DailyWork::create([
            'name' => 'Beta Pekerjaan Sama Waktu 1',
            'unit' => 'BISMO',
            'location' => 'Pad B',
            'sikka' => 'SIKA Panas',
            'start_date' => '2026-11-03',
            'end_date' => '2026-11-04',
            'status' => DailyWork::STATUS_COMPLETED,
        ]);
        DailyWork::where('id', $midOlderId->id)->update(['created_at' => $sameTime]);

        $midNewerId = DailyWork::create([
            'name' => 'Charlie Pekerjaan Sama Waktu 2',
            'unit' => 'BISMO',
            'location' => 'Pad B',
            'sikka' => 'SIKA Panas',
            'start_date' => '2026-11-05',
            'end_date' => '2026-11-06',
            'status' => DailyWork::STATUS_COMPLETED,
        ]);
        DailyWork::where('id', $midNewerId->id)->update(['created_at' => $sameTime]);

        // Input terbaru: nama berawalan Z (jika abjad akan paling bawah, tapi input terbaru harus paling atas)
        $newest = DailyWork::create([
            'name' => 'Zebra Pekerjaan Terbaru',
            'unit' => 'Zebra Unit',
            'location' => 'Pad Z',
            'sikka' => 'SIKA Panas',
            'start_date' => '2026-11-07',
            'end_date' => '2026-11-08',
            'status' => DailyWork::STATUS_COMPLETED,
        ]);
        DailyWork::where('id', $newest->id)->update(['created_at' => $baseTime->copy()->addMinutes(20)]);

        $resAll = $this->actingAs($this->admin)->getJson(route('daily-work.index', [
            'date_mode' => 'all',
        ]));
        $resAll->assertOk();
        $ids = collect($resAll->json('works'))->pluck('id')->all();
        $this->assertSame([$newest->id, $midNewerId->id, $midOlderId->id, $oldest->id], $ids);

        // Tetap urut terbaru saat menggunakan filter & pencarian
        $resFiltered = $this->actingAs($this->admin)->getJson(route('daily-work.index', [
            'date_mode' => 'all',
            'search' => 'Pekerjaan',
            'sika' => 'SIKA Panas',
        ]));
        $resFiltered->assertOk();
        $filteredIds = collect($resFiltered->json('works'))->pluck('id')->all();
        $this->assertSame([$newest->id, $midNewerId->id, $midOlderId->id, $oldest->id], $filteredIds);
    }

    public function test_dashboard_today_works_syncs_with_daily_work_today_paginates_6_per_page_and_has_horizontal_scroll(): void
    {
        DailyWork::query()->delete();

        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $yesterday = Carbon::now('Asia/Jakarta')->subDay()->toDateString();
        $tomorrow = Carbon::now('Asia/Jakarta')->addDay()->toDateString();

        // Pekerjaan belum dimulai -> tidak boleh tampil
        $futureWork = DailyWork::create([
            'name' => 'Pekerjaan Masa Depan',
            'unit' => 'GDE (Only)',
            'location' => 'Pad Future',
            'start_date' => $tomorrow,
            'end_date' => $tomorrow,
            'status' => DailyWork::STATUS_NOT_STARTED,
        ]);

        // Pekerjaan sudah berakhir sebelum hari ini -> tidak boleh tampil
        $pastWork = DailyWork::create([
            'name' => 'Pekerjaan Sudah Berakhir',
            'unit' => 'GDE (Only)',
            'location' => 'Pad Past',
            'start_date' => $yesterday,
            'end_date' => $yesterday,
            'status' => DailyWork::STATUS_ONGOING,
        ]);

        // Buat 32 pekerjaan aktif hari ini (sebagian mulai hari ini, sebagian berlangsung lintas hari) -> 6 halaman
        $activeIds = [];
        for ($i = 1; $i <= 32; $i++) {
            $w = DailyWork::create([
                'name' => sprintf('Pekerjaan Aktif Dashboard #%02d', $i),
                'unit' => 'GDE (Only)',
                'location' => "Wellpad {$i}",
                'start_date' => $i <= 10 ? $today : $yesterday,
                'end_date' => $tomorrow,
                'status' => DailyWork::STATUS_ONGOING,
            ]);
            $activeIds[] = $w->id;
        }

        // Bandingkan sumber data Dashboard dengan tab Hari Ini di Daily Work
        $dwRes = $this->actingAs($this->admin)->getJson(route('daily-work.index', ['date_mode' => 'today']));
        $dwRes->assertOk();
        $dwIds = collect($dwRes->json('works'))->pluck('id')->sort()->values()->all();
        $this->assertCount(32, $dwIds);
        $this->assertNotContains($futureWork->id, $dwIds);
        $this->assertNotContains($pastWork->id, $dwIds);

        // Dashboard Halaman 1 -> maksimal 6 pekerjaan, ada pagination 5 nomor + Next, dan horizontal scroll
        $dashPage1 = $this->actingAs($this->admin)->get(route('dashboard'));
        $dashPage1->assertOk();
        $dashPage1->assertViewHas('today_works', function ($paginator) use ($futureWork, $pastWork) {
            $pageIds = collect($paginator->items())->pluck('id')->all();
            return $paginator->perPage() === 6
                && $paginator->total() === 32
                && count($pageIds) === 6
                && !in_array($futureWork->id, $pageIds, true)
                && !in_array($pastWork->id, $pageIds, true);
        });
        $dashPage1->assertSee('standard-pagination-bar', false);
        $dashPage1->assertSee('today_works_page=2', false);
        $dashPage1->assertSee('overflow-x: auto', false);
        $dashPage1->assertSee('min-width: 680px', false);
        $dashPage1->assertDontSee('Pekerjaan Masa Depan', false);
        $dashPage1->assertDontSee('Pekerjaan Sudah Berakhir', false);

        // Dashboard Halaman 4 -> sliding window bergeser (2 3 4 5 6) dan menampilkan item ke-19..24
        $dashPage4 = $this->actingAs($this->admin)->get(route('dashboard', ['today_works_page' => 4]));
        $dashPage4->assertOk();
        $dashPage4->assertViewHas('today_works', function ($paginator) {
            return $paginator->currentPage() === 4
                && count($paginator->items()) === 6
                && $paginator->firstItem() === 19;
        });
        $dashPage4->assertSee('today_works_page=3', false);
        $dashPage4->assertSee('today_works_page=5', false);
    }
}
