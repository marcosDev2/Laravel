<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Password;

class SendPasswordResetLinkAction
{
    public function execute(string $cpf): void
    {
        $cpf = preg_replace('/\D/', '', $cpf) ?? $cpf;

        $user = User::query()
            ->where('cpf', $cpf)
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
