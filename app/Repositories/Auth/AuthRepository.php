<?php

namespace App\Repositories\Auth;

use App\Models\Auth\PersonalAccessToken;
use App\Models\User;

class AuthRepository
{
    public function createUser(array $data): User
    {
        return User::create([
            'cpf' => preg_replace('/\D/', '', $data['cpf'] ?? ''),
            'senha' => $data['password'] ?? '',
            'email' => strtolower($data['email'] ?? ''),
            'nome' => $data['nome'] ?? null,
            'ativo' => $data['ativo'] ?? ($data['status'] ?? true),
            'pessoa_uuid' => $data['pessoa_uuid'] ?? null,
        ]);
    }

    public function findRefreshToken(string $refreshToken): ?PersonalAccessToken
    {
        return PersonalAccessToken::findToken($refreshToken);
    }

    public function getUserData(User $user): array
    {
        $routePermissions = $this->getEffectiveRoutePermissions($user);
        $designPermissions = $this->getEffectiveDesignPermissions($user);
        $mobileRegister = $this->getMobileRegisterSummary($user);

        return [
            'uuid' => $user->uuid,
            'cpf' => $user->cpf,
            'email' => $user->email,
            'nome' => $user->nome,
            'permissoes' => $routePermissions,
            'permissao_design' => $designPermissions,
            'ativo' => (bool) $user->ativo,
            'pessoa_uuid' => $user->pessoa_uuid,
            'cadastro_app' => $mobileRegister,
        ];
    }

    public function getMePermissoesData(User $user): array
    {
        $permissoesGrupos = $this->groupsForCurrentContext($user)
            ->with('permissoes')
            ->get()
            ->pluck('permissoes')
            ->flatten()
            ->unique('uuid');

        $negadas = $user->permissoesNegadas()->get();
        $negadasIds = $negadas->pluck('uuid')->all();

        $permissoesEfetivas = $permissoesGrupos
            ->reject(fn($permissao) => in_array($permissao->uuid, $negadasIds, true))
            ->values()
            ->map(fn($permissao) => [
                'uuid' => $permissao->uuid,
                'base' => $permissao->base,
                'metodo' => $permissao->metodo,
                'campo' => $permissao->campo,
            ]);

        $designsGrupos = $user->gruposPermissao()
            ->with('permissoesDesign')
            ->get()
            ->pluck('permissoesDesign')
            ->flatten()
            ->unique('uuid');

        $designsNegadas = $user->permissoesDesignNegadas()->get();
        $designsNegadasIds = $designsNegadas->pluck('uuid')->all();

        $designsEfetivas = $designsGrupos
            ->reject(fn($design) => in_array($design->uuid, $designsNegadasIds, true))
            ->values()
            ->map(fn($design) => [
                'uuid' => $design->uuid,
                'slug' => $design->slug,
                'modulo' => $design->modulo,
            ]);

        return [
            'permissoes' => $permissoesEfetivas,
            'negadas' => $negadas->map(fn($permissao) => [
                'uuid' => $permissao->uuid,
                'base' => $permissao->base,
                'metodo' => $permissao->metodo,
                'campo' => $permissao->campo,
            ])->values(),
            'designs' => $designsEfetivas,
            'designs_negadas' => $designsNegadas->map(fn($design) => [
                'uuid' => $design->uuid,
                'slug' => $design->slug,
            ])->values(),
        ];
    }

    private function getEffectiveRoutePermissions(User $user): object
    {
        $permissoesGrupos = $this->groupsForCurrentContext($user)
            ->with('permissoes')
            ->get()
            ->pluck('permissoes')
            ->flatten()
            ->unique('uuid');

        $negadasRelation = $user->permissoesNegadas();
        $negadasIds = $negadasRelation
            ->pluck($negadasRelation->getRelated()->qualifyColumn('uuid'))
            ->all();

        $routePermissions = $permissoesGrupos
            ->reject(fn($permissao) => in_array($permissao->uuid, $negadasIds, true))
            ->filter(fn($permissao) => !empty($permissao->base) && !empty($permissao->metodo))
            ->groupBy('base')
            ->map(fn($permissoesBase) => $permissoesBase
                ->pluck('metodo')
                ->map(fn($metodo) => strtolower((string) $metodo))
                ->unique()
                ->values()
                ->all())
            ->toArray();

        return (object) $routePermissions;
    }

    private function getEffectiveDesignPermissions(User $user): object
    {
        $designsGrupos = $this->groupsForCurrentContext($user)
            ->with('permissoesDesign')
            ->get()
            ->pluck('permissoesDesign')
            ->flatten()
            ->unique('uuid');

        $designsNegadasRelation = $user->permissoesDesignNegadas();
        $designsNegadasIds = $designsNegadasRelation
            ->pluck($designsNegadasRelation->getRelated()->qualifyColumn('uuid'))
            ->all();

        $designPermissions = $designsGrupos
            ->reject(fn($design) => in_array($design->uuid, $designsNegadasIds, true))
            ->filter(fn($design) => !empty($design->slug))
            ->groupBy(fn($design) => $design->modulo ?: 'geral')
            ->map(fn($designsModulo) => $designsModulo
                ->pluck('slug')
                ->unique()
                ->values()
                ->all())
            ->toArray();

        return (object) $designPermissions;
    }

    private function groupsForCurrentContext(User $user)
    {
        return $user->gruposPermissao()
            ->forContextTipoPessoa($this->currentContextTipoPessoa());
    }

    private function currentContextTipoPessoa(): ?string
    {
        $token = $this->currentToken();

        return $token?->contexto_tipo_pessoa ?: null;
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

    private function getMobileRegisterSummary(User $user): ?array
    {
        $profile = $user->mobileRegisterProfile()->first();

        if (! $profile) {
            return null;
        }

        return [
            'tipo_pessoa' => $profile->tipo_pessoa,
            'status' => $profile->status,
            'motivo_reprovacao' => $profile->motivo_reprovacao,
            'observacao_analise' => $profile->observacao_analise,
        ];
    }
}
