<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    private const MODULES = ['pages', 'services', 'portfolio', 'journal', 'testimonials', 'team', 'menus', 'media', 'seo', 'clients', 'projects', 'users'];

    public function run()
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $all = ['leads.view', 'leads.manage', 'leads.view_all', 'leads.export', 'leads.delete', 'settings.manage'];
        foreach (self::MODULES as $module) {
            array_push($all, "$module.view", "$module.manage");
        }
        foreach ($all as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $both = function (string ...$modules) {
            return collect($modules)->flatMap(function ($m) {
                return ["$m.view", "$m.manage"];
            })->all();
        };
        $roles = [
            'Super Admin' => [], // Allowed everything by Gate::before.
            'Admin' => $all,
            'Marketing Manager' => $both('pages', 'services', 'portfolio', 'journal', 'testimonials', 'team', 'menus', 'media', 'seo'),
            'Content Editor' => $both('pages', 'journal', 'media'),
            'Sales Executive' => array_merge(['leads.view', 'leads.manage'], $both('clients')),
            'Project Manager' => array_merge($both('projects'), ['clients.view']),
        ];
        foreach ($roles as $name => $permissions) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            // Later changes to a role are kept when the seeder runs again.
            if ($role->wasRecentlyCreated) {
                $role->syncPermissions($permissions);
            }
        }
    }
}
