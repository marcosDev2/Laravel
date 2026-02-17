<?php

namespace App\Actions\Auth;

use App\Models\User;

class LogoutAction
{
    public function execute(User $user, bool $allSessions = true): void
    {
        if ($allSessions) {
            $user->tokens()->delete();
            return;
        }

        $user->currentAccessToken()?->delete();
    }
}
