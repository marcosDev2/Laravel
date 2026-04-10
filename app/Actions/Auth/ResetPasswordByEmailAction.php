<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class ResetPasswordByEmailAction
{
    public function execute(array $data): void
    {
        $email = $this->resolveEmail($data);

        if ($email === null) {
            $this->throwInvalidReset();
        }

        $user = User::query()
            ->whereRaw('lower(email) = lower(?)', [$email])
            ->where('ativo', true)
            ->first();

        if (! $user) {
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

    private function resolveEmail(array $data): ?string
    {
        $email = trim((string) ($data['email'] ?? ''));

        if ($email !== '') {
            return $email;
        }

        $token = (string) ($data['token'] ?? '');
        $table = (string) config('auth.passwords.users.table');

        if ($token === '' || $table === '') {
            return null;
        }

        // O frontend envia apenas o token; recuperamos o email vinculado a ele
        // para manter a validacao nativa do broker sem reintroduzir o campo.
        $reset = DB::table($table)
            ->select(['email', 'token'])
            ->orderByDesc('created_at')
            ->cursor()
            ->first(static fn (object $reset): bool => is_string($reset->token) && Hash::check($token, $reset->token));

        return isset($reset->email) && is_string($reset->email) && $reset->email !== ''
            ? $reset->email
            : null;
    }

    private function throwInvalidReset(): never
    {
        throw ValidationException::withMessages([
            'token' => ['Não foi possível redefinir a senha com os dados informados.'],
        ]);
    }
}
