<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePositionRequest;
use App\Http\Requests\UpdatePositionRequest;
use App\Models\AssessmentCriterion;
use App\Models\Company;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PositionController extends Controller
{
    /**
     * Display a listing of positions and assessment criteria.
     */
    public function index(Request $request): Response
    {
        $tab = $request->string('tab')->toString() === 'criteria' ? 'criteria' : 'positions';
        $search = trim((string) $request->string('search'));
        $companyId = $request->filled('company_id') ? $request->integer('company_id') : null;
        $positionId = $request->filled('position_id') ? $request->integer('position_id') : null;

        $positions = Position::query()
            ->with('company:id,name')
            ->withCount('employees')
            ->when($tab === 'positions' && $search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhereHas('company', fn ($companyQuery) => $companyQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($tab === 'positions' && $companyId !== null, fn ($query) => $query->where('company_id', $companyId))
            ->orderBy('id')
            ->paginate(10, ['*'], 'positions_page')
            ->withQueryString();

        $criteria = AssessmentCriterion::query()
            ->with('position:id,name')
            ->when($tab === 'criteria' && $search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhereHas('position', fn ($positionQuery) => $positionQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($tab === 'criteria' && $positionId !== null, fn ($query) => $query->where('position_id', $positionId))
            ->orderBy('position_id')
            ->orderBy('id')
            ->paginate(10, ['*'], 'criteria_page')
            ->withQueryString();

        return Inertia::render('Positions/Index', [
            'positions' => $positions,
            'criteria' => $criteria,
            'companies' => Company::query()->select('id', 'name')->orderBy('name')->get(),
            'allPositions' => Position::query()->select('id', 'name')->orderBy('name')->get(),
            'filters' => [
                'tab' => $tab,
                'search' => $search,
                'company_id' => $companyId,
                'position_id' => $positionId,
            ],
        ]);
    }

    /**
     * Show the form for creating a new position.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('Positions/Form', [
            'mode' => 'position',
            'position' => null,
            'companies' => Company::query()->select('id', 'name')->orderBy('name')->get(),
            'defaultCompanyId' => $request->user()?->company_id ?? Company::query()->orderBy('id')->value('id'),
        ]);
    }

    /**
     * Store a newly created position in storage.
     */
    public function store(StorePositionRequest $request): RedirectResponse
    {
        Position::create($request->validated());

        return redirect()
            ->route('positions.index')
            ->with('success', 'Jabatan berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified position.
     */
    public function edit(Position $position): Response
    {
        return Inertia::render('Positions/Form', [
            'mode' => 'position',
            'position' => $position,
            'companies' => Company::query()->select('id', 'name')->orderBy('name')->get(),
            'defaultCompanyId' => $position->company_id,
        ]);
    }

    /**
     * Update the specified position in storage.
     */
    public function update(UpdatePositionRequest $request, Position $position): RedirectResponse
    {
        $position->update($request->validated());

        return redirect()
            ->route('positions.index')
            ->with('success', 'Jabatan berhasil diperbarui.');
    }

    /**
     * Remove the specified position from storage.
     */
    public function destroy(Position $position): RedirectResponse
    {
        if ($position->employees()->exists()) {
            return back()->with('error', 'Jabatan masih digunakan oleh karyawan dan tidak dapat dihapus.');
        }

        $position->delete();

        return redirect()
            ->route('positions.index')
            ->with('success', 'Jabatan berhasil dihapus.');
    }
}
