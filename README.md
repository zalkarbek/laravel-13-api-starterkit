# Laravel 13 API Starter Kit

Build a JSON API as a Laravel modular monolith. The starter includes a working Identity module, Sanctum bearer tokens, a JSON error contract, Pest tests, static analysis, and CI. Use this README to run the project and build the first feature. [ARCHITECTURE.md](docs/ARCHITECTURE.md) is the source of truth for architectural rules.

## Contents

- [Start locally](#start-locally)
- [API contract and configuration](#api-contract-and-configuration)
- [How to structure the application](#how-to-structure-the-application)
- [Build a module from start to finish](#build-a-module-from-start-to-finish)
- [Evolve the design when requirements change](#evolve-the-design-when-requirements-change)
- [Development checklist](#development-checklist)
- [Deploy](#deploy)

## Start locally

Use PHP 8.4 or 8.5, Composer 2, and PDO SQLite for the default database. Composer checks the PHP extensions required by locked packages. Node.js is optional for the scaffold's web assets.

```sh
composer setup
php artisan db:seed
php artisan serve
```

`composer setup` installs the dependencies from `composer.lock`, copies `.env.example` if needed, generates a missing application key, and runs local migrations. Run it again to apply pending migrations and keep the existing key. The local seeder creates `test@example.com` with a random password. For MySQL or PostgreSQL, create the database and set the appropriate connection variables before running migrations.

In a second terminal, issue a demo token. The command prints the plain-text token once.

```sh
php artisan api:token test@example.com --name=local
```

Replace `YOUR_TOKEN` with the printed value. In Windows PowerShell, use `curl.exe` for the following commands. Use `Invoke-RestMethod` or a JSON file as the request body if your shell changes the quoting of inline JSON.

```sh
curl -i http://127.0.0.1:8000/up

curl -i -H 'Authorization: Bearer YOUR_TOKEN' \
  http://127.0.0.1:8000/api/me

curl -i -X PATCH \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -H 'Content-Type: application/json' \
  --data '{"name":"Alex Taylor"}' \
  http://127.0.0.1:8000/api/me

curl -i -X DELETE -H 'Authorization: Bearer YOUR_TOKEN' \
  http://127.0.0.1:8000/api/tokens/current
```

The commands above use POSIX line continuation. For example, this is the profile update in PowerShell.

```powershell
$headers = @{ Authorization = 'Bearer YOUR_TOKEN' }
$body = @{ name = 'Alex Taylor' } | ConvertTo-Json
Invoke-RestMethod -Method Patch -Uri 'http://127.0.0.1:8000/api/me' -Headers $headers -ContentType 'application/json' -Body $body
```

## API contract and configuration

| Method and path | Behavior | Token ability |
| --- | --- | --- |
| `GET /api/me` | Return the current user's ID, name, and email | `profile:read` |
| `PATCH /api/me` | Update the current user's profile name | `profile:write` |
| `DELETE /api/tokens/current` | Revoke the token used for this request and return `204` | Any valid token |

Pass `--read-only` to issue a profile token with only `profile:read`. Token issuance requires shell access and an existing account. The starter uses bearer tokens with Sanctum. Choose account provisioning, browser session authentication, or OAuth when the product requirements call for them.

A successful profile response uses a `data` wrapper.

```json
{
  "data": {
    "id": 1,
    "name": "Alex Taylor",
    "email": "test@example.com"
  }
}
```

Validation returns HTTP `422` with per-field messages. Clients can use the HTTP status and `error.code` to decide how to handle a failure.

```json
{
  "error": {
    "code": "validation_failed",
    "message": "Unprocessable Content",
    "details": {
      "name": ["The name field is required."]
    }
  }
}
```

Missing, expired, or revoked credentials return `401`. A token missing a required ability returns `403`. Use [OpenAPI](docs/openapi.yaml) for the shipped endpoints and [ApiErrorResponse](app/Http/ApiErrorResponse.php) when extending the error contract. Map domain exceptions at the HTTP boundary so the business code stays usable from Artisan commands, jobs, or another module.

| Setting | Default | When to change it |
| --- | --- | --- |
| `DB_CONNECTION` | `sqlite` | Select the database engine used by the application. |
| `API_REQUESTS_PER_MINUTE` | `60` | Set the request limit per authenticated user per minute. |
| `SANCTUM_TOKEN_TTL` | `43200` | Set token lifetime in minutes. The default is 30 days. |
| `API_ALLOWED_ORIGINS` | Empty | List trusted browser origins separated by commas. Leave empty when cross-origin access is unnecessary. |

Read settings through `config()` in application code. Put environment lookups in `config/` and document new settings in [.env.example](.env.example). CORS controls browser access across origins. Authorization still belongs on the endpoint.

## How to structure the application

Deploy one Laravel application. Group business code by capability under `app/Modules/<Capability>` and build the layers that the use case actually needs.

| Layer | Responsibility | Typical code |
| --- | --- | --- |
| Presentation | Turn HTTP or CLI input into application calls and format output | Routes, controllers, Form Requests, Resources, commands, policies used by the HTTP layer |
| Application | Coordinate one use case or encapsulate a complex read | Actions with `execute()`, Queries, typed DTOs, transaction boundaries |
| Domain | Own business rules and state | Eloquent models, transitions, value objects, enums, domain exceptions |
| Infrastructure | Implement technical dependencies | Provider adapters, external response mapping, focused service providers |

```text
HTTP or CLI
    -> Presentation -> Application -> Domain
                           |           |
                           +-> inward contracts <- Infrastructure
```

Presentation may use domain types for binding and display. Application takes typed values or domain objects and returns results. Domain may use Eloquent as its persistence model. Put provider implementations in Infrastructure and bind them to inward-facing contracts through Laravel's container. See the [architecture decision](docs/adr/0001-modular-monolith-ddd-lite-hexagonal-boundaries.md) and [module conventions](docs/conventions/modules.md).

### Read the working Identity module first

| Step | File | Pattern to follow |
| --- | --- | --- |
| Register the endpoint | [Identity routes](app/Modules/Identity/Presentation/Routes/api.php) | Apply authentication and the required ability to named routes. |
| Validate the input | [UpdateProfileRequest](app/Modules/Identity/Presentation/Http/Requests/UpdateProfileRequest.php) | Define which fields the endpoint accepts. |
| Adapt the request | [ProfileController](app/Modules/Identity/Presentation/Http/Controllers/ProfileController.php) | Resolve the current actor, call the Action, and return a Resource. |
| Execute the write | [UpdateProfileName](app/Modules/Identity/Application/Actions/UpdateProfileName.php) | Accept a `User` and a string. Use Eloquent directly for the write. |
| Define the response | [ProfileResource](app/Modules/Identity/Presentation/Http/Resources/ProfileResource.php) | List public fields explicitly. |
| Verify the behavior | [ProfileApiTest](tests/Feature/Modules/Identity/ProfileApiTest.php) | Exercise the real bearer token, response, authorization, and database result. |

`GET /api/me` returns a Resource directly. The write uses an Action and passes a string. Add a Query or DTO only when the new code has a responsibility that needs it.

## Build a module from start to finish

The following **Support Tickets** walkthrough is an example to add when your product needs tickets. The shipped starter contains Identity. The example lets authenticated users open, list, and read their own tickets.

| Endpoint | Token ability | Ownership rule |
| --- | --- | --- |
| `POST /api/tickets` | `tickets:write` | Assign the current user as owner. |
| `GET /api/tickets` | `tickets:read` | Query only the current user's tickets. |
| `GET /api/tickets/{ticket}` | `tickets:read` | Return `404` for another user's ticket. |

```text
app/Modules/SupportTickets/
  Application/
    Actions/OpenTicket.php
    DTO/OpenTicketData.php
    Queries/ListOwnedTickets.php
  Domain/
    Models/Ticket.php
  Presentation/
    Http/
      Controllers/TicketController.php
      Requests/StoreTicketRequest.php
      Resources/TicketResource.php
    Policies/TicketPolicy.php
    Routes/api.php

database/
  factories/TicketFactory.php
  migrations/<timestamp>_create_tickets_table.php

tests/Feature/Modules/SupportTickets/TicketApiTest.php
```

### 1. Create the schema and model

Generate the migration using `php artisan make:migration create_tickets_table`. Keep schema changes separate from business workflows. The composite index serves the owner filter and ID ordering used by the list. The example deletes tickets when their owner is deleted. Choose retention and foreign key behavior based on the product's audit requirements.

**`database/migrations/<timestamp>_create_tickets_table.php`**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('subject', 160);
            $table->text('body');
            $table->timestamps();
            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
```

**`app/Modules/SupportTickets/Domain/Models/Ticket.php`**

```php
<?php

namespace App\Modules\SupportTickets\Domain\Models;

use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'subject', 'body'])]
#[UseFactory(TicketFactory::class)]
final class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;
}
```

**`database/factories/TicketFactory.php`**

```php
<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\SupportTickets\Domain\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Ticket> */
final class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'subject' => fake()->sentence(5),
            'body' => fake()->paragraph(),
        ];
    }
}
```

### 2. Define the application input, write, and read

The DTO names the two inputs to the operation. The current actor is a separate argument and ownership is derived on the server. A single insert needs no explicit transaction. If opening a ticket later includes writing an initial message, the Action owns the transaction around both writes.

**`app/Modules/SupportTickets/Application/DTO/OpenTicketData.php`**

```php
<?php

namespace App\Modules\SupportTickets\Application\DTO;

final readonly class OpenTicketData
{
    public function __construct(
        public string $subject,
        public string $body,
    ) {}
}
```

**`app/Modules/SupportTickets/Application/Actions/OpenTicket.php`**

```php
<?php

namespace App\Modules\SupportTickets\Application\Actions;

use App\Models\User;
use App\Modules\SupportTickets\Application\DTO\OpenTicketData;
use App\Modules\SupportTickets\Domain\Models\Ticket;

final class OpenTicket
{
    public function execute(User $owner, OpenTicketData $data): Ticket
    {
        return Ticket::query()->create([
            'user_id' => $owner->id,
            'subject' => $data->subject,
            'body' => $data->body,
        ]);
    }
}
```

**`app/Modules/SupportTickets/Application/Queries/ListOwnedTickets.php`**

```php
<?php

namespace App\Modules\SupportTickets\Application\Queries;

use App\Models\User;
use App\Modules\SupportTickets\Domain\Models\Ticket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ListOwnedTickets
{
    /** @return LengthAwarePaginator<int, Ticket> */
    public function execute(User $owner): LengthAwarePaginator
    {
        return Ticket::query()
            ->where('user_id', $owner->id)
            ->orderByDesc('id')
            ->paginate(20);
    }
}
```

Scope the query before pagination so item counts and links reflect only visible records. Allow-list request filters when you add them. Eager load relations needed by the Resource, and use a stable tie-breaker when sorting by a timestamp or another non-unique column.


### 3. Validate, authorize, and serialize

Put transport constraints in the Form Request. Use a Policy to check whether the current actor can read a particular ticket. The token ability and the Policy answer separate questions. The ability permits ticket reads in general. The Policy checks ownership of this ticket. This example denies access with `404` to avoid revealing the existence of someone else's record.

**`app/Modules/SupportTickets/Presentation/Http/Requests/StoreTicketRequest.php`**

```php
<?php

namespace App\Modules\SupportTickets\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreTicketRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:5000'],
        ];
    }
}
```

**`app/Modules/SupportTickets/Presentation/Policies/TicketPolicy.php`**

```php
<?php

namespace App\Modules\SupportTickets\Presentation\Policies;

use App\Models\User;
use App\Modules\SupportTickets\Domain\Models\Ticket;
use Illuminate\Auth\Access\Response;

final class TicketPolicy
{
    public function view(User $user, Ticket $ticket): Response
    {
        return (int) $ticket->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
```

Register the policy in the existing `AppServiceProvider::boot()`, alongside the existing rate limiter. Add these imports and the registration statement to [AppServiceProvider](app/Providers/AppServiceProvider.php).

```php
// Imports
use App\Modules\SupportTickets\Domain\Models\Ticket;
use App\Modules\SupportTickets\Presentation\Policies\TicketPolicy;
use Illuminate\Support\Facades\Gate;

// In boot()
Gate::policy(Ticket::class, TicketPolicy::class);
```

**`app/Modules/SupportTickets/Presentation/Http/Resources/TicketResource.php`**

```php
<?php

namespace App\Modules\SupportTickets\Presentation\Http\Resources;

use App\Modules\SupportTickets\Domain\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Ticket */
final class TicketResource extends JsonResource
{
    /** @return array{id: int, subject: string, body: string} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->subject,
            'body' => $this->body,
        ];
    }
}
```

### 4. Wire the controller and routes

The controller calls the appropriate Action or Query. It authorizes the bound model for a single-ticket read. The Resource defines the public fields and Laravel supplies pagination metadata for the collection.

**`app/Modules/SupportTickets/Presentation/Http/Controllers/TicketController.php`**

```php
<?php

namespace App\Modules\SupportTickets\Presentation\Http\Controllers;

use App\Models\User;
use App\Modules\SupportTickets\Application\Actions\OpenTicket;
use App\Modules\SupportTickets\Application\DTO\OpenTicketData;
use App\Modules\SupportTickets\Application\Queries\ListOwnedTickets;
use App\Modules\SupportTickets\Domain\Models\Ticket;
use App\Modules\SupportTickets\Presentation\Http\Requests\StoreTicketRequest;
use App\Modules\SupportTickets\Presentation\Http\Resources\TicketResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class TicketController
{
    public function index(Request $request, ListOwnedTickets $query): AnonymousResourceCollection
    {
        return TicketResource::collection($query->execute($this->actor($request)));
    }

    public function store(StoreTicketRequest $request, OpenTicket $action): JsonResponse
    {
        $ticket = $action->execute(
            $this->actor($request),
            new OpenTicketData(
                subject: $request->string('subject')->toString(),
                body: $request->string('body')->toString(),
            ),
        );

        return TicketResource::make($ticket)->response()->setStatusCode(201);
    }

    public function show(Ticket $ticket): TicketResource
    {
        Gate::authorize('view', $ticket);

        return TicketResource::make($ticket);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
```

**`app/Modules/SupportTickets/Presentation/Routes/api.php`**

```php
<?php

use App\Modules\SupportTickets\Presentation\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::prefix('tickets')->name('api.tickets.')->middleware('auth:sanctum')->group(function (): void {
    Route::get('/', [TicketController::class, 'index'])
        ->middleware(CheckAbilities::class.':tickets:read')
        ->name('index');

    Route::post('/', [TicketController::class, 'store'])
        ->middleware(CheckAbilities::class.':tickets:write')
        ->name('store');

    Route::get('/{ticket}', [TicketController::class, 'show'])
        ->middleware(CheckAbilities::class.':tickets:read')
        ->name('show');
});
```

Append this include to [routes/api.php](routes/api.php). The application adds the `/api` prefix through [bootstrap/app.php](bootstrap/app.php). Add a version prefix when you have a compatibility policy that calls for one.

```php
require __DIR__.'/../app/Modules/SupportTickets/Presentation/Routes/api.php';
```

### 5. Test the public behavior

Use real bearer tokens and factories. These tests exercise the same HTTP routes clients use. They verify that the server sets ownership, denies access to another person's ticket, scopes pagination correctly, and leaves the database unchanged on invalid or forbidden requests.

**`tests/Feature/Modules/SupportTickets/TicketApiTest.php`**

```php
<?php

use App\Models\User;
use App\Modules\SupportTickets\Domain\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an authenticated user opens a ticket for their own account', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $token = $owner->createToken('tests', ['tickets:write'])->plainTextToken;

    $response = $this->withToken($token)->postJson('/api/tickets', [
        'subject' => 'Invoice question',
        'body' => 'Please explain the second line item.',
        'user_id' => $other->id,
    ])->assertCreated()
        ->assertJsonPath('data.subject', 'Invoice question')
        ->assertJsonMissingPath('data.user_id');

    $this->assertDatabaseHas('tickets', [
        'id' => $response->json('data.id'),
        'user_id' => $owner->id,
        'body' => 'Please explain the second line item.',
    ]);
});

test('the ticket list and its total include only records owned by the current user', function (): void {
    $owner = User::factory()->create();
    $ticket = Ticket::factory()->create(['user_id' => $owner->id]);
    Ticket::factory()->create();
    $token = $owner->createToken('tests', ['tickets:read'])->plainTextToken;

    $this->withToken($token)->getJson('/api/tickets')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $ticket->id)
        ->assertJsonPath('meta.total', 1);
});

test('the owner can read one ticket', function (): void {
    $owner = User::factory()->create();
    $ticket = Ticket::factory()->create(['user_id' => $owner->id]);
    $token = $owner->createToken('tests', ['tickets:read'])->plainTextToken;

    $this->withToken($token)->getJson('/api/tickets/'.$ticket->id)
        ->assertOk()
        ->assertJsonPath('data.id', $ticket->id);
});

test('a guest cannot read tickets', function (): void {
    $this->getJson('/api/tickets')
        ->assertUnauthorized()
        ->assertJsonPath('error.code', 'unauthenticated');
});

test('a ticket is hidden from authenticated users who do not own it', function (): void {
    $ticket = Ticket::factory()->create();
    $reader = User::factory()->create();
    $token = $reader->createToken('tests', ['tickets:read'])->plainTextToken;

    $this->withToken($token)->getJson('/api/tickets/'.$ticket->id)
        ->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');
});

test('a read-only token cannot open a ticket', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('tests', ['tickets:read'])->plainTextToken;

    $this->withToken($token)->postJson('/api/tickets', [
        'subject' => 'Invoice question',
        'body' => 'Please explain the second line item.',
    ])->assertForbidden();

    $this->assertDatabaseCount('tickets', 0);
});

test('invalid ticket input returns field errors without opening a ticket', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('tests', ['tickets:write'])->plainTextToken;

    $this->withToken($token)->postJson('/api/tickets', ['subject' => ''])
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonStructure(['error' => ['details' => ['subject', 'body']]]);

    $this->assertDatabaseCount('tickets', 0);
});
```

### 6. Run the new module

```sh
php artisan migrate
php artisan test --compact tests/Feature/Modules/SupportTickets/TicketApiTest.php
php artisan route:list --path=api/tickets
```

The built-in `api:token` command issues profile abilities. Grant ticket abilities through your application's token provisioning workflow. To try the example locally with the seeded user, run `php artisan tinker` and issue a token using the example below. Copy the token for your local request.

```php
$user = \App\Models\User::query()->where('email', 'test@example.com')->firstOrFail();
$user->createToken('tickets-demo', ['tickets:read', 'tickets:write'])->plainTextToken;
```

```sh
curl -i -X POST \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -H 'Content-Type: application/json' \
  --data '{"subject":"Invoice question","body":"Please explain the second line item."}' \
  http://127.0.0.1:8000/api/tickets
```

Expect `201 Created` and a `data` object with `id`, `subject`, and `body`. Use the returned ID for `GET /api/tickets/{ticket}`. Before publishing the feature, add the operations, token abilities, schemas, and error responses to [OpenAPI](docs/openapi.yaml).

## Evolve the design when requirements change

| Requirement | Add first | Example |
| --- | --- | --- |
| A meaningful business state or transition | An enum or a Domain method with an explicit failure | A future `Ticket::close()` checks whether the current state allows closing. Map the conflict at the HTTP boundary and test the transition. |
| An operation writes multiple records | A transaction in the owning Action | Opening a ticket and saving its first message succeed or roll back together. Keep network calls outside that transaction. |
| A complex read or report | An Application Query | A support queue adds allow-listed status filters, deterministic sorting, and eager loading for fields shown to staff. |
| An external service | A small Application port and an Infrastructure adapter | A `TicketNotifier` port describes the message this use case needs. The adapter owns HTTP calls, credentials, timeouts, and response mapping. |
| Background work | A named Job and, when useful, an event | Open the ticket, commit it, then queue notification delivery. Use a stable deduplication key for retries. |
| Two modules collaborate | The owning module's public Action, Query, contract, or event | Billing exposes a query for invoice visibility. Support Tickets asks that query instead of reading billing tables. |
| A real persistence boundary | A repository around the specific aggregate or persistence concern | An aggregate spanning multiple records has complex load and save rules. Document why the repository is needed. |

Apply **KISS** by using the simplest implementation that preserves the boundary. A single Eloquent query can stay in one place. Apply **DRY** by giving a business rule one owner. Similar request fields in two modules can remain independent when their meanings diverge. Apply **SOLID** by separating responsibilities and keeping contracts small. For example, the Ticket Policy owns record visibility, the Query scopes the list, and a notification adapter implements a capability the application actually uses. See the [SOLID, DRY, and KISS policy](docs/ARCHITECTURE.md#31-solid--dry--kiss-policy).

For external calls, read configuration through `config()`, set timeouts, translate provider failures, and retry only when the operation is safe to retry. Record meaningful events in the past tense. Use jobs for work that can be repeated safely. For material changes to ownership, dependency direction, or persistence strategy, add an [architecture decision record](docs/adr/README.md).

## Development checklist

1. Identify the business capability, use case, input, output, and failure modes. Pick the module that owns the data and the rules.
2. Separate HTTP validation, resource authorization, domain invariants, and asynchronous work. Define ownership checks for both direct record access and list queries.
3. Add feature tests for routes and observable outcomes. Use unit tests for pure rules and integration or contract tests for external adapters. Register any new integration suite in [phpunit.xml](phpunit.xml).
4. Review schema constraints, transaction scope, and query behavior. Check indexes, pagination, and N+1 queries when adding lists or relationships.
5. Update OpenAPI for client-facing changes and add an ADR for a material architectural decision.
6. Run the focused test and the full quality checks. Verify and clear the route cache after changing route registration.

```sh
composer format
composer quality
php artisan route:cache --no-interaction
php artisan route:clear --no-interaction
```

`composer quality` runs Pint in check mode, Larastan, Pest, and the Composer security audit. Use `composer analyse` or `composer test` to run individual gates. Run `composer validate --strict` after changing Composer metadata. The [CI workflow](.github/workflows/quality.yml) runs setup, route cache checks, and the quality gates on PHP 8.4 and 8.5.

### Working with AI agents

Give the agent the owning module, target behavior, access rules, and expected tests. Point it to [AGENTS.md](AGENTS.md) and [ARCHITECTURE.md](docs/ARCHITECTURE.md). Use [create-module](.ai/skills/create-module/SKILL.md) and [http-api](.ai/skills/http-api/SKILL.md) for new endpoints, [clean-laravel-code](.ai/skills/clean-laravel-code/SKILL.md) for design choices, and [safe-laravel-refactoring](.ai/skills/safe-laravel-refactoring/SKILL.md) for behavior-preserving cleanup.

Example prompt:

> Add a Support Tickets endpoint that lets the ticket owner read one ticket. Use the module's named API routes, a Sanctum read ability, an ownership policy, and an API Resource. Cover the owner, a different user, and a guest in a Pest feature test. Update OpenAPI and run the focused test and quality checks.

## Deploy

1. Serve `public/` over HTTPS and grant the application write access to `storage/` and `bootstrap/cache/`. Configure `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, and a stable private `APP_KEY` through the deployment's secret store.
2. Configure the database, cache, and queues for the deployment. Use shared cache storage for rate limits across replicas. Configure trusted proxy addresses when behind a proxy. Set `API_ALLOWED_ORIGINS` for trusted browser origins when needed.
3. Install production dependencies, apply migrations, and cache configuration and routes in the configured release.

   ```sh
   composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
   php artisan migrate --force --no-interaction
   php artisan config:cache
   php artisan route:cache
   ```

4. Check `/up` and exercise a protected endpoint with a token intended for the deployment. Run Laravel's scheduler for token cleanup and start queue workers when the application uses jobs. Send structured logs to the deployment's log collector and redact credentials, bearer tokens, and sensitive request data.
