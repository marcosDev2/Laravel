<?php

namespace App\Services\Autorizacao;

use App\Models\Auth\PersonalAccessToken;
use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PermissaoGrupoAccessService
{
    public function currentUserIsSuperAdmin(): bool
    {
        $user = $this->currentUser();

        return $user instanceof User && $this->userNivelMaximo($user, 0) >= 5;
    }

    public function currentContextTipoPessoa(): ?string
    {
        $token = $this->currentToken();

        return filled($token?->contexto_tipo_pessoa) ? (string) $token->contexto_tipo_pessoa : null;
    }

    public function currentUserNivelMaximo(): int
    {
        $user = $this->currentUser();

        if (! $user instanceof User) {
            return 5;
        }

        $nivel = $this->userNivelMaximo($user, 5);

        return (int) $nivel;
    }

    public function currentUserPodeAcessarNivel(int $nivelAcesso): bool
    {
        return $this->currentUserIsSuperAdmin() && $nivelAcesso <= $this->currentUserNivelMaximo();
    }

    public function visibleQuery(Builder $query): Builder
    {
        if (! $this->currentUserIsSuperAdmin()) {
            return $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public function grupoEstaVisivel(string $grupoUuid): bool
    {
        if (! $this->currentUserIsSuperAdmin()) {
            return false;
        }

        return PermissaoGrupo::query()
            ->where('uuid', $grupoUuid)
            ->whereNull('deleted_at')
            ->exists();
    }

    public function userNivelMaximo(User $user, int $default = 0): int
    {
        $nivel = $user->gruposPermissao()->max('nivel_acesso');

        return is_null($nivel) ? $default : (int) $nivel;
    }

    public function userPodeAcessarUsuario(User $actor, User $target): bool
    {
        $actorNivelMaximo = $this->userNivelMaximo($actor, 5);

        if ($actorNivelMaximo >= 5) {
            return true;
        }

        return $this->userNivelMaximo($target, 0) <= $actorNivelMaximo;
    }

    private function currentToken(): ?PersonalAccessToken
    {
        $bearerToken = request()->bearerToken();

        if (! $bearerToken) {
            return null;
        }

        $token = PersonalAccessToken::findToken($bearerToken);

        return $token instanceof PersonalAccessToken ? $token : null;
    }

    private function currentUser(): ?User
    {
        $user = request()->user();

        if ($user instanceof User) {
            return $user;
        }

        $token = $this->currentToken();

        return $token?->tokenable instanceof User ? $token->tokenable : null;
    }
}
