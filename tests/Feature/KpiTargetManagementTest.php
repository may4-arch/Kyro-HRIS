<?php

namespace Tests\Feature;

use App\Http\Controllers\ExternalApiController;
use App\Models\Company;
use App\Models\Employee;
use App\Models\KpiEvaluation;
use App\Models\KpiTarget;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KpiTargetManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config()->set('services.osf.url', 'https://example.test/api');
        config()->set('services.osf.key', 'test-api-key');
    }

    private function createUserWithPermissions(array $permissions): User
    {
        $role = Role::create([
            'name' => 'role_'.uniqid(),
            'display_name' => 'Test Role',
            'permissions' => $permissions,
        ]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('kpi-targets.index'))->assertRedirect(route('login'));
    }

    public function test_has_twelve_analysis_sources_and_crud_uses_date_range(): void
    {
        $this->assertCount(12, ExternalApiController::ANALYSIS_SOURCES);

        Http::fake(['https://example.test/api/*' => Http::response(['data' => [], 'pagination' => ['total_pages' => 1]])]);

        $company = Company::create(['name' => 'PT Alpha']);
        $kasir = Position::create(['company_id' => $company->id, 'name' => 'Kasir']);
        $gudang = Position::create(['company_id' => $company->id, 'name' => 'Staff Gudang']);
        $spv = Position::create(['company_id' => $company->id, 'name' => 'Supervisor']);
        $actor = $this->createUserWithPermissions(['kpi_targets.manage']);

        $this->actingAs($actor)
            ->get(route('kpi-targets.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Performance/target/Form')
                ->where("positionApiDefaults.{$kasir->id}", 'penjualan_omzet')
                ->where("positionApiDefaults.{$gudang->id}", 'pembelian_invoice')
                ->where("positionApiDefaults.{$spv->id}", 'purchase_requisition_count')
                ->where("positionApiSources.{$gudang->id}", ['pembelian_invoice', 'pembelian_total', 'transfer_barang_count']));

        // Mismatched source for division is rejected
        $this->actingAs($actor)
            ->post(route('kpi-targets.store'), [
                'position_id' => $gudang->id,
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
                'target_name' => 'Invalid Gudang Source',
                'api_source' => 'journal_pos_count',
                'target_value' => 10,
            ])
            ->assertSessionHasErrors('api_source');

        $this->actingAs($actor)
            ->post(route('kpi-targets.store'), [
                'position_id' => $kasir->id,
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
                'target_name' => 'Invalid Kasir Source',
                'api_source' => 'pembelian_invoice',
                'target_value' => 10,
            ])
            ->assertSessionHasErrors('api_source');

        $this->actingAs($actor)
            ->post(route('kpi-targets.store'), [
                'position_id' => $kasir->id,
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
                'target_name' => 'Target Omzet Kasir',
                'api_source' => 'penjualan_omzet',
                'target_value' => 1000000,
            ])
            ->assertRedirect(route('kpi-targets.index'))
            ->assertSessionHas('success');

        $target = KpiTarget::firstOrFail();
        $this->assertSame('2026-12-01', $target->start_date->format('Y-m-d'));
        $this->assertSame('2026-12-31', $target->end_date->format('Y-m-d'));

        // Date-range overlap filter
        $this->actingAs($actor)
            ->get(route('kpi-targets.index', ['start_date' => '2026-12-15', 'end_date' => '2026-12-20']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Performance/target/Index')
                ->has('targets.data', 1)
                ->where('targets.data.0.target_name', 'Target Omzet Kasir'));

        $this->actingAs($actor)
            ->get(route('kpi-targets.index', ['start_date' => '2026-11-01', 'end_date' => '2026-11-30']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('targets.data', 0));

        // Update rejects end_date before start_date
        $this->actingAs($actor)
            ->put(route('kpi-targets.update', $target), [
                'position_id' => $gudang->id,
                'start_date' => '2026-12-20',
                'end_date' => '2026-12-10',
                'target_name' => 'Invalid Range',
                'api_source' => 'pembelian_invoice',
                'target_value' => 5,
            ])
            ->assertSessionHasErrors('end_date');

        $this->actingAs($actor)
            ->put(route('kpi-targets.update', $target), [
                'position_id' => $gudang->id,
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-30',
                'target_name' => 'Target Invoice Pembelian',
                'api_source' => 'pembelian_invoice',
                'target_value' => 10,
            ])
            ->assertRedirect(route('kpi-targets.index'))
            ->assertSessionHas('success');

        $target->refresh();
        $this->assertSame($gudang->id, $target->position_id);
        $this->assertSame('pembelian_invoice', $target->api_source);
        $this->assertSame('10.00', $target->target_value);

        $this->actingAs($actor)
            ->delete(route('kpi-targets.destroy', $target))
            ->assertRedirect(route('kpi-targets.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('kpi_targets', ['id' => $target->id]);
    }

    public function test_auto_sync_runs_on_index_for_penjualan_omzet_and_invoice_count(): void
    {
        $company = Company::create(['name' => 'PT Alpha']);
        $kasir = Position::create(['company_id' => $company->id, 'name' => 'Kasir']);
        $spv = Position::create(['company_id' => $company->id, 'name' => 'Supervisor']);

        $regina = Employee::create([
            'position_id' => $kasir->id,
            'external_id' => 'PIN004',
            'name' => 'SITI REGINA NABILA',
            'status' => 'active',
        ]);

        $sri = Employee::create([
            'position_id' => $kasir->id,
            'external_id' => 'PIN003',
            'name' => 'SRI ASTUTI WIJAYA',
            'status' => 'active',
        ]);

        $tazkia = Employee::create([
            'position_id' => $spv->id,
            'external_id' => 'PIN002',
            'name' => 'TAZKIA AMALIA',
            'status' => 'active',
        ]);

        $actor = $this->createUserWithPermissions(['kpi_targets.view']);

        $omzetTarget = KpiTarget::create([
            'position_id' => $kasir->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'period_month' => 12,
            'period_year' => 2026,
            'target_name' => 'Omzet Kasir',
            'api_source' => 'penjualan_omzet',
            'target_value' => 500000,
            'created_by' => $actor->id,
        ]);

        $countTarget = KpiTarget::create([
            'position_id' => $kasir->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'period_month' => 12,
            'period_year' => 2026,
            'target_name' => 'Jumlah Invoice',
            'api_source' => 'penjualan_transaksi',
            'target_value' => 2,
            'created_by' => $actor->id,
        ]);

        $spvOmzetTarget = KpiTarget::create([
            'position_id' => $spv->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'period_month' => 12,
            'period_year' => 2026,
            'target_name' => 'Omzet SPV',
            'api_source' => 'penjualan_omzet',
            'target_value' => 500000,
            'created_by' => $actor->id,
        ]);

        Http::fake([
            'https://example.test/api/penjualan*' => Http::response([
                'data' => [
                    ['id_penjualan' => 1, 'tgl_invoice' => '2026-12-10', 'neto' => 200000, 'status' => 'lunas', 'nama_user_input' => 'regina'],
                    ['id_penjualan' => 2, 'tgl_invoice' => '2026-12-15', 'neto' => 350000, 'status' => 'lunas', 'nama_user_input' => 'regina'],
                    ['id_penjualan' => 3, 'tgl_invoice' => '2026-12-20', 'neto' => 100000, 'status' => 'belum', 'nama_user_input' => 'regina'],
                    ['id_penjualan' => 4, 'tgl_invoice' => '2026-11-30', 'neto' => 999999, 'status' => 'lunas', 'nama_user_input' => 'regina'],
                    ['id_penjualan' => 5, 'tgl_invoice' => '2026-12-12', 'neto' => 300000, 'status' => 'lunas', 'nama_user_input' => 'tazkia'],
                    ['id_penjualan' => 6, 'tgl_invoice' => '2026-12-18', 'neto' => 250000, 'status' => 'lunas', 'nama_user_input' => 'Tazkia'],
                ],
                'pagination' => ['total_pages' => 1],
            ]),
        ]);

        // Visiting index auto-syncs without clicking any sync button
        $this->actingAs($actor)->get(route('kpi-targets.index'))->assertOk();

        $omzetEval = KpiEvaluation::where('kpi_target_id', $omzetTarget->id)->where('employee_id', $regina->id)->firstOrFail();
        $this->assertSame('650000.00', $omzetEval->actual_value);
        $this->assertSame('100.00', $omzetEval->kpi_score);
        $this->assertSame('2026-12-15', $omzetEval->achieved_at->format('Y-m-d'));

        $sriEval = KpiEvaluation::where('kpi_target_id', $omzetTarget->id)->where('employee_id', $sri->id)->firstOrFail();
        $this->assertSame('550000.00', $sriEval->actual_value);
        $this->assertSame('100.00', $sriEval->kpi_score);
        $this->assertSame('2026-12-18', $sriEval->achieved_at->format('Y-m-d'));

        $tazkiaEval = KpiEvaluation::where('kpi_target_id', $spvOmzetTarget->id)->where('employee_id', $tazkia->id)->firstOrFail();
        $this->assertSame('0.00', $tazkiaEval->actual_value);
        $this->assertSame('0.00', $tazkiaEval->kpi_score);
        $this->assertNull($tazkiaEval->achieved_at);

        $countEval = KpiEvaluation::where('kpi_target_id', $countTarget->id)->where('employee_id', $regina->id)->firstOrFail();
        $this->assertSame('3.00', $countEval->actual_value);
        $this->assertSame('100.00', $countEval->kpi_score);
        $this->assertSame('2026-12-15', $countEval->achieved_at->format('Y-m-d'));
    }

    public function test_in_system_actor_remapping_assigns_each_endpoint_to_correct_division(): void
    {
        $company = Company::create(['name' => 'PT Alpha']);
        $spv = Position::create(['company_id' => $company->id, 'name' => 'Supervisor']);
        $gudang = Position::create(['company_id' => $company->id, 'name' => 'Staff Gudang']);
        $kasir = Position::create(['company_id' => $company->id, 'name' => 'Kasir']);

        $tazkia = Employee::create(['position_id' => $spv->id, 'external_id' => 'PIN002', 'name' => 'TAZKIA AMALIA', 'status' => 'active']);
        $g1 = Employee::create(['position_id' => $gudang->id, 'external_id' => 'PIN006', 'name' => 'AHMAD HUSEN', 'status' => 'active']);
        $g2 = Employee::create(['position_id' => $gudang->id, 'external_id' => 'PIN007', 'name' => 'ABDUL ROCHMAN', 'status' => 'active']);
        $k1 = Employee::create(['position_id' => $kasir->id, 'external_id' => 'PIN003', 'name' => 'SRI ASTUTI WIJAYA', 'status' => 'active']);
        $k2 = Employee::create(['position_id' => $kasir->id, 'external_id' => 'PIN004', 'name' => 'SITI REGINA NABILA', 'status' => 'active']);

        $actor = $this->createUserWithPermissions(['kpi_targets.view']);

        $pembelianTarget = KpiTarget::create([
            'position_id' => $gudang->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
            'period_month' => 12, 'period_year' => 2026, 'target_name' => 'Pembelian Invoice',
            'api_source' => 'pembelian_invoice', 'target_value' => 10, 'created_by' => $actor->id,
        ]);

        $transferTarget = KpiTarget::create([
            'position_id' => $gudang->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
            'period_month' => 12, 'period_year' => 2026, 'target_name' => 'Transfer Barang',
            'api_source' => 'transfer_barang_count', 'target_value' => 5, 'created_by' => $actor->id,
        ]);

        $prTarget = KpiTarget::create([
            'position_id' => $spv->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
            'period_month' => 12, 'period_year' => 2026, 'target_name' => 'PR SPV',
            'api_source' => 'purchase_requisition_count', 'target_value' => 5, 'created_by' => $actor->id,
        ]);

        $sqTarget = KpiTarget::create([
            'position_id' => $spv->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
            'period_month' => 12, 'period_year' => 2026, 'target_name' => 'SQ Converted',
            'api_source' => 'sales_quotation_converted', 'target_value' => 5, 'created_by' => $actor->id,
        ]);

        $journalTarget = KpiTarget::create([
            'position_id' => $kasir->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
            'period_month' => 12, 'period_year' => 2026, 'target_name' => 'Journal POS',
            'api_source' => 'journal_pos_count', 'target_value' => 10, 'created_by' => $actor->id,
        ]);

        Http::fake([
            'https://example.test/api/pembelian*' => Http::response([
                'data' => [
                    ['id_pembelian' => 1, 'tgl_invoice' => '2026-12-05', 'terima_barang' => 'Y', 'user_terima' => ['nama_user_terima' => 'Jhony']],
                    ['id_pembelian' => 2, 'tgl_invoice' => '2026-12-06', 'terima_barang' => 'Y', 'user_terima' => ['nama_user_terima' => 'tazkia']],
                    ['id_pembelian' => 3, 'tgl_invoice' => '2026-12-07', 'terima_barang' => 'Y', 'user_terima' => ['nama_user_terima' => 'regina']],
                    ['id_pembelian' => 4, 'tgl_invoice' => '2026-12-08', 'terima_barang' => 'Y', 'user_terima' => ['nama_user_terima' => 'office']],
                    ['id_pembelian' => 5, 'tgl_invoice' => '2026-12-09', 'terima_barang' => 'Y', 'user_terima' => ['nama_user_terima' => null]],
                ],
                'pagination' => ['total_pages' => 1],
            ]),
            'https://example.test/api/transfer-barang*' => Http::response([
                'data' => [
                    ['id_transfer_barang' => 1, 'tgl_nota_transfer' => '2026-12-05', 'nama_user_input' => 'Jhony'],
                    ['id_transfer_barang' => 2, 'tgl_nota_transfer' => '2026-12-06', 'nama_user_input' => 'office'],
                    ['id_transfer_barang' => 3, 'tgl_nota_transfer' => '2026-12-07', 'nama_user_input' => 'Jhony'],
                ],
                'pagination' => ['total_pages' => 1],
            ]),
            'https://example.test/api/purchase-requisition*' => Http::response([
                'data' => [
                    ['id_pr' => 1, 'tgl_pr' => '2026-12-05', 'nama_pemohon' => null],
                    ['id_pr' => 2, 'tgl_pr' => '2026-12-06', 'nama_pemohon' => 'office'],
                ],
                'pagination' => ['total_pages' => 1],
            ]),
            'https://example.test/api/sales-quotation*' => Http::response([
                'data' => [
                    ['id_sq' => 1, 'tgl_sq' => '2026-12-05', 'status' => 'converted', 'pic_nama' => 'tazkia', 'pic_username' => 'tazkia'],
                    ['id_sq' => 2, 'tgl_sq' => '2026-12-06', 'status' => 'converted', 'pic_nama' => 'Jhony', 'pic_username' => 'jhony'],
                ],
                'pagination' => ['total_pages' => 1],
            ]),
            'https://example.test/api/journal-pos*' => Http::response([
                'data' => [
                    ['id' => 10, 'transaction_date' => '2026-12-01', 'created_by' => 'regina'],
                    ['id' => 11, 'transaction_date' => '2026-12-02', 'created_by' => 'regina'],
                    ['id' => 12, 'transaction_date' => '2026-12-03', 'created_by' => 'regina'],
                    ['id' => 13, 'transaction_date' => '2026-12-04', 'created_by' => 'regina'],
                ],
                'pagination' => ['total_pages' => 1],
            ]),
        ]);

        $this->actingAs($actor)->get(route('kpi-targets.index'))->assertOk();

        // Pembelian: all 5 rows distributed strictly to Staff Gudang (g1 + g2)
        $this->assertEquals(5, KpiEvaluation::where('kpi_target_id', $pembelianTarget->id)->whereIn('employee_id', [$g1->id, $g2->id])->sum('actual_value'));

        // Transfer Barang: all 3 rows distributed strictly to Staff Gudang (g1 + g2)
        $this->assertEquals(3, KpiEvaluation::where('kpi_target_id', $transferTarget->id)->whereIn('employee_id', [$g1->id, $g2->id])->sum('actual_value'));

        // Purchase Requisition: all 2 rows assigned strictly to SPV (tazkia)
        $this->assertEquals(2, KpiEvaluation::where('kpi_target_id', $prTarget->id)->where('employee_id', $tazkia->id)->value('actual_value'));

        // Sales Quotation: tazkia keeps her own converted SQ
        $this->assertGreaterThanOrEqual(1, (float) KpiEvaluation::where('kpi_target_id', $sqTarget->id)->where('employee_id', $tazkia->id)->value('actual_value'));

        // Journal POS: all 4 rows distributed strictly to Kasir (k1 + k2)
        $this->assertEquals(4, KpiEvaluation::where('kpi_target_id', $journalTarget->id)->whereIn('employee_id', [$k1->id, $k2->id])->sum('actual_value'));
    }

    public function test_global_external_api_endpoint_and_permissions(): void
    {
        config()->set('services.osf.attendance_url', 'https://example.test/attendance');

        Http::fake([
            'https://example.test/api/penjualan*' => Http::response([
                'data' => [['id_penjualan' => 1, 'tgl_invoice' => '2026-12-20', 'neto' => 150000]],
                'pagination' => ['total_pages' => 1],
            ]),
            'https://example.test/api/karyawan*' => Http::response([
                'data' => [['id_karyawan' => 1, 'nik' => 'PIN001', 'nama_lengkap' => 'Andi']],
                'pagination' => ['total_pages' => 1],
            ]),
            'https://example.test/attendance*' => Http::response([
                'status' => 'success',
                'data' => [['attendance_id' => 1, 'nik' => 'PIN001', 'attendance_date' => '2026-12-31']],
            ]),
        ]);

        $company = Company::create(['name' => 'PT Alpha']);
        $kasir = Position::create(['company_id' => $company->id, 'name' => 'Kasir']);
        $admin = $this->createUserWithPermissions(['kpi_targets.manage']);
        $target = KpiTarget::create([
            'position_id' => $kasir->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
            'period_month' => 12, 'period_year' => 2026, 'target_name' => 'Target Test',
            'api_source' => 'penjualan_omzet', 'target_value' => 1000000, 'created_by' => $admin->id,
        ]);

        $viewer = $this->createUserWithPermissions(['kpi_targets.view']);
        $this->actingAs($viewer)->getJson(route('external-api.show', ['endpoint' => 'penjualan']))->assertOk()->assertJsonPath('total', 1);
        $this->actingAs($viewer)->getJson(route('external-api.show', ['endpoint' => 'karyawan']))->assertOk()->assertJsonPath('total', 1);
        $this->actingAs($viewer)->getJson(route('external-api.show', ['endpoint' => 'attendance']))->assertOk()->assertJsonPath('total', 1);
        $this->actingAs($viewer)->getJson(route('external-api.show', ['endpoint' => 'unknown']))->assertNotFound();
        $this->actingAs($viewer)->get(route('kpi-targets.index'))->assertOk();
        $this->actingAs($viewer)->get(route('kpi-targets.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('kpi-targets.store'), [])->assertForbidden();
        $this->actingAs($viewer)->get(route('kpi-targets.edit', $target))->assertForbidden();
        $this->actingAs($viewer)->put(route('kpi-targets.update', $target), [])->assertForbidden();
        $this->actingAs($viewer)->delete(route('kpi-targets.destroy', $target))->assertForbidden();

        $outsider = $this->createUserWithPermissions(['dashboard.view']);
        $this->actingAs($outsider)->get(route('kpi-targets.index'))->assertForbidden();
    }
}
