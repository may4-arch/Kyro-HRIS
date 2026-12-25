<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PositionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_positions_page(): void
    {
        $this->get(route('positions.index'))
            ->assertRedirect(route('login'));
    }

    private function createAdmin(): User
    {
        $role = Role::firstOrCreate(
            ['name' => 'admin'],
            ['display_name' => 'Administrator', 'permissions' => ['*']],
        );

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }

    public function test_index_renders_positions_with_search_and_company_filter(): void
    {
        $companyA = Company::create(['name' => 'PT Alpha']);
        $companyB = Company::create(['name' => 'PT Beta']);

        Position::create([
            'company_id' => $companyA->id,
            'name' => 'Supervisor',
            'base_salary' => 7500000,
        ]);

        Position::create([
            'company_id' => $companyB->id,
            'name' => 'Manager',
            'base_salary' => 12000000,
        ]);

        $actor = $this->createAdmin();

        $this->actingAs($actor)
            ->get(route('positions.index', ['search' => 'Supervisor']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Positions/Index')
                ->has('positions.data', 1)
                ->where('positions.data.0.name', 'Supervisor'));

        $this->actingAs($actor)
            ->get(route('positions.index', ['company_id' => $companyB->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Positions/Index')
                ->has('positions.data', 1)
                ->where('positions.data.0.name', 'Manager'));
    }

    public function test_position_can_be_created_updated_and_deleted_when_unused(): void
    {
        $companyA = Company::create(['name' => 'PT Alpha']);
        $companyB = Company::create(['name' => 'PT Beta']);
        $actor = $this->createAdmin();

        $this->actingAs($actor)
            ->post(route('positions.store'), [
                'company_id' => $companyA->id,
                'name' => 'Staff Admin',
                'base_salary' => 5000000,
            ])
            ->assertRedirect(route('positions.index'))
            ->assertSessionHas('success');

        $position = Position::where('name', 'Staff Admin')->firstOrFail();

        // Duplicate name within the same company is rejected
        $this->actingAs($actor)
            ->post(route('positions.store'), [
                'company_id' => $companyA->id,
                'name' => 'Staff Admin',
                'base_salary' => 5500000,
            ])
            ->assertSessionHasErrors('name');

        // Same name in another company is allowed
        $this->actingAs($actor)
            ->post(route('positions.store'), [
                'company_id' => $companyB->id,
                'name' => 'Staff Admin',
                'base_salary' => 5500000,
            ])
            ->assertRedirect(route('positions.index'));

        // Negative salary is rejected
        $this->actingAs($actor)
            ->post(route('positions.store'), [
                'company_id' => $companyA->id,
                'name' => 'Intern',
                'base_salary' => -1000,
            ])
            ->assertSessionHasErrors('base_salary');

        $this->actingAs($actor)
            ->put(route('positions.update', $position), [
                'company_id' => $companyA->id,
                'name' => 'Senior Staff Admin',
                'base_salary' => 6500000,
            ])
            ->assertRedirect(route('positions.index'))
            ->assertSessionHas('success');

        $position->refresh();
        $this->assertSame('Senior Staff Admin', $position->name);
        $this->assertSame('6500000.00', $position->base_salary);

        $this->actingAs($actor)
            ->delete(route('positions.destroy', $position))
            ->assertRedirect(route('positions.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('positions', ['id' => $position->id]);
    }

    public function test_position_assigned_to_employee_cannot_be_deleted(): void
    {
        $company = Company::create(['name' => 'PT Alpha']);
        $position = Position::create([
            'company_id' => $company->id,
            'name' => 'Operator',
            'base_salary' => 4500000,
        ]);

        Employee::create([
            'position_id' => $position->id,
            'name' => 'Andi Pratama',
        ]);

        $actor = $this->createAdmin();

        $this->actingAs($actor)
            ->delete(route('positions.destroy', $position))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('positions', ['id' => $position->id]);
    }
}
