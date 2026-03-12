<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Password;

class SendPasswordResetLinkAction
{
    public function execute(string $email): void
    {
        $user = User::query()
            ->whereRaw('lower(email) = lower(?)', [$email])
            ->where('ativo', true)
            ->first();

        if (!$user) {
            return;
        }

        Password::broker('users')->sendResetLink([
            'email' => $user->email,
        ]);
    }
}
