<?php

namespace Tests\Unit;

use Tests\TestCase;
use Tests\Helpers\SeedTestData;
use App\Models\Ticket;
use App\Models\TicketNote;
use App\Models\TicketReply;
use App\Models\DepartmentTransfer;
use App\Enums\TicketStatus;
use App\Enums\Priority;

class TicketModelTest extends TestCase
{
    use SeedTestData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedTestData();
    }

    public function test_ticket_belongs_to_a_customer(): void
    {
        $ticket = Ticket::create([
            'title' => 'Test ticket',
            'customer_id' => $this->customer->id,
        ]);

        $this->assertEquals($this->customer->id, $ticket->customer->id);
    }

    public function test_ticket_can_be_assigned_to_department(): void
    {
        $ticket = Ticket::create([
            'title' => 'Test ticket',
            'customer_id' => $this->customer->id,
            'department_id' => $this->deptA->id,
        ]);

        $this->assertEquals($this->deptA->id, $ticket->department->id);
    }

    public function test_ticket_can_be_assigned_to_agent(): void
    {
        $ticket = Ticket::create([
            'title' => 'Test ticket',
            'customer_id' => $this->customer->id,
            'department_id' => $this->deptA->id,
            'assigned_to' => $this->agent->id,
        ]);

        $this->assertEquals($this->agent->id, $ticket->assignee->id);
    }

    public function test_ticket_has_notes(): void
    {
        $ticket = Ticket::create([
            'title' => 'Test ticket',
            'customer_id' => $this->customer->id,
        ]);

        $ticket->notes()->create([
            'user_id' => $this->agent->id,
            'content' => 'Internal note',
        ]);

        $this->assertCount(1, $ticket->notes);
        $this->assertEquals('Internal note', $ticket->notes->first()->content);
    }

    public function test_ticket_has_replies(): void
    {
        $ticket = Ticket::create([
            'title' => 'Test ticket',
            'customer_id' => $this->customer->id,
        ]);

        $ticket->replies()->create([
            'user_id' => $this->customer->id,
            'content' => 'Customer reply',
        ]);

        $this->assertCount(1, $ticket->replies);
        $this->assertEquals('Customer reply', $ticket->replies->first()->content);
    }

    public function test_ticket_has_transfer_history(): void
    {
        $ticket = Ticket::create([
            'title' => 'Test ticket',
            'customer_id' => $this->customer->id,
        ]);

        DepartmentTransfer::create([
            'ticket_id' => $ticket->id,
            'from_department_id' => null,
            'to_department_id' => $this->deptA->id,
            'transferred_by' => $this->manager->id,
            'reason' => 'Initial assignment',
        ]);

        $this->assertCount(1, $ticket->transfers);
    }

    public function test_ticket_casts_status_to_enum(): void
    {
        $ticket = Ticket::create([
            'title' => 'Test ticket',
            'customer_id' => $this->customer->id,
            'status' => 'in_progress',
        ]);

        $this->assertInstanceOf(TicketStatus::class, $ticket->status);
        $this->assertEquals(TicketStatus::InProgress, $ticket->status);
    }

    public function test_ticket_casts_priority_to_enum(): void
    {
        $ticket = Ticket::create([
            'title' => 'Test ticket',
            'customer_id' => $this->customer->id,
            'priority' => 'urgent',
        ]);

        $this->assertInstanceOf(Priority::class, $ticket->priority);
        $this->assertEquals(Priority::Urgent, $ticket->priority);
    }

    public function test_ticket_defaults_to_submitted_status(): void
    {
        $ticket = Ticket::create([
            'title' => 'Test ticket',
            'customer_id' => $this->customer->id,
        ]);

        $this->assertEquals(TicketStatus::Submitted, $ticket->status);
    }

    public function test_ticket_defaults_to_medium_priority(): void
    {
        $ticket = Ticket::create([
            'title' => 'Test ticket',
            'customer_id' => $this->customer->id,
        ]);

        $this->assertEquals(Priority::Medium, $ticket->priority);
    }
}
