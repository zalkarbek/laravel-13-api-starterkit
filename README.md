# Laravel 13 API Starter Kit

Start a JSON API as a Laravel modular monolith. The included Identity module demonstrates scoped bearer tokens, request validation, a focused action, and an API resource. Use [the architecture standard](docs/ARCHITECTURE.md) and [module conventions](docs/conventions/modules.md) when adding business features.

## Start locally

Use PHP 8.4 or 8.5, Composer 2, and the PDO SQLite extension. Composer checks the remaining PHP extensions during installation. Node.js is optional for the scaffold's web assets.

```sh
composer setup
php artisan db:seed
php artisan serve
```

`composer setup` installs the locked dependencies, creates `.env` if necessary, initializes a missing application key, and runs local migrations. Repeat it safely to apply new migrations. The seeder creates `test@example.com` with a random password in the local environment. When using MySQL or PostgreSQL locally, create the database and configure the connection in `.env` before running migrations.

In a second terminal, issue a token for the demo user and copy the value printed by the command.

```sh
php artisan api:token test@example.com --name=local
```

Paste that value in place of `YOUR_TOKEN`. These commands also work with `curl.exe` in Windows PowerShell.

```sh
curl -H "Authorization: Bearer YOUR_TOKEN" http://127.0.0.1:8000/api/me
```

## API contract

| Method and path | Purpose | Token ability |
| --- | --- | --- |
| `GET /api/me` | Return the current user's ID, name, and email | `profile:read` |
| `PATCH /api/me` | Update the current user's name using a JSON body such as `{"name":"New Name"}` | `profile:write` |
| `DELETE /api/tokens/current` | Revoke the token used in the request and return 204 | Any valid token |

See [OpenAPI](docs/openapi.yaml) for request, response, and error schemas. Pass `--read-only` when issuing a token for a client that only reads profiles. The default token lifetime is 30 days. Token issuance requires shell access and an existing user. Choose account provisioning, browser session authentication, or OAuth according to the product's identity requirements.

Success responses with a body use `{"data":{...}}`. API exceptions use `{"error":{"code":"...","message":"..."}}` with `error.details` for validation errors. Handle errors by code and HTTP status.

## Add a module

1. Pick the business capability that owns the behavior. Use `app/Modules/<Capability>` and create the directories that the first use case needs.
2. Include its route file explicitly from `routes/api.php`. Use a Form Request for input, a focused Action for workflows, and a Resource for JSON output. Use the Identity module as a working example.
3. Define access rules, add feature tests, update OpenAPI, and run `composer quality`.
4. Verify `php artisan route:list --path=api` and `php artisan route:cache` after changing routes. Clear the local route cache afterward with `php artisan route:clear`.

GitHub Actions runs the setup, route cache check, formatter check, static analysis, tests, and dependency audit on PHP 8.4 and 8.5.

## Deploy

- Serve the `public/` directory over HTTPS. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, and a stable private `APP_KEY` through the deployment's secret store. Grant the app write access to `storage/` and `bootstrap/cache/`.
- Configure the database and cache for the target environment. Use shared cache storage for rate limiting across replicas. Set trusted proxy addresses when behind a proxy and configure `API_ALLOWED_ORIGINS` as a comma-separated list when browser clients are on other origins.
- Use `composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader` and `php artisan migrate --force --no-interaction`. Run `php artisan config:cache` and `php artisan route:cache` in the configured release. Use `/up` for the Laravel health check.
- Run Laravel's scheduler for token cleanup and start workers when the project uses queues. Send app logs to the deployment's log collector and keep authorization headers and tokens out of logs.
- Set `SANCTUM_TOKEN_TTL` in minutes and `API_REQUESTS_PER_MINUTE` to match the product's access policy. The defaults are 43,200 minutes and 60 requests per authenticated user per minute. Provision production users through your application's identity workflow.
