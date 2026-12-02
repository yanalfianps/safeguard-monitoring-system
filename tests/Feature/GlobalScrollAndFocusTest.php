<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GlobalScrollAndFocusTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin.global.ux@geodipa.co.id'],
            [
                'name' => 'Admin Global UX',
                'password' => bcrypt('password123'),
                'role' => User::ROLE_ADMIN_MANAGEMENT,
                'status' => 'Aktif',
            ]
        );
        $this->admin->update(['role' => User::ROLE_ADMIN_MANAGEMENT, 'status' => 'Aktif']);
    }

    public function test_all_paginated_modules_render_global_scroll_and_focus_handlers(): void
    {
        $routes = [
            'dashboard',
            'daily-work.index',
            'man-hours.index',
            'gas-detector.index',
            'inventory.index',
            'incident.index',
            'issue-follow-up.index',
            'events.index',
            'users.index',
            'budget-monitoring.index',
            'environment.cuaca.index',
            'environment.ews.index',
            'environment.inspeksi.index',
            'environment.lb3.index',
            'environment.non-lb3.index',
            'environment.rkl-rpl.index',
            'environment.master.index',
        ];

        foreach ($routes as $routeName) {
            if (!\Illuminate\Support\Facades\Route::has($routeName)) {
                continue;
            }
            $res = $this->actingAs($this->admin)->get(route($routeName));
            $res->assertOk();
            $res->assertSee('hsse_pagination_scroll', false);
            $res->assertSee('hsse_refresh_context', false);
            $res->assertSee('hsseFocusFirstError', false);
        }
    }

    public function test_validation_failure_preserves_old_input_and_triggers_error_focus_and_success_clears_form(): void
    {
        // 1. Validasi gagal pada form User Management -> old() terjaga & trigger hsseFocusFirstError
        $invalidRes = $this->actingAs($this->admin)
            ->from(route('users.create'))
            ->followingRedirects()
            ->post(route('users.store'), [
                'name' => 'Calon User Invalid',
                'email' => 'bukan-email-valid',
                'password' => '123',
                'password_confirmation' => '456',
                'role' => User::ROLE_USER,
                'status' => 'Aktif',
            ]);

        $invalidRes->assertOk();
        $invalidRes->assertSee('Calon User Invalid', false);
        $invalidRes->assertSee('is-invalid', false);
        $invalidRes->assertSee('window.hsseFocusFirstError(document)', false);

        // 2. Penyimpanan berhasil -> redirect ke users.index dengan session success & tanpa old input
        $validRes = $this->actingAs($this->admin)
            ->post(route('users.store'), [
                'name' => 'User Valid Baru',
                'email' => 'user.valid.baru.' . time() . '@geodipa.co.id',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'role' => User::ROLE_USER,
                'status' => 'Aktif',
            ]);

        $validRes->assertRedirect(route('users.index'));
        $validRes->assertSessionHas('success');
        $validRes->assertSessionMissing('errors');
    }
}
