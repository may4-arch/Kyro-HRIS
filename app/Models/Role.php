<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    /**
     * @var array<string, string>
     */
    public const array AVAILABLE_PERMISSIONS = [
        'dashboard.view' => 'Dashboard',
        'positions.view' => 'Positions - Lihat',
        'positions.manage' => 'Positions - Kelola',
        'employees.view' => 'Employee - Lihat',
        'employees.manage' => 'Employee - Kelola',
        'attendances.view' => 'Time & Attendance - Lihat',
        'attendances.manage' => 'Time & Attendance - Kelola',
        'payrolls.view' => 'Payroll - Lihat',
        'payrolls.manage' => 'Payroll - Kelola',
        'kpi_targets.view' => 'Target KPI - Lihat',
        'kpi_targets.manage' => 'Target KPI - Kelola',
        'kpi_evaluations.view' => 'Evaluasi Approval - Lihat',
        'kpi_evaluations.approve' => 'Evaluasi Approval - Approve',
        'reports.attendance' => 'Reports - Laporan Absensi',
        'reports.all' => 'Reports - Laporan',
        'settings.rbac' => 'Settings - User & Role (RBAC)',
        'settings.company' => 'Settings - Company',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'display_name',
        'description',
        'permissions',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'permissions' => 'array',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
