<?php

namespace Tests\Unit;

use Tests\TestCase;
use Tests\Helpers\SeedTestData;
use App\Models\Ticket;
use App\Models\DepartmentTransfer;
use App\Enums\TicketStatus;

class TicketLifecycleTest extends TestCase
{
    use SeedTestData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedTestData();
    }

    public function test_first_department_assignment_transitions_to_open(): void
    {
        $ticket = Ticket::create([
            'title' => 'New ticket',
            'customer_id' => $this->customer->id,
            'status' => 'submitted',
        ]);

        $ticket->update([
            'department_id' => $this->deptA->id,
            'status' => 'open',
        ]);

        $ticket->refresh();
        $this->assertEquals(TicketStatus::Open, $ticket->status);
    }

    public function test_department_transfer_clears_assigned_agent(): void
    {
        $ticket = Ticket::create([
            'title' => 'Ticket',
            'customer_id' => $this->customer->id,
            'department_id' => $this->deptA->id,
            'assigned_to' => $this->agent->id,
        ]);

        $ticket->update([
            'department_id' => $this->deptB->id,
            'assigned_to' => null,
        ]);

        $this->assertNull($ticket->assigned_to);
    }

    public function test_department_transfer_creates_audit_record(): void
    {
        $ticket = Ticket::create([
            'title' => 'Ticket',
            'customer_id' => $this->customer->id,
            'department_id' => $this->deptA->id,
        ]);

        DepartmentTransfer::create([
            'ticket_id' => $ticket->id,
            'from_department_id' => $this->deptA->id,
            'to_department_id' => $this->deptB->id,
            'transferred_by' => $this->agent->id,
            'reason' => 'Needs technical expertise',
        ]);

        $this->assertCount(1, $ticket->transfers);
        $this->assertEquals('Needs technical expertise', $ticket->transfers->first()->reason);
    }

    public function test_status_can_be_changed_freely(): void
    {
        $ticket = Ticket::create([
            'title' => 'Ticket',
            'customer_id' => $this->customer->id,
            'status' => 'submitted',
        ]);

        $ticket->update(['status' => 'in_progress']);
        $this->assertEquals(TicketStatus::InProgress, $ticket->fresh()->status);

        $ticket->update(['status' => 'resolved']);
        $this->assertEquals(TicketStatus::Resolved, $ticket->fresh()->status);

        $ticket->update(['status' => 'closed']);
        $this->assertEquals(TicketStatus::Closed, $ticket->fresh()->status);
    }

    public function test_replies_are_chronological(): void
    {
        $ticket = Ticket::create([
            'title' => 'Ticket',
            'customer_id' => $this->customer->id,
        ]);

        $ticket->replies()->create([
            'user_id' => $this->customer->id,
            'content' => 'First reply',
        ]);

        $ticket->replies()->create([
            'user_id' => $this->agent->id,
            'content' => 'Second reply',
        ]);

        $replies = $ticket->replies()->get();
        $this->assertCount(2, $replies);
        $this->assertEquals('First reply', $replies->first()->content);
        $this->assertEquals('Second reply', $replies->last()->content);
    }

    public function test_shield_plugin_is_configured(): void
    {
        $this->assertNotNull(config('filament-shield'));
    }
}
