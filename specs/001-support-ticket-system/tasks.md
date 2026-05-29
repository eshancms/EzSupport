# Tasks: Support Ticket System

**Input**: Design documents from `/specs/001-support-ticket-system/`

**Prerequisites**: plan.md (complete), spec.md (complete with user stories)

**Tests**: Not explicitly requested — skip test tasks. Verification via manual testing.

**Organization**: Tasks grouped by user story for independent implementation.

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Project initialization, package installation, basic scaffolding

- [ ] T001 Install packages: spatie/laravel-permission, filament/filament, filament/spatie-laravel-permission-plugin via composer
- [ ] T002 Create PHP enums: app/Enums/TicketStatus.php, app/Enums/Priority.php
- [ ] T003 Run php artisan filament:install --panels to scaffold admin panel
- [ ] T004 [P] Create database/migrations/..._create_departments_table.php and run migrate
- [ ] T005 [P] Create database/migrations/..._add_department_id_to_users_table.php and run migrate
- [ ] T006 [P] Create database/migrations/..._create_categories_table.php and run migrate
- [ ] T007 [P] Create database/migrations/..._create_subcategories_table.php and run migrate
- [ ] T008 [P] Create database/migrations/..._create_tickets_table.php and run migrate
- [ ] T009 [P] Create database/migrations/..._create_department_transfers_table.php and run migrate
- [ ] T010 [P] Create database/migrations/..._create_ticket_notes_table.php and run migrate
- [ ] T011 [P] Create database/migrations/..._create_ticket_replies_table.php and run migrate
- [ ] T012 Run php artisan migrate to apply all migrations

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Core models, roles, permissions, and panel providers that ALL user stories depend on

- [ ] T013 Create Department model in app/Models/Department.php with relationships
- [ ] T014 Modify User model: add HasRoles trait, department() relationship, isStaff()/isCustomer() helpers
- [ ] T015 [P] Create Category model in app/Models/Category.php
- [ ] T016 [P] Create Subcategory model in app/Models/Subcategory.php
- [ ] T017 Create Ticket model in app/Models/Ticket.php with ALL relationships, casts (enum), and scopeVisibleTo()
- [ ] T018 [P] Create DepartmentTransfer model in app/Models/DepartmentTransfer.php
- [ ] T019 [P] Create TicketNote model in app/Models/TicketNote.php
- [ ] T020 [P] Create TicketReply model in app/Models/TicketReply.php
- [ ] T021 Create RolePermissionSeeder: all 4 roles + 14 permissions from plan.md
- [ ] T022 Create DemoDataSeeder: 3 departments, 1 super_admin, 2 managers, 4 agents, 5 customers, sample tickets
- [ ] T023 Update DatabaseSeeder to call RolePermissionSeeder + DemoDataSeeder
- [ ] T024 Run php artisan db:seed to populate database
- [ ] T025 Create app/Policies/TicketPolicy.php: view, viewAny, create, update using scopeVisibleTo()
- [ ] T026 Create app/Providers/Filament/AdminPanelProvider.php with staff access gate + Spatie plugin
- [ ] T027 Create app/Providers/Filament/SupportPanelProvider.php with customer access gate + self-registration
- [ ] T028 Register both panel providers in bootstrap/providers.php
- [ ] T029 Create admin user: php artisan make:filament-user (super_admin, first login)

---

## Phase 3: User Story 1 — Customer Creates a Ticket (Priority: P1) 🎯 MVP

**Goal**: Customer logs into /support, creates ticket with title + optional description. Simple, fast.

**Independent Test**: Login as customer → New Ticket → type title → submit → see in list.

- [ ] T030 [US1] Create app/Filament/Support/Resources/TicketResource/TicketResource.php
- [ ] T031 [US1] Create app/Filament/Support/Resources/TicketResource/Pages/ListTickets.php (scoped to auth()->id())
- [ ] T032 [US1] Create app/Filament/Support/Resources/TicketResource/Pages/CreateTicket.php (title required, description optional, priority defaults medium)
- [ ] T033 [US1] Create app/Filament/Support/Resources/TicketResource/Pages/EditTicket.php (view ticket, show replies)
- [ ] T034 [US1] Build npm run build and verify /support panel loads
- [ ] T035 [US1] Manual test: register as customer, create ticket, verify it appears in list

---

## Phase 4: User Story 2 — Staff Views Tickets with Visibility (Priority: P1)

**Goal**: Staff log into /admin, see Kanban board. Visibility scoped by department + role.

**Independent Test**: Create tickets in various states. Login as agents in different depts. Verify visibility matches scopeVisibleTo() rules.

- [ ] T036 [US2] Create app/Filament/Admin/Resources/TicketResource/TicketResource.php with form + table + Kanban config
- [ ] T037 [US2] Create app/Filament/Admin/Resources/TicketResource/Pages/ListTickets.php (Kanban view with status columns)
- [ ] T038 [US2] Create app/Filament/Admin/Resources/TicketResource/Pages/CreateTicket.php (staff creates for any customer)
- [ ] T039 [US2] Create app/Filament/Admin/Resources/TicketResource/Pages/EditTicket.php (full ticket edit)
- [ ] T040 [US2] Apply TicketPolicy to TicketResource (authorizeResource in boot or class-level)
- [ ] T041 [US2] Set up Kanban board: 5 columns (submitted, open, in_progress, resolved, closed), draggable cards
- [ ] T042 [US2] Add table view toggle button on ListTickets page
- [ ] T043 [US2] Manual test: verify agent in dept A sees unassigned + dept A tickets, NOT dept B tickets

---

## Phase 5: User Story 3 — Department Assignment & Transfer (Priority: P1)

**Goal**: Staff assign ticket to department. Transfer between departments with required reason note. Audit trail visible.

**Independent Test**: Assign ticket to dept A. Verify visibility. Transfer to dept B with note. Verify dept B sees it, dept A doesn't. Check transfer history.

- [ ] T044 [US3] Add department assignment form field on admin TicketResource EditTicket page (Select, active depts only)
- [ ] T045 [US3] Create Transfer action button (modal: department selector + reason textarea, required)
- [ ] T046 [US3] Implement transfer logic: create DepartmentTransfer record, update ticket.department_id, clear ticket.assigned_to
- [ ] T047 [US3] Create app/Filament/Admin/Resources/TicketResource/RelationManagers/TransferHistoryRelationManager.php
- [ ] T048 [US3] On first department assignment: auto-transition status submitted → open
- [ ] T049 [US3] Manual test: transfer with reason, verify audit trail, verify visibility change

---

## Phase 6: User Story 4 — Agent Assignment (Priority: P2)

**Goal**: Within a department, assign a specific agent to a ticket. Clear on transfer.

**Independent Test**: Assign agent X in dept A to ticket. Verify display. Transfer to dept B, verify agent cleared.

- [ ] T050 [US4] Add assigned_to form field on admin TicketResource EditTicket page (Select, agents in current dept only)
- [ ] T051 [US4] Add "Assign to Me" quick action button on ticket edit page
- [ ] T052 [US4] In transfer logic: clear ticket.assigned_to when department changes

---

## Phase 7: User Story 5 — Internal Notes (Priority: P2)

**Goal**: Staff add notes visible to all staff, hidden from customers.

**Independent Test**: Add internal note. Verify other dept agent sees it. Verify customer does NOT see it.

- [ ] T053 [US5] Create app/Filament/Admin/Resources/TicketResource/RelationManagers/TicketNotesRelationManager.php
- [ ] T054 [US5] Configure notes table: author, content (truncated), internal badge, timestamp. Create form: content rich editor, is_internal toggle (default true)
- [ ] T055 [US5] Manual test: add internal note as dept A agent, verify dept B agent sees it, verify customer does NOT

---

## Phase 8: User Story 6 — Customer Replies (Priority: P2)

**Goal**: Flat chronological conversation visible to customer + dept staff.

**Independent Test**: Customer adds reply → staff sees it → staff responds → customer sees response.

- [ ] T056 [US6] Create app/Filament/Admin/Resources/TicketResource/RelationManagers/TicketRepliesRelationManager.php
- [ ] T057 [US6] Configure replies table: author, content, timestamp. Create form: content rich editor. Flat chronological display.
- [ ] T058 [US6] Add TicketRepliesRelationManager to support panel TicketResource EditTicket page (customer sees & adds replies)
- [ ] T059 [US6] Manual test: full round-trip conversation between customer and staff

---

## Phase 9: User Story 7 — Categories & Priority (Priority: P3)

**Goal**: Two-level category hierarchy, super_admin managed. Staff assign categories and change priority.

**Independent Test**: Super_admin creates category+subcategory. Staff assigns to ticket. Verify display.

- [ ] T060 [US7] Create app/Filament/Admin/Resources/CategoryResource.php (CRUD for categories)
- [ ] T061 [US7] Add CategoryResource pages: List, Create, Edit
- [ ] T062 [US7] In CategoryResource Edit page, add Subcategory relation manager (inline CRUD for subcategories under a category)
- [ ] T063 [US7] Add category + subcategory + priority fields to admin TicketResource form
- [ ] T064 [US7] Add priority badge to Kanban card display

---

## Phase 10: User Story 8 — Due Dates & Overdue Management (Priority: P3)

**Goal**: Set due dates. Overdue badge. "Due Soon" widget (12-hour window) for managers.

**Independent Test**: Set due date 6 hours from now → appears in widget. Set past due date → red badge appears.

- [ ] T065 [US8] Add due_date field to admin TicketResource form (DateTimePicker)
- [ ] T066 [US8] Add overdue badge logic to Kanban card + table view (red badge if past due and not resolved/closed)
- [ ] T067 [US8] Create app/Filament/Admin/Widgets/TicketsDueSoonWidget.php (tickets due within 12 hours, not resolved/closed)
- [ ] T068 [US8] Create app/Filament/Admin/Pages/Dashboard.php (register TicketsDueSoonWidget + AgentAssignedWidget)
- [ ] T069 [US8] Create app/Filament/Admin/Widgets/AgentAssignedWidget.php (table of tickets assigned to current user)
- [ ] T070 [US8] Create app/Filament/Support/Widgets/MyTicketsWidget.php (stats: open, resolved, total)
- [ ] T071 [US8] Create app/Filament/Support/Pages/Dashboard.php (register MyTicketsWidget)

---

## Phase 11: User Story 9 — Department Management (Priority: P3)

**Goal**: Super_admin CRUD for departments with activate/deactivate.

**Independent Test**: Create dept, assign users, deactivate, verify it disappears from transfer selectors.

- [ ] T072 [US9] Create app/Filament/Admin/Resources/DepartmentResource.php (CRUD)
- [ ] T073 [US9] Create DepartmentResource pages: List, Create, Edit
- [ ] T074 [US9] On DepartmentResource Edit page, add Users relation manager (shows agents/managers in dept)
- [ ] T075 [US9] Add is_active toggle to DepartmentResource form
- [ ] T076 [US9] Filter department selectors (in ticket assignment/transfer) to only active departments

---

## Phase 12: User Story 10 — Role & User Management (Priority: P3)

**Goal**: Super_admin manages users, roles, departments in admin panel.

**Independent Test**: Create agent user, assign dept. Login, verify dept-scoped visibility.

- [ ] T077 [US10] Create app/Filament/Admin/Resources/UserResource.php (CRUD with Spatie role/permission fields)
- [ ] T078 [US10] Create UserResource pages: List, Create, Edit
- [ ] T079 [US10] Add role checkbox list + department select to UserResource form
- [ ] T080 [US10] Configure self-registration on support panel to auto-assign customer role

---

## Phase 13: Polish & Verification

- [ ] T081 Ensure all buttons/actions have proper permission checks (visible/canAccess)
- [ ] T082 Verify customer panel data isolation (no cross-customer leaks)
- [ ] T083 Verify staff visibility scopes (no cross-department leaks)
- [ ] T084 Run npm run build for production assets
- [ ] T085 Full end-to-end manual test: customer creates ticket → staff sees unassigned → assign dept → assign agent → add notes/replies → transfer dept → resolve → close

---

## Dependencies & Execution Order

### Phase Dependencies
- **Setup (Phase 1)**: No dependencies — start immediately
- **Foundational (Phase 2)**: Depends on Setup completion — **BLOCKS ALL USER STORIES**
- **User Story 1 (Phase 3)**: Depends on Foundational
- **User Story 2 (Phase 4)**: Depends on Foundational. Can run parallel with US1.
- **User Story 3 (Phase 5)**: Depends on US2 (needs admin TicketResource to exist)
- **User Story 4 (Phase 6)**: Depends on US3 (needs department assignment to exist)
- **User Story 5 (Phase 7)**: Depends on US2 (needs admin TicketResource to exist)
- **User Story 6 (Phase 8)**: Depends on US2 (needs admin TicketResource to exist) + US1 (support panel TicketResource)
- **User Story 7 (Phase 9)**: Depends on Foundational
- **User Story 8 (Phase 10)**: Depends on US2 (needs admin TicketResource)
- **User Story 9 (Phase 11)**: Depends on Foundational
- **User Story 10 (Phase 12)**: Depends on Foundational
- **Polish (Phase 13)**: Depends on all user stories

### Parallel Opportunities
- US1 + US2 can be developed in parallel after Foundational
- US5 + US6 + US8 can be developed in parallel after US2
- US7 + US9 + US10 can be developed in parallel after Foundational
