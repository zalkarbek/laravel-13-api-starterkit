<?php

namespace App\Modules\Identity\Presentation\Http\Controllers;

use App\Models\User;
use App\Modules\Identity\Application\Actions\UpdateProfileName;
use App\Modules\Identity\Presentation\Http\Requests\UpdateProfileRequest;
use App\Modules\Identity\Presentation\Http\Resources\ProfileResource;
use Illuminate\Http\Request;

final class ProfileController
{
    public function show(Request $request): ProfileResource
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return new ProfileResource($user);
    }

    public function update(UpdateProfileRequest $request, UpdateProfileName $action): ProfileResource
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return new ProfileResource($action->execute($user, $request->string('name')->toString()));
    }
}
