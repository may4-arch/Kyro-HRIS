<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InertiaRolePropsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shares_role_from_roles_table_when_role_id_is_set(): void
    {
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'spv',
            'display_name' => 'Supervisor',
            'description' => 'Supervisor access',
            'permissions' => json_encode(['team.view']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::factory()->create();
        DB::table('users')->where('id', $user->id)->update(['role_id' => $roleId]);

        $this->actingAs($user->fresh())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.role', 'spv')
                ->where('auth.role_label', 'Supervisor')
                ->where('auth.permissions', ['team.view']));
    }

    public function test_dashboard_defaults_to_staff_when_role_id_is_null(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.role', 'staff')
                ->where('auth.role_label', 'Staff')
                ->where('auth.permissions', []));
    }
}
