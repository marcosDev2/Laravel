<?php

namespace App\Services\Auth;

use App\Models\Auth\PersonalAccessToken;
use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use App\Models\Autorizacao\PessoaJuridicaNegada;
use App\Models\User;

class UserAuthContextService
{
    public function buildContextPayloadForClient(
        User $user,
        ?string $clientType = null,
        ?string $contextoTipoPessoa = null,
        ?string $contextoPessoaUuid = null,
    ): array {
        if ($clientType === PersonalAccessToken::CLIENT_TYPE_MOBILE) {
            return [
                'contexto_pendente' => false,
                'contexto_tipo_pessoa' => null,
                'contexto_pessoa_uuid' => null,
                'contexto_pessoa' => null,
                'opcoes_disponiveis' => [
                    'grupos' => [],
                    'total_opcoes' => 0,
                ],
            ];
        }

        return $this->buildContextPayload($user, $contextoTipoPessoa, $contextoPessoaUuid);
    }

    public function availableContextsPayload(User $user): array
    {
        $state = $this->availableContextState($user);

        return [
            'grupos' => $state['grupos'],
            'total_opcoes' => $state['total_opcoes'],
        ];
    }

    public function buildContextPayload(
        User $user,
        ?string $contextoTipoPessoa = null,
        ?string $contextoPessoaUuid = null,
    ): array {
        $state = $this->availableContextState($user);
        $activeContext = $this->resolveActiveContext($state['flat'], $contextoTipoPessoa, $contextoPessoaUuid);

        return [
            'contexto_pendente' => $activeContext === null,
            'contexto_tipo_pessoa' => $activeContext['contexto_tipo_pessoa'] ?? null,
            'contexto_pessoa_uuid' => $activeContext['contexto_pessoa_uuid'] ?? null,
            'contexto_pessoa' => $activeContext['contexto_pessoa'] ?? null,
            'opcoes_disponiveis' => [
                'grupos' => $state['grupos'],
                'total_opcoes' => $state['total_opcoes'],
            ],
        ];
    }

    public function autoSelectedContext(User $user): ?array
    {
        $state = $this->availableContextState($user);

        if ($state['total_opcoes'] !== 1) {
            return null;
        }

        return $this->makeTokenContext($state['flat'][0]);
    }

    public function resolveSelectionContext(User $user, string $grupoUuid, string $pessoaUuid): ?array
    {
        $state = $this->availableContextState($user);

        foreach ($state['flat'] as $option) {
            if ($option['grupo_uuid'] === $grupoUuid && $option['pessoa_uuid'] === $pessoaUuid) {
                return $this->makeTokenContext($option);
            }
        }

        return null;
    }

    public function hasValidContext(
        User $user,
        ?string $contextoTipoPessoa,
        ?string $contextoPessoaUuid,
    ): bool {
        if (! $this->hasContextValues($contextoTipoPessoa, $contextoPessoaUuid)) {
            return false;
        }

        $state = $this->availableContextState($user);

        return $this->resolveActiveContext($state['flat'], $contextoTipoPessoa, $contextoPessoaUuid) !== null;
    }

    public function extractTokenContext(mixed $token): array
    {
        $token = PersonalAccessToken::fromAccessToken($token);

        return [
            'contexto_tipo_pessoa' => $token?->contexto_tipo_pessoa,
            'contexto_pessoa_uuid' => $token?->contexto_pessoa_uuid,
        ];
    }

    public function tokenHasStoredContext(mixed $token): bool
    {
        $token = PersonalAccessToken::fromAccessToken($token);

        return $token?->hasContextoAtivo() ?? false;
    }

    private function availableContextState(User $user): array
    {
        $this->loadContextRelations($user);

        $negadas = $user->pessoasJuridicasNegadas
            ->mapWithKeys(fn (PessoaJuridicaNegada $negada) => [(string) $negada->pessoa_uuid => true])
            ->all();

        $grupos = [];
        $flat = [];

        foreach ($user->gruposEmpresariais->sortBy('nome', SORT_NATURAL | SORT_FLAG_CASE) as $grupo) {
            if (! $grupo instanceof GrupoEmpresarialGrupo) {
                continue;
            }

            $tipo = $grupo->tipoPessoaPermitido;

            if (! $tipo instanceof GrupoEmpresarialTipoPessoaPermitido || ! $tipo->ativo) {
                continue;
            }

            $pessoas = $grupo->empresas
                ->map(fn ($empresa) => $empresa->pessoa)
                ->filter(fn ($pessoa) => $this->isPessoaSelectable($pessoa, $tipo, $negadas))
                ->sortBy('nome', SORT_NATURAL | SORT_FLAG_CASE)
                ->map(function ($pessoa) use ($grupo, $tipo, &$flat): array {
                    $nomeFantasia = data_get($pessoa, 'juridica.nome_fantasia') ?: $pessoa->nome;

                    $item = [
                        'pessoa_uuid' => (string) $pessoa->uuid,
                        'nome' => $nomeFantasia,
                        'nome_fantasia' => data_get($pessoa, 'juridica.nome_fantasia'),
                        'cpf_cnpj' => $pessoa->cpf_cnpj,
                    ];

                    $flat[] = [
                        'grupo_uuid' => (string) $grupo->uuid,
                        'grupo_nome' => $grupo->nome,
                        'tipo_pessoa' => $tipo->tipo,
                        'tipo_pessoa_permitido_uuid' => (string) $tipo->uuid,
                        'pessoa_uuid' => $item['pessoa_uuid'],
                        'nome' => $item['nome'],
                        'nome_fantasia' => $item['nome_fantasia'],
                        'cpf_cnpj' => $item['cpf_cnpj'],
                    ];

                    return $item;
                })
                ->values()
                ->all();

            if ($pessoas === []) {
                continue;
            }

            $grupos[] = [
                'grupo_uuid' => (string) $grupo->uuid,
                'grupo_nome' => $grupo->nome,
                'tipo_pessoa' => $tipo->tipo,
                'tipo_pessoa_permitido_uuid' => (string) $tipo->uuid,
                'pessoas' => $pessoas,
            ];
        }

        return [
            'grupos' => array_values($grupos),
            'flat' => array_values($flat),
            'total_opcoes' => count($flat),
        ];
    }

    private function loadContextRelations(User $user): void
    {
        $user->loadMissing([
            'gruposEmpresariais' => function ($query): void {
                $query->with([
                    'tipoPessoaPermitido',
                    'empresas.pessoa.juridica',
                    'empresas.pessoa.pessoaEmpresa',
                ]);
            },
            'pessoasJuridicasNegadas',
        ]);
    }

    private function isPessoaSelectable(
        mixed $pessoa,
        GrupoEmpresarialTipoPessoaPermitido $tipo,
        array $negadas,
    ): bool {
        if (! is_object($pessoa)) {
            return false;
        }

        $pessoaUuid = (string) ($pessoa->uuid ?? '');

        if ($pessoaUuid === '' || isset($negadas[$pessoaUuid])) {
            return false;
        }

        if (($pessoa->pf_pj ?? null) !== 'PJ' || ! (bool) ($pessoa->ativo ?? false)) {
            return false;
        }

        if (! $this->hasActiveEmpresaForContext($pessoa, (string) $tipo->tipo)) {
            return false;
        }

        $colunaValidacao = $tipo->coluna_validacao;

        if (! is_string($colunaValidacao) || $colunaValidacao === '') {
            return false;
        }

        return (bool) data_get($pessoa, $colunaValidacao, false);
    }

    private function hasActiveEmpresaForContext(mixed $pessoa, string $tipoPessoa): bool
    {
        $tipoPessoa = mb_strtolower($tipoPessoa);

        if (! in_array($tipoPessoa, ['empresa', 'posto'], true)) {
            return true;
        }

        $empresa = data_get($pessoa, 'pessoaEmpresa');

        if (! is_object($empresa)) {
            return false;
        }

        return (bool) ($empresa->ativo ?? false);
    }

    private function resolveActiveContext(array $flatOptions, ?string $tipo, ?string $pessoaUuid): ?array
    {
        if (! $this->hasContextValues($tipo, $pessoaUuid)) {
            return null;
        }

        foreach ($flatOptions as $option) {
            if ($option['tipo_pessoa'] === $tipo && $option['pessoa_uuid'] === $pessoaUuid) {
                return [
                    'contexto_tipo_pessoa' => $option['tipo_pessoa'],
                    'contexto_pessoa_uuid' => $option['pessoa_uuid'],
                    'contexto_pessoa' => [
                        'pessoa_uuid' => $option['pessoa_uuid'],
                        'nome' => $option['nome'],
                        'nome_fantasia' => $option['nome_fantasia'],
                        'cpf_cnpj' => $option['cpf_cnpj'],
                    ],
                ];
            }
        }

        return null;
    }

    private function makeTokenContext(array $option): array
    {
        return [
            'contexto_tipo_pessoa' => $option['tipo_pessoa'],
            'contexto_pessoa_uuid' => $option['pessoa_uuid'],
        ];
    }

    private function hasContextValues(?string $tipo, ?string $pessoaUuid): bool
    {
        return filled($tipo) && filled($pessoaUuid);
    }
}
