<?php

namespace Tests\Feature;

use App\Models\AssessmentCriterion;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\Employee;
use App\Models\KpiEvaluation;
use App\Models\KpiTarget;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_renders_cleanly_with_empty_database(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('cards.total_employees', 0)
                ->where('cards.targets_achieved_year', 0)
                ->where('cards.avg_assessment_score', 0)
                ->where('cards.avg_kpi_score', 0)
                ->where('trendSummary.direction', 'stable')
                ->has('kpiTrend', 12)
                ->has('divisionAssessments', 0)
                ->has('employeePerformances', 0));
    }

    public function test_dashboard_computes_cards_monthly_trend_and_division_assessment_ranking(): void
    {
        $user = User::factory()->create();
        $company = Company::create(['name' => 'PT Kyro Test']);

        $kasir = Position::create(['company_id' => $company->id, 'name' => 'Kasir']);
        $gudang = Position::create(['company_id' => $company->id, 'name' => 'Staff Gudang']);

        AssessmentCriterion::create(['position_id' => $kasir->id, 'name' => 'Absen', 'weight' => 100]);
        AssessmentCriterion::create(['position_id' => $gudang->id, 'name' => 'Absen', 'weight' => 100]);

        $andi = Employee::create(['position_id' => $kasir->id, 'external_id' => 'PIN001', 'name' => 'Andi Kasir', 'status' => 'active']);
        $budi = Employee::create(['position_id' => $gudang->id, 'external_id' => 'PIN002', 'name' => 'Budi Gudang', 'status' => 'active']);
        Employee::create(['position_id' => $gudang->id, 'external_id' => 'PIN003', 'name' => 'Citra Resign', 'status' => 'resigned']);

        // 4 operational days in 2026: Andi attends 4/4 (100%), Budi attends 2/4 (50%)
        foreach (['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04'] as $idx => $date) {
            Attendance::create(['employee_id' => $andi->id, 'date' => $date, 'status' => 'hadir']);
            Attendance::create(['employee_id' => $budi->id, 'date' => $date, 'status' => $idx < 2 ? 'hadir' : 'alpa']);
        }

        $novTarget = KpiTarget::create([
            'position_id' => $kasir->id,
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'period_month' => 11,
            'period_year' => 2026,
            'target_name' => 'Target November',
            'api_source' => 'penjualan_omzet',
            'target_value' => 1000,
            'created_by' => $user->id,
        ]);

        $decTarget = KpiTarget::create([
            'position_id' => $kasir->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'period_month' => 12,
            'period_year' => 2026,
            'target_name' => 'Target Desember',
            'api_source' => 'penjualan_omzet',
            'target_value' => 1000,
            'created_by' => $user->id,
        ]);

        // Nov avg = 60.0, Dec avg = 100.0 (achieved!) -> Trend UP (+40.0)
        KpiEvaluation::create([
            'employee_id' => $andi->id,
            'kpi_target_id' => $novTarget->id,
            'period_month' => 11,
            'period_year' => 2026,
            'actual_value' => 600,
            'kpi_score' => 60,
        ]);

        KpiEvaluation::create([
            'employee_id' => $andi->id,
            'kpi_target_id' => $decTarget->id,
            'period_month' => 12,
            'period_year' => 2026,
            'actual_value' => 1200,
            'kpi_score' => 100,
            'achieved_at' => '2026-12-20',
        ]);

        // Andi: kpiTarget=80, assessment=100, final=(80*0.7)+(100*0.3)=86.0
        // Budi: kpiTarget=0, assessment=50, final=(0*0.7)+(50*0.3)=15.0
        // Avg assessment across employees = (100+50)/2 = 75.0
        // Avg KPI across divisions = (86+15)/2 = 50.5
        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('year', 2026)
                ->where('cards.total_employees', 2)
                ->where('cards.total_divisions', 2)
                ->where('cards.all_employees_count', 3)
                ->where('cards.targets_achieved_year', 1)
                ->where('cards.targets_total_evaluations', 2)
                ->where('cards.achievement_rate', 50)
                ->where('cards.avg_assessment_score', 75)
                ->where('cards.avg_kpi_score', 50.5)
                ->where('trendSummary.direction', 'up')
                ->where('trendSummary.previous_label', 'Nov')
                ->where('trendSummary.latest_label', 'Des')
                ->where('trendSummary.delta', 40)
                ->where('kpiTrend.10.avg_score', 60)
                ->where('kpiTrend.11.avg_score', 100)
                ->where('divisionAssessments.0.position_name', 'Kasir')
                ->where('divisionAssessments.0.avg_assessment_score', 100)
                ->where('divisionAssessments.1.position_name', 'Staff Gudang')
                ->where('divisionAssessments.1.avg_assessment_score', 50));

        // Add a downward month check: Dec drops to 40 -> trend down
        KpiEvaluation::where('kpi_target_id', $decTarget->id)->update([
            'actual_value' => 400,
            'kpi_score' => 40,
            'achieved_at' => null,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('cards.targets_achieved_year', 0)
                ->where('trendSummary.direction', 'down')
                ->where('trendSummary.delta', -20));
    }
}
