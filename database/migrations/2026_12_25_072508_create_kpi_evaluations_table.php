<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('kpi_target_id')->constrained('kpi_targets')->cascadeOnDelete();
            $table->unsignedTinyInteger('period_month');
            $table->year('period_year');
            $table->decimal('actual_value', 15, 2)->default(0.00);
            $table->decimal('kpi_score', 5, 2)->default(0.00);
            $table->decimal('bonus_recommendation', 15, 2)->default(0.00);
            $table->enum('bonus_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->text('evaluation_note')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'kpi_target_id', 'period_month', 'period_year'], 'unique_kpi_eval');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_evaluations');
    }
};
