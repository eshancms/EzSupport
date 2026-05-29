<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'access_admin_panel',
            'access_support_panel',
            'view_all_tickets',
            'create_tickets',
            'assign_department',
            'transfer_department',
            'assign_agent',
            'change_ticket_status',
            'change_ticket_priority',
            'add_internal_notes',
            'add_replies',
            'manage_departments',
            'manage_categories',
            'manage_users',
        ];

        foreach ($permissions as $perm) {
            Permission::create(['name' => $perm, 'guard_name' => 'web']);
        }

        $superAdmin = Role::create(['name' => 'super_admin', 'guard_name' => 'web']);
        $superAdmin->givePermissionTo(Permission::all());

        $manager = Role::create(['name' => 'manager', 'guard_name' => 'web']);
        $manager->givePermissionTo([
            'access_admin_panel',
            'access_support_panel',
            'view_all_tickets',
            'create_tickets',
            'assign_department',
            'transfer_department',
            'assign_agent',
            'change_ticket_status',
            'change_ticket_priority',
            'add_internal_notes',
            'add_replies',
        ]);

        $agent = Role::create(['name' => 'agent', 'guard_name' => 'web']);
        $agent->givePermissionTo([
            'access_admin_panel',
            'access_support_panel',
            'create_tickets',
            'assign_department',
            'transfer_department',
            'assign_agent',
            'change_ticket_status',
            'change_ticket_priority',
            'add_internal_notes',
            'add_replies',
        ]);

        $customer = Role::create(['name' => 'customer', 'guard_name' => 'web']);
        $customer->givePermissionTo([
            'access_support_panel',
            'create_tickets',
            'add_replies',
        ]);
    }
}
