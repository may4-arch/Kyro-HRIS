<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('kpi_targets', function (Blueprint $table) {
            $table->string('api_source', 50)->nullable()->after('target_name');
        });

        Schema::table('kpi_evaluations', function (Blueprint $table) {
            $table->date('achieved_at')->nullable()->after('kpi_score');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kpi_targets', function (Blueprint $table) {
            $table->dropColumn('api_source');
        });

        Schema::table('kpi_evaluations', function (Blueprint $table) {
            $table->dropColumn('achieved_at');
        });
    }
};
