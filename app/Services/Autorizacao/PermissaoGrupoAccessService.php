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

        return $user instanceof User && $this->userNivelMaximo($user, 0) >= 3;
    }

    public function currentUserIsRootAdmin(): bool
    {
        $user = $this->currentUser();

        return $user instanceof User && $this->userNivelMaximo($user, 0) >= 4;
    }

    public function currentUserHasSuperAdminGroup(): bool
    {
        $user = $this->currentUser();

        if (! $user instanceof User) {
            return false;
        }

        return $user->gruposPermissao()
             ->whereRaw('upper(grupo_nome) in (?, ?)', ['SUPER ADMIN', 'ROOT ADMIN'])
             ->exists();
    }

    public function currentUserNivelMaximoReal(): int
    {
        $user = $this->currentUser();

        if (! $user instanceof User) {
            return 0;
        }

        return $this->userNivelMaximo($user, 0);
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
            return 0;
        }

        $nivel = $this->userNivelMaximo($user, 0);

        return (int) $nivel;
    }

    public function currentUserPodeAcessarNivel(int $nivelAcesso): bool
    {
        $nivelAtual = $this->currentUserNivelMaximoReal();

        return $nivelAcesso >= 1 && $nivelAcesso <= min($nivelAtual, 4);
    }

    public function visibleQuery(Builder $query): Builder
    {
        $nivelAtual = $this->currentUserNivelMaximoReal();

        if ($nivelAtual >= 4) {
            return $query;
        }

        if ($nivelAtual >= 3) {
            return $query->where('nivel_acesso', '<=', 3);
        }

        return $query->whereRaw('1 = 0');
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
        $actorNivelMaximo = $this->userNivelMaximo($actor, 0);

        if ($actorNivelMaximo >= 4) {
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
