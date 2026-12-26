<?php

namespace App\Http\Requests;

use App\Models\AssessmentCriterion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAssessmentCriterionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('positions.manage') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'position_id' => ['required', 'integer', 'exists:positions,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('assessment_criteria', 'name')
                    ->where('position_id', $this->input('position_id'))
                    ->ignore($this->route('assessmentCriterion')),
            ],
            'weight' => ['required', 'numeric', 'min:0.01', 'max:100'],
        ];
    }

    /**
     * Ensure total weight per position never exceeds 100%.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('position_id') || $validator->errors()->has('weight')) {
                    return;
                }

                $current = $this->route('assessmentCriterion');

                $used = (float) AssessmentCriterion::query()
                    ->where('position_id', $this->integer('position_id'))
                    ->when($current instanceof AssessmentCriterion, fn ($query) => $query->whereKeyNot($current->id))
                    ->sum('weight');

                $weight = (float) $this->input('weight');

                if (round($used + $weight, 2) > 100) {
                    $remaining = max(0, round(100 - $used, 2));
                    $validator->errors()->add('weight', "Total bobot untuk jabatan ini melebihi 100% (sisa tersedia: {$remaining}%).");
                }
            },
        ];
    }
}
