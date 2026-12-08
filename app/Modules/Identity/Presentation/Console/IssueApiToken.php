<?php

namespace App\Modules\Identity\Presentation\Console;

use App\Models\User;
use Illuminate\Console\Command;

final class IssueApiToken extends Command
{
    protected $signature = 'api:token {email : Email of an existing user} {--name=cli : Name of the token} {--read-only : Allow profile reads only}';

    protected $description = 'Issue an API token and print it once';

    public function handle(): int
    {
        $name = trim((string) $this->option('name'));

        if ($name === '' || mb_strlen($name) > 255) {
            $this->error('The token name must contain between 1 and 255 characters.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', (string) $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No user with that email address was found.');

            return self::FAILURE;
        }

        $abilities = $this->option('read-only') ? ['profile:read'] : ['profile:read', 'profile:write'];

        $this->output->writeln($user->createToken($name, $abilities)->plainTextToken);

        return self::SUCCESS;
    }
}
