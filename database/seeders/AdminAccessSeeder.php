<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class AdminAccessSeeder extends Seeder
{
    /**
     * Permissions for every admin section and action, plus two starter roles. Safe to run again.
     */
    public function run(): void
    {
        foreach (array_keys(Permission::MODULES) as $module) {
            Permission::firstOrCreate(['name' => $module], ['module' => $module]);
        }

        foreach (Permission::ACTIONS as $name => $module) {
            Permission::firstOrCreate(['name' => $name], ['module' => $module]);
        }

        $roles = [
            'Manager' => Permission::whereNotIn('module', ['users', 'settings'])->pluck('id'),
            'Call center agent' => Permission::whereIn('name', ['dashboard', 'orders', 'incomplete', 'callcenter', 'customers', 'orders-status-change', 'orders-invoice-print'])->pluck('id'),
        ];

        foreach ($roles as $name => $permissionIds) {
            $role = Role::firstOrCreate(['name' => $name]);

            if ($role->wasRecentlyCreated) {
                $role->permissions()->sync($permissionIds);
            }
        }
    }
}
