<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('external_id')->nullable()->unique()->comment('Sync dari id_karyawan / pin_karyawan API');
            $table->foreignId('user_id')->nullable()->unique()->comment('Nullable agar bisa sync dulu sebelum buat akun login')->constrained('users')->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained('positions')->nullOnDelete();
            $table->string('name', 150)->comment('Isi dari nama_lengkap / nama_karyawan API');
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->date('join_date')->nullable();
            $table->enum('contract_type', ['pkwt', 'pkwtt', 'intern'])->default('pkwt');
            $table->enum('salary_type', ['harian', 'bulanan'])->default('bulanan')->comment('Mapping dari dibayar_perbulan (Y=bulanan, N=harian)');
            $table->decimal('salary_rate', 15, 2)->default(0.00)->comment('Ambil base_gaji_bulanan atau base_gaji_harian');
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_number', 50)->nullable();
            $table->enum('status', ['active', 'resigned', 'terminated'])->default('active')->comment('Mapping dari status_karyawan API');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
