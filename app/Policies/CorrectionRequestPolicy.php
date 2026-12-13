<?php

namespace App\Policies;

use App\Models\CorrectionRequest;
use App\Models\User;

class CorrectionRequestPolicy
{
    public function decide(User $user, CorrectionRequest $request): bool
    {
        return $user->isPrincipal() && $request->school_id === $user->school_id;
    }
}
