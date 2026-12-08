# Module conventions

Before creating a module, name its business capability and check for an existing owner. Add the files needed for the first behavior. A typical HTTP write is `Route → Form Request → Controller → Action::execute() → Domain/Eloquent → API Resource`. Add a DTO for structured application inputs and a port at a real external boundary. Use direct Eloquent for simple CRUD. Keep a module's public surface to Actions, Queries, and explicitly published events or contracts. Place tests under the matching `tests/*/Modules/<Capability>` path.

[Identity](../../app/Modules/Identity) owns the profile endpoints and token lifecycle. Its routes are registered explicitly in [routes/api.php](../../routes/api.php). `App\Models\User` remains the application-wide auth model so the existing provider, factory, and Eloquent model identity stay stable.

Use named, class-based routes. Include each API module's routes from `routes/api.php`. Add a version prefix when a compatibility policy requires it. Define access rules per endpoint, run `php artisan route:list --path=api`, and check `php artisan route:cache` after changing registration.

Example binding when a real supplier adapter exists:

```php
public function register(): void
{
    $this->app->bind(HotelSupplier::class, ExelyHotelSupplier::class);
}
```

Register that provider in `bootstrap/providers.php`. Record the reason before adding a repository or a separate pure domain entity.
