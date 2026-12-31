<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePayrollRequest;
use App\Http\Requests\UpdatePayrollRequest;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollDetail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PayrollController extends Controller
{
    public function __construct(private ExternalApiController $externalApi) {}

    /**
     * Display payroll calculation results for the selected date range.
     */
    public function index(Request $request): Response
    {
        $today = now('Asia/Jakarta')->toDateString();
        $monthStart = now('Asia/Jakarta')->startOfMonth()->toDateString();

        $dateFrom = trim((string) $request->string('date_from')) ?: $monthStart;
        $dateTo = trim((string) $request->string('date_to')) ?: $today;

        if ($dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $this->externalApi->syncEmployees();
        $this->externalApi->syncAttendances($dateFrom, $dateTo);

        $search = trim((string) $request->string('search'));
        $salaryType = $request->string('salary_type')->toString();

        $result = $this->calculateForRange($dateFrom, $dateTo, $search, $salaryType);
        $companyId = $request->user()?->company_id ?? Company::query()->value('id');

        $savedPayroll = $companyId !== null
            ? Payroll::query()
                ->where('company_id', $companyId)
                ->whereDate('date_from', $dateFrom)
                ->whereDate('date_to', $dateTo)
                ->first()
            : null;

        return Inertia::render('Payroll/index', [
            'rows' => $result['rows'],
            'summary' => [
                'count' => $result['count'],
                'total_amount' => $result['total_amount'],
                'operational_days' => $result['operational_days'],
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'savedPayroll' => $savedPayroll !== null ? [
                'id' => $savedPayroll->id,
                'status' => $savedPayroll->status,
                'updated_at' => $savedPayroll->updated_at?->toIso8601String(),
            ] : null,
            'salaryTypes' => Employee::SALARY_TYPES,
            'statuses' => Payroll::STATUSES,
            'filters' => [
                'search' => $search,
                'salary_type' => $salaryType,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'today' => $today,
            ],
        ]);
    }

    /**
     * Save or recalculate payroll snapshot for the given date range.
     */
    public function store(StorePayrollRequest $request): RedirectResponse
    {
        $companyId = $request->user()?->company_id ?? Company::query()->value('id');

        if ($companyId === null) {
            return back()->with('error', 'Profil perusahaan belum diatur.');
        }

        $dateFrom = $request->validated('date_from');
        $dateTo = $request->validated('date_to');

        $this->externalApi->syncEmployees();
        $this->externalApi->syncAttendances($dateFrom, $dateTo, true);

        $result = $this->calculateForRange($dateFrom, $dateTo);

        DB::transaction(function () use ($companyId, $dateFrom, $dateTo, $result): void {
            $payroll = Payroll::updateOrCreate(
                [
                    'company_id' => $companyId,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ],
                [
                    'total_employees' => $result['count'],
                    'total_amount' => $result['total_amount'],
                ],
            );

            $employeeIds = array_column($result['rows'], 'employee_id');

            $payroll->details()
                ->when($employeeIds !== [], fn ($query) => $query->whereNotIn('employee_id', $employeeIds))
                ->delete();

            foreach ($result['rows'] as $row) {
                PayrollDetail::updateOrCreate(
                    [
                        'payroll_id' => $payroll->id,
                        'employee_id' => $row['employee_id'],
                    ],
                    [
                        'salary_type' => $row['salary_type'],
                        'work_days' => $row['work_days'],
                        'absence_days' => $row['absence_days'],
                        'basic_salary' => $row['salary_rate'],
                        'gross_salary' => $row['gross_salary'],
                        'deduction_rate' => $row['deduction_rate'],
                        'deduction_amount' => $row['deduction_amount'],
                        'bonus' => 0,
                        'net_salary' => $row['amount'],
                    ],
                );
            }
        });

        return redirect()
            ->route('payrolls.index', [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ])
            ->with('success', 'Data payroll berhasil disimpan.');
    }

    /**
     * Update payroll status (draft / paid).
     */
    public function update(UpdatePayrollRequest $request, Payroll $payroll): RedirectResponse
    {
        $payroll->update([
            'status' => $request->validated('status'),
        ]);

        return back()->with('success', 'Status payroll berhasil diperbarui.');
    }

    /**
     * Calculate payroll rows and summary for a date range directly from attendances.
     *
     * @return array{operational_days: int, rows: list<array<string, mixed>>, total_amount: float, count: int}
     */
    private function calculateForRange(string $dateFrom, string $dateTo, string $search = '', string $salaryType = ''): array
    {
        $operationalDays = (int) Attendance::query()
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->selectRaw('COUNT(DISTINCT date) as total')
            ->value('total');

        $employeeIdsWithAttendance = Attendance::query()
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->distinct()
            ->pluck('employee_id')
            ->all();

        $presentDaysByEmployee = Attendance::query()
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->whereIn('status', ['hadir', 'telat'])
            ->selectRaw('employee_id, COUNT(DISTINCT date) as work_days')
            ->groupBy('employee_id')
            ->pluck('work_days', 'employee_id');

        $employees = Employee::query()
            ->with(['user:id,email', 'position:id,name,attendance_penalty,day_penalty'])
            ->where(function ($query) use ($employeeIdsWithAttendance): void {
                $query->where('status', 'active');

                if ($employeeIdsWithAttendance !== []) {
                    $query->orWhereIn('id', $employeeIdsWithAttendance);
                }
            })
            ->when(array_key_exists($salaryType, Employee::SALARY_TYPES), fn ($query) => $query->where('salary_type', $salaryType))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('external_id', 'like', "%{$search}%")
                        ->orWhere('bank_name', 'like', "%{$search}%")
                        ->orWhere('bank_account_number', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('email', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
            ->get();

        $rows = [];
        $totalAmount = 0.0;

        foreach ($employees as $employee) {
            $workDays = (int) ($presentDaysByEmployee->get($employee->id) ?? 0);
            $absenceDays = max(0, $operationalDays - $workDays);
            $salaryRate = round((float) $employee->salary_rate, 2);

            $grossSalary = $employee->salary_type === 'harian'
                ? round($workDays * $salaryRate, 2)
                : $salaryRate;

            $attendancePenalty = $employee->position?->attendance_penalty !== null
                ? (float) $employee->position->attendance_penalty
                : null;
            $dayPenalty = $employee->position?->day_penalty !== null
                ? (int) $employee->position->day_penalty
                : null;

            $hasPenalty = $attendancePenalty !== null
                && $attendancePenalty > 0
                && $dayPenalty !== null
                && $dayPenalty > 0
                && $absenceDays > $dayPenalty;

            $deductionRate = $hasPenalty ? round($attendancePenalty, 2) : 0.0;
            $deductionAmount = $hasPenalty ? round($grossSalary * ($deductionRate / 100), 2) : 0.0;
            $netSalary = round($grossSalary - $deductionAmount, 2);

            $rows[] = [
                'employee_id' => $employee->id,
                'employee_name' => $employee->name,
                'external_id' => $employee->external_id,
                'salary_type' => $employee->salary_type,
                'salary_rate' => $salaryRate,
                'work_days' => $workDays,
                'absence_days' => $absenceDays,
                'gross_salary' => $grossSalary,
                'deduction_rate' => $deductionRate,
                'deduction_amount' => $deductionAmount,
                'amount' => $netSalary,
                'bank_account_number' => $employee->bank_account_number,
                'bank_name' => $employee->bank_name,
                'email' => $employee->user?->email,
                'address' => $employee->address,
            ];

            $totalAmount += $netSalary;
        }

        return [
            'operational_days' => $operationalDays,
            'rows' => $rows,
            'total_amount' => round($totalAmount, 2),
            'count' => count($rows),
        ];
    }
}
