<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:setup', function (): int {
    if (! app()->isLocal()) {
        $this->error('Use app:setup only in the local environment.');

        return 1;
    }

    if (blank(config('app.key'))) {
        $this->call('key:generate');
    }

    if (blank(config()->get('app.key'))) {
        return 1;
    }

    return $this->call('migrate', ['--force' => true]);
})->purpose('Initialize the application key and run local migrations');

Schedule::command('sanctum:prune-expired --hours=24')->daily();
