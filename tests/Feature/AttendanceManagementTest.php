<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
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

    public function test_attendance_can_be_updated_and_deleted_with_unique_date_validation(): void
    {
        $employee = Employee::create(['external_id' => 'PIN001', 'name' => 'Andi', 'status' => 'active']);
        $actor = $this->createUserWithPermissions(['attendances.manage']);

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'date' => '2026-12-24',
            'clock_in' => '2026-12-24 08:05:00',
            'clock_out' => '2026-12-24 17:10:00',
            'status' => 'hadir',
            'note' => 'Manual',
        ]);

        Attendance::create([
            'employee_id' => $employee->id,
            'date' => '2026-12-25',
            'status' => 'hadir',
        ]);

        $this->actingAs($actor)
            ->get(route('attendances.edit', $attendance))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Attendance/Form')
                ->where('attendance.id', $attendance->id));

        // Updating to a duplicate (employee_id, date) is rejected
        $this->actingAs($actor)
            ->put(route('attendances.update', $attendance), [
                'employee_id' => $employee->id,
                'date' => '2026-12-25',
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

    public function test_index_auto_syncs_attendance_and_preserves_manual_hr_overrides(): void
    {
        Cache::flush();
        config()->set('services.osf.attendance_url', 'https://example.test/attendance');
        config()->set('services.osf.key', 'test-api-key');

        $empA = Employee::create(['external_id' => 'PIN001', 'name' => 'Andi', 'status' => 'active']);
        $empB = Employee::create(['external_id' => 'PIN002', 'name' => 'Budi', 'status' => 'active']);

        Attendance::create([
            'employee_id' => $empB->id,
            'date' => '2026-12-31',
            'status' => 'izin',
            'note' => 'Izin manual HR',
        ]);

        Http::fake([
            'https://example.test/attendance*' => Http::sequence()
                ->push([
                    'status' => 'success',
                    'data' => [
                        [
                            'attendance_id' => 1,
                            'nik' => 'PIN001',
                            'attendance_date' => '2026-12-31',
                            'check_in_time' => '2026-12-31 08:01:00',
                            'check_out_time' => null,
                            'attendance_status' => 'TEPAT WAKTU',
                            'late_minutes' => 0,
                        ],
                        [
                            'attendance_id' => 2,
                            'nik' => 'PIN002',
                            'attendance_date' => '2026-12-31',
                            'check_in_time' => '2026-12-31 08:15:00',
                            'check_out_time' => null,
                            'attendance_status' => 'TERLAMBAT',
                            'late_minutes' => 15,
                        ],
                    ],
                ])
                ->push([
                    'status' => 'success',
                    'data' => [
                        [
                            'attendance_id' => 1,
                            'nik' => 'PIN001',
                            'attendance_date' => '2026-12-31',
                            'check_in_time' => '2026-12-31 08:01:00',
                            'check_out_time' => '2026-12-31 17:30:00',
                            'attendance_status' => 'SELESAI (TERLAMBAT)',
                            'late_minutes' => 10,
                        ],
                    ],
                ]),
        ]);

        $actor = $this->createUserWithPermissions(['attendances.view']);

        $this->actingAs($actor)
            ->get(route('attendances.index', ['date_from' => '2026-12-31', 'date_to' => '2026-12-31']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('attendances.data', 2));

        $empAAtt = Attendance::where('employee_id', $empA->id)->whereDate('date', '2026-12-31')->firstOrFail();
        $this->assertSame('2026-12-31 08:01:00', $empAAtt->clock_in->format('Y-m-d H:i:s'));
        $this->assertNull($empAAtt->clock_out);
        $this->assertSame('hadir', $empAAtt->status);
        $this->assertSame('TEPAT WAKTU', $empAAtt->note);

        $empBAtt = Attendance::where('employee_id', $empB->id)->whereDate('date', '2026-12-31')->firstOrFail();
        $this->assertSame('izin', $empBAtt->status);
        $this->assertSame('Izin manual HR', $empBAtt->note);

        // Once cache expires, clock_out and late note update automatically
        Cache::flush();

        $this->actingAs($actor)
            ->get(route('attendances.index', ['date_from' => '2026-12-31', 'date_to' => '2026-12-31']))
            ->assertOk();

        $empAAtt->refresh();
        $this->assertSame('2026-12-31 17:30:00', $empAAtt->clock_out->format('Y-m-d H:i:s'));
        $this->assertSame('telat', $empAAtt->status);
        $this->assertSame('SELESAI (TERLAMBAT) · Terlambat 10 menit', $empAAtt->note);
    }

    public function test_auto_sync_backfills_absent_active_employees_as_alpa_and_upgrades_on_late_clock_in(): void
    {
        Cache::flush();
        config()->set('services.osf.attendance_url', 'https://example.test/attendance');
        config()->set('services.osf.key', 'test-api-key');

        $present = Employee::create(['external_id' => 'PIN001', 'name' => 'Andi Hadir', 'status' => 'active']);
        $absentThenClockIn = Employee::create(['external_id' => 'PIN002', 'name' => 'Budi Telat', 'status' => 'active']);
        $absentThenCuti = Employee::create(['external_id' => 'PIN003', 'name' => 'Citra Cuti', 'status' => 'active']);
        $resigned = Employee::create(['external_id' => 'PIN004', 'name' => 'Dodi Resign', 'status' => 'resigned']);
        $futureJoin = Employee::create([
            'external_id' => 'PIN005',
            'name' => 'Eka Belum Masuk',
            'join_date' => '2027-01-05',
            'status' => 'active',
        ]);

        Http::fake([
            'https://example.test/attendance*' => Http::sequence()
                ->push([
                    'status' => 'success',
                    'data' => [
                        [
                            'attendance_id' => 1,
                            'nik' => 'PIN001',
                            'attendance_date' => '2026-12-31',
                            'check_in_time' => '2026-12-31 08:00:00',
                            'check_out_time' => null,
                            'attendance_status' => 'TEPAT WAKTU',
                            'late_minutes' => 0,
                        ],
                    ],
                ])
                ->push([
                    'status' => 'success',
                    'data' => [
                        [
                            'attendance_id' => 1,
                            'nik' => 'PIN001',
                            'attendance_date' => '2026-12-31',
                            'check_in_time' => '2026-12-31 08:00:00',
                            'check_out_time' => null,
                            'attendance_status' => 'TEPAT WAKTU',
                            'late_minutes' => 0,
                        ],
                        [
                            'attendance_id' => 2,
                            'nik' => 'PIN002',
                            'attendance_date' => '2026-12-31',
                            'check_in_time' => '2026-12-31 09:05:00',
                            'check_out_time' => null,
                            'attendance_status' => 'TERLAMBAT',
                            'late_minutes' => 65,
                        ],
                        [
                            'attendance_id' => 3,
                            'nik' => 'PIN003',
                            'attendance_date' => '2026-12-31',
                            'check_in_time' => '2026-12-31 10:00:00',
                            'check_out_time' => null,
                            'attendance_status' => 'TEPAT WAKTU',
                            'late_minutes' => 0,
                        ],
                    ],
                ]),
        ]);

        $actor = $this->createUserWithPermissions(['attendances.view', 'attendances.manage']);

        $this->actingAs($actor)
            ->get(route('attendances.index', ['date_from' => '2026-12-31', 'date_to' => '2026-12-31']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('attendances.data', 3));

        $budiAtt = Attendance::where('employee_id', $absentThenClockIn->id)->whereDate('date', '2026-12-31')->firstOrFail();
        $this->assertNull($budiAtt->clock_in);
        $this->assertNull($budiAtt->clock_out);
        $this->assertSame('alpa', $budiAtt->status);
        $this->assertSame('Tidak hadir (Auto)', $budiAtt->note);

        $citraAtt = Attendance::where('employee_id', $absentThenCuti->id)->whereDate('date', '2026-12-31')->firstOrFail();
        $this->assertSame('alpa', $citraAtt->status);

        $this->assertDatabaseMissing('attendances', ['employee_id' => $resigned->id]);
        $this->assertDatabaseMissing('attendances', ['employee_id' => $futureJoin->id]);

        // HR edits Citra from alpa to cuti
        $this->actingAs($actor)
            ->put(route('attendances.update', $citraAtt), [
                'employee_id' => $absentThenCuti->id,
                'date' => '2026-12-31',
                'status' => 'cuti',
                'note' => 'Cuti tahunan',
            ])
            ->assertRedirect(route('attendances.index'));

        // Next sync upgrades Budi from alpa to telat, while keeping Citra as cuti
        Cache::flush();

        $this->actingAs($actor)
            ->get(route('attendances.index', ['date_from' => '2026-12-31', 'date_to' => '2026-12-31']))
            ->assertOk();

        $budiAtt->refresh();
        $this->assertSame('2026-12-31 09:05:00', $budiAtt->clock_in->format('Y-m-d H:i:s'));
        $this->assertSame('telat', $budiAtt->status);
        $this->assertSame('TERLAMBAT · Terlambat 65 menit', $budiAtt->note);

        $citraAtt->refresh();
        $this->assertSame('cuti', $citraAtt->status);
        $this->assertSame('Cuti tahunan', $citraAtt->note);
    }
}
