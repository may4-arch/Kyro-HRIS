<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAssessmentCriterionRequest;
use App\Http\Requests\UpdateAssessmentCriterionRequest;
use App\Models\AssessmentCriterion;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class AssessmentCriterionController extends Controller
{
    /**
     * Show the form for creating a new assessment criterion.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('Positions/Form', [
            'mode' => 'criteria',
            'criterion' => null,
            'positions' => $this->positionOptions(),
            'defaultPositionId' => $request->integer('position_id') ?: null,
        ]);
    }

    /**
     * Store a newly created assessment criterion in storage.
     */
    public function store(StoreAssessmentCriterionRequest $request): RedirectResponse
    {
        AssessmentCriterion::create($request->validated());

        return redirect()
            ->route('positions.index', ['tab' => 'criteria'])
            ->with('success', 'Kriteria penilaian berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified assessment criterion.
     */
    public function edit(AssessmentCriterion $assessmentCriterion): Response
    {
        return Inertia::render('Positions/Form', [
            'mode' => 'criteria',
            'criterion' => $assessmentCriterion,
            'positions' => $this->positionOptions(),
            'defaultPositionId' => $assessmentCriterion->position_id,
        ]);
    }

    /**
     * Update the specified assessment criterion in storage.
     */
    public function update(UpdateAssessmentCriterionRequest $request, AssessmentCriterion $assessmentCriterion): RedirectResponse
    {
        $assessmentCriterion->update($request->validated());

        return redirect()
            ->route('positions.index', ['tab' => 'criteria'])
            ->with('success', 'Kriteria penilaian berhasil diperbarui.');
    }

    /**
     * Remove the specified assessment criterion from storage.
     */
    public function destroy(AssessmentCriterion $assessmentCriterion): RedirectResponse
    {
        $assessmentCriterion->delete();

        return redirect()
            ->route('positions.index', ['tab' => 'criteria'])
            ->with('success', 'Kriteria penilaian berhasil dihapus.');
    }

    /**
     * @return Collection<int, Position>
     */
    private function positionOptions(): Collection
    {
        return Position::query()
            ->select('id', 'name')
            ->withSum('assessmentCriteria as total_weight', 'weight')
            ->orderBy('name')
            ->get();
    }
}
