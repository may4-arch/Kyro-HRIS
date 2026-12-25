<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    /**
     * Display a listing of companies.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));

        $companies = Company::query()
            ->withCount(['positions', 'users'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Settings/Company/Index', [
            'companies' => $companies,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Show the form for creating a new company.
     */
    public function create(): Response
    {
        return Inertia::render('Settings/Company/Form', [
            'company' => null,
            'timezones' => Company::TIMEZONES,
        ]);
    }

    /**
     * Store a newly created company in storage.
     */
    public function store(StoreCompanyRequest $request): RedirectResponse
    {
        Company::create($request->validated());

        return redirect()
            ->route('settings.company')
            ->with('success', 'Perusahaan berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified company.
     */
    public function edit(Company $company): Response
    {
        return Inertia::render('Settings/Company/Form', [
            'company' => $company,
            'timezones' => Company::TIMEZONES,
        ]);
    }

    /**
     * Update the specified company in storage.
     */
    public function update(UpdateCompanyRequest $request, Company $company): RedirectResponse
    {
        $company->update($request->validated());

        return redirect()
            ->route('settings.company')
            ->with('success', 'Perusahaan berhasil diperbarui.');
    }

    /**
     * Remove the specified company from storage.
     */
    public function destroy(Company $company): RedirectResponse
    {
        if ($company->positions()->exists() || $company->users()->exists() || $company->payrolls()->exists()) {
            return back()->with('error', 'Perusahaan masih memiliki data terkait (user, jabatan, atau payroll) dan tidak dapat dihapus.');
        }

        $company->delete();

        return redirect()
            ->route('settings.company')
            ->with('success', 'Perusahaan berhasil dihapus.');
    }
}
