<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiEvaluation extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'kpi_target_id',
        'period_month',
        'period_year',
        'actual_value',
        'kpi_score',
        'bonus_recommendation',
        'bonus_status',
        'approved_by',
        'approved_at',
        'evaluation_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_month' => 'integer',
            'period_year' => 'integer',
            'actual_value' => 'decimal:2',
            'kpi_score' => 'decimal:2',
            'bonus_recommendation' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }
}
