<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
        'achieved_at',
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
            'achieved_at' => 'date:Y-m-d',
            'bonus_recommendation' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function kpiTarget(): BelongsTo
    {
        return $this->belongsTo(KpiTarget::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
