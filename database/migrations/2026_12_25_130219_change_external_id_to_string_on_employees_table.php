<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('external_id', 50)->nullable()->comment('Sync dari id_karyawan / pin_karyawan API')->change();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->unsignedInteger('external_id')->nullable()->comment('Sync dari id_karyawan / pin_karyawan API')->change();
        });
    }
};
