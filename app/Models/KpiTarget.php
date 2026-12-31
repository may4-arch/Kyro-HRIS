<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiTarget extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'position_id',
        'start_date',
        'end_date',
        'period_month',
        'period_year',
        'target_name',
        'api_source',
        'target_value',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'period_month' => 'integer',
            'period_year' => 'integer',
            'target_value' => 'decimal:2',
        ];
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(KpiEvaluation::class);
    }
}
