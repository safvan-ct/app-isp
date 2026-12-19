<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // On a fresh install RolePermissionSeeder creates them instead.
        if (! Permission::where('name', 'view hadith-books')->exists()) {
            return;
        }

        $permissions = collect([
            'view hadith-collections', 'store hadith-collection', 'update hadith-collection', 'active hadith-collection',
            'view hadith-collection-translations', 'store hadith-collection-translation', 'update hadith-collection-translation', 'active hadith-collection-translation',
        ])->map(fn($name) => Permission::findOrCreate($name));

        Role::where('name', 'Hadith Admin')->first()?->givePermissionTo($permissions);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Permission::where('name', 'like', '% hadith-collection%')->get()->each->delete();
    }
};
