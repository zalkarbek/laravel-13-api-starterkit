<?php

namespace App\Modules\Identity\Application\Actions;

use App\Models\User;

final class UpdateProfileName
{
    public function execute(User $user, string $name): User
    {
        $user->update(['name' => $name]);

        return $user;
    }
}
