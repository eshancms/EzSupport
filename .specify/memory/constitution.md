# Support Ticket System Constitution

## Core Principles

### I. Spec-First Development (NON-NEGOTIABLE)

Every feature begins with a written specification following the Ralph Wiggum method:
- Analyst interrogates requirements exhaustively before any code is designed
- Each user story must have clear acceptance scenarios (Given/When/Then)
- Edge cases must be enumerated before implementation
- Specs live in `.specify/` and are version-controlled alongside code
- No code is written for requirements that haven't been specified

### II. Role-Based Access Control (NON-NEGOTIABLE)

All authorization flows through Spatie Laravel Permission:
- Every permission check uses `hasPermissionTo()`, `hasRole()`, or Spatie middleware
- Never use ad-hoc `if ($user->is_admin)` checks — always go through permissions
- Panel access is gated by role checks in PanelProviders
- Ticket visibility is enforced via a single `scopeVisibleTo()` method on the Ticket model
- All visibility rules live in ONE place: `Ticket::scopeVisibleTo()`

### III. Filament-First UI

All user interfaces are Filament panels:
- Two panels: `/admin` for staff, `/support` for customers
- No custom Blade templates for ticket operations
- No REST API endpoints — Filament handles all CRUD internally
- Custom pages only when Filament's built-in Resource pages don't suffice
- Widgets, not standalone dashboards, for summary views

### IV. Customer Data Isolation (NON-NEGOTIABLE)

Customers must NEVER see other customers' data:
- All queries in the support panel are scoped to `auth()->id()`
- Customer-facing resources use `modifyQueryUsing()` to enforce scope
- No permission can override customer data isolation
- Staff creating tickets for customers is the ONLY exception

### V. Audit Trail Integrity

Every significant state change must be traceable:
- Department transfers are recorded with who initiated and when
- Ticket notes track author and internal/public flag
- Ticket replies maintain threaded parent/child relationships
- Status and priority changes can be reconstructed from timestamps

### VI. Single Department Assignment

Tickets follow a clear traversal path, not parallel multi-team ownership:
- A ticket is assigned to ONE department at a time
- Agents within that department see the ticket
- Transfer to another department clears the previous assignment
- Transfer history is preserved in the department logs
- The assigned agent (if any) belongs to the current department

### VII. Simplicity First

YAGNI — don't build it until the spec demands it:
- No notification system unless specified
- No SLA automation unless specified
- No email integration unless specified
- No real-time broadcasting unless specified
- Start with what's needed, extend later

## Technical Constraints

- **Stack**: Laravel 13, PHP 8.3+, SQLite
- **Admin Panel**: Filament PHP v5
- **Auth**: Spatie Laravel Permission (guard: web)
- **Frontend**: Tailwind CSS v4 (via Vite, Filament-managed)
- **Package Management**: Composer + npm
- **No API layer**: All operations through Filament panels
- **No multi-tenancy**: Single organization support system

## Development Workflow

1. **Specify** — Write user stories with acceptance scenarios
2. **Clarify** — Ask questions about behavior, edge cases, usability
3. **Plan** — Design data model, architecture, panel structure
4. **Task** — Generate implementation tasks organized by user story
5. **Implement** — Build user stories in priority order (P1 → P2 → P3)
6. **Verify** — Test each story independently before moving to the next

## Governance

- This constitution supersedes all other development practices
- Violations must be explicitly justified in implementation plan
- Amendments require documentation and approval
- All code reviews verify constitution compliance

**Version**: 1.0.0 | **Ratified**: 2026-05-29 | **Last Amended**: 2026-05-29
