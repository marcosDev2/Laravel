<?php

namespace App\Rules\Autorizacao;

use App\Models\User;
use App\Services\Auth\UserEmpresarialScopeService;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class GrupoEmpresarialDisponivelParaUsuario implements ValidationRule
{
    public function __construct(
        private readonly ?UserEmpresarialScopeService $scopeService = null,
        private readonly ?PermissaoGrupoAccessService $accessService = null,
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        $accessService = $this->accessService ?? app(PermissaoGrupoAccessService::class);

        if ($accessService->currentUserNivelMaximo() >= 5) {
            return;
        }

        $user = request()->user();

        if (! $user instanceof User) {
            return;
        }

        $scopeService = $this->scopeService ?? app(UserEmpresarialScopeService::class);

        if ($scopeService->invalidGrupoEmpresarialUuidsForUser($user, [$value]) !== []) {
            $fail('O grupo empresarial informado não está dentro do escopo do usuário autenticado.');
        }
    }
}
