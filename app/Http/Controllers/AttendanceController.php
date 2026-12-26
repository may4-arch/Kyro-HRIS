<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttendanceRequest;
use App\Http\Requests\UpdateAttendanceRequest;
use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    /**
     * Display a listing of attendances.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $status = $request->string('status')->toString();
        $employeeId = $request->filled('employee_id') ? $request->integer('employee_id') : null;
        $today = now('Asia/Jakarta')->toDateString();
        $allDates = $request->boolean('all_dates');
        $dateFrom = $allDates ? '' : trim((string) $request->string('date_from'));
        $dateTo = $allDates ? '' : trim((string) $request->string('date_to'));

        if (! $allDates && $dateFrom === '' && $dateTo === '') {
            $dateFrom = $today;
            $dateTo = $today;
        }

        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $attendances = Attendance::query()
            ->with(['employee:id,external_id,name,position_id', 'employee.position:id,name'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('note', 'like', "%{$search}%")
                        ->orWhereHas('employee', function ($empQuery) use ($search): void {
                            $empQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('external_id', 'like', "%{$search}%");
                        });
                });
            })
            ->when(array_key_exists($status, Attendance::STATUSES), fn ($query) => $query->where('status', $status))
            ->when($employeeId !== null, fn ($query) => $query->where('employee_id', $employeeId))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('date', '<=', $dateTo))
            ->orderByDesc('date')
            ->orderByDesc('clock_in')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Attendance/Index', [
            'attendances' => $attendances,
            'employees' => Employee::query()->select('id', 'external_id', 'name')->orderBy('name')->get(),
            'statuses' => Attendance::STATUSES,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'employee_id' => $employeeId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'all_dates' => $allDates,
                'today' => $today,
            ],
        ]);
    }

    /**
     * Show the form for creating a new attendance record.
     */
    public function create(): Response
    {
        return Inertia::render('Attendance/Form', [
            'attendance' => null,
            'employees' => Employee::query()->select('id', 'external_id', 'name')->orderBy('name')->get(),
            'statuses' => Attendance::STATUSES,
        ]);
    }

    /**
     * Store a newly created attendance record in storage.
     */
    public function store(StoreAttendanceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['clock_in'] = $this->combineDateTime($data['date'], $data['clock_in'] ?? null);
        $data['clock_out'] = $this->combineDateTime($data['date'], $data['clock_out'] ?? null);

        Attendance::create($data);

        return redirect()
            ->route('attendances.index')
            ->with('success', 'Data absensi berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified attendance record.
     */
    public function edit(Attendance $attendance): Response
    {
        return Inertia::render('Attendance/Form', [
            'attendance' => $attendance,
            'employees' => Employee::query()->select('id', 'external_id', 'name')->orderBy('name')->get(),
            'statuses' => Attendance::STATUSES,
        ]);
    }

    /**
     * Update the specified attendance record in storage.
     */
    public function update(UpdateAttendanceRequest $request, Attendance $attendance): RedirectResponse
    {
        $data = $request->validated();
        $data['clock_in'] = $this->combineDateTime($data['date'], $data['clock_in'] ?? null);
        $data['clock_out'] = $this->combineDateTime($data['date'], $data['clock_out'] ?? null);

        $attendance->update($data);

        return redirect()
            ->route('attendances.index')
            ->with('success', 'Data absensi berhasil diperbarui.');
    }

    /**
     * Remove the specified attendance record from storage.
     */
    public function destroy(Attendance $attendance): RedirectResponse
    {
        $attendance->delete();

        return redirect()
            ->route('attendances.index')
            ->with('success', 'Data absensi berhasil dihapus.');
    }

    private function combineDateTime(string $date, ?string $time): ?string
    {
        if ($time === null || trim($time) === '') {
            return null;
        }

        $trimmed = trim($time);

        return strlen($trimmed) === 5 ? "{$date} {$trimmed}:00" : "{$date} {$trimmed}";
    }
}
