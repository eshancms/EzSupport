<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Category;
use App\Models\Subcategory;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $supportDept = Department::create([
            'name' => 'Customer Support',
            'description' => 'General customer inquiries and first-line support',
        ]);

        $billingDept = Department::create([
            'name' => 'Billing',
            'description' => 'Payment issues, refunds, invoices',
        ]);

        $techDept = Department::create([
            'name' => 'Technical',
            'description' => 'Technical issues, bugs, performance problems',
        ]);

        // Categories
        $catBilling = Category::create(['name' => 'Billing']);
        Subcategory::create(['category_id' => $catBilling->id, 'name' => 'Refund']);
        Subcategory::create(['category_id' => $catBilling->id, 'name' => 'Invoice']);

        $catTech = Category::create(['name' => 'Technical']);
        Subcategory::create(['category_id' => $catTech->id, 'name' => 'Login']);
        Subcategory::create(['category_id' => $catTech->id, 'name' => 'Performance']);

        $catAccount = Category::create(['name' => 'Account']);
        Subcategory::create(['category_id' => $catAccount->id, 'name' => 'Access']);
        Subcategory::create(['category_id' => $catAccount->id, 'name' => 'Settings']);

        // Users
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'department_id' => null,
        ]);
        $admin->assignRole('super_admin');

        $mgr1 = User::create([
            'name' => 'Support Manager',
            'email' => 'support-manager@example.com',
            'password' => bcrypt('password'),
            'department_id' => $supportDept->id,
        ]);
        $mgr1->assignRole('manager');

        $mgr2 = User::create([
            'name' => 'Tech Manager',
            'email' => 'tech-manager@example.com',
            'password' => bcrypt('password'),
            'department_id' => $techDept->id,
        ]);
        $mgr2->assignRole('manager');

        $agent1 = User::create([
            'name' => 'Alice (Support Agent)',
            'email' => 'alice@example.com',
            'password' => bcrypt('password'),
            'department_id' => $supportDept->id,
        ]);
        $agent1->assignRole('agent');

        $agent2 = User::create([
            'name' => 'Bob (Support Agent)',
            'email' => 'bob@example.com',
            'password' => bcrypt('password'),
            'department_id' => $supportDept->id,
        ]);
        $agent2->assignRole('agent');

        $agent3 = User::create([
            'name' => 'Charlie (Tech Agent)',
            'email' => 'charlie@example.com',
            'password' => bcrypt('password'),
            'department_id' => $techDept->id,
        ]);
        $agent3->assignRole('agent');

        $agent4 = User::create([
            'name' => 'Diana (Billing Agent)',
            'email' => 'diana@example.com',
            'password' => bcrypt('password'),
            'department_id' => $billingDept->id,
        ]);
        $agent4->assignRole('agent');

        $customer1 = User::create([
            'name' => 'John Customer',
            'email' => 'john@example.com',
            'password' => bcrypt('password'),
            'department_id' => null,
        ]);
        $customer1->assignRole('customer');

        $customer2 = User::create([
            'name' => 'Jane Customer',
            'email' => 'jane@example.com',
            'password' => bcrypt('password'),
            'department_id' => null,
        ]);
        $customer2->assignRole('customer');

        // Sample tickets
        $t1 = Ticket::create([
            'title' => 'Cannot log into my account',
            'description' => 'I keep getting "Invalid credentials" even though I reset my password twice.',
            'status' => 'submitted',
            'priority' => 'high',
            'customer_id' => $customer1->id,
            'department_id' => null,
            'category_id' => $catTech->id,
            'subcategory_id' => Subcategory::where('name', 'Login')->first()->id,
        ]);

        $t2 = Ticket::create([
            'title' => 'Refund for duplicate charge',
            'description' => 'I was charged twice for my monthly subscription. Please refund one.',
            'status' => 'open',
            'priority' => 'urgent',
            'customer_id' => $customer1->id,
            'department_id' => $billingDept->id,
            'assigned_to' => $agent4->id,
            'category_id' => $catBilling->id,
            'subcategory_id' => Subcategory::where('name', 'Refund')->first()->id,
        ]);

        $t3 = Ticket::create([
            'title' => 'App crashing on startup',
            'description' => 'The app crashes immediately after opening. Using latest version.',
            'status' => 'in_progress',
            'priority' => 'high',
            'customer_id' => $customer2->id,
            'department_id' => $techDept->id,
            'assigned_to' => $agent3->id,
            'category_id' => $catTech->id,
            'subcategory_id' => Subcategory::where('name', 'Performance')->first()->id,
            'due_date' => now()->addHours(6),
        ]);

        $t4 = Ticket::create([
            'title' => 'Question about invoice',
            'description' => 'I need an itemized invoice for last month for my accountant.',
            'status' => 'resolved',
            'priority' => 'low',
            'customer_id' => $customer2->id,
            'department_id' => $billingDept->id,
            'category_id' => $catBilling->id,
            'subcategory_id' => Subcategory::where('name', 'Invoice')->first()->id,
        ]);

        $t5 = Ticket::create([
            'title' => 'Need help with account settings',
            'description' => 'I want to change my notification preferences but the settings page is confusing.',
            'status' => 'submitted',
            'priority' => 'medium',
            'customer_id' => $customer1->id,
            'department_id' => null,
            'category_id' => $catAccount->id,
            'subcategory_id' => Subcategory::where('name', 'Settings')->first()->id,
        ]);
    }
}
