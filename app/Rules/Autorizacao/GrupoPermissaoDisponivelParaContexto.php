<?php

namespace App\Rules\Autorizacao;

use App\Models\Autorizacao\PermissaoGrupo;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class GrupoPermissaoDisponivelParaContexto implements ValidationRule
{
    public function __construct(
        private readonly ?PermissaoGrupoAccessService $accessService = null,
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        $accessService = $this->accessService ?? app(PermissaoGrupoAccessService::class);
        $nivelAtual = $accessService->currentUserNivelMaximoReal();

        if ($nivelAtual >= 4) {
            return;
        }

        if ($nivelAtual >= 3) {
            $disponivelParaRoot = PermissaoGrupo::query()
                ->where('uuid', $value)
                ->whereNull('deleted_at')
                ->where('nivel_acesso', '<=', 3)
                ->exists();

            if (! $disponivelParaRoot) {
                $fail('O grupo de permissão informado não está disponível para o contexto ativo ou para o nível de acesso do usuário.');
            }

            return;
        }

        $contextoTipoPessoa = $accessService->currentContextTipoPessoa();

        $query = PermissaoGrupo::query()
            ->where('uuid', $value)
            ->whereNull('deleted_at')
            ->where('nivel_acesso', '<', $nivelAtual);

        if (filled($contextoTipoPessoa)) {
            $query->where(function ($subQuery) use ($contextoTipoPessoa): void {
                $subQuery->whereNull('tipo_pessoa_permitido_uuid')
                    ->orWhereHas('tipoPessoaPermitido', function ($tipoQuery) use ($contextoTipoPessoa): void {
                        $tipoQuery
                            ->where('tipo', $contextoTipoPessoa)
                            ->where('ativo', true);
                    });
            });
        }

        $disponivel = $query->exists();

        if (! $disponivel) {
            $fail('O grupo de permissão informado não está disponível para o contexto ativo ou para o nível de acesso do usuário.');
        }
    }
}
