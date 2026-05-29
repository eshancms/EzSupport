<?php

namespace Tests\Unit;

use Tests\TestCase;
use Tests\Helpers\SeedTestData;
use App\Models\Ticket;

class TicketVisibilityTest extends TestCase
{
    use SeedTestData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedTestData();
    }

    public function test_customer_sees_their_own_tickets(): void
    {
        Ticket::create([
            'title' => 'My ticket',
            'customer_id' => $this->customer->id,
        ]);

        $visible = Ticket::visibleTo($this->customer)->get();
        $this->assertCount(1, $visible);
    }

    public function test_customer_does_not_see_other_customers_tickets(): void
    {
        Ticket::create([
            'title' => 'Other ticket',
            'customer_id' => $this->otherCustomer->id,
        ]);

        $visible = Ticket::visibleTo($this->customer)->get();
        $this->assertCount(0, $visible);
    }

    public function test_customer_sees_only_their_own_when_multiple_exist(): void
    {
        Ticket::create(['title' => 'My ticket', 'customer_id' => $this->customer->id]);
        Ticket::create(['title' => 'Also mine', 'customer_id' => $this->customer->id]);
        Ticket::create(['title' => 'Not mine', 'customer_id' => $this->otherCustomer->id]);

        $visible = Ticket::visibleTo($this->customer)->get();
        $this->assertCount(2, $visible);
    }

    public function test_super_admin_sees_all_tickets(): void
    {
        Ticket::create(['title' => 'Unassigned', 'customer_id' => $this->customer->id]);
        Ticket::create(['title' => 'Dept A', 'customer_id' => $this->customer->id, 'department_id' => $this->deptA->id]);
        Ticket::create(['title' => 'Dept B', 'customer_id' => $this->otherCustomer->id, 'department_id' => $this->deptB->id]);

        $visible = Ticket::visibleTo($this->superAdmin)->get();
        $this->assertCount(3, $visible);
    }

    public function test_manager_with_view_all_tickets_sees_all(): void
    {
        $this->manager->givePermissionTo('view_all_tickets');

        Ticket::create(['title' => 'Dept A', 'customer_id' => $this->customer->id, 'department_id' => $this->deptA->id]);
        Ticket::create(['title' => 'Dept B', 'customer_id' => $this->customer->id, 'department_id' => $this->deptB->id]);

        $visible = Ticket::visibleTo($this->manager)->get();
        $this->assertCount(2, $visible);
    }

    public function test_agent_sees_unassigned_tickets(): void
    {
        Ticket::create([
            'title' => 'Unassigned ticket',
            'customer_id' => $this->customer->id,
            'department_id' => null,
        ]);

        $visible = Ticket::visibleTo($this->agent)->get();
        $this->assertCount(1, $visible);
    }

    public function test_agent_sees_tickets_in_their_department(): void
    {
        Ticket::create([
            'title' => 'Dept A ticket',
            'customer_id' => $this->customer->id,
            'department_id' => $this->deptA->id,
        ]);

        $visible = Ticket::visibleTo($this->agent)->get();
        $this->assertCount(1, $visible);
    }

    public function test_agent_does_not_see_other_department_tickets(): void
    {
        Ticket::create([
            'title' => 'Dept B ticket',
            'customer_id' => $this->customer->id,
            'department_id' => $this->deptB->id,
        ]);

        $visible = Ticket::visibleTo($this->agent)->get();
        $this->assertCount(0, $visible);
    }

    public function test_agent_sees_unassigned_and_own_dept_tickets(): void
    {
        Ticket::create(['title' => 'Unassigned', 'customer_id' => $this->customer->id, 'department_id' => null]);
        Ticket::create(['title' => 'Dept A', 'customer_id' => $this->customer->id, 'department_id' => $this->deptA->id]);
        Ticket::create(['title' => 'Dept B', 'customer_id' => $this->customer->id, 'department_id' => $this->deptB->id]);

        $visible = Ticket::visibleTo($this->agent)->get();
        $this->assertCount(2, $visible);
    }

    public function test_other_agent_sees_unassigned_not_dept_a(): void
    {
        Ticket::create(['title' => 'Unassigned', 'customer_id' => $this->customer->id, 'department_id' => null]);
        Ticket::create(['title' => 'Dept A', 'customer_id' => $this->customer->id, 'department_id' => $this->deptA->id]);

        $visible = Ticket::visibleTo($this->otherAgent)->get();
        $this->assertCount(1, $visible);
        $this->assertEquals('Unassigned', $visible->first()->title);
    }

    public function test_isStaff_returns_true_for_agent(): void
    {
        $this->assertTrue($this->agent->isStaff());
    }

    public function test_isStaff_returns_true_for_manager(): void
    {
        $this->assertTrue($this->manager->isStaff());
    }

    public function test_isStaff_returns_true_for_super_admin(): void
    {
        $this->assertTrue($this->superAdmin->isStaff());
    }

    public function test_isStaff_returns_false_for_customer(): void
    {
        $this->assertFalse($this->customer->isStaff());
    }

    public function test_isCustomer_returns_true_for_customer(): void
    {
        $this->assertTrue($this->customer->isCustomer());
    }

    public function test_isCustomer_returns_false_for_agent(): void
    {
        $this->assertFalse($this->agent->isCustomer());
    }
}
