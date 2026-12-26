<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollDetail extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'payroll_id',
        'employee_id',
        'salary_type',
        'work_days',
        'absence_days',
        'basic_salary',
        'gross_salary',
        'deduction_rate',
        'deduction_amount',
        'bonus',
        'net_salary',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'work_days' => 'integer',
            'absence_days' => 'integer',
            'basic_salary' => 'decimal:2',
            'gross_salary' => 'decimal:2',
            'deduction_rate' => 'decimal:2',
            'deduction_amount' => 'decimal:2',
            'bonus' => 'decimal:2',
            'net_salary' => 'decimal:2',
        ];
    }

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
