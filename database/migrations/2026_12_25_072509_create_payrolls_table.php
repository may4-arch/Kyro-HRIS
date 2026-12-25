<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->unsignedTinyInteger('period_month');
            $table->year('period_year');
            $table->enum('status', ['draft', 'paid'])->default('draft');
            $table->timestamps();
            $table->unique(['company_id', 'period_month', 'period_year'], 'unique_company_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};
