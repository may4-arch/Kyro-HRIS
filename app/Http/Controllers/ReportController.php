<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\KpiEvaluation;
use App\Models\KpiTarget;
use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public const float KPI_WEIGHT = 0.70;

    public const float ASSESSMENT_WEIGHT = 0.30;

    public function __construct(private ExternalApiController $externalApi) {}

    /**
     * Display the combined KPI & Assessment report grouped by position.
     */
    public function index(Request $request): Response
    {
        $today = now('Asia/Jakarta')->toDateString();
        $monthStart = now('Asia/Jakarta')->startOfMonth()->toDateString();

        $startDate = trim((string) $request->string('start_date')) ?: $monthStart;
        $endDate = trim((string) $request->string('end_date')) ?: $today;

        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $this->externalApi->syncEmployees();
        $this->externalApi->syncAttendances($startDate, $endDate);

        $search = trim((string) $request->string('search'));
        $positionId = $request->filled('position_id') ? $request->integer('position_id') : null;

        $operationalDays = (int) Attendance::query()
            ->whereBetween('date', [$startDate, $endDate])
            ->selectRaw('COUNT(DISTINCT date) as total')
            ->value('total');

        $workDaysByEmployee = Attendance::query()
            ->whereBetween('date', [$startDate, $endDate])
            ->whereIn('status', ['hadir', 'telat'])
            ->selectRaw('employee_id, COUNT(DISTINCT date) as work_days')
            ->groupBy('employee_id')
            ->pluck('work_days', 'employee_id');

        $targets = KpiTarget::query()
            ->with('position:id,name')
            ->whereDate('end_date', '>=', $startDate)
            ->whereDate('start_date', '<=', $endDate)
            ->get();

        foreach ($targets as $target) {
            $this->externalApi->syncTargetEvaluations($target);
        }

        $evaluationsByEmployee = KpiEvaluation::query()
            ->with('kpiTarget:id,position_id,target_name,api_source,start_date,end_date')
            ->whereIn('kpi_target_id', $targets->pluck('id'))
            ->get()
            ->groupBy('employee_id');

        $allPositions = Position::query()
            ->with([
                'assessmentCriteria' => fn ($query) => $query->orderBy('id'),
                'employees' => fn ($query) => $query->where('status', 'active')->orderBy('name'),
            ])
            ->orderBy('name')
            ->get();

        $reportRows = [];

        foreach ($allPositions as $position) {
            $employeeRows = [];

            foreach ($position->employees as $employee) {
                /** @var Collection<int, KpiEvaluation> $empEvaluations */
                $empEvaluations = $evaluationsByEmployee->get($employee->id, collect());

                $kpiTargetScore = $empEvaluations->isNotEmpty()
                    ? round((float) $empEvaluations->avg(fn (KpiEvaluation $ev): float => (float) $ev->kpi_score), 2)
                    : 0.0;

                $workDays = (int) ($workDaysByEmployee->get($employee->id) ?? 0);
                $attendanceScore = $operationalDays > 0
                    ? min(100.0, round(($workDays / $operationalDays) * 100, 2))
                    : 0.0;

                $assessmentScore = self::calculateAssessmentScore(
                    $position->assessmentCriteria,
                    $attendanceScore,
                    $kpiTargetScore,
                    $empEvaluations,
                );

                // Weighted final score formula: (Skor KPI × 0.70) + (Skor Assessment × 0.30)
                $finalScore = round(
                    ($kpiTargetScore * self::KPI_WEIGHT) + ($assessmentScore * self::ASSESSMENT_WEIGHT),
                    2,
                );

                $bonus = $this->resolveBonus($finalScore);

                $employeeRows[] = [
                    'employee_id' => $employee->id,
                    'external_id' => $employee->external_id,
                    'name' => $employee->name,
                    'assessment_score' => $assessmentScore,
                    'kpi_target_score' => $kpiTargetScore,
                    'final_score' => $finalScore,
                    'status_kpi' => $this->statusFromScore($finalScore),
                    'bonus_percent' => $bonus['percent'],
                    'bonus_label' => $bonus['label'],
                    'work_days' => $workDays,
                    'operational_days' => $operationalDays,
                ];
            }

            usort($employeeRows, fn (array $a, array $b): int => $b['final_score'] <=> $a['final_score']);

            $avgKpiScore = $employeeRows !== []
                ? round(array_sum(array_column($employeeRows, 'final_score')) / count($employeeRows), 2)
                : 0.0;

            $reportRows[] = [
                'position_id' => $position->id,
                'position_name' => $position->name,
                'avg_kpi_score' => $avgKpiScore,
                'status_kpi' => '',
                'employees_count' => count($employeeRows),
                'employees' => $employeeRows,
            ];
        }

        // Assign relative Position Status KPI by comparing all positions that have employees
        $populatedScores = array_column(
            array_filter($reportRows, fn (array $row): bool => $row['employees_count'] > 0),
            'avg_kpi_score',
        );
        $minScore = $populatedScores !== [] ? min($populatedScores) : 0.0;
        $maxScore = $populatedScores !== [] ? max($populatedScores) : 0.0;

        foreach ($reportRows as &$row) {
            if ($row['employees_count'] === 0) {
                $row['status_kpi'] = 'Tidak Ada Data';
            } elseif (count($populatedScores) > 1 && $maxScore > $minScore) {
                $ratio = ($row['avg_kpi_score'] - $minScore) / ($maxScore - $minScore);
                $row['status_kpi'] = match (true) {
                    $ratio >= 0.75 => 'Sangat Baik',
                    $ratio >= 0.50 => 'Baik',
                    $ratio >= 0.25 => 'Kurang Baik',
                    default => 'Tidak Baik',
                };
            } else {
                $row['status_kpi'] = $this->statusFromScore($row['avg_kpi_score']);
            }
        }
        unset($row);

        usort($reportRows, fn (array $a, array $b): int => $b['avg_kpi_score'] <=> $a['avg_kpi_score']);

        // Apply optional view filters after relative status calculation so comparisons stay accurate
        $filteredRows = array_values(array_filter(array_map(function (array $row) use ($positionId, $search): ?array {
            if ($positionId !== null && $row['position_id'] !== $positionId) {
                return null;
            }

            if ($search !== '') {
                $needle = strtolower($search);
                $positionMatches = str_contains(strtolower($row['position_name']), $needle);

                if (! $positionMatches) {
                    $matchedEmployees = array_values(array_filter(
                        $row['employees'],
                        fn (array $emp): bool => str_contains(strtolower($emp['name']), $needle)
                            || str_contains(strtolower((string) $emp['external_id']), $needle),
                    ));

                    if ($matchedEmployees === []) {
                        return null;
                    }

                    $row['employees'] = $matchedEmployees;
                }
            }

            return $row;
        }, $reportRows)));

        $totalEmployees = array_sum(array_map(fn (array $row): int => count($row['employees']), $filteredRows));
        $allFinalScores = [];

        foreach ($filteredRows as $row) {
            foreach ($row['employees'] as $emp) {
                $allFinalScores[] = $emp['final_score'];
            }
        }

        $overallAvg = $allFinalScores !== []
            ? round(array_sum($allFinalScores) / count($allFinalScores), 2)
            : 0.0;

        return Inertia::render('Reports/reportsAll/Index', [
            'positions' => $filteredRows,
            'positionOptions' => $allPositions->map(fn (Position $p): array => [
                'id' => $p->id,
                'name' => $p->name,
            ])->values(),
            'summary' => [
                'positions_count' => count($filteredRows),
                'employees_count' => $totalEmployees,
                'overall_avg' => $overallAvg,
                'operational_days' => $operationalDays,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'filters' => [
                'search' => $search,
                'position_id' => $positionId,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'today' => $today,
            ],
        ]);
    }

    /**
     * @param  Collection<int, mixed>  $criteria
     * @param  Collection<int, KpiEvaluation>  $evaluations
     */
    public static function calculateAssessmentScore(Collection $criteria, float $attendanceScore, float $kpiTargetScore, Collection $evaluations): float
    {
        if ($criteria->isEmpty()) {
            return $attendanceScore;
        }

        $weightedSum = 0.0;
        $totalWeight = 0.0;

        foreach ($criteria as $criterion) {
            $weight = (float) $criterion->weight;

            if ($weight <= 0) {
                continue;
            }

            $score = self::scoreForCriterion((string) $criterion->name, $attendanceScore, $kpiTargetScore, $evaluations);
            $weightedSum += $score * $weight;
            $totalWeight += $weight;
        }

        if ($totalWeight <= 0) {
            return $attendanceScore;
        }

        return round($weightedSum / $totalWeight, 2);
    }

    /**
     * @param  Collection<int, KpiEvaluation>  $evaluations
     */
    public static function scoreForCriterion(string $name, float $attendanceScore, float $kpiTargetScore, Collection $evaluations): float
    {
        $lower = strtolower(trim($name));

        if (str_contains($lower, 'absen') || str_contains($lower, 'hadir') || str_contains($lower, 'kehadiran') || str_contains($lower, 'disiplin')) {
            return $attendanceScore;
        }

        $keywords = match (true) {
            str_contains($lower, 'penjualan'), str_contains($lower, 'omzet') => ['penjualan'],
            str_contains($lower, 'pembelian'), str_contains($lower, 'invoice terima') => ['pembelian'],
            str_contains($lower, 'invoice'), str_contains($lower, 'closing') => ['penjualan_transaksi', 'penjualan_lunas', 'pembelian_invoice', 'sales_quotation'],
            str_contains($lower, 'transfer'), str_contains($lower, 'gudang') => ['transfer_barang'],
            str_contains($lower, 'dokumen'), str_contains($lower, 'pr'), str_contains($lower, 'requisition') => ['purchase_requisition'],
            str_contains($lower, 'journal'), str_contains($lower, 'pos') => ['journal_pos'],
            str_contains($lower, 'quotation'), str_contains($lower, 'sq') => ['sales_quotation'],
            default => [],
        };

        if ($keywords !== [] && $evaluations->isNotEmpty()) {
            $matched = $evaluations->filter(function (KpiEvaluation $ev) use ($keywords): bool {
                $source = strtolower((string) $ev->kpiTarget?->api_source);
                $targetName = strtolower((string) $ev->kpiTarget?->target_name);

                foreach ($keywords as $keyword) {
                    if (str_contains($source, $keyword) || str_contains($targetName, $keyword)) {
                        return true;
                    }
                }

                return false;
            });

            if ($matched->isNotEmpty()) {
                return round((float) $matched->avg(fn (KpiEvaluation $ev): float => (float) $ev->kpi_score), 2);
            }
        }

        return $kpiTargetScore;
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

    /**
     * @return array{percent: int, label: string}
     */
    private function resolveBonus(float $finalScore): array
    {
        return match (true) {
            $finalScore >= 85 => ['percent' => 10, 'label' => 'Bonus 10%'],
            $finalScore >= 70 => ['percent' => 5, 'label' => 'Bonus 5%'],
            $finalScore >= 50 => ['percent' => 2, 'label' => 'Bonus 2%'],
            default => ['percent' => 0, 'label' => 'Tidak Direkomendasikan'],
        };
    }
}
