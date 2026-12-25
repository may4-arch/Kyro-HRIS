<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        DB::table('roles')->upsert(
            [
                [
                    'name' => 'admin',
                    'display_name' => 'Administrator',
                    'description' => 'Full system access',
                    'permissions' => json_encode(['*']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ],
            ['name'],
            ['display_name', 'description', 'permissions', 'updated_at'],
        );
    }
}
