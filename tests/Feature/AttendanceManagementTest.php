<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AttendanceManagementTest extends TestCase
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

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('attendances.index'))->assertRedirect(route('login'));
    }

    public function test_index_defaults_to_today_and_supports_all_dates(): void
    {
        $today = now('Asia/Jakarta')->toDateString();
        $yesterday = now('Asia/Jakarta')->subDay()->toDateString();

        $empA = Employee::create(['external_id' => 'PIN001', 'name' => 'Andi', 'status' => 'active']);
        $empB = Employee::create(['external_id' => 'PIN002', 'name' => 'Budi', 'status' => 'active']);

        Attendance::create([
            'employee_id' => $empA->id,
            'date' => $today,
            'status' => 'hadir',
        ]);

        Attendance::create([
            'employee_id' => $empB->id,
            'date' => $yesterday,
            'status' => 'izin',
        ]);

        $actor = $this->createUserWithPermissions(['attendances.view']);

        $this->actingAs($actor)
            ->get(route('attendances.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Attendance/Index')
                ->has('attendances.data', 1)
                ->where('attendances.data.0.date', $today)
                ->where('filters.date_from', $today)
                ->where('filters.date_to', $today)
                ->where('filters.today', $today)
                ->where('filters.all_dates', false));

        $this->actingAs($actor)
            ->get(route('attendances.index', ['all_dates' => 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('attendances.data', 2)
                ->where('filters.date_from', '')
                ->where('filters.date_to', '')
                ->where('filters.all_dates', true));

        $this->actingAs($actor)
            ->get(route('attendances.index', ['date_from' => $today, 'date_to' => $yesterday]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('attendances.data', 2)
                ->where('filters.date_from', $yesterday)
                ->where('filters.date_to', $today));
    }

    public function test_index_renders_with_filters(): void
    {
        $empA = Employee::create(['external_id' => 'PIN001', 'name' => 'Andi', 'status' => 'active']);
        $empB = Employee::create(['external_id' => 'PIN002', 'name' => 'Budi', 'status' => 'active']);

        Attendance::create([
            'employee_id' => $empA->id,
            'date' => '2026-12-20',
            'clock_in' => '2026-12-20 08:00:00',
            'clock_out' => '2026-12-20 17:00:00',
            'status' => 'hadir',
        ]);

        Attendance::create([
            'employee_id' => $empB->id,
            'date' => '2026-12-24',
            'status' => 'izin',
            'note' => 'Urusan keluarga',
        ]);

        $actor = $this->createUserWithPermissions(['attendances.view']);

        $this->actingAs($actor)
            ->get(route('attendances.index', ['search' => 'Budi', 'all_dates' => 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Attendance/Index')
                ->has('attendances.data', 1)
                ->where('attendances.data.0.status', 'izin'));

        $this->actingAs($actor)
            ->get(route('attendances.index', ['status' => 'hadir', 'all_dates' => 1]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('attendances.data', 1)
                ->where('attendances.data.0.employee.name', 'Andi'));

        $this->actingAs($actor)
            ->get(route('attendances.index', ['employee_id' => $empB->id, 'all_dates' => 1]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('attendances.data', 1)
                ->where('attendances.data.0.employee.name', 'Budi'));

        $this->actingAs($actor)
            ->get(route('attendances.index', ['date_from' => '2026-12-22', 'date_to' => '2026-12-25']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('attendances.data', 1)
                ->where('attendances.data.0.date', '2026-12-24'));
    }

    public function test_attendance_crud_and_unique_date_validation(): void
    {
        $employee = Employee::create(['external_id' => 'PIN001', 'name' => 'Andi', 'status' => 'active']);
        $actor = $this->createUserWithPermissions(['attendances.manage']);

        $this->actingAs($actor)
            ->post(route('attendances.store'), [
                'employee_id' => $employee->id,
                'date' => '2026-12-24',
                'clock_in' => '08:05',
                'clock_out' => '17:10',
                'status' => 'hadir',
                'note' => 'Manual',
            ])
            ->assertRedirect(route('attendances.index'))
            ->assertSessionHas('success');

        $attendance = Attendance::firstOrFail();
        $this->assertSame('2026-12-24 08:05:00', $attendance->clock_in->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-24 17:10:00', $attendance->clock_out->format('Y-m-d H:i:s'));

        // Duplicate (employee_id, date) rejected
        $this->actingAs($actor)
            ->post(route('attendances.store'), [
                'employee_id' => $employee->id,
                'date' => '2026-12-24',
                'status' => 'hadir',
            ])
            ->assertSessionHasErrors('date');

        $this->actingAs($actor)
            ->put(route('attendances.update', $attendance), [
                'employee_id' => $employee->id,
                'date' => '2026-12-24',
                'clock_in' => '08:30',
                'clock_out' => '17:00',
                'status' => 'telat',
                'note' => 'Koreksi jam',
            ])
            ->assertRedirect(route('attendances.index'))
            ->assertSessionHas('success');

        $attendance->refresh();
        $this->assertSame('telat', $attendance->status);
        $this->assertSame('Koreksi jam', $attendance->note);
        $this->assertSame('2026-12-24 08:30:00', $attendance->clock_in->format('Y-m-d H:i:s'));

        $this->actingAs($actor)
            ->delete(route('attendances.destroy', $attendance))
            ->assertRedirect(route('attendances.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('attendances', ['id' => $attendance->id]);
    }

    public function test_attendance_permissions_are_enforced(): void
    {
        $employee = Employee::create(['external_id' => 'PIN001', 'name' => 'Andi', 'status' => 'active']);
        $attendance = Attendance::create(['employee_id' => $employee->id, 'date' => '2026-12-24', 'status' => 'hadir']);

        $viewer = $this->createUserWithPermissions(['attendances.view']);
        $this->actingAs($viewer)->get(route('attendances.index'))->assertOk();
        $this->actingAs($viewer)->get(route('attendances.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('attendances.store'), [
            'employee_id' => $employee->id,
            'date' => '2026-12-25',
            'status' => 'hadir',
        ])->assertForbidden();
        $this->actingAs($viewer)->get(route('attendances.edit', $attendance))->assertForbidden();
        $this->actingAs($viewer)->put(route('attendances.update', $attendance), [
            'employee_id' => $employee->id,
            'date' => '2026-12-24',
            'status' => 'izin',
        ])->assertForbidden();
        $this->actingAs($viewer)->delete(route('attendances.destroy', $attendance))->assertForbidden();

        $outsider = $this->createUserWithPermissions(['dashboard.view']);
        $this->actingAs($outsider)->get(route('attendances.index'))->assertForbidden();
    }
}
