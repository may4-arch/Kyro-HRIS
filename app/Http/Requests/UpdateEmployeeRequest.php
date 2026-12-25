<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('employees.manage') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $employee = $this->route('employee');

        return [
            'external_id' => ['nullable', 'string', 'max:50', Rule::unique('employees', 'external_id')->ignore($employee)],
            'user_id' => ['nullable', 'integer', 'exists:users,id', Rule::unique('employees', 'user_id')->ignore($employee)],
            'position_id' => ['nullable', 'integer', 'exists:positions,id'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'join_date' => ['nullable', 'date'],
            'contract_type' => ['required', Rule::in(array_keys(Employee::CONTRACT_TYPES))],
            'salary_type' => ['required', Rule::in(array_keys(Employee::SALARY_TYPES))],
            'salary_rate' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(array_keys(Employee::STATUSES))],
        ];
    }
}
