<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePositionRequest extends FormRequest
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
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('positions', 'name')
                    ->where('company_id', $this->input('company_id'))
                    ->ignore($this->route('position')),
            ],
            'attendance_penalty' => ['nullable', 'required_with:day_penalty', 'numeric', 'min:0', 'max:100'],
            'day_penalty' => ['nullable', 'required_with:attendance_penalty', 'integer', 'min:1', 'max:365'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'day_penalty.required_with' => 'Day penalty wajib diisi jika attendance penalty diisi.',
            'attendance_penalty.required_with' => 'Attendance penalty wajib diisi jika day penalty diisi.',
        ];
    }
}
