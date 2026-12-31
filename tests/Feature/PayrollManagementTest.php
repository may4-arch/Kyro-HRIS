<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PayrollManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithPermissions(array $permissions, ?int $companyId = null): User
    {
        $role = Role::create([
            'name' => 'role_'.uniqid(),
            'display_name' => 'Test Role',
            'permissions' => $permissions,
        ]);

        return User::factory()->create([
            'company_id' => $companyId,
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    /**
     * @return array{company: Company, dates: list<string>, employees: array<string, Employee>}
     */
    private function seedPayrollScenario(): array
    {
        $company = Company::create(['name' => 'PT Test Payroll']);
        $dates = ['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05', '2026-12-06'];

        $staffPosition = Position::create([
            'company_id' => $company->id,
            'name' => 'Staff',
            'attendance_penalty' => 5,
            'day_penalty' => 3,
        ]);

        $noPenaltyPosition = Position::create([
            'company_id' => $company->id,
            'name' => 'Direksi',
            'attendance_penalty' => null,
            'day_penalty' => null,
        ]);

        $linkedUser = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'andi@example.com',
        ]);

        $harianNoPenalty = Employee::create([
            'user_id' => $linkedUser->id,
            'position_id' => $staffPosition->id,
            'external_id' => 'PIN001',
            'name' => 'Andi Harian Aman',
            'salary_type' => 'harian',
            'salary_rate' => 100000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'address' => 'Jakarta Selatan',
            'status' => 'active',
        ]);

        $harianPenalty = Employee::create([
            'position_id' => $staffPosition->id,
            'external_id' => 'PIN002',
            'name' => 'Budi Harian Potong',
            'salary_type' => 'harian',
            'salary_rate' => 100000,
            'status' => 'active',
        ]);

        $bulananNoPenalty = Employee::create([
            'position_id' => $staffPosition->id,
            'external_id' => 'PIN003',
            'name' => 'Citra Bulanan Aman',
            'salary_type' => 'bulanan',
            'salary_rate' => 4000000,
            'status' => 'active',
        ]);

        $bulananPenalty = Employee::create([
            'position_id' => $staffPosition->id,
            'external_id' => 'PIN004',
            'name' => 'Dina Bulanan Potong',
            'salary_type' => 'bulanan',
            'salary_rate' => 4000000,
            'status' => 'active',
        ]);

        $noRuleEmployee = Employee::create([
            'position_id' => $noPenaltyPosition->id,
            'external_id' => 'PIN005',
            'name' => 'Eko Tanpa Potongan',
            'salary_type' => 'bulanan',
            'salary_rate' => 5000000,
            'status' => 'active',
        ]);

        // Andi: 5 hadir out of 6 operational days (absence = 1 <= 3) -> 500,000
        foreach (array_slice($dates, 0, 5) as $date) {
            Attendance::create(['employee_id' => $harianNoPenalty->id, 'date' => $date, 'status' => 'hadir']);
        }

        // Budi: 2 hadir out of 6 operational days (absence = 4 > 3) -> 200,000 - 5% = 190,000
        foreach (array_slice($dates, 0, 2) as $date) {
            Attendance::create(['employee_id' => $harianPenalty->id, 'date' => $date, 'status' => 'hadir']);
        }

        // Citra: 3 hadir + 3 izin out of 6 operational days (absence = 3, NOT > 3) -> 4,000,000
        foreach (array_slice($dates, 0, 3) as $date) {
            Attendance::create(['employee_id' => $bulananNoPenalty->id, 'date' => $date, 'status' => 'hadir']);
        }
        foreach (array_slice($dates, 3, 3) as $date) {
            Attendance::create(['employee_id' => $bulananNoPenalty->id, 'date' => $date, 'status' => 'izin']);
        }

        // Dina: 2 hadir out of 6 operational days (absence = 4 > 3) -> 4,000,000 - 5% = 3,800,000
        foreach (array_slice($dates, 0, 2) as $date) {
            Attendance::create(['employee_id' => $bulananPenalty->id, 'date' => $date, 'status' => 'telat']);
        }

        // Eko: 1 hadir out of 6 operational days (absence = 5), but position has no penalty -> 5,000,000
        Attendance::create(['employee_id' => $noRuleEmployee->id, 'date' => $dates[0], 'status' => 'hadir']);

        return [
            'company' => $company,
            'dates' => $dates,
            'employees' => [
                'harian_ok' => $harianNoPenalty,
                'harian_cut' => $harianPenalty,
                'bulanan_ok' => $bulananNoPenalty,
                'bulanan_cut' => $bulananPenalty,
                'no_rule' => $noRuleEmployee,
            ],
        ];
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('payrolls.index'))->assertRedirect(route('login'));
    }

    public function test_harian_and_bulanan_calculation_with_and_without_five_percent_deduction(): void
    {
        $scenario = $this->seedPayrollScenario();
        $actor = $this->createUserWithPermissions(['payrolls.view'], $scenario['company']->id);

        $this->actingAs($actor)
            ->get(route('payrolls.index', ['date_from' => '2026-12-01', 'date_to' => '2026-12-06']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Payroll/index')
                ->where('summary.count', 5)
                ->where('summary.operational_days', 6)
                ->where('summary.date_from', '2026-12-01')
                ->where('summary.date_to', '2026-12-06')
                ->where('summary.total_amount', 13490000)
                ->has('rows', 5)
                ->where('rows.0.employee_name', 'Andi Harian Aman')
                ->where('rows.0.bank_account_number', '1234567890')
                ->where('rows.0.bank_name', 'BCA')
                ->where('rows.0.email', 'andi@example.com')
                ->where('rows.0.address', 'Jakarta Selatan')
                ->where('rows.0.deduction_rate', 0)
                ->where('rows.0.amount', 500000)
                ->where('rows.1.employee_name', 'Budi Harian Potong')
                ->where('rows.1.absence_days', 4)
                ->where('rows.1.deduction_rate', 5)
                ->where('rows.1.amount', 190000)
                ->where('rows.2.employee_name', 'Citra Bulanan Aman')
                ->where('rows.2.absence_days', 3)
                ->where('rows.2.deduction_rate', 0)
                ->where('rows.2.amount', 4000000)
                ->where('rows.3.employee_name', 'Dina Bulanan Potong')
                ->where('rows.3.absence_days', 4)
                ->where('rows.3.deduction_rate', 5)
                ->where('rows.3.amount', 3800000)
                ->where('rows.4.employee_name', 'Eko Tanpa Potongan')
                ->where('rows.4.absence_days', 5)
                ->where('rows.4.deduction_rate', 0)
                ->where('rows.4.amount', 5000000));
    }

    public function test_custom_position_penalty_and_employee_without_position(): void
    {
        $company = Company::create(['name' => 'PT Custom Penalty']);
        $customPosition = Position::create([
            'company_id' => $company->id,
            'name' => 'Sales',
            'attendance_penalty' => 10,
            'day_penalty' => 2,
        ]);

        $sales = Employee::create([
            'position_id' => $customPosition->id,
            'external_id' => 'PIN101',
            'name' => 'Fajar Sales',
            'salary_type' => 'bulanan',
            'salary_rate' => 3000000,
            'status' => 'active',
        ]);

        $noPosition = Employee::create([
            'position_id' => null,
            'external_id' => 'PIN102',
            'name' => 'Gina Tanpa Jabatan',
            'salary_type' => 'bulanan',
            'salary_rate' => 3000000,
            'status' => 'active',
        ]);

        // 5 operational days total
        foreach (['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05'] as $idx => $date) {
            if ($idx < 2) {
                Attendance::create(['employee_id' => $sales->id, 'date' => $date, 'status' => 'hadir']);
            }
            if ($idx === 0) {
                Attendance::create(['employee_id' => $noPosition->id, 'date' => $date, 'status' => 'hadir']);
            } else {
                Attendance::create(['employee_id' => $noPosition->id, 'date' => $date, 'status' => 'alpa']);
            }
        }

        $actor = $this->createUserWithPermissions(['payrolls.view'], $company->id);

        $this->actingAs($actor)
            ->get(route('payrolls.index', ['date_from' => '2026-12-01', 'date_to' => '2026-12-05']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.operational_days', 5)
                ->where('summary.count', 2)
                ->where('summary.total_amount', 5700000)
                ->where('rows.0.employee_name', 'Fajar Sales')
                ->where('rows.0.absence_days', 3)
                ->where('rows.0.deduction_rate', 10)
                ->where('rows.0.amount', 2700000)
                ->where('rows.1.employee_name', 'Gina Tanpa Jabatan')
                ->where('rows.1.absence_days', 4)
                ->where('rows.1.deduction_rate', 0)
                ->where('rows.1.amount', 3000000));
    }

    public function test_payroll_can_be_saved_and_status_updated(): void
    {
        $scenario = $this->seedPayrollScenario();
        $actor = $this->createUserWithPermissions(['payrolls.manage'], $scenario['company']->id);

        $this->actingAs($actor)
            ->post(route('payrolls.store'), [
                'date_from' => '2026-12-01',
                'date_to' => '2026-12-06',
            ])
            ->assertRedirect(route('payrolls.index', [
                'date_from' => '2026-12-01',
                'date_to' => '2026-12-06',
            ]))
            ->assertSessionHas('success');

        $payroll = Payroll::firstOrFail();
        $this->assertSame('draft', $payroll->status);
        $this->assertSame(5, $payroll->total_employees);
        $this->assertSame('13490000.00', $payroll->total_amount);
        $this->assertSame(5, $payroll->details()->count());

        // Re-saving same range updates snapshot without duplicating
        $this->actingAs($actor)
            ->post(route('payrolls.store'), [
                'date_from' => '2026-12-01',
                'date_to' => '2026-12-06',
            ])
            ->assertSessionHas('success');

        $this->assertSame(1, Payroll::count());
        $this->assertSame(5, $payroll->details()->count());

        $this->actingAs($actor)
            ->put(route('payrolls.update', $payroll), ['status' => 'paid'])
            ->assertSessionHas('success');

        $this->assertSame('paid', $payroll->fresh()->status);
    }

    public function test_payroll_permissions_are_enforced(): void
    {
        $company = Company::create(['name' => 'PT Alpha']);
        $payroll = Payroll::create([
            'company_id' => $company->id,
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-06',
            'status' => 'draft',
        ]);

        $viewer = $this->createUserWithPermissions(['payrolls.view'], $company->id);
        $this->actingAs($viewer)->get(route('payrolls.index'))->assertOk();
        $this->actingAs($viewer)->post(route('payrolls.store'), [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-06',
        ])->assertForbidden();
        $this->actingAs($viewer)->put(route('payrolls.update', $payroll), ['status' => 'paid'])->assertForbidden();

        $outsider = $this->createUserWithPermissions(['dashboard.view'], $company->id);
        $this->actingAs($outsider)->get(route('payrolls.index'))->assertForbidden();
    }

    public function test_index_auto_syncs_attendance_before_calculating_payroll(): void
    {
        Cache::flush();
        config()->set('services.osf.attendance_url', 'https://example.test/attendance');
        config()->set('services.osf.key', 'test-api-key');

        $company = Company::create(['name' => 'PT Auto Sync Payroll']);
        $employee = Employee::create([
            'external_id' => 'PIN001',
            'name' => 'Andi Auto',
            'salary_type' => 'harian',
            'salary_rate' => 150000,
            'status' => 'active',
        ]);

        Http::fake([
            'https://example.test/attendance*' => Http::response([
                'status' => 'success',
                'data' => [
                    [
                        'attendance_id' => 1,
                        'nik' => 'PIN001',
                        'attendance_date' => '2026-12-30',
                        'check_in_time' => '2026-12-30 08:00:00',
                        'check_out_time' => '2026-12-30 17:00:00',
                        'attendance_status' => 'SELESAI (TEPAT WAKTU)',
                        'late_minutes' => 0,
                    ],
                    [
                        'attendance_id' => 2,
                        'nik' => 'PIN001',
                        'attendance_date' => '2026-12-31',
                        'check_in_time' => '2026-12-31 08:05:00',
                        'check_out_time' => null,
                        'attendance_status' => 'TEPAT WAKTU',
                        'late_minutes' => 0,
                    ],
                ],
            ]),
        ]);

        $actor = $this->createUserWithPermissions(['payrolls.view'], $company->id);

        $this->actingAs($actor)
            ->get(route('payrolls.index', ['date_from' => '2026-12-30', 'date_to' => '2026-12-31']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.operational_days', 2)
                ->where('rows.0.employee_id', $employee->id)
                ->where('rows.0.work_days', 2)
                ->where('rows.0.amount', 300000));
    }
}
