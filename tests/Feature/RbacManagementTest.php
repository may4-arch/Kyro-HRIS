<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RbacManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $role = Role::firstOrCreate(
            ['name' => 'admin'],
            ['display_name' => 'Administrator', 'permissions' => ['*']],
        );

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }

    public function test_guest_is_redirected_to_login_from_rbac_page(): void
    {
        $this->get(route('settings.roles'))
            ->assertRedirect(route('login'));
    }

    public function test_index_renders_roles_and_users_with_search_filtering(): void
    {
        $actor = $this->createAdmin();
        $adminRole = $actor->role;

        Role::create([
            'name' => 'spv',
            'display_name' => 'Supervisor',
            'description' => 'Team supervisor',
            'permissions' => ['attendances.view'],
        ]);

        User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'role_id' => $adminRole->id,
        ]);

        $this->actingAs($actor)
            ->get(route('settings.roles', ['tab' => 'roles', 'search' => 'Supervisor']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/RBAC/Index')
                ->where('filters.tab', 'roles')
                ->has('roles.data', 1)
                ->where('roles.data.0.name', 'spv'));

        $this->actingAs($actor)
            ->get(route('settings.roles', ['tab' => 'users', 'search' => 'Budi']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/RBAC/Index')
                ->where('filters.tab', 'users')
                ->has('users.data', 1)
                ->where('users.data.0.email', 'budi@example.com'));
    }

    public function test_role_can_be_created_updated_and_deleted_when_unused(): void
    {
        $actor = $this->createAdmin();

        $this->actingAs($actor)
            ->post(route('settings.roles.store'), [
                'name' => 'spv',
                'display_name' => 'Supervisor',
                'description' => 'Kelola tim',
                'permissions' => ['attendances.view', 'kpi_evaluations.view', 'attendances.view'],
            ])
            ->assertRedirect(route('settings.roles'))
            ->assertSessionHas('success');

        $role = Role::where('name', 'spv')->firstOrFail();
        $this->assertSame(['attendances.view', 'kpi_evaluations.view'], $role->permissions);

        $this->actingAs($actor)
            ->post(route('settings.roles.store'), [
                'name' => 'bad_role',
                'display_name' => 'Bad Role',
                'permissions' => ['not.a.real.permission'],
            ])
            ->assertSessionHasErrors('permissions.0');

        $this->actingAs($actor)
            ->put(route('settings.roles.update', $role), [
                'name' => 'spv',
                'display_name' => 'Supervisor Utama',
                'description' => 'Updated',
                'permissions' => ['*', 'attendances.view'],
            ])
            ->assertRedirect(route('settings.roles'))
            ->assertSessionHas('success');

        $this->assertSame(['*'], $role->fresh()->permissions);
        $this->assertSame('Supervisor Utama', $role->fresh()->display_name);

        $this->actingAs($actor)
            ->delete(route('settings.roles.destroy', $role))
            ->assertRedirect(route('settings.roles'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_role_assigned_to_user_cannot_be_deleted(): void
    {
        $actor = $this->createAdmin();
        $role = $actor->role;

        $this->actingAs($actor)
            ->delete(route('settings.roles.destroy', $role))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_user_can_be_created_updated_and_deleted_but_not_self(): void
    {
        $actor = $this->createAdmin();
        $staffRole = Role::create([
            'name' => 'staff',
            'display_name' => 'Staff',
            'permissions' => ['dashboard.view'],
        ]);

        $this->actingAs($actor)
            ->post(route('settings.users.store'), [
                'name' => 'Sari Wulandari',
                'email' => 'sari@example.com',
                'phone_number' => '081234567890',
                'role_id' => $staffRole->id,
                'is_active' => true,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect(route('settings.roles', ['tab' => 'users']))
            ->assertSessionHas('success');

        $created = User::where('email', 'sari@example.com')->firstOrFail();
        $originalPasswordHash = $created->password;
        $this->assertTrue($created->is_active);
        $this->assertSame($staffRole->id, $created->role_id);

        $this->actingAs($actor)
            ->put(route('settings.users.update', $created), [
                'name' => 'Sari Updated',
                'email' => 'sari@example.com',
                'phone_number' => '081234567891',
                'role_id' => $staffRole->id,
                'is_active' => false,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('settings.roles', ['tab' => 'users']))
            ->assertSessionHas('success');

        $created->refresh();
        $this->assertSame('Sari Updated', $created->name);
        $this->assertFalse($created->is_active);
        $this->assertSame($originalPasswordHash, $created->password);

        $this->actingAs($actor)
            ->put(route('settings.users.update', $created), [
                'name' => 'Sari Updated',
                'email' => 'sari@example.com',
                'phone_number' => '081234567891',
                'role_id' => $staffRole->id,
                'is_active' => true,
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])
            ->assertRedirect(route('settings.roles', ['tab' => 'users']));

        $this->assertTrue(Hash::check('newpassword123', $created->fresh()->password));

        $this->actingAs($actor)
            ->delete(route('settings.users.destroy', $actor))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $actor->id]);

        $this->actingAs($actor)
            ->delete(route('settings.users.destroy', $created))
            ->assertRedirect(route('settings.roles', ['tab' => 'users']))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }

    public function test_spv_user_is_blocked_from_unpermitted_routes(): void
    {
        $spvRole = Role::create([
            'name' => 'SPV',
            'display_name' => 'Supervisor',
            'permissions' => [
                'dashboard.view',
                'employees.view',
                'employees.manage',
                'attendances.view',
                'attendances.manage',
                'positions.view',
                'positions.manage',
            ],
        ]);

        $spv = User::factory()->create(['role_id' => $spvRole->id, 'is_active' => true]);

        $this->actingAs($spv)->get(route('positions.index'))->assertOk();
        $this->actingAs($spv)->get(route('settings.roles'))->assertForbidden();
        $this->actingAs($spv)->post(route('settings.roles.store'), [])->assertForbidden();
        $this->actingAs($spv)->get(route('settings.company'))->assertForbidden();
        $this->actingAs($spv)->post(route('settings.company.store'), [])->assertForbidden();
    }

    public function test_view_only_position_user_cannot_manage_positions(): void
    {
        $company = Company::create(['name' => 'PT Alpha']);
        $position = Position::create([
            'company_id' => $company->id,
            'name' => 'Operator',
            'base_salary' => 4500000,
        ]);

        $viewerRole = Role::create([
            'name' => 'viewer',
            'display_name' => 'Viewer',
            'permissions' => ['positions.view'],
        ]);

        $viewer = User::factory()->create(['role_id' => $viewerRole->id, 'is_active' => true]);

        $this->actingAs($viewer)->get(route('positions.index'))->assertOk();
        $this->actingAs($viewer)->get(route('positions.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('positions.store'), [
            'company_id' => $company->id,
            'name' => 'New Role',
            'base_salary' => 5000000,
        ])->assertForbidden();
        $this->actingAs($viewer)->get(route('positions.edit', $position))->assertForbidden();
        $this->actingAs($viewer)->put(route('positions.update', $position), [
            'company_id' => $company->id,
            'name' => 'Updated',
            'base_salary' => 5000000,
        ])->assertForbidden();
        $this->actingAs($viewer)->delete(route('positions.destroy', $position))->assertForbidden();
    }

    public function test_inactive_admin_user_is_denied_access(): void
    {
        $adminRole = Role::create([
            'name' => 'admin',
            'display_name' => 'Administrator',
            'permissions' => ['*'],
        ]);

        $inactive = User::factory()->create([
            'role_id' => $adminRole->id,
            'is_active' => false,
        ]);

        $this->actingAs($inactive)->get(route('settings.roles'))->assertForbidden();
    }
}
