<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function __construct(private ExternalApiController $externalApi) {}

    /**
     * Display a listing of employees.
     */
    public function index(Request $request): Response
    {
        $this->externalApi->syncEmployees();

        $search = trim((string) $request->string('search'));
        $status = $request->string('status')->toString();
        $positionId = $request->filled('position_id') ? $request->integer('position_id') : null;

        $employees = Employee::query()
            ->with('position:id,name')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('external_id', 'like', "%{$search}%");
                });
            })
            ->when(array_key_exists($status, Employee::STATUSES), fn ($query) => $query->where('status', $status))
            ->when($positionId !== null, fn ($query) => $query->where('position_id', $positionId))
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Employee/Index', [
            'employees' => $employees,
            'positions' => $this->positionOptions(),
            'statuses' => Employee::STATUSES,
            'contractTypes' => Employee::CONTRACT_TYPES,
            'salaryTypes' => Employee::SALARY_TYPES,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'position_id' => $positionId,
            ],
        ]);
    }

    /**
     * Show the form for creating a new employee.
     */
    public function create(): Response
    {
        return $this->form(null);
    }

    /**
     * Store a newly created employee in storage.
     */
    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        Employee::create($request->validated());

        return redirect()
            ->route('employees.index')
            ->with('success', 'Karyawan berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified employee.
     */
    public function edit(Employee $employee): Response
    {
        return $this->form($employee);
    }

    /**
     * Update the specified employee in storage.
     */
    public function update(UpdateEmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $employee->update($request->validated());

        return redirect()
            ->route('employees.index')
            ->with('success', 'Karyawan berhasil diperbarui.');
    }

    /**
     * Remove the specified employee from storage.
     */
    public function destroy(Employee $employee): RedirectResponse
    {
        if ($employee->attendances()->exists() || $employee->kpiEvaluations()->exists() || $employee->payrollDetails()->exists()) {
            return back()->with('error', 'Karyawan memiliki data absensi, KPI, atau payroll. Ubah status menjadi Resign/Diberhentikan sebagai gantinya.');
        }

        $employee->delete();

        return redirect()
            ->route('employees.index')
            ->with('success', 'Karyawan berhasil dihapus.');
    }

    private function form(?Employee $employee): Response
    {
        $users = User::query()
            ->select('id', 'name', 'email')
            ->where(function ($query) use ($employee): void {
                $query->whereDoesntHave('employee')
                    ->when($employee?->user_id, fn ($subQuery, $userId) => $subQuery->orWhere('id', $userId));
            })
            ->orderBy('name')
            ->get();

        return Inertia::render('Employee/Form', [
            'employee' => $employee,
            'positions' => $this->positionOptions(),
            'users' => $users,
            'statuses' => Employee::STATUSES,
            'contractTypes' => Employee::CONTRACT_TYPES,
            'salaryTypes' => Employee::SALARY_TYPES,
        ]);
    }

    /**
     * @return Collection<int, Position>
     */
    private function positionOptions(): Collection
    {
        return Position::query()
            ->select('id', 'name')
            ->orderBy('name')
            ->get();
    }
}
