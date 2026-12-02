<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::updateOrCreate(
            ['slug' => 'view_analytics'],
            [
                'name' => 'View Analytics',
                'module' => 'Reports',
            ]
        );

        Role::query()
            ->whereHas('permissions', fn ($query) => $query->whereIn('slug', ['view_reports', 'manage_reports']))
            ->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$permission->id]));
    }

    public function down(): void
    {
        $permission = Permission::where('slug', 'view_analytics')->first();

        if (! $permission) {
            return;
        }

        $permission->roles()->detach();
        $permission->delete();
    }
};
