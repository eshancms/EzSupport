# Implementation Plan: Support Ticket System

**Branch**: `001-support-ticket-system` | **Date**: 2026-05-29 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `/specs/001-support-ticket-system/spec.md`

## Summary

A full-featured support ticket system using Laravel 13 + Filament PHP v5 + Spatie permissions. Two panels (/admin and /support), four roles, single-department ticket routing, Kanban board, internal notes, threaded replies, categories, due dates, overdue widgets.

## Technical Context

**Language/Version**: PHP 8.3+, Laravel 13.8
**Primary Dependencies**: filament/filament v5, spatie/laravel-permission, filament/spatie-laravel-permission-plugin
**Storage**: SQLite
**Testing**: PHPUnit 12.5
**Target Platform**: Linux server, web browser
**Project Type**: Web application (Filament admin panels)
**Performance Goals**: Standard web app — no special performance requirements
**Constraints**: No real-time updates, no notifications, no file uploads
**Scale/Scope**: Single organization, 4 roles, ~10 departments, hundreds of tickets

## Constitution Check

*GATE: Must pass before Phase 0 research.*

| Principle | Status | Notes |
|-----------|--------|-------|
| I. Spec-First | ✅ PASS | Full spec written with 10 user stories, acceptance scenarios, edge cases |
| II. Role-Based Access | ✅ PASS | All auth through Spatie. `scopeVisibleTo()` on Ticket model. |
| III. Filament-First UI | ✅ PASS | Two panels. No custom Blade. No REST API. |
| IV. Customer Data Isolation | ✅ PASS | `modifyQueryUsing()` scopes all customer queries to `auth()->id()` |
| V. Audit Trail Integrity | ✅ PASS | DepartmentTransfer model tracks every move |
| VI. Single Department Assignment | ✅ PASS | Ticket has one department at a time. Transfer clears assignee. |
| VII. Simplicity First | ✅ PASS | No notifications, no file uploads, no real-time, no auto-transitions |

## Project Structure

### Documentation (this feature)

```text
specs/001-support-ticket-system/
├── spec.md              # Feature specification (written)
├── plan.md              # This file
├── data-model.md        # Phase 1 output (below)
└── tasks.md             # Phase 2 output
```

### Source Code

```text
app/
├── Enums/
│   ├── TicketStatus.php
│   └── Priority.php
├── Models/
│   ├── User.php               # Modified: HasRoles, department()
│   ├── Department.php
│   ├── Ticket.php              # scopeVisibleTo(), relationships
│   ├── DepartmentTransfer.php  # Audit trail
│   ├── TicketNote.php
│   ├── TicketReply.php
│   ├── Category.php
│   └── Subcategory.php
├── Policies/
│   └── TicketPolicy.php        # view, create, update, delete
├── Providers/
│   └── Filament/
│       ├── AdminPanelProvider.php
│       └── SupportPanelProvider.php
└── Filament/
    ├── Admin/
    │   ├── Resources/
    │   │   ├── TicketResource/
    │   │   │   ├── TicketResource.php
    │   │   │   ├── Pages/ (ListTickets, CreateTicket, EditTicket)
    │   │   │   └── RelationManagers/
    │   │   │       ├── TicketNotesRelationManager.php
    │   │   │       ├── TicketRepliesRelationManager.php
    │   │   │       └── TransferHistoryRelationManager.php
    │   │   ├── DepartmentResource/
    │   │   ├── UserResource/
    │   │   └── CategoryResource/
    │   ├── Pages/
    │   │   └── Dashboard.php
    │   └── Widgets/
    │       ├── TicketsDueSoonWidget.php
    │       └── AgentAssignedWidget.php
    └── Support/
        ├── Resources/
        │   └── TicketResource/
        │       ├── TicketResource.php
        │       └── Pages/ (ListTickets, CreateTicket, EditTicket)
        ├── Pages/
        │   └── Dashboard.php
        └── Widgets/
            └── MyTicketsWidget.php
config/
├── filament.php
└── permission.php
database/
├── migrations/
│   ├── ..._create_permission_tables.php (Spatie)
│   ├── ..._create_departments_table.php
│   ├── ..._add_department_fields_to_users_table.php
│   ├── ..._create_categories_table.php
│   ├── ..._create_subcategories_table.php
│   ├── ..._create_tickets_table.php
│   ├── ..._create_department_transfers_table.php
│   ├── ..._create_ticket_notes_table.php
│   └── ..._create_ticket_replies_table.php
└── seeders/
    ├── RolePermissionSeeder.php
    └── DemoDataSeeder.php
bootstrap/
└── providers.php              # Register panel providers
```

---

## Data Model

### Migration Sequence

1. Spatie permission tables (auto-published)
2. `create_departments_table`
3. `add_department_fields_to_users_table` — adds `department_id` (nullable FK)
4. `create_categories_table`
5. `create_subcategories_table` (FK to categories, nullable parent for hierarchy)
6. `create_tickets_table`
7. `create_department_transfers_table`
8. `create_ticket_notes_table`
9. `create_ticket_replies_table`

### `departments`

| Column | Type | Notes |
|--------|------|-------|
| id | bigIncrements | |
| name | string(100) | unique |
| description | text | nullable |
| is_active | boolean | default true |
| timestamps | | |

### `users` (modified)

Add to existing table:
| Column | Type | Notes |
|--------|------|-------|
| department_id | foreignId | nullable → departments |

### `categories`

| Column | Type | Notes |
|--------|------|-------|
| id | bigIncrements | |
| name | string(100) | unique |
| timestamps | | |

### `subcategories`

| Column | Type | Notes |
|--------|------|-------|
| id | bigIncrements | |
| category_id | foreignId | → categories, cascade |
| name | string(100) | |
| timestamps | | |

Unique: `['category_id', 'name']`

### `tickets`

| Column | Type | Notes |
|--------|------|-------|
| id | bigIncrements | |
| title | string(255) | |
| description | text | nullable |
| status | string(30) | default 'submitted' |
| priority | string(20) | default 'medium' |
| customer_id | foreignId | → users, cascade |
| department_id | foreignId | nullable → departments, nullOnDelete |
| assigned_to | foreignId | nullable → users, nullOnDelete |
| category_id | foreignId | nullable → categories, nullOnDelete |
| subcategory_id | foreignId | nullable → subcategories, nullOnDelete |
| due_date | timestamp | nullable |
| timestamps | | |

Indexes: `status`, `priority`, `customer_id`, `department_id`, `assigned_to`, `due_date`

### `department_transfers`

| Column | Type | Notes |
|--------|------|-------|
| id | bigIncrements | |
| ticket_id | foreignId | → tickets, cascade |
| from_department_id | foreignId | nullable → departments (null = first assignment) |
| to_department_id | foreignId | → departments |
| transferred_by | foreignId | → users |
| reason | text | required transfer note |
| timestamps | | |

### `ticket_notes`

| Column | Type | Notes |
|--------|------|-------|
| id | bigIncrements | |
| ticket_id | foreignId | → tickets, cascade |
| user_id | foreignId | → users, cascade |
| content | text | |
| is_internal | boolean | default true |
| timestamps | | |

### `ticket_replies`

| Column | Type | Notes |
|--------|------|-------|
| id | bigIncrements | |
| ticket_id | foreignId | → tickets, cascade |
| user_id | foreignId | → users, cascade |
| content | text | |
| timestamps | | |

(Flat chronological — no parent_id for threading per spec decision)

---

## Model Relationships

### User
```php
department() → BelongsTo(Department)
tickets() → HasMany(Ticket, 'customer_id')
assignedTickets() → HasMany(Ticket, 'assigned_to')
transfers() → HasMany(DepartmentTransfer, 'transferred_by')
notes() → HasMany(TicketNote)
replies() → HasMany(TicketReply)
isStaff(): bool → hasAnyRole(['super_admin', 'manager', 'agent'])
isCustomer(): bool → hasRole('customer')
```

### Department
```php
users() → HasMany(User)
tickets() → HasMany(Ticket)
scopeActive(): scope
```

### Ticket
```php
customer() → BelongsTo(User, 'customer_id')
department() → BelongsTo(Department)
assignee() → BelongsTo(User, 'assigned_to')
category() → BelongsTo(Category)
subcategory() → BelongsTo(Subcategory)
transfers() → HasMany(DepartmentTransfer)  // ordered by created_at
notes() → HasMany(TicketNote)              // ordered by created_at desc
replies() → HasMany(TicketReply)           // ordered by created_at asc

scopeVisibleTo(User $user):
  if $user->hasPermissionTo('view_all_tickets') → no scope
  if $user->isCustomer() → where('customer_id', $user->id)
  if $user->hasRole('agent') or 'manager' →
    where(fn ($q) use ($user) {
      $q->whereNull('department_id')  // unassigned = visible to all
        ->orWhere('department_id', $user->department_id)  // assigned to my dept
    })
```

### DepartmentTransfer
```php
ticket() → BelongsTo(Ticket)
fromDepartment() → BelongsTo(Department, 'from_department_id')
toDepartment() → BelongsTo(Department, 'to_department_id')
transferredBy() → BelongsTo(User, 'transferred_by')
```

### TicketNote
```php
ticket() → BelongsTo(Ticket)
user() → BelongsTo(User)
```

### TicketReply
```php
ticket() → BelongsTo(Ticket)
user() → BelongsTo(User)
```

---

## Enums

### TicketStatus
```php
enum TicketStatus: string {
    case Submitted  = 'submitted';
    case Open       = 'open';
    case InProgress = 'in_progress';
    case Resolved   = 'resolved';
    case Closed     = 'closed';
}
```

### Priority
```php
enum Priority: string {
    case Low    = 'low';
    case Medium = 'medium';
    case High   = 'high';
    case Urgent = 'urgent';
}
```

---

## Permissions & Roles

### Roles
- `super_admin` — all permissions
- `manager` — department-level management + view all tickets + assign/transfer
- `agent` — department-scoped ticket handling
- `customer` — own tickets only

### Permissions

| Permission | super_admin | manager | agent | customer |
|---|---|---|---|---|
| access_admin_panel | ✓ | ✓ | ✓ | ✗ |
| access_support_panel | ✓ | ✓ | ✓ | ✓ |
| view_all_tickets | ✓ | ✓ | ✗ | ✗ |
| create_tickets | ✓ | ✓ | ✓ | ✓ |
| assign_department | ✓ | ✓ | ✓ | ✗ |
| transfer_department | ✓ | ✓ | ✓ | ✗ |
| assign_agent | ✓ | ✓ | ✓ | ✗ |
| change_ticket_status | ✓ | ✓ | ✓ | ✗ |
| change_ticket_priority | ✓ | ✓ | ✓ | ✗ |
| add_internal_notes | ✓ | ✓ | ✓ | ✗ |
| add_replies | ✓ | ✓ | ✓ | ✓ |
| manage_departments | ✓ | ✗ | ✗ | ✗ |
| manage_categories | ✓ | ✗ | ✗ | ✗ |
| manage_users | ✓ | ✗ | ✗ | ✗ |

---

## Panel Configuration

### Admin Panel (`/admin`)
- Provider: `AdminPanelProvider`
- Auto-discovery namespace: `App\Filament\Admin`
- Access gate: `auth()->user()?->isStaff()`
- Plugin: `SpatieLaravelPermissionPlugin`
- Features: login, password reset
- Default page: Dashboard with "Due Soon" widget + agent assignment widget

**Resources registered**:
- `TicketResource` — Kanban list, create, edit, with relation managers
- `DepartmentResource` — CRUD for departments
- `UserResource` — CRUD for users with role/permission management
- `CategoryResource` — CRUD for categories/subcategories

### Support Panel (`/support`)
- Provider: `SupportPanelProvider`
- Auto-discovery namespace: `App\Filament\Support`
- Access gate: `auth()->check()` (any authenticated user)
- Features: login, self-registration
- Default page: Dashboard with customer's ticket summary

**Resources registered**:
- `TicketResource` — list own tickets, create new, view with replies

---

## Key Behaviors

### Ticket Visibility (`scopeVisibleTo`)
```
SUPER_ADMIN / MANAGER (view_all_tickets):  ALL tickets
AGENT / MANAGER (no view_all_tickets):
  → Unassigned tickets (department_id = null): VISIBLE
  → Tickets in agent's department: VISIBLE
  → Tickets in OTHER departments: HIDDEN
CUSTOMER:
  → Own tickets (customer_id = auth()->id()): VISIBLE
  → Others' tickets: HIDDEN
```

### Department Assignment Flow
1. Ticket created → status = submitted, department = null
2. Staff assigns department → status → open, department = set, transfer record created
3. Agent assigns themselves → assigned_to = agent
4. Transfer to new department → department changes, assigned_to = null, transfer record created with required reason note

### Transfer Process
1. Staff clicks "Transfer" action button (visible on ticket edit page)
2. Modal opens with: Department selector (excluding current dept), Reason textarea (required)
3. On submit: new DepartmentTransfer created, ticket.department_id updated, ticket.assigned_to = null
4. Transfer appears in TransferHistoryRelationManager on ticket detail

### Due Date Widget
- Query: tickets where due_date BETWEEN now AND now+12hours, status NOT IN (resolved, closed)
- Visible to: managers and super_admins
- Shows: ticket ID, title, due date, current status, department

### Kanban Board
- Five columns: Submitted, Open, In Progress, Resolved, Closed
- Each column shows ticket cards: title, priority badge, customer name, due date (if set), overdue badge (if applicable)
- Cards are draggable between columns (Filament's built-in Kanban)
- Dragging a card changes the ticket's status
- Filter persists between Kanban and Table views (same filters used for both)

---

## Package Installation Order

```bash
# 1. Spatie Permissions (creates migrations first)
composer require spatie/laravel-permission
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"

# 2. Filament
composer require filament/filament

# 3. Filament Spatie plugin
composer require filament/spatie-laravel-permission-plugin

# 4. Run Spatie migrations
php artisan migrate

# 5. Install Filament panel scaffolding
php artisan filament:install --panels

# 6. Rebuild frontend assets
npm install && npm run build
```
