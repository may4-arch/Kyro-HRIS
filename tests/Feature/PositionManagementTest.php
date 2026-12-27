<?php

namespace Tests\Feature;

use App\Models\AssessmentCriterion;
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
        ]);

        Position::create([
            'company_id' => $companyB->id,
            'name' => 'Manager',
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
                'attendance_penalty' => 5,
                'day_penalty' => 3,
            ])
            ->assertRedirect(route('positions.index'))
            ->assertSessionHas('success');

        $position = Position::where('name', 'Staff Admin')->where('company_id', $companyA->id)->firstOrFail();
        $this->assertSame('5.00', $position->attendance_penalty);
        $this->assertSame(3, $position->day_penalty);

        // Duplicate name within the same company is rejected
        $this->actingAs($actor)
            ->post(route('positions.store'), [
                'company_id' => $companyA->id,
                'name' => 'Staff Admin',
            ])
            ->assertSessionHasErrors('name');

        // Same name in another company without penalties is allowed and stores null
        $this->actingAs($actor)
            ->post(route('positions.store'), [
                'company_id' => $companyB->id,
                'name' => 'Staff Admin',
            ])
            ->assertRedirect(route('positions.index'));

        $otherPosition = Position::where('name', 'Staff Admin')->where('company_id', $companyB->id)->firstOrFail();
        $this->assertNull($otherPosition->attendance_penalty);
        $this->assertNull($otherPosition->day_penalty);

        // Paired penalty validation: both required if either is provided
        $this->actingAs($actor)
            ->post(route('positions.store'), [
                'company_id' => $companyA->id,
                'name' => 'Intern',
                'attendance_penalty' => 5,
            ])
            ->assertSessionHasErrors('day_penalty');

        $this->actingAs($actor)
            ->post(route('positions.store'), [
                'company_id' => $companyA->id,
                'name' => 'Intern',
                'day_penalty' => 3,
            ])
            ->assertSessionHasErrors('attendance_penalty');

        // Out-of-range penalty values are rejected
        $this->actingAs($actor)
            ->post(route('positions.store'), [
                'company_id' => $companyA->id,
                'name' => 'Intern',
                'attendance_penalty' => -1,
                'day_penalty' => 3,
            ])
            ->assertSessionHasErrors('attendance_penalty');

        $this->actingAs($actor)
            ->post(route('positions.store'), [
                'company_id' => $companyA->id,
                'name' => 'Intern',
                'attendance_penalty' => 105,
                'day_penalty' => 3,
            ])
            ->assertSessionHasErrors('attendance_penalty');

        $this->actingAs($actor)
            ->post(route('positions.store'), [
                'company_id' => $companyA->id,
                'name' => 'Intern',
                'attendance_penalty' => 5,
                'day_penalty' => 0,
            ])
            ->assertSessionHasErrors('day_penalty');

        $this->actingAs($actor)
            ->put(route('positions.update', $position), [
                'company_id' => $companyA->id,
                'name' => 'Senior Staff Admin',
                'attendance_penalty' => 7.5,
                'day_penalty' => 4,
            ])
            ->assertRedirect(route('positions.index'))
            ->assertSessionHas('success');

        $position->refresh();
        $this->assertSame('Senior Staff Admin', $position->name);
        $this->assertSame('7.50', $position->attendance_penalty);
        $this->assertSame(4, $position->day_penalty);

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

    public function test_index_renders_assessment_criteria_tab_with_search_and_position_filter(): void
    {
        $company = Company::create(['name' => 'PT Alpha']);
        $posA = Position::create(['company_id' => $company->id, 'name' => 'Sales']);
        $posB = Position::create(['company_id' => $company->id, 'name' => 'Admin']);

        AssessmentCriterion::create(['position_id' => $posA->id, 'name' => 'Target Omzet', 'weight' => 60]);
        AssessmentCriterion::create(['position_id' => $posB->id, 'name' => 'Ketelitian Laporan', 'weight' => 50]);

        $actor = $this->createAdmin();

        $this->actingAs($actor)
            ->get(route('positions.index', ['tab' => 'criteria', 'search' => 'Omzet']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Positions/Index')
                ->where('filters.tab', 'criteria')
                ->has('criteria.data', 1)
                ->where('criteria.data.0.name', 'Target Omzet'));

        $this->actingAs($actor)
            ->get(route('positions.index', ['tab' => 'criteria', 'position_id' => $posB->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.tab', 'criteria')
                ->has('criteria.data', 1)
                ->where('criteria.data.0.name', 'Ketelitian Laporan'));
    }

    public function test_assessment_criterion_crud_and_weight_cap_validation(): void
    {
        $company = Company::create(['name' => 'PT Alpha']);
        $posA = Position::create(['company_id' => $company->id, 'name' => 'Sales']);
        $posB = Position::create(['company_id' => $company->id, 'name' => 'Admin']);
        $actor = $this->createAdmin();

        $this->actingAs($actor)
            ->post(route('positions.criteria.store'), [
                'position_id' => $posA->id,
                'name' => 'Kedisiplinan',
                'weight' => 60,
            ])
            ->assertRedirect(route('positions.index', ['tab' => 'criteria']))
            ->assertSessionHas('success');

        $criterion = AssessmentCriterion::where('name', 'Kedisiplinan')->firstOrFail();

        // Duplicate name within the same position is rejected
        $this->actingAs($actor)
            ->post(route('positions.criteria.store'), [
                'position_id' => $posA->id,
                'name' => 'Kedisiplinan',
                'weight' => 20,
            ])
            ->assertSessionHasErrors('name');

        // Same name in a different position is allowed
        $this->actingAs($actor)
            ->post(route('positions.criteria.store'), [
                'position_id' => $posB->id,
                'name' => 'Kedisiplinan',
                'weight' => 40,
            ])
            ->assertRedirect(route('positions.index', ['tab' => 'criteria']));

        // Weight exceeding 100% total for position A is rejected
        $this->actingAs($actor)
            ->post(route('positions.criteria.store'), [
                'position_id' => $posA->id,
                'name' => 'Target Penjualan',
                'weight' => 50,
            ])
            ->assertSessionHasErrors('weight');

        // Exact 100% total is allowed
        $this->actingAs($actor)
            ->post(route('positions.criteria.store'), [
                'position_id' => $posA->id,
                'name' => 'Target Penjualan',
                'weight' => 40,
            ])
            ->assertRedirect(route('positions.index', ['tab' => 'criteria']));

        // Updating own criterion within 100% succeeds, over 100% fails
        $this->actingAs($actor)
            ->put(route('positions.criteria.update', $criterion), [
                'position_id' => $posA->id,
                'name' => 'Kedisiplinan Kerja',
                'weight' => 60,
            ])
            ->assertRedirect(route('positions.index', ['tab' => 'criteria']))
            ->assertSessionHas('success');

        $this->actingAs($actor)
            ->put(route('positions.criteria.update', $criterion), [
                'position_id' => $posA->id,
                'name' => 'Kedisiplinan Kerja',
                'weight' => 65,
            ])
            ->assertSessionHasErrors('weight');

        $this->assertSame('Kedisiplinan Kerja', $criterion->fresh()->name);

        $this->actingAs($actor)
            ->delete(route('positions.criteria.destroy', $criterion))
            ->assertRedirect(route('positions.index', ['tab' => 'criteria']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('assessment_criteria', ['id' => $criterion->id]);
    }

    public function test_view_only_user_cannot_manage_assessment_criteria(): void
    {
        $company = Company::create(['name' => 'PT Alpha']);
        $position = Position::create(['company_id' => $company->id, 'name' => 'Operator']);
        $criterion = AssessmentCriterion::create(['position_id' => $position->id, 'name' => 'Kerapian', 'weight' => 25]);

        $viewerRole = Role::create([
            'name' => 'viewer_criteria',
            'display_name' => 'Viewer',
            'permissions' => ['positions.view'],
        ]);

        $viewer = User::factory()->create(['role_id' => $viewerRole->id, 'is_active' => true]);

        $this->actingAs($viewer)->get(route('positions.index', ['tab' => 'criteria']))->assertOk();
        $this->actingAs($viewer)->get(route('positions.criteria.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('positions.criteria.store'), [
            'position_id' => $position->id,
            'name' => 'Baru',
            'weight' => 10,
        ])->assertForbidden();
        $this->actingAs($viewer)->get(route('positions.criteria.edit', $criterion))->assertForbidden();
        $this->actingAs($viewer)->put(route('positions.criteria.update', $criterion), [
            'position_id' => $position->id,
            'name' => 'Ubah',
            'weight' => 10,
        ])->assertForbidden();
        $this->actingAs($viewer)->delete(route('positions.criteria.destroy', $criterion))->assertForbidden();
    }
}
