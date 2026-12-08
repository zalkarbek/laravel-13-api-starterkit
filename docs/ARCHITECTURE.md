# Laravel Architecture Standard

> **Project architecture:** Laravel-native Modular Monolith + Domain/Feature-oriented design + Application Actions/Use Cases + DDD-lite + Hexagonal boundaries.
>
> **Status:** Mandatory project standard  
> **Target:** Laravel 13+, PHP 8.4+  
> **Purpose:** Keep a new Laravel codebase modular, understandable, testable, AI-agent-friendly, and ready to evolve without premature microservices or academic overengineering.

---

## 1. Architectural Decision

This project MUST be implemented as a **Modular Monolith**.

The application is one deployable Laravel application, but business capabilities are separated into explicit modules.

The default architectural flow is:

```text
Presentation
    ↓
Application
    ↓
Domain
    ↑
Infrastructure implements Domain/Application ports
```

The practical formula is:

```text
Laravel-native Modular Monolith
+ Feature / Domain modules
+ Application Actions / Use Cases
+ DDD-lite
+ Hexagonal boundaries at external edges
+ CQRS-lite where useful
+ Events / Jobs for asynchronous workflows
```

This project MUST NOT start as microservices unless a separate ADR explicitly justifies that decision.

---

# 2. Core Principles

## 2.1 Business-first organization

Code MUST be organized primarily around business capabilities, not around framework artifact types.

Prefer:

```text
app/
└── Modules/
    ├── Booking/
    ├── Hotel/
    ├── Payment/
    ├── Supplier/
    └── User/
```

Avoid a project-wide organization such as:

```text
app/
├── Controllers/
├── Services/
├── Repositories/
├── DTOs/
└── Models/
```

Framework-wide directories are allowed only for truly application-global infrastructure.

---

## 2.2 Laravel-native, not framework-hostile

Laravel is the runtime and framework of this application.

Use Laravel features when they solve the problem well:

- Service Container and dependency injection
- Eloquent
- Form Requests
- API Resources
- Policies / Gates
- Events / Listeners
- Queues / Jobs
- Notifications
- Cache
- Filesystem
- Scheduler
- Artisan
- Laravel testing facilities

Do NOT introduce abstractions solely to hide Laravel from Laravel.

---

## 2.3 DDD-lite

Use Domain-Driven Design selectively.

Use these concepts when they make business rules clearer:

- modules / bounded business capabilities
- ubiquitous business terminology
- Value Objects
- Enums
- domain exceptions
- domain policies/rules
- domain events
- explicit state transitions
- aggregates only where consistency boundaries are real

Do NOT automatically create:

- Entity + ORM Model pairs
- Mapper classes for every model
- Repository interfaces for every table
- Factory classes for trivial construction
- Command + Handler pairs for every action
- Domain Services when a simple method or Action is sufficient

The architecture optimizes for **clarity and changeability**, not the maximum number of patterns.

---

# 3. Dependency Rules

These rules are mandatory.

## 3.1 Presentation layer

Presentation may depend on:

```text
Presentation → Application
Presentation → Domain (read-only types where useful)
```

Presentation MUST NOT contain business workflows.

Typical responsibilities:

- routes
- controllers
- Form Requests
- API Resources
- middleware
- CLI commands
- input normalization
- authentication context extraction
- response mapping

A controller should normally:

1. receive validated input;
2. create/pass a DTO;
3. invoke one Action / Use Case or Query;
4. return a Resource / response.

---

## 3.2 Application layer

Application coordinates business use cases.

It may depend on:

```text
Application → Domain
Application → declared ports/contracts
```

Typical responsibilities:

- Actions / Use Cases
- application DTOs
- Commands, only when useful
- Queries
- transaction orchestration
- authorization orchestration when use-case-specific
- calling domain behavior
- dispatching jobs/events
- coordinating multiple ports

Application MUST NOT contain HTTP-specific concerns.

Do not pass `Illuminate\Http\Request` into Actions.

---

## 3.3 Domain layer

Domain contains business language and business rules.

Typical responsibilities:

- domain models
- Value Objects
- Enums
- business rules/policies
- domain exceptions
- domain events
- contracts/ports that represent business-required external capabilities

Domain MUST NOT depend directly on:

- controllers
- requests
- API resources
- third-party SDKs
- concrete HTTP clients
- concrete payment gateways
- concrete supplier clients
- concrete cloud/storage adapters

### Laravel-native exception

This project uses **DDD-lite**.

Eloquent models MAY be used as domain models when that keeps the design simpler.

Do not create separate pure-PHP entities just to satisfy a theoretical architecture rule.

If a domain becomes sufficiently complex that persistence concerns actively damage the model, an ADR may introduce a separate domain entity/persistence model for that module.

---

## 3.4 Infrastructure layer

Infrastructure implements technical details.

Typical responsibilities:

- external API adapters
- payment provider adapters
- repository implementations where repositories are justified
- HTTP clients
- persistence-specific implementations
- filesystem/storage implementations
- email/SMS provider integrations
- framework bindings
- technical cache implementations

Infrastructure depends inward:

```text
Infrastructure → Domain/Application contracts
```

Application and Domain MUST NOT import concrete Infrastructure adapters.

---

# 4. Standard Module Structure

Use this structure as the default:

```text
app/
├── Modules/
│   ├── Example/
│   │   ├── Application/
│   │   │   ├── Actions/
│   │   │   ├── Queries/
│   │   │   ├── DTO/
│   │   │   └── Contracts/
│   │   │
│   │   ├── Domain/
│   │   │   ├── Models/
│   │   │   ├── ValueObjects/
│   │   │   ├── Enums/
│   │   │   ├── Rules/
│   │   │   ├── Events/
│   │   │   ├── Exceptions/
│   │   │   └── Contracts/
│   │   │
│   │   ├── Infrastructure/
│   │   │   ├── Persistence/
│   │   │   ├── Integrations/
│   │   │   └── Providers/
│   │   │
│   │   └── Presentation/
│   │       ├── Http/
│   │       │   ├── Controllers/
│   │       │   ├── Requests/
│   │       │   ├── Resources/
│   │       │   └── Middleware/
│   │       ├── Console/
│   │       └── Routes/
│   │
│   └── ...
│
├── Shared/
│   ├── Domain/
│   ├── Application/
│   └── Infrastructure/
│
└── Providers/
```

Directories SHOULD be created only when used. Empty ceremony is discouraged.

---

# 5. Namespace Convention

Example:

```php
App\Modules\Booking\Application\Actions\CreateBookingAction
App\Modules\Booking\Application\DTO\CreateBookingData
App\Modules\Booking\Domain\Models\Booking
App\Modules\Booking\Domain\Enums\BookingStatus
App\Modules\Booking\Domain\ValueObjects\BookingNumber
App\Modules\Booking\Infrastructure\Integrations\SupplierX\SupplierXAdapter
App\Modules\Booking\Presentation\Http\Controllers\BookingController
```

---

# 6. Actions / Use Cases

Each business operation SHOULD have one clear application entry point.

Examples:

```text
CreateBookingAction
CancelBookingAction
ConfirmBookingAction
CreatePaymentAction
RegisterUserAction
ChangeHotelAvailabilityAction
```

Preferred API:

```php
final readonly class CreateBookingAction
{
    public function __construct(
        private BookingRepository $bookings,
        private PaymentGateway $payments,
    ) {}

    public function execute(CreateBookingData $data): Booking
    {
        // orchestration
    }
}
```

`execute()` is the default method name for Actions.

Use `handle()` only when Laravel specifically expects `handle()` or when the object represents a Job/Listener/Command.

## Actions MUST

- represent one use case;
- have explicit typed inputs;
- have explicit typed outputs when practical;
- remain independent of HTTP requests;
- coordinate instead of becoming giant god services;
- use transactions when the use case defines an atomic write boundary.

## Actions MUST NOT

- read arbitrary globals;
- parse request query strings;
- return HTTP responses;
- contain supplier SDK implementation details;
- become generic `SomethingService` dumping grounds.

---

# 7. DTO Rules

Use DTOs at boundaries where structured input matters.

Example:

```php
final readonly class CreateBookingData
{
    public function __construct(
        public string $hotelId,
        public CarbonImmutable $checkIn,
        public CarbonImmutable $checkOut,
        public int $guests,
    ) {}
}
```

DTOs SHOULD:

- be immutable where practical;
- use strict types;
- use domain Enums / Value Objects where useful;
- avoid carrying the full HTTP Request;
- represent application intent.

DTOs do not need to mirror database columns.

---

# 8. Eloquent Model Rules

Eloquent is allowed and encouraged where appropriate.

Models SHOULD contain:

- casts
- relationships
- local scopes
- simple invariants
- meaningful domain behavior
- state transitions that naturally belong to the model

Avoid:

- giant models with unrelated workflows;
- HTTP awareness;
- concrete external API calls;
- giant reporting queries mixed with mutation behavior;
- hidden side effects in accessors/mutators.

Prefer explicit methods:

```php
$booking->confirm();
$booking->cancel($reason);
$invoice->markAsPaid($paymentId);
```

over scattered assignments:

```php
$booking->status = 'confirmed';
$booking->confirmed_at = now();
$booking->save();
```

when the transition has business meaning.

---

# 9. Repository Rules

Repositories are **not mandatory for every model**.

Use Eloquent directly for straightforward CRUD and query operations.

A repository is justified when one or more are true:

- it represents a meaningful aggregate persistence boundary;
- persistence rules are complex;
- multiple storage implementations are realistic;
- the use case should not know persistence query mechanics;
- testing benefits materially from the port;
- the domain requires an explicit collection-like abstraction.

Bad:

```text
CountryRepository
CityRepository
CurrencyRepository
RoleRepository
```

created only because every table "needs a repository".

Good:

```php
interface BookingRepository
{
    public function findById(BookingId $id): ?Booking;

    public function save(Booking $booking): void;
}
```

when Booking is a real aggregate boundary.

---

# 10. Ports and Adapters / Hexagonal Boundary

Use interfaces at **volatile external boundaries**.

Examples:

```text
PaymentGateway
HotelSupplier
SmsSender
ExchangeRateProvider
DocumentStorage
FraudChecker
TaxProvider
```

Example:

```php
interface HotelSupplier
{
    public function search(SearchHotelsData $data): HotelSearchResult;

    public function book(BookHotelData $data): SupplierBookingResult;
}
```

Adapters:

```text
Infrastructure/
└── Integrations/
    ├── Exely/
    │   └── ExelyHotelSupplier.php
    ├── Hotelios/
    │   └── HoteliosHotelSupplier.php
    └── Emerging/
        └── EmergingHotelSupplier.php
```

Bind interfaces to implementations in a Service Provider.

Do not create interfaces for classes that have no meaningful alternate implementation or architectural boundary.

---

# 11. Query Rules / CQRS-lite

The project may use a lightweight command/query separation.

Mutations:

```text
Application/Actions/
```

Reads:

```text
Application/Queries/
```

Example:

```text
CreateBookingAction
CancelBookingAction

GetBookingQuery
SearchBookingsQuery
```

Do NOT introduce event sourcing or a full CQRS infrastructure unless an ADR explicitly requires it.

Complex list endpoints may use:

- Eloquent query builders
- `spatie/laravel-query-builder` when installed
- dedicated Query objects
- read projections where justified

A Query object may return Eloquent models, paginators, DTOs, or projections depending on the endpoint.

---

# 12. Controllers

Controllers MUST be thin.

Target:

```php
final class BookingController
{
    public function store(
        StoreBookingRequest $request,
        CreateBookingAction $action,
    ): BookingResource {
        $booking = $action->execute(
            CreateBookingData::fromArray($request->validated())
        );

        return BookingResource::make($booking);
    }
}
```

Controllers SHOULD NOT:

- implement business rules;
- manually coordinate many repositories;
- open database transactions for business flows;
- directly call external supplier SDKs;
- build complex Eloquent queries;
- contain large mapping logic.

---

# 13. Validation

Separate these concepts:

### Input validation

Use Form Requests for transport/input validation:

```text
required
string
email
exists
date_format
max
```

### Business validation

Use Domain/Application rules for:

```text
booking cannot be cancelled after cutoff
payment cannot be captured twice
room is not sellable in current state
currency is not supported by contract
```

HTTP validation rules are not a substitute for domain invariants.

---

# 14. Authorization

Use:

- Policies for resource authorization;
- Gates for broad abilities;
- explicit Application rules when authorization is tied to a complex business operation.

Never rely only on hiding UI controls.

Authorization MUST be enforced server-side.

---

# 15. Transactions

Transactions belong at the **application use-case boundary**.

Example:

```php
DB::transaction(function () use ($data) {
    // atomic use-case
});
```

Do not spread transaction ownership unpredictably across many lower-level methods.

External network calls SHOULD generally not happen inside long database transactions.

Use patterns such as:

- persist → commit → dispatch;
- outbox, when reliability requirements justify it;
- idempotent Jobs;
- compensating actions for distributed workflows.

---

# 16. Events and Jobs

Use Domain/Application events when something meaningful has happened:

```text
BookingCreated
BookingConfirmed
PaymentCaptured
UserRegistered
```

Use Jobs for asynchronous technical work:

```text
SyncSupplierBooking
GenerateInvoicePdf
SendBookingConfirmation
RefreshHotelAvailability
```

Rules:

- event names are past tense;
- Jobs describe work to perform;
- queued Jobs MUST be designed for retries;
- external side effects SHOULD be idempotent;
- listeners should remain focused;
- do not use events to make critical control flow impossible to trace.

---

# 17. External Integrations

Every significant external system MUST live behind an adapter boundary.

Examples:

```text
Infrastructure/Integrations/Stripe/
Infrastructure/Integrations/Exely/
Infrastructure/Integrations/Hotelios/
Infrastructure/Integrations/S3/
```

Each integration SHOULD have:

- contract/port;
- adapter/client;
- request/response mapping;
- integration-specific exceptions;
- config;
- timeout policy;
- retry policy where safe;
- logging with secrets redacted;
- tests/fakes.

Never leak supplier-specific payloads deeply into the Domain.

Normalize them at the boundary.

---

# 18. Shared Code Rule

`app/Shared` is not a dumping ground.

A component belongs in `Shared` only when:

- at least two modules genuinely need it;
- its semantics are stable across those modules;
- moving it to Shared reduces duplication without coupling unrelated domains.

Prefer temporary duplication over a premature "generic" abstraction.

Examples that may belong in Shared:

```text
Money
Currency
Ulid
Clock
Pagination DTO
Idempotency utilities
```

Only if their meaning is truly common.

---

# 19. Module-to-Module Communication

Preferred order:

1. explicit Application contract;
2. Application Action/Query exposed by the owning module;
3. event for asynchronous reactions;
4. direct Domain type reference only where semantic ownership is clear.

Avoid reading another module's database tables directly as a normal integration technique.

A module owns its business behavior and data semantics.

If cross-module dependencies become cyclic, stop and redesign the boundary.

---

# 20. Database and Migration Rules

- migrations remain Laravel migrations;
- foreign keys SHOULD be used where compatible with lifecycle requirements;
- indexes MUST reflect actual query patterns;
- schema changes MUST be backwards-safe when zero-downtime deploys are required;
- store money using a deliberate exact representation; never business-critical floating point;
- IDs follow the project's selected ID strategy consistently;
- database enums SHOULD be used cautiously; application Enums are generally easier to evolve;
- destructive migrations require explicit review.

Business invariants should not exist only in comments; use constraints when the database can safely enforce them.

---

# 21. API Conventions

For API modules:

```text
Route
→ FormRequest
→ Controller
→ DTO
→ Action/Query
→ Domain/Port
→ Resource
```

Use a consistent error envelope.

Never expose raw stack traces or third-party secrets.

Version APIs only when product compatibility requires it; do not version preemptively without a compatibility policy.

---

# 22. Error Handling

Use explicit exception types.

Examples:

```text
BookingNotFound
BookingCannotBeCancelled
PaymentAlreadyCaptured
SupplierUnavailable
UnsupportedCurrency
```

Do not use generic `Exception` for expected business failures.

Map exceptions to transport responses in one predictable boundary.

Infrastructure exceptions SHOULD be translated before leaking into higher layers when the provider-specific detail is not relevant.

---

# 23. Configuration and Secrets

- no secrets in source control;
- access configuration through config files;
- avoid calling `env()` outside config files;
- provide `.env.example`;
- validate critical environment requirements during deployment/bootstrap where practical;
- redact credentials/tokens from logs.

---

# 24. Logging and Observability

Use structured logs.

Include relevant identifiers:

```text
request_id
correlation_id
user_id
booking_id
supplier
job_id
```

Do not log:

- passwords;
- access tokens;
- card details;
- sensitive secrets;
- unnecessarily large raw provider payloads.

External integration logs SHOULD capture:

- operation;
- provider;
- latency;
- normalized success/failure category;
- correlation identifiers.

---

# 25. Testing Strategy

Use a test pyramid appropriate to Laravel.

## Domain Unit Tests

For:

- Value Objects;
- calculations;
- domain rules;
- state transitions.

No database when not necessary.

## Application Tests

For:

- Actions / Use Cases;
- orchestration;
- transactions;
- port interactions;
- failure paths.

## Feature Tests

For:

- HTTP endpoints;
- authentication;
- authorization;
- validation;
- serialization;
- database integration.

## Integration/Contract Tests

For:

- external adapters;
- provider payload mapping;
- repository implementations when applicable.

Every bug fix SHOULD include a regression test when reasonably possible.

---

# 26. Test Directory

Preferred structure:

```text
tests/
├── Unit/
│   └── Modules/
│       └── Booking/
├── Feature/
│   └── Modules/
│       └── Booking/
├── Integration/
│   └── Modules/
│       └── Supplier/
└── Architecture/
```

Tests should mirror business modules where practical.

---

# 27. Static Analysis and Quality Gates

The baseline SHOULD include:

- Laravel Pint
- PHPStan / Larastan
- Pest or PHPUnit
- Composer audit
- architecture checks
- CI execution of all quality gates

Recommended commands should be exposed through Composer scripts, for example:

```json
{
  "scripts": {
    "lint": "pint --test",
    "format": "pint",
    "analyse": "phpstan analyse",
    "test": "php artisan test",
    "quality": [
      "@lint",
      "@analyse",
      "@test"
    ]
  }
}
```

Exact tooling/version is project-specific and should be locked in `composer.lock`.

---

# 28. Architecture Tests

Automate important boundaries where practical.

Examples:

- Domain must not depend on Presentation;
- Domain must not import concrete Integration adapters;
- Controllers must live under Presentation;
- Actions must be final unless extension is intentional;
- DTOs should be readonly where feasible;
- no forbidden debug functions in production code.

Use Pest architecture tests or another suitable mechanism if available.

Architecture rules that matter should not depend solely on human memory.

---

# 29. Naming Conventions

Use business language.

Good:

```text
ConfirmBookingAction
CalculateCancellationPenalty
BookingStatus
SupplierReservation
CapturePaymentAction
```

Avoid vague names:

```text
BookingManager
Helper
Utils
CommonService
DataService
BaseRepository
GeneralProcessor
```

Names should reveal intent.

---

# 30. Service Classes

Generic `Services/` directories are discouraged.

A class named `*Service` is allowed only when the term represents a real concept or technical adapter.

Prefer:

```text
CreateBookingAction
CancellationPolicy
ExchangeRateProvider
HotelSupplier
PaymentGateway
```

over:

```text
BookingService
CommonService
ApiService
HelperService
```

---

# 31. SOLID / DRY / KISS Policy

Use principles pragmatically.

## KISS

Prefer the smallest design that preserves the module boundary.

## DRY

Do not abstract merely because two blocks look similar.

Abstract when they share stable semantics.

## SOLID

Use SOLID to manage real change pressure, not to maximize interfaces/classes.

A three-line Eloquent query does not automatically require a repository abstraction.

---

# 32. No Premature Microservices

Remain a modular monolith until there is measured pressure such as:

- independent scaling;
- independent deployment requirement;
- clear team ownership boundary;
- strong isolation requirement;
- incompatible runtime needs;
- measurable reliability boundary.

If extraction becomes necessary, a well-defined module should provide a natural seam.

Every microservice extraction requires an ADR.

---

# 33. ADRs

Important architectural decisions MUST be recorded in:

```text
docs/adr/
```

Naming:

```text
0001-use-modular-monolith.md
0002-id-strategy.md
0003-money-representation.md
```

Each ADR should include:

```text
Status
Context
Decision
Consequences
Alternatives considered
```

---

# 34. Agent-Friendly Repository Files

The project MUST contain agent instructions.

Canonical project documentation:

```text
AGENTS.md
docs/
├── ARCHITECTURE.md
├── adr/
└── conventions/
.ai/
└── skills/
```

`AGENTS.md` is the short operational entry point.

`docs/ARCHITECTURE.md` is the canonical architecture source of truth.

`.ai/skills/` contains focused reusable skills for coding agents.

If a specific coding tool supports another native skill/instruction location, it MAY mirror/adapt these rules, but the canonical source remains repository-owned documentation.

---

# 35. Required Agent Skills

Create the following skills.

```text
.ai/
└── skills/
    ├── architecture/
    │   └── SKILL.md
    ├── create-module/
    │   └── SKILL.md
    ├── create-use-case/
    │   └── SKILL.md
    ├── domain-modeling/
    │   └── SKILL.md
    ├── persistence/
    │   └── SKILL.md
    ├── http-api/
    │   └── SKILL.md
    ├── external-integration/
    │   └── SKILL.md
    ├── testing/
    │   └── SKILL.md
    ├── database-migration/
    │   └── SKILL.md
    ├── code-review/
    │   └── SKILL.md
    └── quality-gates/
        └── SKILL.md
```

## Skill: architecture

Must teach the agent:

- allowed dependency direction;
- when to use each layer;
- DDD-lite policy;
- anti-overengineering rules;
- module ownership rules;
- when an ADR is required.

## Skill: create-module

Must define a repeatable module creation workflow:

1. identify business capability;
2. create only needed directories;
3. define public application entry points;
4. define ports only at real boundaries;
5. wire provider bindings;
6. add tests;
7. update module documentation.

## Skill: create-use-case

Must teach:

```text
Request → DTO → Action → Domain/Port → Resource
```

and define:

- Action naming;
- transaction ownership;
- input/output types;
- business exception handling;
- tests.

## Skill: domain-modeling

Must define rules for:

- Value Objects;
- Enums;
- model behavior;
- invariants;
- domain events;
- when NOT to introduce aggregates/entities.

## Skill: persistence

Must define:

- when direct Eloquent is preferred;
- repository decision criteria;
- query object conventions;
- eager loading / N+1 prevention;
- transaction boundaries.

## Skill: http-api

Must define:

- route/controller/request/resource roles;
- thin controllers;
- validation;
- authorization;
- status codes;
- error mapping;
- pagination/filter/sort conventions.

## Skill: external-integration

Must define:

- port + adapter;
- normalized DTOs;
- timeouts;
- retries;
- idempotency;
- logging;
- provider exception translation;
- fake adapters for tests.

## Skill: testing

Must define:

- unit vs application vs feature vs integration tests;
- regression test expectation;
- factories;
- fakes;
- boundaries to test.

## Skill: database-migration

Must define:

- safe schema changes;
- indexes;
- constraints;
- data migration strategy;
- rollback considerations;
- zero-downtime considerations.

## Skill: code-review

Must review at least:

- architecture boundaries;
- module ownership;
- business logic location;
- type safety;
- N+1 risks;
- transaction correctness;
- security;
- error handling;
- test coverage;
- overengineering.

## Skill: quality-gates

Must tell agents to run the configured project commands for:

- formatter;
- static analysis;
- tests;
- architecture tests;
- dependency/security audit.

Agents MUST report failures rather than silently skipping them.

---

# 36. AGENTS.md Minimum Content

`AGENTS.md` should be concise and tell every agent:

1. Read `docs/ARCHITECTURE.md` before non-trivial changes.
2. Identify the owning module before writing code.
3. Keep controllers thin.
4. Put workflows in Actions/Use Cases.
5. Put business invariants in Domain.
6. Use ports/adapters for volatile external systems.
7. Do not create repositories/interfaces without a concrete reason.
8. Add/update tests with behavior changes.
9. Run project quality gates before finishing.
10. Do not violate module boundaries to make a task faster.
11. Record major architectural deviations as ADRs.
12. Prefer modifying existing patterns over introducing a second competing pattern.

---

# 37. New Feature Workflow

Every agent/developer should follow this sequence.

```text
1. Identify owning module
2. Identify use case
3. Define input/output
4. Decide whether a Domain rule/value object is needed
5. Decide whether an external port is needed
6. Implement Action/Query
7. Add transport adapter (HTTP/CLI/etc.)
8. Add persistence/integration adapter if required
9. Add tests
10. Run quality gates
11. Update docs/ADR when architecture changed
```

---

# 38. Decision Matrix

| Problem | Default solution |
|---|---|
| HTTP input validation | Form Request |
| One business operation | Action / Use Case |
| Structured use-case input | DTO |
| Simple CRUD persistence | Eloquent directly |
| Complex read endpoint | Query object / query builder |
| Business state/value | Enum / Value Object |
| Business invariant | Domain method/rule |
| External provider | Port + Adapter |
| Async side effect | Job |
| Meaningful occurred fact | Event |
| Resource authorization | Policy |
| Cross-module async reaction | Event |
| Reusable true business concept | Shared only after proven |
| Complex aggregate persistence | Repository when justified |
| Architectural deviation | ADR |

---

# 39. Forbidden Patterns

Unless explicitly justified in an ADR, agents MUST NOT introduce:

```text
Fat controllers
God services
BaseRepository<T> for all models
Repository-per-table
Interface-per-class
Static global service locators
External SDK calls inside Domain
HTTP Request objects inside Application/Domain
Provider-specific payloads leaking through the system
Cross-module table access as normal coupling
Business logic in API Resources
Business logic in migrations
Full CQRS/event sourcing by default
Microservices by default
"Utils" dumping grounds
"Helpers" dumping grounds
Circular module dependencies
```

---

# 40. Definition of Done

A feature is not done until:

- module ownership is clear;
- architecture boundaries are respected;
- input is validated;
- authorization is implemented where necessary;
- business rules are tested;
- side effects are explicit;
- external calls have error handling;
- N+1 risks are considered;
- transaction scope is deliberate;
- logs do not expose secrets;
- tests pass;
- static analysis passes;
- formatter passes;
- architecture tests pass when configured;
- documentation/ADR is updated if needed.

---

# 41. Example Flow

```text
POST /api/bookings
        │
        ▼
StoreBookingRequest
        │ validated()
        ▼
CreateBookingData
        │
        ▼
CreateBookingAction
        │
        ├── Booking domain rules
        ├── HotelSupplier port
        ├── BookingRepository (only if justified)
        └── Domain/Application events
        │
        ▼
BookingResource
        │
        ▼
JSON response
```

Concrete provider:

```text
CreateBookingAction
        │
        ▼
HotelSupplier
        ▲
        │
ExelyHotelSupplier
```

The Action knows the port, not Exely.

---

# 42. Architecture Evolution Rule

This document defines the default architecture.

Do not change the architecture because a new pattern is fashionable.

Change it when:

- current constraints are documented;
- the existing approach causes measurable problems;
- the alternative is evaluated;
- migration impact is understood;
- an ADR records the decision.

Architecture is a tool for maintaining software, not a goal by itself.

---

# 43. Application profile and concrete conventions

The standard above is the architecture source of truth for this repository. These details describe the current Laravel installation and the conventions already chosen for its bootstrap. They do not imply that the illustrative Booking, Hotel, Payment, Supplier, or User modules above already exist.

## Current baseline

The starter kit uses Laravel 13, PHP 8.4+, Sanctum, Pest, Pint, Larastan, and SQLite by default. Identity provides token issuance, scoped profile access, and token revocation. The User model stays in App\Models to preserve the application-wide auth contract. The GitHub Actions workflow runs setup, route caching, and the quality commands.

`.env.example` contains local-development defaults, including `APP_DEBUG=true`. Deployments must set `APP_ENV=production`, `APP_DEBUG=false`, and a private `APP_KEY`; never commit populated environment files or log secrets. The default API profile uses scoped Sanctum bearer tokens, a configurable per-user rate limit, and an explicit allow-list for cross-origin access. See the README and docs/openapi.yaml for the contract and deployment settings.

## Route registration

Keep module route loading explicit and compatible with route caching. For a real web module, add a `require __DIR__.'/../app/Modules/<Capability>/Presentation/Routes/web.php';` line to `routes/web.php`, which is already loaded with Laravel's web middleware. Include each API module's route file explicitly in `routes/api.php`, which is registered in `bootstrap/app.php`. Select an API version prefix only when a compatibility policy requires it. Use named, class-based routes, inspect `php artisan route:list`, and verify `php artisan route:cache` after changing registration; clear the cache locally afterward. Do not add automatic route discovery.

## Container and persistence

Use constructor injection; Laravel resolves concrete classes automatically. Register a real `Port::class` to `Adapter::class` binding in a focused provider listed in `bootstrap/providers.php`. Do not register every concrete Action. Keep config in `config/` and read it with `config()` inside adapters. Direct Eloquent remains the default for simple persistence. Document the concrete problem before introducing a repository or separate pure domain entity.

## Tests and commands

Put pure rules in `tests/Unit/Modules/<Capability>`, Laravel/HTTP behavior in `tests/Feature/Modules/<Capability>`, adapter contracts in `tests/Integration/Modules/<Capability>` when needed, and cross-cutting rules in `tests/Architecture`. Create directories only when a test needs them. Run focused tests first, then the full suite.

The installed commands are `composer lint` (Pint check), `composer format` (Pint fix), `composer analyse` (Larastan), `composer test` (Laravel/Pest), and `composer quality` (lint, analysis, tests, and Composer security audit). Run `composer validate` after editing Composer metadata. Report failing checks. [ADR-0001](adr/0001-modular-monolith-ddd-lite-hexagonal-boundaries.md) records the original choice; [module conventions](conventions/modules.md) give the first implementation checklist. `AGENTS.md` is the operating entry point and `.ai/skills/` contains focused workflows.
