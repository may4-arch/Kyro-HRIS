<?php

use App\Http\Controllers\CompanyController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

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
