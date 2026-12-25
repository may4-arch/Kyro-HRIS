<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    /**
     * @var array<string, string>
     */
    public const array CONTRACT_TYPES = [
        'pkwt' => 'PKWT',
        'pkwtt' => 'PKWTT',
        'intern' => 'Magang',
    ];

    /**
     * @var array<string, string>
     */
    public const array SALARY_TYPES = [
        'bulanan' => 'Bulanan',
        'harian' => 'Harian',
    ];

    /**
     * @var array<string, string>
     */
    public const array STATUSES = [
        'active' => 'Aktif',
        'resigned' => 'Resign',
        'terminated' => 'Diberhentikan',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'external_id',
        'user_id',
        'position_id',
        'name',
        'phone',
        'address',
        'join_date',
        'contract_type',
        'salary_type',
        'salary_rate',
        'bank_name',
        'bank_account_number',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'join_date' => 'date:Y-m-d',
            'salary_rate' => 'decimal:2',
        ];
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function kpiEvaluations(): HasMany
    {
        return $this->hasMany(KpiEvaluation::class);
    }

    public function payrollDetails(): HasMany
    {
        return $this->hasMany(PayrollDetail::class);
    }
}
