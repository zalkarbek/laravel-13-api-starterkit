<?php

namespace App\Modules\Identity\Presentation\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class RevokeCurrentTokenController
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $user->currentAccessToken()->delete();

        return response()->noContent();
    }
}
