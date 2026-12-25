<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
            'bonus' => 'decimal:2',
            'net_salary' => 'decimal:2',
        ];
    }
}
