<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithPermissions(array $permissions): User
    {
        $role = Role::create([
            'name' => 'role_'.uniqid(),
            'display_name' => 'Test Role',
            'permissions' => $permissions,
        ]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Andi Pratama',
            'external_id' => 'EMP-101',
            'contract_type' => 'pkwt',
            'salary_type' => 'bulanan',
            'salary_rate' => 5000000,
            'status' => 'active',
        ], $overrides);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('employees.index'))->assertRedirect(route('login'));
    }

    public function test_index_renders_with_search_and_filters(): void
    {
        $company = Company::create(['name' => 'PT Alpha']);
        $position = Position::create(['company_id' => $company->id, 'name' => 'Operator']);

        Employee::create($this->payload(['name' => 'Budi Santoso', 'external_id' => 'EMP-001', 'position_id' => $position->id]));
        Employee::create($this->payload(['name' => 'Sari Wulandari', 'external_id' => 'EMP-002', 'status' => 'resigned']));

        $actor = $this->createUserWithPermissions(['employees.view']);

        $this->actingAs($actor)
            ->get(route('employees.index', ['search' => 'Budi']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Employee/Index')
                ->has('employees.data', 1)
                ->where('employees.data.0.name', 'Budi Santoso'));

        $this->actingAs($actor)
            ->get(route('employees.index', ['status' => 'resigned']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('employees.data', 1)
                ->where('employees.data.0.name', 'Sari Wulandari'));

        $this->actingAs($actor)
            ->get(route('employees.index', ['position_id' => $position->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('employees.data', 1)
                ->where('employees.data.0.name', 'Budi Santoso'));
    }

    public function test_employee_can_be_created_updated_and_deleted(): void
    {
        $actor = $this->createUserWithPermissions(['employees.manage']);

        $this->actingAs($actor)
            ->post(route('employees.store'), $this->payload())
            ->assertRedirect(route('employees.index'))
            ->assertSessionHas('success');

        $employee = Employee::where('external_id', 'EMP-101')->firstOrFail();

        $this->actingAs($actor)
            ->post(route('employees.store'), $this->payload(['name' => 'Duplikat']))
            ->assertSessionHasErrors('external_id');

        $this->actingAs($actor)
            ->post(route('employees.store'), $this->payload(['external_id' => 'PIN-A01', 'name' => 'Karyawan Non Numerik']))
            ->assertRedirect(route('employees.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('employees', ['external_id' => 'PIN-A01']);

        $this->actingAs($actor)
            ->post(route('employees.store'), $this->payload(['external_id' => 'EMP-102', 'contract_type' => 'freelance']))
            ->assertSessionHasErrors('contract_type');

        $this->actingAs($actor)
            ->post(route('employees.store'), $this->payload(['external_id' => 'EMP-103', 'salary_rate' => -1]))
            ->assertSessionHasErrors('salary_rate');

        $this->actingAs($actor)
            ->put(route('employees.update', $employee), $this->payload([
                'name' => 'Andi Updated',
                'salary_type' => 'harian',
                'salary_rate' => 200000,
                'status' => 'resigned',
            ]))
            ->assertRedirect(route('employees.index'))
            ->assertSessionHas('success');

        $employee->refresh();
        $this->assertSame('Andi Updated', $employee->name);
        $this->assertSame('harian', $employee->salary_type);
        $this->assertSame('resigned', $employee->status);

        $this->actingAs($actor)
            ->delete(route('employees.destroy', $employee))
            ->assertRedirect(route('employees.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
    }

    public function test_user_account_can_only_be_linked_to_one_employee(): void
    {
        $actor = $this->createUserWithPermissions(['employees.manage']);

        Employee::create($this->payload(['external_id' => 'EMP-001', 'user_id' => $actor->id]));

        $this->actingAs($actor)
            ->post(route('employees.store'), $this->payload(['external_id' => 'EMP-002', 'user_id' => $actor->id]))
            ->assertSessionHasErrors('user_id');
    }

    public function test_employee_with_attendance_cannot_be_deleted(): void
    {
        $actor = $this->createUserWithPermissions(['employees.manage']);
        $employee = Employee::create($this->payload());

        Attendance::create([
            'employee_id' => $employee->id,
            'date' => '2026-12-24',
            'status' => 'hadir',
        ]);

        $this->actingAs($actor)
            ->delete(route('employees.destroy', $employee))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('employees', ['id' => $employee->id]);
    }

    public function test_view_only_user_cannot_manage_and_spv_without_permission_is_blocked(): void
    {
        $employee = Employee::create($this->payload());
        $viewer = $this->createUserWithPermissions(['employees.view']);

        $this->actingAs($viewer)->get(route('employees.index'))->assertOk();
        $this->actingAs($viewer)->get(route('employees.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('employees.store'), $this->payload(['external_id' => 'EMP-009']))->assertForbidden();
        $this->actingAs($viewer)->get(route('employees.edit', $employee))->assertForbidden();
        $this->actingAs($viewer)->put(route('employees.update', $employee), $this->payload())->assertForbidden();
        $this->actingAs($viewer)->delete(route('employees.destroy', $employee))->assertForbidden();

        $outsider = $this->createUserWithPermissions(['dashboard.view']);
        $this->actingAs($outsider)->get(route('employees.index'))->assertForbidden();
    }

    public function test_index_auto_syncs_karyawan_safely_and_skips_owners(): void
    {
        Cache::flush();
        config()->set('services.osf.url', 'https://example.test/api');
        config()->set('services.osf.key', 'test-api-key');

        $company = Company::create(['name' => 'PT Alpha']);
        $kasir = Position::create(['company_id' => $company->id, 'name' => 'Kasir']);
        $spv = Position::create(['company_id' => $company->id, 'name' => 'Supervisor']);

        $existing = Employee::create([
            'external_id' => 'PIN001',
            'name' => 'Old Name',
            'phone' => null,
            'position_id' => $spv->id,
            'salary_type' => 'bulanan',
            'salary_rate' => 7500000,
            'status' => 'active',
        ]);

        Http::fake([
            'https://example.test/api/karyawan*' => Http::response([
                'data' => [
                    [
                        'id_karyawan' => '1',
                        'nik' => 'PIN001',
                        'nama_lengkap' => 'New Synced Name',
                        'jabatan' => 'Kasir',
                        'dibayar_perbulan' => 'N',
                        'phone' => '0811111111',
                        'status_karyawan' => 'Aktif',
                    ],
                    [
                        'id_karyawan' => '2',
                        'nik' => 'PIN002',
                        'nama_lengkap' => 'Karyawan Baru',
                        'jabatan' => 'Kasir',
                        'dibayar_perbulan' => 'N',
                        'phone' => '0822222222',
                        'status_karyawan' => 'Aktif',
                    ],
                    [
                        'id_karyawan' => '3',
                        'nik' => 'PIN005',
                        'nama_lengkap' => 'OWNER SATU',
                        'jabatan' => 'Owner 1',
                        'dibayar_perbulan' => 'Y',
                        'status_karyawan' => 'Aktif',
                    ],
                    [
                        'id_karyawan' => '4',
                        'nik' => 'PIN008',
                        'nama_lengkap' => 'BIAYA OPS',
                        'jabatan' => 'OPERATIONAL COST',
                        'dibayar_perbulan' => 'Y',
                        'status_karyawan' => 'Aktif',
                    ],
                ],
                'pagination' => ['total_pages' => 1],
            ]),
        ]);

        $actor = $this->createUserWithPermissions(['employees.view']);

        $this->actingAs($actor)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('employees.data', 2));

        $existing->refresh();
        $this->assertSame('New Synced Name', $existing->name);
        $this->assertSame('0811111111', $existing->phone);
        $this->assertSame($spv->id, $existing->position_id);
        $this->assertSame('bulanan', $existing->salary_type);
        $this->assertSame('7500000.00', $existing->salary_rate);

        $created = Employee::where('external_id', 'PIN002')->firstOrFail();
        $this->assertSame('Karyawan Baru', $created->name);
        $this->assertSame($kasir->id, $created->position_id);
        $this->assertSame('harian', $created->salary_type);

        $this->assertDatabaseMissing('employees', ['external_id' => 'PIN005']);
        $this->assertDatabaseMissing('employees', ['external_id' => 'PIN008']);
    }
}
