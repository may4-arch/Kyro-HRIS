<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'period_month',
        'period_year',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_month' => 'integer',
            'period_year' => 'integer',
        ];
    }
}
