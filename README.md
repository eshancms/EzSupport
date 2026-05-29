# EzSupport — Support Ticket System

A simple, role-based, self-hosted support desk or support ticket management system for startups which can be used as a lightweight internal IT ticketing tool. It is a Modern open-source Zendesk alternative for a simple support portal for small to medium teams. 

Tickets flow through departments, get assigned to agents, and carry priorities and due dates. Staff get a dashboard with real-time stats and charts. Customers get a clean portal to create and track their tickets.


## Tech Stack

| Layer | Technology |
|-------|-----------|
| Framework | Laravel 13 (PHP 8.3+) |
| Admin Panel | Filament PHP v5 |
| Auth & Roles | Spatie Laravel Permission + Filament Shield |
| Database | SQLite (dev) / MySQL / PostgreSQL |
| Frontend | Tailwind CSS v4 (via Vite) |
| Charts | Chart.js (via Filament chart widgets) |
| Testing | PHPUnit 12 |

## Features

- **Two separate panels** — Staff (`/support`) and Customers (`/ticket`)
- **Four roles** — super_admin, manager, agent, customer
- **Department-based visibility** — Staff only see tickets assigned to their department
- **Agent assignment** — Specific agents claim ownership within a department
- **Department transfers** — Transfer tickets between departments with required reason notes and full audit trail
- **Ticket lifecycle** — submitted → open → in_progress → resolved → closed (flexible, any staff can change any status)
- **Priorities** — low, medium, high, urgent
- **Categories** — Two-level hierarchy (Category > Subcategory), managed by super_admin
- **Due dates** — Set due dates with overdue badges and "Due Soon" warnings (12-hour window)
- **Internal notes** — Staff-only notes visible across all departments
- **Customer replies** — Flat chronological conversation thread
- **Dashboard widgets** — 6 stat cards, filtered ticket table, 6 charts (status, priority, department, resolved trend, agent performance, overdue)
- **Filament Shield** — Permission management via the admin panel UI
- **Auto-role** — Self-registered customers get the "customer" role automatically

## How It Was Built — Spec-Kit & Ralph Wiggum Method

This project follows the **Ralph Wiggum spec-first development method**: interrogate every requirement, clarify ambiguity, write acceptance scenarios, and THEN design and build.

We used **Spec-Kit** (`specify` CLI v0.8.17), a spec-driven development toolkit that structures the workflow into discrete phases:

```
constitution → specify → clarify → plan → tasks → implement
```

### Spec-Kit Workflow

| Phase | Output | Location |
|-------|--------|----------|
| **Constitution** | Project principles, non-negotiable rules, technical constraints | `.specify/memory/constitution.md` |
| **Specify** | 10 prioritized user stories with Given/When/Then acceptance scenarios, 25 functional requirements, edge cases | `specs/001-support-ticket-system/spec.md` |
| **Clarify** | 4 rounds of deep interrogation covering department routing, visibility, transfer flows, reply threading, due dates, categories, overdue behavior, customer UX, and more | Baked into the spec |
| **Plan** | Full data model (8 migrations, 8 models, 2 enums), permissions matrix, panel architecture, visibility logic | `specs/001-support-ticket-system/plan.md` |
| **Tasks** | 85 actionable tasks across 13 phases, organized by user story priority (P1 → P3) | `specs/001-support-ticket-system/tasks.md` |
| **Implement** | All code built story-by-story, tests written alongside | `app/`, `tests/`, `database/` |

### Key Design Decisions (from Clarify Phase)

- Single department assignment with clear traversal path (not parallel multi-team)
- Submitted/unassigned tickets visible to ALL staff for triage; assigned tickets visible only to that department
- Department transfer requires a reason note that becomes an internal audit record
- Internal notes visible to ALL staff across departments; replies are flat chronological
- Customer ticket creation is intentionally simple — title required, description optional
- Dashboard has 6 stat cards, 6 charts (3 per row), and a filtered ticket table
- All chart Y-axis ticks are whole integers (no fractional counts)

## Quick Start (Local Development)

### Prerequisites

- PHP 8.3+
- Composer 2.x
- Node.js 20+
- SQLite (or MySQL/PostgreSQL)

### Setup

```bash
# 1. Clone the repository
git clone https://github.com/your-org/ezsupport.git
cd ezsupport

# 2. Copy environment file and generate app key
cp .env.example .env
php artisan key:generate

# 3. Configure your database in .env
# SQLite (default — no changes needed):
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/database/database.sqlite

# MySQL:
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=ezsupport
# DB_USERNAME=root
# DB_PASSWORD=

# 4. Install PHP dependencies
composer install

# 5. Install and build frontend assets
npm install
npm run build

# 6. Run migrations and seed demo data
php artisan migrate --force
php artisan db:seed

# 7. Start the development server
php artisan serve
```

### URLs & Default Logins

| Panel | URL | Role | Email | Password |
|-------|-----|------|-------|----------|
| Staff | `http://localhost:8000/support` | super_admin | `admin@example.com` | `password` |
| Customer | `http://localhost:8000/ticket` | customer | `john@example.com` | `password` |

Customers can also self-register at `http://localhost:8000/ticket/register`.

### Demo Accounts (all password: `password`)

| Name | Email | Role | Department |
|------|-------|------|------------|
| Admin User | `admin@example.com` | super_admin | — |
| Support Manager | `support-manager@example.com` | manager | Customer Support |
| Tech Manager | `tech-manager@example.com` | manager | Technical |
| Alice | `alice@example.com` | agent | Customer Support |
| Bob | `bob@example.com` | agent | Customer Support |
| Charlie | `charlie@example.com` | agent | Technical |
| Diana | `diana@example.com` | agent | Billing |
| John | `john@example.com` | customer | — |
| Jane | `jane@example.com` | customer | — |

## Running Tests

```bash
php artisan test
```

## Production Deployment

```bash
# Set production environment
cp .env.example .env
# Edit .env — set APP_ENV=production, APP_DEBUG=false, configure DB

composer install --no-dev --optimize-autoloader
npm ci && npm run build

php artisan key:generate
php artisan storage:link
php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder

# Cache for production
php artisan optimize
```

Create your first super_admin user:

```bash
php artisan make:filament-user
# Follow the prompts. Then assign the super_admin role via Tinker:
php artisan tinker
> $user = App\Models\User::where('email', 'your@email.com')->first();
> $user->assignRole('super_admin');
```

## Directory Structure

```
app/
├── Enums/          # TicketStatus, Priority
├── Filament/
│   ├── Admin/      # Staff panel — Resources, Pages, Widgets
│   └── Support/    # Customer panel — Resources, Pages, Widgets
├── Models/         # Ticket, Department, Category, etc.
├── Policies/       # TicketPolicy (visibility rules)
└── Providers/Filament/
    ├── SupportStaffPanelProvider.php   # /support panel
    └── TicketPanelProvider.php         # /ticket panel
database/
├── migrations/     # All database schema (8 custom + Spatie)
└── seeders/        # RolePermissionSeeder, DemoDataSeeder
specs/
└── 001-support-ticket-system/
    ├── spec.md     # User stories, acceptance scenarios, edge cases
    ├── plan.md     # Data model, panel architecture, permissions matrix
    └── tasks.md    # 85 implementation tasks across 13 phases
tests/
└── Unit/           # TicketModelTest (10), TicketVisibilityTest (16), TicketLifecycleTest (6)
```
