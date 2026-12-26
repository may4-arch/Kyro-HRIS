<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payroll extends Model
{
    /**
     * @var array<string, string>
     */
    public const array STATUSES = [
        'draft' => 'Draft',
        'paid' => 'Dibayar',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'date_from',
        'date_to',
        'status',
        'total_employees',
        'total_amount',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_from' => 'date:Y-m-d',
            'date_to' => 'date:Y-m-d',
            'total_employees' => 'integer',
            'total_amount' => 'decimal:2',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(PayrollDetail::class);
    }
}
