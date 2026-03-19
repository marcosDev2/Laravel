<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class ResetPasswordByEmailAction
{
    public function execute(array $data): void
    {
        $user = User::query()
            ->whereRaw('lower(email) = lower(?)', [$data['email']])
            ->where('ativo', true)
            ->first();

        if (!$user) {
            $this->throwInvalidReset();
        }

        $status = Password::broker('users')->reset(
            [
                'email' => $user->email,
                'token' => $data['token'],
                'password' => $data['password'],
                'password_confirmation' => $data['password_confirmation'] ?? $data['password'],
            ],
            function (User $user, string $password): void {
                DB::transaction(function () use ($user, $password): void {
                    $user->update([
                        'senha' => $password,
                    ]);

                    $user->tokens()->delete();
                });
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            $this->throwInvalidReset();
        }
    }

    private function throwInvalidReset(): never
    {
        throw ValidationException::withMessages([
            'email' => ['Não foi possível redefinir a senha com os dados informados.'],
        ]);
    }
}
