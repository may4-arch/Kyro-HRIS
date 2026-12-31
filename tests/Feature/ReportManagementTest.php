<?php

namespace Tests\Feature;

use App\Models\AssessmentCriterion;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\Employee;
use App\Models\KpiEvaluation;
use App\Models\KpiTarget;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.osf.url', '');
        config()->set('services.osf.key', '');
    }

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
        $this->get(route('reports.index'))->assertRedirect(route('login'));
    }

    public function test_report_permissions_are_enforced(): void
    {
        $outsider = $this->createUserWithPermissions(['dashboard.view']);
        $this->actingAs($outsider)->get(route('reports.index'))->assertForbidden();

        $allowed = $this->createUserWithPermissions(['reports.all']);
        $this->actingAs($allowed)->get(route('reports.index'))->assertOk();
    }

    public function test_report_calculates_assessment_kpi_target_70_30_final_score_and_relative_position_status(): void
    {
        $company = Company::create(['name' => 'PT Alpha']);
        $kasir = Position::create(['company_id' => $company->id, 'name' => 'Kasir']);
        $gudang = Position::create(['company_id' => $company->id, 'name' => 'Staff Gudang']);

        // Kasir criteria: Absen 50% + Penjualan 50%
        AssessmentCriterion::create(['position_id' => $kasir->id, 'name' => 'Absen', 'weight' => 50]);
        AssessmentCriterion::create(['position_id' => $kasir->id, 'name' => 'Penjualan', 'weight' => 50]);

        // Gudang criteria: Absen 100%
        AssessmentCriterion::create(['position_id' => $gudang->id, 'name' => 'Absen', 'weight' => 100]);

        $andi = Employee::create(['position_id' => $kasir->id, 'external_id' => 'PIN001', 'name' => 'Andi Kasir', 'status' => 'active']);
        $budi = Employee::create(['position_id' => $gudang->id, 'external_id' => 'PIN002', 'name' => 'Budi Gudang', 'status' => 'active']);

        // 10 operational days: 2026-12-01 .. 2026-12-10
        // Andi attends 10/10 (95% attendance? No, 100% attendance + 80% penjualan? Let's hit exact 90% assessment & 85% KPI!)
        // Attendance: 10/10 = 100%, Penjualan KPI = 80% -> Assessment = (100*50 + 80*50)/100 = 90.00!
        // KPI targets avg: target1 (penjualan) = 80, target2 (other) = 90 -> KPI Target avg = 85.00!
        // Final Score = (85 * 0.70) + (90 * 0.30) = 59.5 + 27 = 86.50!
        foreach (range(1, 10) as $day) {
            $date = sprintf('2026-12-%02d', $day);
            Attendance::create(['employee_id' => $andi->id, 'date' => $date, 'status' => 'hadir']);

            if ($day <= 2) {
                Attendance::create(['employee_id' => $budi->id, 'date' => $date, 'status' => 'hadir']);
            }
        }

        $actor = $this->createUserWithPermissions(['reports.all']);

        $salesTarget = KpiTarget::create([
            'position_id' => $kasir->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'period_month' => 12,
            'period_year' => 2026,
            'target_name' => 'Target Penjualan',
            'api_source' => 'penjualan_omzet',
            'target_value' => 1000000,
            'created_by' => $actor->id,
        ]);

        $posTarget = KpiTarget::create([
            'position_id' => $kasir->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'period_month' => 12,
            'period_year' => 2026,
            'target_name' => 'Target Transaksi POS',
            'api_source' => 'journal_pos_count',
            'target_value' => 100,
            'created_by' => $actor->id,
        ]);

        KpiEvaluation::create([
            'employee_id' => $andi->id,
            'kpi_target_id' => $salesTarget->id,
            'period_month' => 12,
            'period_year' => 2026,
            'actual_value' => 800000,
            'kpi_score' => 80,
        ]);

        KpiEvaluation::create([
            'employee_id' => $andi->id,
            'kpi_target_id' => $posTarget->id,
            'period_month' => 12,
            'period_year' => 2026,
            'actual_value' => 90,
            'kpi_score' => 90,
        ]);

        $this->actingAs($actor)
            ->get(route('reports.index', ['start_date' => '2026-12-01', 'end_date' => '2026-12-10']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/reportsAll/Index')
                ->where('summary.operational_days', 10)
                ->where('summary.positions_count', 2)
                ->where('summary.employees_count', 2)
                ->has('positions', 2)
                ->where('positions.0.position_name', 'Kasir')
                ->where('positions.0.avg_kpi_score', 86.5)
                ->where('positions.0.status_kpi', 'Sangat Baik')
                ->where('positions.0.employees.0.name', 'Andi Kasir')
                ->where('positions.0.employees.0.assessment_score', 90)
                ->where('positions.0.employees.0.kpi_target_score', 85)
                ->where('positions.0.employees.0.final_score', 86.5)
                ->where('positions.0.employees.0.status_kpi', 'Sangat Baik')
                ->where('positions.0.employees.0.bonus_percent', 10)
                ->where('positions.0.employees.0.bonus_label', 'Bonus 10%')
                ->where('positions.1.position_name', 'Staff Gudang')
                ->where('positions.1.avg_kpi_score', 6)
                ->where('positions.1.status_kpi', 'Tidak Baik')
                ->where('positions.1.employees.0.assessment_score', 20)
                ->where('positions.1.employees.0.kpi_target_score', 0)
                ->where('positions.1.employees.0.final_score', 6)
                ->where('positions.1.employees.0.status_kpi', 'Tidak Baik')
                ->where('positions.1.employees.0.bonus_percent', 0));

        // Position filter preserves relative status computed across all positions
        $this->actingAs($actor)
            ->get(route('reports.index', [
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-10',
                'position_id' => $gudang->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('positions', 1)
                ->where('positions.0.position_name', 'Staff Gudang')
                ->where('positions.0.status_kpi', 'Tidak Baik'));
    }
}
