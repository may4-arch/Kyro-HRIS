<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_id')->constrained('payrolls')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->enum('salary_type', ['harian', 'bulanan']);
            $table->integer('work_days')->default(0);
            $table->integer('absence_days')->default(0);
            $table->decimal('basic_salary', 15, 2)->default(0.00);
            $table->decimal('bonus', 15, 2)->default(0.00);
            $table->decimal('net_salary', 15, 2)->default(0.00);
            $table->timestamps();
            $table->unique(['payroll_id', 'employee_id'], 'unique_payroll_employee');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_details');
    }
};
