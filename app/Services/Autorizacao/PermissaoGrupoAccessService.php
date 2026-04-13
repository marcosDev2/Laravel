<?php

namespace App\Services\Autorizacao;

use App\Models\Auth\PersonalAccessToken;
use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PermissaoGrupoAccessService
{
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

        $nivel = $user->gruposPermissao()
            ->forContextTipoPessoa($this->currentContextTipoPessoa())
            ->max('nivel_acesso');

        return is_null($nivel) ? 5 : (int) $nivel;
    }

    public function currentUserPodeAcessarNivel(int $nivelAcesso): bool
    {
        return $nivelAcesso <= $this->currentUserNivelMaximo();
    }

    public function visibleQuery(Builder $query): Builder
    {
        return $query
            ->forContextTipoPessoa($this->currentContextTipoPessoa())
            ->forNivelAcesso($this->currentUserNivelMaximo());
    }

    public function grupoEstaVisivel(string $grupoUuid): bool
    {
        return PermissaoGrupo::query()
            ->where('uuid', $grupoUuid)
            ->whereNull('deleted_at')
            ->forContextTipoPessoa($this->currentContextTipoPessoa())
            ->forNivelAcesso($this->currentUserNivelMaximo())
            ->exists();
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
