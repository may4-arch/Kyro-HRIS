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
        Schema::table('payrolls', function (Blueprint $table) {
            $table->date('date_from')->after('company_id');
            $table->date('date_to')->after('date_from');
            $table->unsignedInteger('total_employees')->default(0)->after('status');
            $table->decimal('total_amount', 15, 2)->default(0.00)->after('total_employees');
            $table->unique(['company_id', 'date_from', 'date_to'], 'unique_company_date_range');
        });

        Schema::table('payrolls', function (Blueprint $table) {
            $table->dropUnique('unique_company_period');
            $table->dropColumn(['period_month', 'period_year']);
        });

        Schema::table('payroll_details', function (Blueprint $table) {
            $table->decimal('gross_salary', 15, 2)->default(0.00)->after('basic_salary');
            $table->decimal('deduction_rate', 5, 2)->default(0.00)->after('gross_salary');
            $table->decimal('deduction_amount', 15, 2)->default(0.00)->after('deduction_rate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            $table->unsignedTinyInteger('period_month')->after('company_id');
            $table->year('period_year')->after('period_month');
            $table->unique(['company_id', 'period_month', 'period_year'], 'unique_company_period');
        });

        Schema::table('payrolls', function (Blueprint $table) {
            $table->dropUnique('unique_company_date_range');
            $table->dropColumn(['date_from', 'date_to', 'total_employees', 'total_amount']);
        });

        Schema::table('payroll_details', function (Blueprint $table) {
            $table->dropColumn(['gross_salary', 'deduction_rate', 'deduction_amount']);
        });
    }
};
