<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CompanyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_company_page(): void
    {
        $this->get(route('settings.company'))
            ->assertRedirect(route('login'));
    }

    private function createAdmin(): User
    {
        $role = Role::firstOrCreate(
            ['name' => 'admin'],
            ['display_name' => 'Administrator', 'permissions' => ['*']],
        );

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }

    public function test_index_renders_companies_with_search(): void
    {
        Company::create(['name' => 'PT Alpha', 'code' => 'ALP', 'timezone' => 'Asia/Jakarta']);
        Company::create(['name' => 'PT Beta', 'code' => 'BET', 'timezone' => 'Asia/Makassar']);

        $actor = $this->createAdmin();

        $this->actingAs($actor)
            ->get(route('settings.company', ['search' => 'Beta']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Company/Index')
                ->has('companies.data', 1)
                ->where('companies.data.0.code', 'BET'));
    }

    public function test_company_can_be_created_updated_and_deleted_when_unused(): void
    {
        $actor = $this->createAdmin();

        $this->actingAs($actor)
            ->post(route('settings.company.store'), [
                'name' => 'PT Kyro Nusantara',
                'code' => 'KYRO-ID',
                'email' => 'hr@kyro.test',
                'phone' => '021-5550101',
                'npwp' => '01.234.567.8-901.000',
                'timezone' => 'Asia/Jakarta',
                'address' => 'Jakarta Selatan',
            ])
            ->assertRedirect(route('settings.company'))
            ->assertSessionHas('success');

        $company = Company::where('code', 'KYRO-ID')->firstOrFail();

        // Duplicate code is rejected
        $this->actingAs($actor)
            ->post(route('settings.company.store'), [
                'name' => 'PT Lain',
                'code' => 'KYRO-ID',
                'timezone' => 'Asia/Jakarta',
            ])
            ->assertSessionHasErrors('code');

        // Invalid timezone is rejected
        $this->actingAs($actor)
            ->post(route('settings.company.store'), [
                'name' => 'PT Invalid TZ',
                'timezone' => 'Mars/Phobos',
            ])
            ->assertSessionHasErrors('timezone');

        // Empty code allowed for multiple companies
        $this->actingAs($actor)
            ->post(route('settings.company.store'), [
                'name' => 'PT Tanpa Kode',
                'code' => '',
                'timezone' => 'Asia/Jakarta',
            ])
            ->assertRedirect(route('settings.company'));

        // Update preserving own code
        $this->actingAs($actor)
            ->put(route('settings.company.update', $company), [
                'name' => 'PT Kyro Updated',
                'code' => 'KYRO-ID',
                'email' => 'ops@kyro.test',
                'phone' => '021-5550102',
                'npwp' => '01.234.567.8-901.000',
                'timezone' => 'Asia/Makassar',
                'address' => 'Denpasar',
            ])
            ->assertRedirect(route('settings.company'))
            ->assertSessionHas('success');

        $company->refresh();
        $this->assertSame('PT Kyro Updated', $company->name);
        $this->assertSame('Asia/Makassar', $company->timezone);

        $this->actingAs($actor)
            ->delete(route('settings.company.destroy', $company))
            ->assertRedirect(route('settings.company'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('companies', ['id' => $company->id]);
    }

    public function test_company_with_related_data_cannot_be_deleted(): void
    {
        $company = Company::create(['name' => 'PT Terpakai', 'timezone' => 'Asia/Jakarta']);
        Position::create([
            'company_id' => $company->id,
            'name' => 'Staff',
            'base_salary' => 4500000,
        ]);

        $actor = $this->createAdmin();

        $this->actingAs($actor)
            ->delete(route('settings.company.destroy', $company))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('companies', ['id' => $company->id]);
    }
}
