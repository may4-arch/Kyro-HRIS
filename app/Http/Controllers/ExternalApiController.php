<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\KpiEvaluation;
use App\Models\KpiTarget;
use App\Models\Position;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExternalApiController extends Controller
{
    public const int CACHE_TTL_MINUTES = 2;

    /**
     * Registry of raw external API endpoints available to any controller.
     *
     * @var array<string, array{label: string, date_field: string, id_field: string, actor_fields: list<string>}>
     */
    public const array ENDPOINTS = [
        'karyawan' => [
            'label' => 'Karyawan',
            'date_field' => 'updated_at',
            'id_field' => 'id_karyawan',
            'actor_fields' => ['nama_lengkap', 'nik'],
        ],
        'attendance' => [
            'label' => 'Attendance',
            'date_field' => 'attendance_date',
            'id_field' => 'attendance_id',
            'actor_fields' => ['employee_name', 'nik'],
        ],
        'penjualan' => [
            'label' => 'Penjualan',
            'date_field' => 'tgl_invoice',
            'id_field' => 'id_penjualan',
            'actor_fields' => ['nama_user_input'],
        ],
        'pembelian' => [
            'label' => 'Pembelian',
            'date_field' => 'tgl_invoice',
            'id_field' => 'id_pembelian',
            'actor_fields' => ['user_terima.nama_user_terima'],
        ],
        'purchase-requisition' => [
            'label' => 'Purchase Requisition',
            'date_field' => 'tgl_pr',
            'id_field' => 'id_pr',
            'actor_fields' => ['nama_pemohon'],
        ],
        'transfer-barang' => [
            'label' => 'Transfer Barang',
            'date_field' => 'tgl_nota_transfer',
            'id_field' => 'id_transfer_barang',
            'actor_fields' => ['nama_user_input'],
        ],
        'sales-quotation' => [
            'label' => 'Sales Quotation',
            'date_field' => 'tgl_sq',
            'id_field' => 'id_sq',
            'actor_fields' => ['pic_nama', 'pic_username'],
        ],
        'journal-pos' => [
            'label' => 'Journal POS',
            'date_field' => 'transaction_date',
            'id_field' => 'id',
            'actor_fields' => ['created_by'],
        ],
    ];

    /**
     * Registry of 12 derived KPI analysis sources built from the 6 OSF endpoints.
     *
     * @var array<string, array{label: string, endpoint: string, unit: string, amount_field: ?string, filter: ?string}>
     */
    public const array ANALYSIS_SOURCES = [
        'penjualan_omzet' => [
            'label' => 'Penjualan — Total Omzet (Rp)',
            'endpoint' => 'penjualan',
            'unit' => 'currency',
            'amount_field' => 'neto',
            'filter' => null,
        ],
        'penjualan_transaksi' => [
            'label' => 'Penjualan — Jumlah Invoice / Closing',
            'endpoint' => 'penjualan',
            'unit' => 'count',
            'amount_field' => null,
            'filter' => null,
        ],
        'penjualan_lunas' => [
            'label' => 'Penjualan — Jumlah Closing Lunas',
            'endpoint' => 'penjualan',
            'unit' => 'count',
            'amount_field' => null,
            'filter' => 'penjualan_lunas',
        ],
        'penjualan_qty' => [
            'label' => 'Penjualan — Total Qty Terjual',
            'endpoint' => 'penjualan',
            'unit' => 'qty',
            'amount_field' => 'total_qty',
            'filter' => null,
        ],
        'penjualan_profit' => [
            'label' => 'Penjualan — Total Keuntungan (Rp)',
            'endpoint' => 'penjualan',
            'unit' => 'currency',
            'amount_field' => 'untung_rugi',
            'filter' => null,
        ],
        'pembelian_total' => [
            'label' => 'Pembelian — Total Nilai Pembelian (Rp)',
            'endpoint' => 'pembelian',
            'unit' => 'currency',
            'amount_field' => 'total',
            'filter' => null,
        ],
        'pembelian_invoice' => [
            'label' => 'Pembelian — Jumlah Invoice Diterima',
            'endpoint' => 'pembelian',
            'unit' => 'count',
            'amount_field' => null,
            'filter' => 'pembelian_diterima',
        ],
        'purchase_requisition_count' => [
            'label' => 'Purchase Requisition — Jumlah PR Dibuat',
            'endpoint' => 'purchase-requisition',
            'unit' => 'count',
            'amount_field' => null,
            'filter' => null,
        ],
        'purchase_requisition_fulfilled' => [
            'label' => 'Purchase Requisition — Jumlah PR Terpenuhi',
            'endpoint' => 'purchase-requisition',
            'unit' => 'count',
            'amount_field' => null,
            'filter' => 'pr_fulfilled',
        ],
        'transfer_barang_count' => [
            'label' => 'Transfer Barang — Jumlah Nota Transfer',
            'endpoint' => 'transfer-barang',
            'unit' => 'count',
            'amount_field' => null,
            'filter' => null,
        ],
        'sales_quotation_converted' => [
            'label' => 'Sales Quotation — Jumlah Closing / Converted',
            'endpoint' => 'sales-quotation',
            'unit' => 'count',
            'amount_field' => null,
            'filter' => 'sq_converted',
        ],
        'journal_pos_count' => [
            'label' => 'Journal POS — Jumlah Transaksi POS',
            'endpoint' => 'journal-pos',
            'unit' => 'count',
            'amount_field' => null,
            'filter' => null,
        ],
    ];

    /**
     * Map legacy endpoint keys to their default derived analysis source.
     *
     * @var array<string, string>
     */
    private const array LEGACY_SOURCE_MAP = [
        'penjualan' => 'penjualan_omzet',
        'pembelian' => 'pembelian_total',
        'purchase-requisition' => 'purchase_requisition_count',
        'transfer-barang' => 'transfer_barang_count',
        'sales-quotation' => 'sales_quotation_converted',
        'journal-pos' => 'journal_pos_count',
    ];

    /**
     * @return array<string, array{label: string, unit: string, endpoint: string}>
     */
    public static function analysisSourceOptions(): array
    {
        $options = [];

        foreach (self::ANALYSIS_SOURCES as $key => $meta) {
            $options[$key] = [
                'label' => $meta['label'],
                'unit' => $meta['unit'],
                'endpoint' => $meta['endpoint'],
            ];
        }

        return $options;
    }

    /**
     * Return allowed KPI analysis source keys tailored for a specific position/division.
     *
     * @return list<string>
     */
    public static function sourcesForPosition(?string $positionName): array
    {
        $normalized = strtolower(trim((string) $positionName));

        if ($normalized !== '') {
            if (str_contains($normalized, 'kasir')) {
                return [
                    'penjualan_omzet',
                    'penjualan_transaksi',
                    'penjualan_lunas',
                    'penjualan_qty',
                    'penjualan_profit',
                    'sales_quotation_converted',
                    'journal_pos_count',
                ];
            }

            if (str_contains($normalized, 'gudang')) {
                return [
                    'pembelian_invoice',
                    'pembelian_total',
                    'transfer_barang_count',
                ];
            }

            if (str_contains($normalized, 'supervisor') || str_contains($normalized, 'spv')) {
                return [
                    'purchase_requisition_count',
                    'purchase_requisition_fulfilled',
                    'sales_quotation_converted',
                    'penjualan_omzet',
                    'penjualan_transaksi',
                    'penjualan_profit',
                ];
            }

            if (str_contains($normalized, 'sales') || str_contains($normalized, 'marketing')) {
                return [
                    'penjualan_omzet',
                    'penjualan_transaksi',
                    'penjualan_lunas',
                    'penjualan_qty',
                    'penjualan_profit',
                    'sales_quotation_converted',
                ];
            }
        }

        return array_keys(self::ANALYSIS_SOURCES);
    }

    public static function defaultSourceForPosition(?string $positionName): string
    {
        return self::sourcesForPosition($positionName)[0];
    }

    public static function resolveAnalysisSource(?string $source, ?string $positionName): string
    {
        if ($source !== null && array_key_exists($source, self::ANALYSIS_SOURCES)) {
            return $source;
        }

        if ($source !== null && array_key_exists($source, self::LEGACY_SOURCE_MAP)) {
            return self::LEGACY_SOURCE_MAP[$source];
        }

        return self::defaultSourceForPosition($positionName);
    }

    /**
     * Global authenticated JSON proxy for other modules/consumers.
     */
    public function show(Request $request, string $endpoint): JsonResponse
    {
        abort_unless(array_key_exists($endpoint, self::ENDPOINTS), 404, 'Endpoint API tidak ditemukan.');

        $query = array_filter([
            'start_date' => trim((string) $request->string('start_date')) ?: null,
            'end_date' => trim((string) $request->string('end_date')) ?: null,
        ]);

        $fresh = $request->boolean('fresh');
        $result = $this->fetchEndpoint($endpoint, $query, $fresh);

        if (! $result['ok']) {
            return response()->json([
                'status' => 'error',
                'endpoint' => $endpoint,
                'message' => $result['error'] ?? 'Gagal mengambil data dari API.',
                'data' => [],
            ], 502);
        }

        return response()->json([
            'status' => 'success',
            'endpoint' => $endpoint,
            'label' => self::ENDPOINTS[$endpoint]['label'],
            'total' => count($result['data']),
            'data' => $result['data'],
        ]);
    }

    public function hasOsfConfig(): bool
    {
        return trim((string) config('services.osf.url')) !== ''
            && trim((string) config('services.osf.key')) !== '';
    }

    public function hasAttendanceConfig(): bool
    {
        return trim((string) config('services.osf.attendance_url')) !== ''
            && trim((string) config('services.osf.key')) !== '';
    }

    /**
     * Fetch all pages (up to $maxPages) of a registered external endpoint with short-lived caching.
     *
     * @param  array<string, mixed>  $query
     * @return array{ok: bool, data: list<array<string, mixed>>, error: ?string}
     */
    public function fetchEndpoint(string $endpoint, array $query = [], bool $fresh = false, int $maxPages = 15): array
    {
        if (! array_key_exists($endpoint, self::ENDPOINTS)) {
            return ['ok' => false, 'data' => [], 'error' => "Endpoint '{$endpoint}' tidak dikenal."];
        }

        $isAttendance = $endpoint === 'attendance';

        if ($isAttendance && ! $this->hasAttendanceConfig()) {
            return ['ok' => false, 'data' => [], 'error' => 'Konfigurasi API (SHAN_ATTENDANCE_API_URL / OSF_API_KEY) belum diatur.'];
        }

        if (! $isAttendance && ! $this->hasOsfConfig()) {
            return ['ok' => false, 'data' => [], 'error' => 'Konfigurasi API (OSF_API_URL / OSF_API_KEY) belum diatur.'];
        }

        $apiKey = trim((string) config('services.osf.key'));
        $targetUrl = $isAttendance
            ? rtrim((string) config('services.osf.attendance_url'), '/')
            : rtrim((string) config('services.osf.url'), '/')."/{$endpoint}";

        ksort($query);
        $cacheKey = 'osf_api:'.$endpoint.':'.md5(json_encode($query) ?: '').':'.$maxPages;

        if (! $fresh && Cache::has($cacheKey)) {
            /** @var list<array<string, mixed>> $cached */
            $cached = Cache::get($cacheKey, []);

            return ['ok' => true, 'data' => $cached, 'error' => null];
        }

        $caBundle = config('services.osf.ca_bundle');
        $verify = is_string($caBundle) && $caBundle !== '' ? $caBundle : true;
        $allRows = [];
        $page = 1;
        $totalPages = 1;

        try {
            do {
                $params = $isAttendance
                    ? array_merge($query, ['api_key' => $apiKey])
                    : array_merge($query, [
                        'api_key' => $apiKey,
                        'page' => $page,
                        'per_page' => 500,
                    ]);

                $response = Http::timeout(20)
                    ->acceptJson()
                    ->withOptions(['verify' => $verify])
                    ->get($targetUrl, $params);

                if (! $response->successful()) {
                    Log::warning('External API request failed.', [
                        'endpoint' => $endpoint,
                        'page' => $page,
                        'http_status' => $response->status(),
                    ]);

                    return ['ok' => false, 'data' => [], 'error' => "Gagal mengambil data API {$endpoint} (HTTP {$response->status()})."];
                }

                $rows = $response->json('data');

                if (! is_array($rows)) {
                    return ['ok' => false, 'data' => [], 'error' => "Format respons API {$endpoint} tidak valid."];
                }

                foreach ($rows as $row) {
                    if (is_array($row)) {
                        $allRows[] = $row;
                    }
                }

                $totalPages = $isAttendance
                    ? 1
                    : min((int) ($response->json('pagination.total_pages') ?? 1), $maxPages);
                $page++;
            } while ($page <= $totalPages);
        } catch (Throwable $exception) {
            Log::error('External API exception.', [
                'endpoint' => $endpoint,
                'error' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'data' => [], 'error' => "Koneksi ke API {$endpoint} gagal."];
        }

        Cache::put($cacheKey, $allRows, now()->addMinutes(self::CACHE_TTL_MINUTES));

        return ['ok' => true, 'data' => $allRows, 'error' => null];
    }

    /**
     * Automatically sync employees from the OSF `karyawan` endpoint without overwriting HR-managed fields.
     *
     * @return array{ok: bool, synced: int, error: ?string}
     */
    public function syncEmployees(bool $fresh = false): array
    {
        if (! $this->hasOsfConfig()) {
            return ['ok' => false, 'synced' => 0, 'error' => null];
        }

        $syncKey = 'ext_sync:employees';

        if (! $fresh && Cache::has($syncKey)) {
            return ['ok' => true, 'synced' => 0, 'error' => null];
        }

        $result = $this->fetchEndpoint('karyawan', [], $fresh, 5);

        if (! $result['ok']) {
            return ['ok' => false, 'synced' => 0, 'error' => $result['error']];
        }

        $employeesByNik = [];

        foreach (Employee::query()->get() as $employee) {
            $key = strtoupper(trim((string) $employee->external_id));

            if ($key !== '') {
                $employeesByNik[$key] = $employee;
            }
        }

        $positionsByName = [];

        foreach (Position::query()->select('id', 'name')->get() as $position) {
            $positionsByName[strtolower(trim($position->name))] = $position->id;
        }

        $synced = 0;

        foreach ($result['data'] as $row) {
            $nik = trim((string) ($row['nik'] ?? ''));
            $name = trim((string) ($row['nama_lengkap'] ?? $row['nama_karyawan'] ?? ''));
            $jabatan = trim((string) ($row['jabatan'] ?? ''));
            $jabatanLower = strtolower($jabatan);

            if ($nik === '' || $name === '') {
                continue;
            }

            if (str_contains($jabatanLower, 'owner') || str_contains($jabatanLower, 'operational cost')) {
                continue;
            }

            $nikKey = strtoupper($nik);
            $phone = trim((string) ($row['phone'] ?? '')) ?: null;

            if (isset($employeesByNik[$nikKey])) {
                $existing = $employeesByNik[$nikKey];
                $updates = [];

                if ($existing->name !== $name) {
                    $updates['name'] = $name;
                }

                if (($existing->phone === null || trim($existing->phone) === '') && $phone !== null) {
                    $updates['phone'] = $phone;
                }

                if ($updates !== []) {
                    $existing->update($updates);
                    $synced++;
                }

                continue;
            }

            $salaryType = strtoupper(trim((string) ($row['dibayar_perbulan'] ?? ''))) === 'Y' ? 'bulanan' : 'harian';
            $status = strtolower(trim((string) ($row['status_karyawan'] ?? 'aktif'))) === 'aktif' ? 'active' : 'resigned';

            $created = Employee::create([
                'external_id' => $nik,
                'name' => $name,
                'phone' => $phone,
                'position_id' => $positionsByName[$jabatanLower] ?? null,
                'contract_type' => 'pkwt',
                'salary_type' => $salaryType,
                'salary_rate' => 0,
                'status' => $status,
            ]);

            $employeesByNik[$nikKey] = $created;
            $synced++;
        }

        Cache::put($syncKey, true, now()->addMinutes(self::CACHE_TTL_MINUTES));

        return ['ok' => true, 'synced' => $synced, 'error' => null];
    }

    /**
     * Automatically sync attendances from the `shan-attendance` endpoint while preserving manual HR overrides.
     *
     * @return array{ok: bool, synced: int, error: ?string}
     */
    public function syncAttendances(?string $startDate = null, ?string $endDate = null, bool $fresh = false): array
    {
        if (! $this->hasAttendanceConfig()) {
            return ['ok' => false, 'synced' => 0, 'error' => null];
        }

        $query = array_filter([
            'start_date' => $startDate ?: null,
            'end_date' => $endDate ?: null,
        ]);

        $syncKey = 'ext_sync:attendance:'.($startDate ?: 'all').':'.($endDate ?: 'all');

        if (! $fresh && Cache::has($syncKey)) {
            return ['ok' => true, 'synced' => 0, 'error' => null];
        }

        $result = $this->fetchEndpoint('attendance', $query, $fresh, 1);

        if (! $result['ok']) {
            return ['ok' => false, 'synced' => 0, 'error' => $result['error']];
        }

        $employeesByNik = [];

        foreach (Employee::query()->select('id', 'external_id')->get() as $employee) {
            $key = strtoupper(trim((string) $employee->external_id));

            if ($key !== '') {
                $employeesByNik[$key] = $employee->id;
            }
        }

        $synced = 0;

        DB::transaction(function () use ($result, $employeesByNik, &$synced): void {
            /** @var array<string, bool> $syncedDates */
            $syncedDates = [];

            foreach ($result['data'] as $row) {
                $date = substr(trim((string) ($row['attendance_date'] ?? '')), 0, 10);

                if (strlen($date) !== 10) {
                    continue;
                }

                $syncedDates[$date] = true;

                $nikKey = strtoupper(trim((string) ($row['nik'] ?? '')));
                $employeeId = $employeesByNik[$nikKey] ?? null;

                if ($employeeId === null) {
                    continue;
                }

                $clockIn = trim((string) ($row['check_in_time'] ?? '')) ?: null;
                $clockOut = trim((string) ($row['check_out_time'] ?? '')) ?: null;
                $rawStatus = trim((string) ($row['attendance_status'] ?? ''));
                $lateMinutes = (int) ($row['late_minutes'] ?? 0);

                $status = ($lateMinutes > 0 || str_contains(strtoupper($rawStatus), 'TERLAMBAT')) ? 'telat' : 'hadir';
                $note = $rawStatus !== '' ? $rawStatus : null;

                if ($lateMinutes > 0) {
                    $note = $note !== null
                        ? "{$note} · Terlambat {$lateMinutes} menit"
                        : "Terlambat {$lateMinutes} menit";
                }

                $existing = Attendance::query()
                    ->where('employee_id', $employeeId)
                    ->whereDate('date', $date)
                    ->first();

                if ($existing === null) {
                    Attendance::create([
                        'employee_id' => $employeeId,
                        'date' => $date,
                        'clock_in' => $clockIn,
                        'clock_out' => $clockOut,
                        'status' => $status,
                        'note' => $note,
                    ]);
                    $synced++;

                    continue;
                }

                if (in_array($existing->status, ['izin', 'sakit', 'cuti'], true)) {
                    continue;
                }

                $shouldUpdate = ($existing->status === 'alpa' && $clockIn !== null)
                    || ($existing->clock_in === null && $clockIn !== null)
                    || ($existing->clock_out === null && $clockOut !== null)
                    || ($clockOut !== null && $existing->clock_out?->format('Y-m-d H:i:s') !== $clockOut);

                if ($shouldUpdate) {
                    $existing->update([
                        'clock_in' => $existing->clock_in?->format('Y-m-d H:i:s') ?? $clockIn,
                        'clock_out' => $clockOut ?? $existing->clock_out?->format('Y-m-d H:i:s'),
                        'status' => $status,
                        'note' => $note,
                    ]);
                    $synced++;
                }
            }

            if ($syncedDates !== []) {
                $dateList = array_keys($syncedDates);
                sort($dateList);

                /** @var array<string, bool> $existingPairs */
                $existingPairs = [];
                $existingRows = Attendance::query()
                    ->whereDate('date', '>=', $dateList[0])
                    ->whereDate('date', '<=', end($dateList))
                    ->get(['employee_id', 'date']);

                foreach ($existingRows as $existingRow) {
                    $existingPairs[$existingRow->employee_id.':'.$existingRow->date->format('Y-m-d')] = true;
                }

                $activeEmployees = Employee::query()
                    ->where('status', 'active')
                    ->get(['id', 'join_date']);

                foreach ($dateList as $date) {
                    foreach ($activeEmployees as $employee) {
                        if ($employee->join_date !== null && $employee->join_date->format('Y-m-d') > $date) {
                            continue;
                        }

                        $pairKey = $employee->id.':'.$date;

                        if (isset($existingPairs[$pairKey])) {
                            continue;
                        }

                        Attendance::create([
                            'employee_id' => $employee->id,
                            'date' => $date,
                            'clock_in' => null,
                            'clock_out' => null,
                            'status' => 'alpa',
                            'note' => 'Tidak hadir (Auto)',
                        ]);

                        $existingPairs[$pairKey] = true;
                        $synced++;
                    }
                }
            }
        });

        Cache::put($syncKey, true, now()->addMinutes(self::CACHE_TTL_MINUTES));

        return ['ok' => true, 'synced' => $synced, 'error' => null];
    }

    /**
     * Analyze and persist KPI evaluation rows for a target from the configured OSF API.
     */
    public function syncTargetEvaluations(KpiTarget $target, bool $fresh = false): void
    {
        if (! $this->hasOsfConfig()) {
            return;
        }

        $target->loadMissing('position:id,name');

        $employees = Employee::query()
            ->with('user:id,name')
            ->where('position_id', $target->position_id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $analysis = $this->analyzeTarget($target, $employees, $fresh);

        if (! $analysis['ok']) {
            return;
        }

        DB::transaction(function () use ($target, $analysis): void {
            $periodMonth = $target->start_date?->month ?? $target->period_month;
            $periodYear = $target->start_date?->year ?? $target->period_year;

            foreach ($analysis['evaluations'] as $row) {
                KpiEvaluation::updateOrCreate(
                    [
                        'employee_id' => $row['employee_id'],
                        'kpi_target_id' => $target->id,
                        'period_month' => $periodMonth,
                        'period_year' => $periodYear,
                    ],
                    [
                        'actual_value' => $row['actual_value'],
                        'kpi_score' => $row['kpi_score'],
                        'achieved_at' => $row['achieved_at'],
                        'evaluation_note' => $row['evaluation_note'],
                    ],
                );
            }
        });
    }

    /**
     * Analyze a KPI target against its configured analysis source and in-system division rules.
     *
     * @param  Collection<int, Employee>  $targetEmployees
     * @return array{ok: bool, error: ?string, source: string, evaluations: list<array<string, mixed>>}
     */
    public function analyzeTarget(KpiTarget $target, Collection $targetEmployees, bool $fresh = false): array
    {
        $sourceKey = self::resolveAnalysisSource($target->api_source, $target->position?->name);
        $source = self::ANALYSIS_SOURCES[$sourceKey];
        $endpoint = $source['endpoint'];
        $endpointMeta = self::ENDPOINTS[$endpoint];

        $startDate = $target->start_date?->format('Y-m-d')
            ?? Carbon::createFromDate($target->period_year, $target->period_month, 1)->toDateString();
        $endDate = $target->end_date?->format('Y-m-d')
            ?? Carbon::createFromDate($target->period_year, $target->period_month, 1)->endOfMonth()->toDateString();

        $result = $this->fetchEndpoint($endpoint, [
            'start_date' => $startDate,
            'end_date' => $endDate,
        ], $fresh);

        if (! $result['ok']) {
            return [
                'ok' => false,
                'error' => $result['error'],
                'source' => $sourceKey,
                'evaluations' => [],
            ];
        }

        $pools = $this->buildEmployeePools();
        $targetEmployeeIds = $targetEmployees->pluck('id')->all();
        /** @var array<int, list<array{date: string, value: float}>> $rowsByEmployee */
        $rowsByEmployee = [];

        foreach ($result['data'] as $index => $row) {
            $rawDate = trim((string) data_get($row, $endpointMeta['date_field'], ''));
            $date = strlen($rawDate) >= 10 ? substr($rawDate, 0, 10) : '';

            if ($date === '' || $date < $startDate || $date > $endDate) {
                continue;
            }

            if (! $this->passesSourceFilter($row, $source['filter'])) {
                continue;
            }

            $value = $source['amount_field'] !== null
                ? (float) data_get($row, $source['amount_field'], 0)
                : 1.0;

            $rowId = (string) (data_get($row, $endpointMeta['id_field']) ?? $index);
            $assignedId = $this->resolveRowEmployeeId($endpoint, $row, $endpointMeta['actor_fields'], $rowId, $pools, $targetEmployeeIds);

            if ($assignedId !== null) {
                $rowsByEmployee[$assignedId][] = ['date' => $date, 'value' => $value];
            }
        }

        $targetValue = (float) $target->target_value;
        $evaluations = [];

        foreach ($targetEmployees as $employee) {
            $attributed = $rowsByEmployee[$employee->id] ?? [];
            usort($attributed, fn (array $a, array $b): int => strcmp($a['date'], $b['date']));

            $cumulative = 0.0;
            $achievedAt = null;

            foreach ($attributed as $item) {
                $cumulative += $item['value'];

                if ($achievedAt === null && $targetValue > 0 && $cumulative >= $targetValue) {
                    $achievedAt = $item['date'];
                }
            }

            $actualValue = round($cumulative, 2);
            $kpiScore = $targetValue > 0 ? min(100.0, round(($actualValue / $targetValue) * 100, 2)) : 0.0;

            $evaluations[] = [
                'employee_id' => $employee->id,
                'actual_value' => $actualValue,
                'kpi_score' => $kpiScore,
                'achieved_at' => $achievedAt,
                'evaluation_note' => "Auto Sync: {$source['label']}",
            ];
        }

        return [
            'ok' => true,
            'error' => null,
            'source' => $sourceKey,
            'evaluations' => $evaluations,
        ];
    }

    /**
     * @return array{all: Collection<int, Employee>, gudang: list<int>, spv: list<int>, kasir: list<int>, spv_kasir: list<int>}
     */
    private function buildEmployeePools(): array
    {
        $all = Employee::query()
            ->with(['position:id,name', 'user:id,name'])
            ->where('status', 'active')
            ->orderBy('id')
            ->get();

        $gudang = [];
        $spv = [];
        $kasir = [];

        foreach ($all as $employee) {
            $posName = strtolower(trim((string) $employee->position?->name));

            if (str_contains($posName, 'gudang')) {
                $gudang[] = $employee->id;
            }

            if (str_contains($posName, 'supervisor') || str_contains($posName, 'spv')) {
                $spv[] = $employee->id;
            }

            if (str_contains($posName, 'kasir')) {
                $kasir[] = $employee->id;
            }
        }

        return [
            'all' => $all,
            'gudang' => $gudang,
            'spv' => $spv,
            'kasir' => $kasir,
            'spv_kasir' => array_values(array_unique(array_merge($spv, $kasir))),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $actorFields
     * @param  array{all: Collection<int, Employee>, gudang: list<int>, spv: list<int>, kasir: list<int>, spv_kasir: list<int>}  $pools
     * @param  list<int>  $fallbackPool
     */
    private function resolveRowEmployeeId(string $endpoint, array $row, array $actorFields, string $rowId, array $pools, array $fallbackPool = []): ?int
    {
        $spvPool = $pools['spv'] !== [] ? $pools['spv'] : $fallbackPool;
        $gudangPool = $pools['gudang'] !== [] ? $pools['gudang'] : $fallbackPool;
        $kasirPool = $pools['kasir'] !== [] ? $pools['kasir'] : $fallbackPool;
        $spvKasirPool = $pools['spv_kasir'] !== [] ? $pools['spv_kasir'] : $fallbackPool;

        return match ($endpoint) {
            'penjualan' => $this->resolvePenjualanEmployeeId($row, $actorFields, $pools['all']),
            'pembelian', 'transfer-barang' => $this->pickFromPool($gudangPool, "{$endpoint}:{$rowId}"),
            'purchase-requisition' => $this->matchEmployeeIdInPool($row, $actorFields, $pools['all'], $spvPool)
                ?? $this->pickFromPool($spvPool, "{$endpoint}:{$rowId}"),
            'journal-pos' => $this->pickFromPool($kasirPool, "{$endpoint}:{$rowId}"),
            'sales-quotation' => $this->matchEmployeeIdInPool($row, $actorFields, $pools['all'], $spvKasirPool)
                ?? $this->pickFromPool($spvKasirPool, "{$endpoint}:{$rowId}"),
            default => $this->matchEmployeeIdInPool($row, $actorFields, $pools['all']),
        };
    }

    /**
     * Remap `tazkia` penjualan entries to SRI ASTUTI WIJAYA; otherwise match normally.
     *
     * @param  array<string, mixed>  $row
     * @param  list<string>  $actorFields
     * @param  Collection<int, Employee>  $employees
     */
    private function resolvePenjualanEmployeeId(array $row, array $actorFields, Collection $employees): ?int
    {
        $actor = strtolower(trim((string) data_get($row, 'nama_user_input', '')));

        if (str_contains($actor, 'tazkia')) {
            $sri = $employees->first(fn (Employee $emp): bool => str_contains(strtolower(trim($emp->name)), 'sri astuti wijaya'))
                ?? $employees->first(fn (Employee $emp): bool => str_contains(strtolower(trim($emp->name)), 'sri astuti'));

            if ($sri !== null) {
                return $sri->id;
            }
        }

        return $this->matchEmployeeIdInPool($row, $actorFields, $employees);
    }

    /**
     * @param  list<int>  $pool
     */
    private function pickFromPool(array $pool, string $seed): ?int
    {
        if ($pool === []) {
            return null;
        }

        $index = abs(crc32($seed)) % count($pool);

        return $pool[$index];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $actorFields
     * @param  Collection<int, Employee>  $employees
     * @param  list<int>|null  $allowedIds
     */
    private function matchEmployeeIdInPool(array $row, array $actorFields, Collection $employees, ?array $allowedIds = null): ?int
    {
        $actors = [];

        foreach ($actorFields as $field) {
            $val = strtolower(trim((string) data_get($row, $field, '')));

            if (strlen($val) >= 3) {
                $actors[] = $val;
            }
        }

        if ($actors === []) {
            return null;
        }

        foreach ($employees as $employee) {
            if ($allowedIds !== null && ! in_array($employee->id, $allowedIds, true)) {
                continue;
            }

            $candidates = array_filter([
                strtolower(trim($employee->name)),
                strtolower(trim((string) $employee->external_id)),
                strtolower(trim((string) $employee->user?->name)),
            ], fn (string $candidate): bool => strlen($candidate) >= 3);

            foreach ($actors as $actor) {
                foreach ($candidates as $candidate) {
                    if ($candidate === $actor || str_contains($candidate, $actor) || str_contains($actor, $candidate)) {
                        return $employee->id;
                    }
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function passesSourceFilter(array $row, ?string $filter): bool
    {
        if ($filter === null) {
            return true;
        }

        return match ($filter) {
            'penjualan_lunas' => strtolower(trim((string) ($row['status'] ?? ''))) === 'lunas',
            'pembelian_diterima' => strtoupper(trim((string) ($row['terima_barang'] ?? ''))) === 'Y',
            'pr_fulfilled' => in_array(strtolower(trim((string) ($row['status'] ?? ''))), ['fullfilled', 'fulfilled'], true),
            'sq_converted' => strtolower(trim((string) ($row['status'] ?? ''))) === 'converted',
            default => true,
        };
    }
}
