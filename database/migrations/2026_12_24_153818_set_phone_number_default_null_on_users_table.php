<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone_number')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        // Intentionally empty: nullable/NULL default is already the state set by the previous migration.
    }
};
