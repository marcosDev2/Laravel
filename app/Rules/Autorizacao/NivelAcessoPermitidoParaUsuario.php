<?php

namespace App\Rules\Autorizacao;

use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NivelAcessoPermitidoParaUsuario implements ValidationRule
{
    public function __construct(
        private readonly ?PermissaoGrupoAccessService $accessService = null,
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_numeric($value)) {
            return;
        }

        $nivel = (int) $value;

        if ($nivel < 1) {
            $fail('O nível de acesso informado é inválido.');

            return;
        }

        if ($nivel > 5) {
            $fail('O nível de acesso informado não pode ser maior que 5.');

            return;
        }

        $accessService = $this->accessService ?? app(PermissaoGrupoAccessService::class);

        if (! $accessService->currentUserPodeAcessarNivel($nivel)) {
            $fail('O nível de acesso informado não pode ser maior que o nível permitido para o usuário autenticado.');
        }
    }
}
