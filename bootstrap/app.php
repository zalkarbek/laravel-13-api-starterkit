<?php

use App\Http\ApiErrorResponse;
use App\Modules\Identity\Presentation\Console\IssueApiToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([IssueApiToken::class])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->throttleApi();
        $middleware->redirectGuestsTo(
            fn (Request $request): ?string => ApiErrorResponse::matches($request) ? null : route('login'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => ApiErrorResponse::matches($request) || $request->expectsJson(),
        );
        $exceptions->respond(ApiErrorResponse::render(...));
    })->create();
