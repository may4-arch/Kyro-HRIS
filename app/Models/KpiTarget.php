<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiTarget extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'position_id',
        'period_month',
        'period_year',
        'target_name',
        'target_value',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_month' => 'integer',
            'period_year' => 'integer',
            'target_value' => 'decimal:2',
        ];
    }
}
