<?php

namespace Tests\Feature\Workforce;

use App\Models\DailyWorkCompany;
use App\Models\ManHour;
use App\Models\User;
use App\Models\Workforce;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ManHoursInputSyncAndDateSafetyTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin.mh.sync@geodipa.co.id'],
            [
                'name' => 'Admin MH Sync',
                'password' => bcrypt('password123'),
                'role' => User::ROLE_ADMIN_MANAGEMENT,
                'status' => 'Aktif',
            ]
        );
        $this->admin->update(['role' => User::ROLE_ADMIN_MANAGEMENT, 'status' => 'Aktif']);

        DailyWorkCompany::ensureRequired();
    }

    public function test_man_hours_index_has_worker_zero_sync_and_non_destructive_date_change_handlers(): void
    {
        $res = $this->actingAs($this->admin)->get(route('man-hours.index'));
        $res->assertOk();
        $res->assertSee('onchange="onBatchDateChange(this.value)"', false);
        $res->assertSee('batchExistingDateAlert', false);
        $res->assertSee('checkBatchDateExisting', false);
        $res->assertDontSee('onchange="loadDateForBatchInput(this.value)"', false);
    }

    public function test_worker_zero_forces_hours_and_subtotal_zero_and_positive_workers_calculate_normally(): void
    {
        ManHour::query()->delete();
        Workforce::query()->delete();

        $date = '2026-12-02';

        $res = $this->actingAs($this->admin)->postJson(route('man-hours.store-batch'), [
            'record_date' => $date,
            'is_create_mode' => true,
            'units' => [
                [
                    'unit' => 'GDE (Only)',
                    'category' => 'GDE (Only)',
                    'worker_count' => 0,
                    'hours_per_worker' => 8, // meskipun dikirim 8, pekerja 0 harus memaksa jam kerja & subtotal = 0
                    'subtotal_man_hours' => 99,
                ],
                [
                    'unit' => 'BISMO',
                    'category' => 'BISMO',
                    'worker_count' => 10,
                    'hours_per_worker' => 8,
                    'subtotal_man_hours' => 80,
                ],
            ],
        ]);

        $res->assertOk();
        $this->assertSame(10, $res->json('total_workers'));
        $this->assertEquals(80.0, $res->json('total_man_hours'));

        $gde = Workforce::whereDate('record_date', $date)->where('unit', 'GDE (Only)')->firstOrFail();
        $this->assertSame(0, (int) $gde->worker_count);
        $this->assertEquals(0.0, (float) $gde->hours_per_worker);
        $this->assertEquals(0.0, (float) $gde->manHour->total_hours);

        $bismo = Workforce::whereDate('record_date', $date)->where('unit', 'BISMO')->firstOrFail();
        $this->assertSame(10, (int) $bismo->worker_count);
        $this->assertEquals(8.0, (float) $bismo->hours_per_worker);
        $this->assertEquals(80.0, (float) $bismo->manHour->total_hours);

        // by-date endpoint juga mengembalikan hours_per_worker = 0 untuk pekerja = 0
        $byDateRes = $this->actingAs($this->admin)->getJson(route('man-hours.by-date', ['record_date' => $date]));
        $byDateRes->assertOk();
        $units = collect($byDateRes->json('units'));
        $gdeUnit = $units->firstWhere('unit_name', 'GDE (Only)');
        $bismoUnit = $units->firstWhere('unit_name', 'BISMO');
        $this->assertEquals(0.0, (float) $gdeUnit['hours_per_worker']);
        $this->assertEquals(0.0, (float) $gdeUnit['calculated_man_hours']);
        $this->assertEquals(8.0, (float) $bismoUnit['hours_per_worker']);
        $this->assertEquals(80.0, (float) $bismoUnit['calculated_man_hours']);

        // Edit: ubah BISMO dari 10 -> 0 dan GDE dari 0 -> 10
        $editRes = $this->actingAs($this->admin)->postJson(route('man-hours.store-batch'), [
            'record_date' => $date,
            'is_create_mode' => false,
            'confirm_overwrite' => true,
            'units' => [
                [
                    'unit' => 'GDE (Only)',
                    'category' => 'GDE (Only)',
                    'worker_count' => 10,
                    'hours_per_worker' => 8,
                    'subtotal_man_hours' => 80,
                ],
                [
                    'unit' => 'BISMO',
                    'category' => 'BISMO',
                    'worker_count' => 0,
                    'hours_per_worker' => 0,
                    'subtotal_man_hours' => 0,
                ],
            ],
        ]);

        $editRes->assertOk();
        $this->assertSame(10, $editRes->json('total_workers'));
        $this->assertEquals(80.0, $editRes->json('total_man_hours'));
        $this->assertEquals(0.0, (float) $bismo->fresh()->hours_per_worker);
        $this->assertEquals(0.0, (float) $bismo->fresh()->manHour->total_hours);
        $this->assertEquals(8.0, (float) $gde->fresh()->hours_per_worker);
        $this->assertEquals(80.0, (float) $gde->fresh()->manHour->total_hours);
    }

    public function test_create_mode_protects_existing_date_from_silent_overwrite_until_confirmed(): void
    {
        ManHour::query()->delete();
        Workforce::query()->delete();

        $existingDate = '2026-12-01';
        Workforce::create([
            'record_date' => $existingDate,
            'unit' => 'GDE (Only)',
            'category' => 'GDE (Only)',
            'worker_count' => 25,
            'hours_per_worker' => 8,
        ])->syncManHourRecord();

        // 1. Tanpa konfirmasi -> ditolak 409 & data lama tidak tertimpa atau terduplikasi
        $blockedRes = $this->actingAs($this->admin)->postJson(route('man-hours.store-batch'), [
            'record_date' => $existingDate,
            'is_create_mode' => true,
            'confirm_overwrite' => false,
            'units' => [
                [
                    'unit' => 'GDE (Only)',
                    'category' => 'GDE (Only)',
                    'worker_count' => 5,
                    'hours_per_worker' => 8,
                    'subtotal_man_hours' => 40,
                ],
            ],
        ]);
        $blockedRes->assertStatus(409);
        $blockedRes->assertJson([
            'success' => false,
            'requires_confirmation' => true,
        ]);
        $this->assertSame(25, (int) Workforce::whereDate('record_date', $existingDate)->where('unit', 'GDE (Only)')->value('worker_count'));
        $this->assertSame(1, Workforce::whereDate('record_date', $existingDate)->count());

        // 2. Setelah user konfirmasi -> tersimpan bersih tanpa duplikasi
        $confirmedRes = $this->actingAs($this->admin)->postJson(route('man-hours.store-batch'), [
            'record_date' => $existingDate,
            'is_create_mode' => true,
            'confirm_overwrite' => true,
            'units' => [
                [
                    'unit' => 'GDE (Only)',
                    'category' => 'GDE (Only)',
                    'worker_count' => 12,
                    'hours_per_worker' => 8,
                    'subtotal_man_hours' => 96,
                ],
            ],
        ]);
        $confirmedRes->assertOk();
        $this->assertSame(12, (int) Workforce::whereDate('record_date', $existingDate)->where('unit', 'GDE (Only)')->value('worker_count'));
        $this->assertSame(1, Workforce::whereDate('record_date', $existingDate)->count());
    }
}
