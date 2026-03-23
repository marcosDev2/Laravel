<?php

namespace App\Actions\Comercial\Pipeline\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;

trait ResolvesAuthenticatedUser
{
    protected function authenticatedUser(): User
    {
        $user = Auth::guard('sanctum')->user()
            ?? Auth::guard('api')->user()
            ?? Auth::user();

        if (!$user instanceof User) {
            throw new HttpException(403, 'Usuario nao autenticado.');
        }

        return $user;
    }
}
