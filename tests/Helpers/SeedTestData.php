<?php

namespace Tests\Helpers;

use App\Models\Department;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

trait SeedTestData
{
    protected User $superAdmin;
    protected User $manager;
    protected User $agent;
    protected User $otherAgent;
    protected User $customer;
    protected User $otherCustomer;
    protected Department $deptA;
    protected Department $deptB;

    protected function seedTestData(): void
    {
        $this->seedRoles();
        $this->seedUsers();
    }

    protected function seedRoles(): void
    {
        $permissions = [
            'access_admin_panel', 'access_support_panel',
            'view_all_tickets', 'create_tickets',
            'assign_department', 'transfer_department',
            'assign_agent', 'change_ticket_status',
            'change_ticket_priority', 'add_internal_notes',
            'add_replies', 'manage_departments',
            'manage_categories', 'manage_users',
        ];

        foreach ($permissions as $perm) {
            Permission::create(['name' => $perm, 'guard_name' => 'web']);
        }

        $superAdminRole = Role::create(['name' => 'super_admin', 'guard_name' => 'web']);
        $superAdminRole->givePermissionTo(Permission::all());

        $managerRole = Role::create(['name' => 'manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo(['access_admin_panel', 'view_all_tickets', 'create_tickets', 'assign_department', 'transfer_department', 'assign_agent', 'change_ticket_status', 'change_ticket_priority', 'add_internal_notes', 'add_replies', 'access_support_panel']);

        $agentRole = Role::create(['name' => 'agent', 'guard_name' => 'web']);
        $agentRole->givePermissionTo(['access_admin_panel', 'create_tickets', 'assign_department', 'transfer_department', 'assign_agent', 'change_ticket_status', 'change_ticket_priority', 'add_internal_notes', 'add_replies', 'access_support_panel']);

        $customerRole = Role::create(['name' => 'customer', 'guard_name' => 'web']);
        $customerRole->givePermissionTo(['access_support_panel', 'create_tickets', 'add_replies']);
    }

    protected function seedUsers(): void
    {
        $this->deptA = Department::create(['name' => 'Support', 'is_active' => true]);
        $this->deptB = Department::create(['name' => 'Technical', 'is_active' => true]);

        $this->superAdmin = User::factory()->create(['department_id' => null]);
        $this->superAdmin->assignRole('super_admin');

        $this->manager = User::factory()->create(['department_id' => $this->deptA->id]);
        $this->manager->assignRole('manager');

        $this->agent = User::factory()->create(['department_id' => $this->deptA->id]);
        $this->agent->assignRole('agent');

        $this->otherAgent = User::factory()->create(['department_id' => $this->deptB->id]);
        $this->otherAgent->assignRole('agent');

        $this->customer = User::factory()->create(['department_id' => null]);
        $this->customer->assignRole('customer');

        $this->otherCustomer = User::factory()->create(['department_id' => null]);
        $this->otherCustomer->assignRole('customer');
    }
}
