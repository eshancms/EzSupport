# Feature Specification: Support Ticket System

**Feature Branch**: `001-support-ticket-system`

**Created**: 2026-05-29

**Status**: Draft

**Input**: Build a support ticket system using Laravel 13, Filament PHP v5, Spatie permissions, SQLite. Two panels (admin for staff, support for customers). Departments, roles, priorities, categories, due dates, overdue warnings, internal notes, threaded customer replies, department transfers with audit trail, Kanban board view.

---

## Decisions Made During Clarification

| Question | Decision |
|----------|----------|
| Customer account creation | Both: self-registration (auto-role: customer) AND staff can create |
| Ticket lifecycle | Flexible flow — staff can move between any statuses |
| Ticket assignment model | Single department at a time, clear traversal path |
| Visibility after assignment | Hidden from departments not assigned to the ticket |
| Submitter visibility | Agents in unassigned dept can see tickets in "submitted" state with no department |
| Department transfer | Dedicated Transfer button with required note |
| Transfer audit trail | Staff-visible only, records who/when/why |
| Internal note visibility | All staff see all internal notes (regardless of department) |
| Reply visibility | All assigned dept staff and customer see replies |
| Ticket metadata | Due date + two-level category hierarchy |
| Customer ticket creation | Simple: title, description. Priority defaults to medium. No forced category selection. |
| Conversation style | Flat chronological with date/timestamps |
| Ticket list view | Kanban default, table view as toggle |
| Category management | Global, managed by super_admin only |
| Overdue behavior | Red "Overdue" badge. 12-hour pre-due warning to managers. |
| Status change restrictions | None — any staff can change to any status |
| Customer ticket list | Simple table: ID, title, status, priority, last updated |

---

## User Scenarios & Testing

### User Story 1 — Customer Creates a Ticket (Priority: P1) 🎯 MVP

A customer has an issue and needs to submit a ticket. They log into the support panel, go to the Tickets section, and create a new ticket with a title and description. They don't need to pick categories or priorities — it's intentionally simple. The system creates the ticket with status "submitted", priority "medium", no department assigned. The customer can see their own tickets in the support panel.

**Why this priority**: Without ticket creation, nothing else in the system works. This is the entry point for all support interactions. It's also the simplest story to implement — one resource, one model.

**Independent Test**: Login as customer → click "New Ticket" → enter title and description → submit → see the ticket appear in their list. Can also verify staff with any role can create tickets on behalf of customers from the admin panel.

**Acceptance Scenarios**:

1. **Given** a customer is logged into /support, **When** they fill in title "Cannot log in" and description "Password reset not working" and submit, **Then** a ticket is created with status=submitted, priority=medium, and appears in their ticket list.

2. **Given** a customer creates a ticket with only a title (no description), **When** they submit, **Then** the ticket is created successfully. Description is empty/null.

3. **Given** a customer creates a ticket with an empty title, **When** they try to submit, **Then** validation error: title is required.

4. **Given** a staff member is logged into /admin, **When** they create a ticket selecting a customer, **Then** the ticket is created with that customer as the owner.

---

### User Story 2 — Staff Views All Tickets with Dept Visibility (Priority: P1)

Staff members log into the admin panel and see tickets organized by status in a Kanban board. Visibility is role-scoped: super_admins see everything, managers see tickets in their department, agents see tickets in their department. Unassigned/submitted tickets are visible to ALL staff (so anyone can pick them up). Once assigned to a department, only that department's staff can see it.

**Why this priority**: The core operational view. Without visibility rules, the security model collapses. Must be implemented alongside ticket creation because as tickets come in, staff need to see them.

**Independent Test**: Create tickets in various states (unassigned, assigned to dept A, assigned to dept B). Login as agent in dept A. Verify they see unassigned + dept A tickets but NOT dept B tickets.

**Acceptance Scenarios**:

1. **Given** a ticket is submitted with no department, **When** an agent from any department views the ticket list, **Then** the ticket is visible.

2. **Given** a ticket is assigned to department A, **When** an agent from department A views the ticket list, **Then** the ticket is visible.

3. **Given** a ticket is assigned to department A, **When** an agent from department B views the ticket list, **Then** the ticket is NOT visible.

4. **Given** a manager with role=super_admin, **When** they view any ticket, **Then** they see all tickets regardless of department assignment.

5. **Given** the Kanban board is displayed, **When** a staff member clicks a "Table View" toggle, **Then** the view switches to a sortable/filterable table.

---

### User Story 3 — Department Assignment & Transfer (Priority: P1)

A manager or reviewing agent identifies which department should handle a ticket and assigns it. The ticket moves from "submitted" to "open" on first assignment. If the assigned department isn't right, any agent can transfer the ticket to another department via the Transfer button. The transfer requires a reason note, which becomes an internal note with an auto-generated prefix. The full transfer history is visible to staff on the ticket detail page.

**Why this priority**: Department routing is the core operational workflow. Tickets without assignment are visible to everyone — that's the triage state. Assignment is the first staff action after ticket creation.

**Independent Test**: Create a ticket. Assign to dept A. Verify it's visible to dept A agents, hidden from dept B. Transfer to dept B with a note. Verify dept B agents now see it, dept A agents don't.

**Acceptance Scenarios**:

1. **Given** a ticket in "submitted" status with no department, **When** a staff member assigns it to department A, **Then** status changes to "open", department is set to A, and the assignment is logged in the audit trail.

2. **Given** a ticket assigned to department A, **When** an agent clicks "Transfer", selects department B, writes "Needs billing team for refund", and confirms, **Then** department changes to B, the assigned agent is cleared, and an internal note is created with prefix "[Transfer] Dept A → Dept B: Needs billing team for refund".

3. **Given** a ticket has been transferred twice (A→B→C), **When** staff view the ticket detail, **Then** the transfer history shows all three assignments with timestamps.

4. **Given** a ticket is assigned to department A, **When** a staff member tries to transfer without writing a reason, **Then** validation error: reason is required.

---

### User Story 4 — Agent Assigned to Ticket (Priority: P2)

Within a department, a specific agent can take ownership of a ticket. The agent assignment is visible to other department members so they know who's handling it. Any agent in the department can reassign to themselves or another agent in the same department.

**Why this priority**: Agent assignment is a workflow improvement, not a blocking feature. Tickets function without it (anyone in the dept can work on them). This adds accountability tracking.

**Independent Test**: Assign a ticket to dept A. Assign agent X from dept A. Verify the ticket list shows agent X as the assignee. Reassign to agent Y. Verify the change reflects.

**Acceptance Scenarios**:

1. **Given** a ticket assigned to department A with no agent, **When** an agent clicks "Assign to Me", **Then** they become the assigned agent, and the ticket shows their name.

2. **Given** a ticket has agent X assigned (in dept A), **When** agent Y (also in dept A) reassigns to themselves, **Then** agent Y becomes the new assignee.

3. **Given** a ticket is assigned to dept A with agent X, **When** the ticket is transferred to dept B, **Then** the assigned agent is cleared (since agent X is not in dept B).

4. **Given** a ticket has an assigned agent, **When** other staff in that department view the ticket list, **Then** the assignee's name is clearly displayed.

---

### User Story 5 — Internal Notes (Priority: P2)

Staff add internal notes to a ticket that are visible to ALL staff (any department) but NOT to the customer. Notes help document the investigation, decisions, and reminders. Each note shows the author and timestamp.

**Why this priority**: Internal notes are critical for team communication but the ticket system works without them (agents can just... talk to each other). P2 because they become essential as ticket volume grows.

**Independent Test**: Add an internal note to a ticket. Verify it's visible to staff in any department but NOT visible to the customer viewing their ticket in the support panel.

**Acceptance Scenarios**:

1. **Given** a staff member adds an internal note "Checked logs, found auth timeout", **When** any other staff member views the ticket, **Then** the note is visible with author name and timestamp.

2. **Given** a staff member adds an internal note, **When** the customer views their ticket in /support, **Then** the note is NOT visible.

3. **Given** multiple internal notes exist, **When** staff view the ticket detail, **Then** notes are displayed in chronological order with newest first.

---

### User Story 6 — Customer Replies (Threaded Conversation) (Priority: P2)

Customers and staff communicate through replies on the ticket. All replies are visible to both the customer and staff in the assigned department. Replies are displayed in flat chronological order with date/timestamps. This is the public-facing conversation.

**Why this priority**: The public conversation thread is the core customer experience. Without it, support is one-way. P2 because it can be added after the foundational ticket creation and routing works.

**Independent Test**: Customer adds a reply. Staff sees it. Staff responds. Customer sees the response. All in chronological order.

**Acceptance Scenarios**:

1. **Given** a customer views their ticket, **When** they add a reply "Here's the error screenshot", **Then** the reply appears in the conversation thread with their name and timestamp.

2. **Given** a staff member views a ticket, **When** they add a reply "We've identified the issue, fix deploying now", **Then** the reply appears in the conversation thread visible to the customer.

3. **Given** multiple replies exist, **When** either party views the ticket, **Then** replies are displayed in chronological order (oldest first) with clear author attribution.

4. **Given** a ticket that is "closed", **When** a customer adds a reply, **Then** the reply is accepted and the conversation continues (ticket does NOT auto-reopen — status change is a separate explicit action).

---

### User Story 7 — Categories & Priority Management (Priority: P3)

Tickets have a two-level category hierarchy (Category > Subcategory) and a priority level. Super_admins manage the category list globally. Staff can update a ticket's category and priority at any time. Priority defaults to "medium" on creation.

**Why this priority**: Categorization is important for reporting and organization but doesn't block core functionality. The system works without categories (everything is uncategorized). P3 because it enhances after-the-fact workflows.

**Independent Test**: Super_admin creates categories "Billing > Refund", "Technical > Login". Staff assigns these to a ticket. Verify they appear on the ticket and in filters.

**Acceptance Scenarios**:

1. **Given** a super_admin, **When** they create a category "Billing" with subcategories "Refund" and "Invoice", **Then** these options appear in the ticket edit form category selectors.

2. **Given** a ticket with no category, **When** staff edits the ticket and selects "Technical > Performance" and priority "High", **Then** the ticket reflects both selections.

3. **Given** categories are deleted, **When** existing tickets have that category, **Then** the category is set to null (cascade on delete to null).

---

### User Story 8 — Due Dates & Overdue Management (Priority: P3)

Staff can set a due date on tickets. As the due date approaches (12 hours before), the ticket appears in a "Due Soon" widget on the admin dashboard so managers can catch pending tickets. Once past the due date, the ticket displays a red "Overdue" badge. Overdue tickets also appear in an "Overdue" widget.

**Why this priority**: Due dates add accountability and SLA-like tracking but aren't required for the ticket system to function. P3 because they're an enhancement for operational maturity.

**Independent Test**: Set a due date on a ticket. Verify the "Due Soon" widget picks it up 12 hours before. Set a past due date, verify the red "Overdue" badge appears.

**Acceptance Scenarios**:

1. **Given** a ticket with due date 24 hours from now, **When** the due date is 12 hours away, **Then** the ticket appears in the "Tickets Due Soon" widget on the admin dashboard. The widget is visible to managers and super_admins across all departments.

2. **Given** a ticket past its due date and status is NOT resolved or closed, **When** any staff views the ticket list, **Then** a red "Overdue" badge is displayed on that ticket.

3. **Given** a ticket past its due date, **When** the ticket is marked as resolved or closed, **Then** the "Overdue" badge is removed (it's no longer overdue — it's done).

4. **Given** a ticket with no due date set, **When** viewed, **Then** no overdue or due-soon indicators are shown.

---

### User Story 9 — Department Management (Priority: P3)

Super_admins manage departments: create, edit, activate/deactivate. Each department has a name, description, and active status. Deactivating a department doesn't affect existing tickets — it just prevents new assignments to that department. Users (agents and managers) are assigned to departments via the user edit form.

**Why this priority**: Departments are needed for the routing to work (P1 depends on departments existing). But the management UI for departments is a P3 because departments can be seeded directly for MVP.

**Independent Test**: Super_admin creates a department. Assigns users to it. Deactivates it. Verifies existing tickets in that department still function but new assignments can't use it.

**Acceptance Scenarios**:

1. **Given** a super_admin, **When** they create department "Billing" with description "Handles payment issues", **Then** the department is available for ticket assignment.

2. **Given** a department "Legacy Support" with active=false, **When** staff try to assign a ticket to that department, **Then** it's not available in the department selector.

3. **Given** a department is deactivated, **When** viewing existing tickets assigned to that department, **Then** tickets remain accessible and functional.

---

### User Story 10 — Role & User Management (Priority: P3)

Super_admins manage users: create staff accounts, assign roles (super_admin, manager, agent, customer), assign departments to agents/managers. Self-registered users automatically get the "customer" role. The user list is filterable by role and department.

**Why this priority**: User management is admin overhead, not operational. Staff accounts can be created via artisan commands or database seeder for MVP. P3 for the UI.

**Independent Test**: Super_admin creates a new agent user, assigns them to dept A with agent role. The user can log in and sees only dept A's tickets.

**Acceptance Scenarios**:

1. **Given** a super_admin creates a user with role "agent" and department "Technical", **When** that user logs into /admin, **Then** they see only tickets assigned to the Technical department plus unassigned tickets.

2. **Given** a user self-registers on /support, **When** their account is created, **Then** they automatically have the "customer" role and can create/view their own tickets.

3. **Given** a super_admin views the user list, **When** they filter by role "agent", **Then** only users with the agent role are displayed.

---

## Edge Cases

- **Empty ticket list**: When a customer or staff member has no tickets, show an empty state message ("No tickets yet" / "All caught up!"). Not a blank page.
- **Very long titles/descriptions**: Truncate in list view with a limit (e.g., 80 chars for title). Full text in detail view.
- **Rapid status changes**: No rate limiting needed — staff can change status as often as needed.
- **Transfer to deactivated department**: Deactivated departments are not available in the transfer selector. Existing tickets in deactivated departments still function.
- **Agent leaves department**: If an agent is reassigned to a different department, tickets they were assigned to in the old department are cleared (assignee set to null).
- **Customer deleted**: If a customer account is deleted, their tickets are also deleted (cascade). This is intentional — data retention is out of scope.
- **Duplicate transfers**: Transferring to the same department (A → A) is prevented by the UI — the current department is excluded from the transfer selector.
- **Kanban drag limits**: Dragging a ticket to a status column only changes status. It does NOT change department or assignee. Those are separate actions.
- **Notes on closed tickets**: Internal notes can still be added to closed/resolved tickets. The conversation continues even after closure.
- **Concurrent edits**: No optimistic locking for v1. Last write wins. This is acceptable for a support system (not a banking system).

---

## Requirements

### Functional Requirements

- **FR-001**: System MUST provide two separate Filament panels: `/admin` for staff and `/support` for customers.
- **FR-002**: System MUST support four roles via Spatie: super_admin, manager, agent, customer.
- **FR-003**: Customers MUST only see their own tickets in the support panel.
- **FR-004**: System MUST enforce ticket visibility based on department: unassigned tickets visible to all staff; assigned tickets visible only to the assigned department's staff.
- **FR-005**: System MUST allow staff to assign a ticket to one department at a time.
- **FR-006**: System MUST allow staff to transfer a ticket from one department to another, requiring a transfer reason note.
- **FR-007**: System MUST log all department transfers in an audit trail visible to staff.
- **FR-008**: System MUST allow staff to assign a specific agent to a ticket within its department.
- **FR-009**: System MUST clear the assigned agent when a ticket is transferred to a different department.
- **FR-010**: System MUST support internal notes visible to all staff but not to customers.
- **FR-011**: System MUST support flat chronological replies visible to both the customer and assigned department staff.
- **FR-012**: Ticket statuses: submitted, open, in_progress, resolved, closed. Any staff member can change to any status.
- **FR-013**: Ticket priorities: low, medium, high, urgent. Defaults to medium on customer creation.
- **FR-014**: System MUST support a two-level category hierarchy (Category > Subcategory), managed globally by super_admin.
- **FR-015**: System MUST allow staff to set a due date on tickets.
- **FR-016**: System MUST display a red "Overdue" badge on tickets past their due date (if not resolved/closed).
- **FR-017**: System MUST show a "Tickets Due Soon" widget (12-hour pre-due window) visible to managers/super_admins.
- **FR-018**: Staff ticket list default view MUST be a Kanban board organized by status columns. A table view toggle is provided.
- **FR-019**: Customer ticket list MUST be a simple table: ID, title, status, priority, last updated.
- **FR-020**: Self-registered users on /support MUST automatically receive the "customer" role.
- **FR-021**: System MUST allow staff to create tickets on behalf of customers from the admin panel.
- **FR-022**: System MUST allow super_admins to manage departments (create, edit, activate/deactivate).
- **FR-023**: System MUST allow super_admins to manage users (create, edit, assign roles and departments).
- **FR-024**: Deactivated departments MUST NOT appear in department assignment/transfer selectors.
- **FR-025**: Ticket creation by customers MUST require only a title. Description is optional.

### Key Entities

- **User**: Authenticated user with role(s) and optional department. Customers have no department. Agents/managers belong to one department.
- **Department**: Organizational unit with name, description, active status. Contains agents and managers.
- **Ticket**: Core entity. Has title, description, status, priority, customer (creator), department (assigned), assigned agent, category, subcategory, due date. Follows a single-department assignment model.
- **TicketReply**: Flat chronological conversation entry. Visible to customer and staff. Tracks author and timestamp.
- **TicketNote**: Internal staff-only note. Visible to ALL staff regardless of department.
- **DepartmentTransfer**: Audit trail record of department changes. Tracks from_department, to_department, who initiated, why, and when.
- **Category**: Global category with name and optional subcategories (self-referencing or separate table).

## Success Criteria

- **SC-001**: A customer can create a ticket in under 30 seconds from login to submission.
- **SC-002**: Staff can view, assign, and begin working on a newly submitted ticket within 2 clicks from the Kanban board.
- **SC-003**: A department transfer (including writing the reason note) takes under 15 seconds.
- **SC-004**: 100% of ticket visibility is enforced at the query level — no ticket from another department or customer leaks through.
- **SC-005**: The 12-hour "Due Soon" widget accurately reflects all tickets approaching due date across all departments.

## Assumptions

- Staff communication outside the system (phone, email, chat) is out of scope. Agents will use external tools to contact customers.
- No notification system (email, push, in-app) is built in v1. Overdue/due-soon indicators are visual dashboard widgets only.
- SQLite is sufficient for the expected scale. No database migration to MySQL/PostgreSQL is planned.
- No real-time updates. Users refresh the page to see changes.
- A single support organization. No multi-tenancy or org isolation.
- Password-based authentication only. No SSO, OAuth, or 2FA in v1.
- No file attachments on tickets or replies.
- No automated status transitions (e.g., closing stale tickets). All transitions are manual.
- Deleting a customer deletes their tickets (cascade). No soft-delete or archiving in v1.
