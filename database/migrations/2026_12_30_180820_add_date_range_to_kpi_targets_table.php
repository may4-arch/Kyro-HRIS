<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('kpi_targets', function (Blueprint $table) {
            $table->date('start_date')->nullable()->after('position_id');
            $table->date('end_date')->nullable()->after('start_date');
        });

        $legacyMap = [
            'penjualan' => 'penjualan_omzet',
            'pembelian' => 'pembelian_total',
            'purchase-requisition' => 'purchase_requisition_count',
            'transfer-barang' => 'transfer_barang_count',
            'sales-quotation' => 'sales_quotation_converted',
            'journal-pos' => 'journal_pos_count',
        ];

        $targets = DB::table('kpi_targets')->get();

        foreach ($targets as $target) {
            $start = Carbon::createFromDate((int) $target->period_year, (int) $target->period_month, 1);
            $updates = [
                'start_date' => $start->toDateString(),
                'end_date' => $start->copy()->endOfMonth()->toDateString(),
            ];

            if (isset($target->api_source) && array_key_exists($target->api_source, $legacyMap)) {
                $updates['api_source'] = $legacyMap[$target->api_source];
            }

            DB::table('kpi_targets')->where('id', $target->id)->update($updates);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kpi_targets', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'end_date']);
        });
    }
};
