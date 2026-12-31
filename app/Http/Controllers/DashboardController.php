<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\KpiEvaluation;
use App\Models\KpiTarget;
use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const array MONTH_LABELS = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    public function __construct(private ExternalApiController $externalApi) {}

    /**
     * Display the executive KPI & assessment dashboard.
     */
    public function index(Request $request): Response
    {
        $currentYear = now('Asia/Jakarta')->year;
        $requestedYear = $request->integer('year', $currentYear);
        $year = ($requestedYear >= 2020 && $requestedYear <= $currentYear + 1)
            ? $requestedYear
            : $currentYear;

        $yearStart = "{$year}-01-01";
        $yearEnd = "{$year}-12-31";

        $this->externalApi->syncEmployees();
        $this->externalApi->syncAttendances($yearStart, $yearEnd);

        $targets = KpiTarget::query()
            ->with('position:id,name')
            ->where(function ($query) use ($year, $yearStart, $yearEnd): void {
                $query->where('period_year', $year)
                    ->orWhere(function ($subQuery) use ($yearStart, $yearEnd): void {
                        $subQuery->whereDate('end_date', '>=', $yearStart)
                            ->whereDate('start_date', '<=', $yearEnd);
                    });
            })
            ->get();

        foreach ($targets as $target) {
            $this->externalApi->syncTargetEvaluations($target);
        }

        $attendances = Attendance::query()
            ->whereDate('date', '>=', $yearStart)
            ->whereDate('date', '<=', $yearEnd)
            ->get(['employee_id', 'date', 'status']);

        /** @var array<string, bool> $operationalDates */
        $operationalDates = [];
        /** @var array<int, array<string, bool>> $presentDatesByEmployee */
        $presentDatesByEmployee = [];

        foreach ($attendances as $attendance) {
            $dateKey = $attendance->date->format('Y-m-d');
            $operationalDates[$dateKey] = true;

            if (in_array($attendance->status, ['hadir', 'telat'], true)) {
                $presentDatesByEmployee[$attendance->employee_id][$dateKey] = true;
            }
        }

        $operationalDays = count($operationalDates);

        $evaluations = KpiEvaluation::query()
            ->with('kpiTarget:id,position_id,target_name,api_source,start_date,end_date')
            ->where('period_year', $year)
            ->get();

        $evaluationsByEmployee = $evaluations->groupBy('employee_id');

        $positions = Position::query()
            ->with([
                'assessmentCriteria' => fn ($query) => $query->orderBy('id'),
                'employees' => fn ($query) => $query->where('status', 'active')->orderBy('name'),
            ])
            ->orderBy('name')
            ->get();

        $divisionAssessments = [];
        $employeePerformances = [];
        $allAssessmentScores = [];

        foreach ($positions as $position) {
            $empAssessments = [];
            $empAttendances = [];
            $empKpis = [];

            foreach ($position->employees as $employee) {
                /** @var Collection<int, KpiEvaluation> $empEvaluations */
                $empEvaluations = $evaluationsByEmployee->get($employee->id, collect());

                $kpiTargetScore = $empEvaluations->isNotEmpty()
                    ? round((float) $empEvaluations->avg(fn (KpiEvaluation $ev): float => (float) $ev->kpi_score), 2)
                    : 0.0;

                $workDays = count($presentDatesByEmployee[$employee->id] ?? []);
                $attendanceScore = $operationalDays > 0
                    ? min(100.0, round(($workDays / $operationalDays) * 100, 2))
                    : 0.0;

                $assessmentScore = ReportController::calculateAssessmentScore(
                    $position->assessmentCriteria,
                    $attendanceScore,
                    $kpiTargetScore,
                    $empEvaluations,
                );

                $finalKpiScore = round(
                    ($kpiTargetScore * ReportController::KPI_WEIGHT)
                        + ($assessmentScore * ReportController::ASSESSMENT_WEIGHT),
                    2,
                );

                $empTrend = $this->computeEmployeeTrend($empEvaluations);

                $empAssessments[] = $assessmentScore;
                $empAttendances[] = $attendanceScore;
                $empKpis[] = $finalKpiScore;
                $allAssessmentScores[] = $assessmentScore;

                $employeePerformances[] = [
                    'employee_id' => $employee->id,
                    'external_id' => $employee->external_id,
                    'name' => $employee->name,
                    'position_name' => $position->name,
                    'attendance_score' => $attendanceScore,
                    'assessment_score' => $assessmentScore,
                    'kpi_target_score' => $kpiTargetScore,
                    'final_kpi_score' => $finalKpiScore,
                    'status_kpi' => $this->statusFromScore($finalKpiScore),
                    'delta' => $empTrend['delta'],
                    'direction' => $empTrend['direction'],
                ];
            }

            if ($empAssessments === []) {
                continue;
            }

            $divisionAssessments[] = [
                'position_id' => $position->id,
                'position_name' => $position->name,
                'employees_count' => count($empAssessments),
                'avg_assessment_score' => round(array_sum($empAssessments) / count($empAssessments), 2),
                'avg_attendance_score' => round(array_sum($empAttendances) / count($empAttendances), 2),
                'avg_kpi_score' => round(array_sum($empKpis) / count($empKpis), 2),
            ];
        }

        usort($divisionAssessments, fn (array $a, array $b): int => $b['avg_assessment_score'] <=> $a['avg_assessment_score']);
        usort($employeePerformances, fn (array $a, array $b): int => $b['final_kpi_score'] <=> $a['final_kpi_score']);

        $activeEmployeesCount = count($employeePerformances);
        $allEmployeesCount = Employee::query()->count();
        $totalDivisions = count($divisionAssessments);

        $targetsTotalEvaluations = $evaluations->count();
        $targetsAchievedYear = $evaluations->filter(
            fn (KpiEvaluation $ev): bool => $ev->achieved_at !== null || (float) $ev->kpi_score >= 100.0,
        )->count();
        $achievementRate = $targetsTotalEvaluations > 0
            ? round(($targetsAchievedYear / $targetsTotalEvaluations) * 100, 1)
            : 0.0;

        $avgAssessmentScore = $allAssessmentScores !== []
            ? round(array_sum($allAssessmentScores) / count($allAssessmentScores), 2)
            : 0.0;

        $divisionKpiValues = array_column($divisionAssessments, 'avg_kpi_score');
        $avgKpiScore = $divisionKpiValues !== []
            ? round(array_sum($divisionKpiValues) / count($divisionKpiValues), 2)
            : 0.0;

        $evaluationsByMonth = $evaluations->groupBy('period_month');
        $kpiTrend = [];
        $nonNullMonths = [];

        foreach (self::MONTH_LABELS as $month => $label) {
            /** @var Collection<int, KpiEvaluation> $monthRows */
            $monthRows = $evaluationsByMonth->get($month, collect());
            $hasRows = $monthRows->isNotEmpty();
            $avgScore = $hasRows
                ? round((float) $monthRows->avg(fn (KpiEvaluation $ev): float => (float) $ev->kpi_score), 2)
                : null;

            $entry = [
                'month' => $month,
                'label' => $label,
                'avg_score' => $avgScore,
                'employees_count' => $hasRows ? $monthRows->pluck('employee_id')->unique()->count() : 0,
                'achieved_count' => $hasRows
                    ? $monthRows->filter(fn (KpiEvaluation $ev): bool => $ev->achieved_at !== null || (float) $ev->kpi_score >= 100.0)->count()
                    : 0,
            ];

            $kpiTrend[] = $entry;

            if ($avgScore !== null) {
                $nonNullMonths[] = $entry;
            }
        }

        $trendSummary = $this->buildTrendSummary($nonNullMonths);

        $targetYears = KpiTarget::query()
            ->select('period_year')
            ->distinct()
            ->pluck('period_year')
            ->map(fn ($val): int => (int) $val)
            ->all();
        $availableYears = array_values(array_unique(array_merge([$currentYear, $year], $targetYears)));
        rsort($availableYears);

        return Inertia::render('Dashboard', [
            'year' => $year,
            'availableYears' => $availableYears,
            'cards' => [
                'total_employees' => $activeEmployeesCount,
                'total_divisions' => $totalDivisions,
                'all_employees_count' => $allEmployeesCount,
                'targets_achieved_year' => $targetsAchievedYear,
                'targets_total_evaluations' => $targetsTotalEvaluations,
                'achievement_rate' => $achievementRate,
                'avg_assessment_score' => $avgAssessmentScore,
                'avg_kpi_score' => $avgKpiScore,
                'operational_days' => $operationalDays,
            ],
            'kpiTrend' => $kpiTrend,
            'trendSummary' => $trendSummary,
            'divisionAssessments' => $divisionAssessments,
            'employeePerformances' => $employeePerformances,
        ]);
    }

    /**
     * @param  list<array{month: int, label: string, avg_score: ?float, employees_count: int, achieved_count: int}>  $nonNullMonths
     * @return array{latest_label: ?string, latest_score: float, previous_label: ?string, previous_score: ?float, delta: float, direction: string}
     */
    private function buildTrendSummary(array $nonNullMonths): array
    {
        $count = count($nonNullMonths);

        if ($count === 0) {
            return [
                'latest_label' => null,
                'latest_score' => 0.0,
                'previous_label' => null,
                'previous_score' => null,
                'delta' => 0.0,
                'direction' => 'stable',
            ];
        }

        $latest = $nonNullMonths[$count - 1];
        $previous = $count >= 2 ? $nonNullMonths[$count - 2] : null;
        $latestScore = (float) $latest['avg_score'];
        $previousScore = $previous !== null ? (float) $previous['avg_score'] : null;
        $delta = $previousScore !== null ? round($latestScore - $previousScore, 2) : 0.0;

        $direction = match (true) {
            $delta > 0 => 'up',
            $delta < 0 => 'down',
            default => 'stable',
        };

        return [
            'latest_label' => $latest['label'],
            'latest_score' => $latestScore,
            'previous_label' => $previous['label'] ?? null,
            'previous_score' => $previousScore,
            'delta' => $delta,
            'direction' => $direction,
        ];
    }

    /**
     * @param  Collection<int, KpiEvaluation>  $empEvaluations
     * @return array{delta: float, direction: string}
     */
    private function computeEmployeeTrend(Collection $empEvaluations): array
    {
        $byMonth = $empEvaluations
            ->groupBy('period_month')
            ->sortKeys()
            ->map(fn (Collection $rows): float => round((float) $rows->avg(fn (KpiEvaluation $ev): float => (float) $ev->kpi_score), 2))
            ->values();

        if ($byMonth->count() < 2) {
            return ['delta' => 0.0, 'direction' => 'stable'];
        }

        $delta = round((float) $byMonth->last() - (float) $byMonth->get($byMonth->count() - 2), 2);

        return [
            'delta' => $delta,
            'direction' => match (true) {
                $delta > 0 => 'up',
                $delta < 0 => 'down',
                default => 'stable',
            },
        ];
    }

    private function statusFromScore(float $score): string
    {
        return match (true) {
            $score >= 85 => 'Sangat Baik',
            $score >= 70 => 'Baik',
            $score >= 50 => 'Kurang Baik',
            default => 'Tidak Baik',
        };
    }
}
