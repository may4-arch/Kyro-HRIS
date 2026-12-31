<?php

namespace App\Http\Requests;

use App\Http\Controllers\ExternalApiController;
use App\Models\Position;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKpiTargetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('kpi_targets.manage') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $position = $this->filled('position_id')
            ? Position::query()->select('id', 'name')->find($this->integer('position_id'))
            : null;

        $allowedSources = $position !== null
            ? ExternalApiController::sourcesForPosition($position->name)
            : array_keys(ExternalApiController::ANALYSIS_SOURCES);

        return [
            'position_id' => ['required', 'integer', 'exists:positions,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'target_name' => ['required', 'string', 'max:150'],
            'api_source' => ['required', 'string', Rule::in($allowedSources)],
            'target_value' => ['required', 'numeric', 'min:0.01', 'max:9999999999999.99'],
        ];
    }
}
