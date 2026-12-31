<?php

use App\Http\Controllers\AssessmentCriterionController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExternalApiController;
use App\Http\Controllers\KpiTargetController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/positions', [PositionController::class, 'index'])
        ->middleware('permission:positions.view,positions.manage')
        ->name('positions.index');

    Route::middleware('permission:positions.manage')->group(function () {
        Route::get('/positions/create', [PositionController::class, 'create'])->name('positions.create');
        Route::post('/positions', [PositionController::class, 'store'])->name('positions.store');
        Route::get('/positions/{position}/edit', [PositionController::class, 'edit'])->name('positions.edit');
        Route::put('/positions/{position}', [PositionController::class, 'update'])->name('positions.update');
        Route::delete('/positions/{position}', [PositionController::class, 'destroy'])->name('positions.destroy');

        Route::get('/positions/criteria/create', [AssessmentCriterionController::class, 'create'])->name('positions.criteria.create');
        Route::post('/positions/criteria', [AssessmentCriterionController::class, 'store'])->name('positions.criteria.store');
        Route::get('/positions/criteria/{assessmentCriterion}/edit', [AssessmentCriterionController::class, 'edit'])->name('positions.criteria.edit');
        Route::put('/positions/criteria/{assessmentCriterion}', [AssessmentCriterionController::class, 'update'])->name('positions.criteria.update');
        Route::delete('/positions/criteria/{assessmentCriterion}', [AssessmentCriterionController::class, 'destroy'])->name('positions.criteria.destroy');
    });

    Route::get('/employees', [EmployeeController::class, 'index'])
        ->middleware('permission:employees.view,employees.manage')
        ->name('employees.index');

    Route::middleware('permission:employees.manage')->group(function () {
        Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
    });

    Route::get('/attendances', [AttendanceController::class, 'index'])
        ->middleware('permission:attendances.view,attendances.manage')
        ->name('attendances.index');

    Route::middleware('permission:attendances.manage')->group(function () {
        Route::get('/attendances/{attendance}/edit', [AttendanceController::class, 'edit'])->name('attendances.edit');
        Route::put('/attendances/{attendance}', [AttendanceController::class, 'update'])->name('attendances.update');
        Route::delete('/attendances/{attendance}', [AttendanceController::class, 'destroy'])->name('attendances.destroy');
    });

    Route::get('/payrolls', [PayrollController::class, 'index'])
        ->middleware('permission:payrolls.view,payrolls.manage')
        ->name('payrolls.index');

    Route::middleware('permission:payrolls.manage')->group(function () {
        Route::post('/payrolls', [PayrollController::class, 'store'])->name('payrolls.store');
        Route::put('/payrolls/{payroll}', [PayrollController::class, 'update'])->name('payrolls.update');
    });

    Route::get('/external-api/{endpoint}', [ExternalApiController::class, 'show'])
        ->name('external-api.show');

    Route::get('/kpi-targets', [KpiTargetController::class, 'index'])
        ->middleware('permission:kpi_targets.view,kpi_targets.manage')
        ->name('kpi-targets.index');

    Route::middleware('permission:kpi_targets.manage')->group(function () {
        Route::get('/kpi-targets/create', [KpiTargetController::class, 'create'])->name('kpi-targets.create');
        Route::post('/kpi-targets', [KpiTargetController::class, 'store'])->name('kpi-targets.store');
        Route::get('/kpi-targets/{kpiTarget}/edit', [KpiTargetController::class, 'edit'])->name('kpi-targets.edit');
        Route::put('/kpi-targets/{kpiTarget}', [KpiTargetController::class, 'update'])->name('kpi-targets.update');
        Route::delete('/kpi-targets/{kpiTarget}', [KpiTargetController::class, 'destroy'])->name('kpi-targets.destroy');
    });

    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware('permission:reports.all')
        ->name('reports.index');
});

Route::middleware(['auth', 'verified', 'permission:settings.company'])->prefix('settings/company')->group(function () {
    Route::get('/', [CompanyController::class, 'index'])->name('settings.company');
    Route::get('/create', [CompanyController::class, 'create'])->name('settings.company.create');
    Route::post('/', [CompanyController::class, 'store'])->name('settings.company.store');
    Route::get('/{company}/edit', [CompanyController::class, 'edit'])->name('settings.company.edit');
    Route::put('/{company}', [CompanyController::class, 'update'])->name('settings.company.update');
    Route::delete('/{company}', [CompanyController::class, 'destroy'])->name('settings.company.destroy');
});

Route::middleware(['auth', 'verified', 'permission:settings.rbac'])->prefix('settings/rbac')->group(function () {
    Route::get('/', [RoleController::class, 'index'])->name('settings.roles');
    Route::get('/roles/create', [RoleController::class, 'create'])->name('settings.roles.create');
    Route::post('/roles', [RoleController::class, 'store'])->name('settings.roles.store');
    Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('settings.roles.edit');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('settings.roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('settings.roles.destroy');

    Route::get('/users/create', [UserController::class, 'create'])->name('settings.users.create');
    Route::post('/users', [UserController::class, 'store'])->name('settings.users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('settings.users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('settings.users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('settings.users.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
