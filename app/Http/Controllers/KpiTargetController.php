<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKpiTargetRequest;
use App\Http\Requests\UpdateKpiTargetRequest;
use App\Models\KpiTarget;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class KpiTargetController extends Controller
{
    public function __construct(private ExternalApiController $externalApi) {}

    /**
     * Display KPI targets with automatically synced API evaluation child rows.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $positionId = $request->filled('position_id') ? $request->integer('position_id') : null;
        $allDates = $request->boolean('all_dates');
        $startDate = $allDates ? '' : trim((string) $request->string('start_date'));
        $endDate = $allDates ? '' : trim((string) $request->string('end_date'));

        if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $targets = KpiTarget::query()
            ->with('position:id,name')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('target_name', 'like', "%{$search}%")
                        ->orWhereHas('position', fn ($posQuery) => $posQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($positionId !== null, fn ($query) => $query->where('position_id', $positionId))
            ->when($startDate !== '', fn ($query) => $query->whereDate('end_date', '>=', $startDate))
            ->when($endDate !== '', fn ($query) => $query->whereDate('start_date', '<=', $endDate))
            ->orderByDesc('end_date')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        foreach ($targets->getCollection() as $target) {
            $this->externalApi->syncTargetEvaluations($target);
        }

        $targets->getCollection()->load([
            'evaluations' => fn ($query) => $query
                ->with('employee:id,external_id,name')
                ->orderByDesc('kpi_score')
                ->orderBy('employee_id'),
        ]);

        return Inertia::render('Performance/target/Index', [
            'targets' => $targets,
            'positions' => Position::query()->select('id', 'name')->orderBy('name')->get(),
            'apiSources' => ExternalApiController::analysisSourceOptions(),
            'filters' => [
                'search' => $search,
                'position_id' => $positionId,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'all_dates' => $allDates,
                'today' => now('Asia/Jakarta')->toDateString(),
            ],
        ]);
    }

    /**
     * Show the form for creating a new KPI target.
     */
    public function create(): Response
    {
        return $this->form(null);
    }

    /**
     * Store a newly created KPI target and automatically sync evaluations from the API.
     */
    public function store(StoreKpiTargetRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $start = Carbon::parse($data['start_date']);
        $data['period_month'] = $start->month;
        $data['period_year'] = $start->year;
        $data['created_by'] = $request->user()->id;

        $target = KpiTarget::create($data);

        $this->externalApi->syncTargetEvaluations($target, true);

        return redirect()
            ->route('kpi-targets.index')
            ->with('success', 'Target KPI berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified KPI target.
     */
    public function edit(KpiTarget $kpiTarget): Response
    {
        return $this->form($kpiTarget);
    }

    /**
     * Update the specified KPI target and automatically re-sync evaluations.
     */
    public function update(UpdateKpiTargetRequest $request, KpiTarget $kpiTarget): RedirectResponse
    {
        $data = $request->validated();
        $start = Carbon::parse($data['start_date']);
        $data['period_month'] = $start->month;
        $data['period_year'] = $start->year;

        $kpiTarget->fill($data);
        $shouldClearStale = $kpiTarget->isDirty(['position_id', 'period_month', 'period_year']);
        $kpiTarget->save();

        if ($shouldClearStale) {
            $kpiTarget->evaluations()->delete();
        }

        $this->externalApi->syncTargetEvaluations($kpiTarget, true);

        return redirect()
            ->route('kpi-targets.index')
            ->with('success', 'Target KPI berhasil diperbarui.');
    }

    /**
     * Remove the specified KPI target from storage.
     */
    public function destroy(KpiTarget $kpiTarget): RedirectResponse
    {
        $kpiTarget->delete();

        return redirect()
            ->route('kpi-targets.index')
            ->with('success', 'Target KPI berhasil dihapus.');
    }

    private function form(?KpiTarget $target): Response
    {
        $positions = Position::query()->select('id', 'name')->orderBy('name')->get();
        $positionApiDefaults = [];
        $positionApiSources = [];

        foreach ($positions as $position) {
            $positionApiSources[$position->id] = ExternalApiController::sourcesForPosition($position->name);
            $positionApiDefaults[$position->id] = $positionApiSources[$position->id][0];
        }

        return Inertia::render('Performance/target/Form', [
            'target' => $target,
            'positions' => $positions,
            'apiSources' => ExternalApiController::analysisSourceOptions(),
            'positionApiSources' => $positionApiSources,
            'positionApiDefaults' => $positionApiDefaults,
            'defaultStartDate' => now('Asia/Jakarta')->startOfMonth()->toDateString(),
            'defaultEndDate' => now('Asia/Jakarta')->toDateString(),
        ]);
    }
}
