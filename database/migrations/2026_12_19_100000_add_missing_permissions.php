<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $missing = [
            'sort courses'  => 'view courses',
            'sort chapters' => 'view chapters',
            'sort lessons'  => 'view lessons',
            'active staff'  => 'view staffs',
        ];

        foreach ($missing as $permission => $existing) {
            // On a fresh install RolePermissionSeeder creates them instead.
            if (Permission::where('name', $existing)->exists()) {
                Permission::findOrCreate($permission);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kept on purpose: the permissions may predate this migration.
    }
};
