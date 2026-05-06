<?php

namespace App\Services\Faturamento;

use App\Enums\OrigemParametroAppConsumo;
use App\Enums\TipoParceiroAppConsumo;
use App\Models\Auth\MobileRegisterProfile;
use App\Models\Faturamento\ParametroAppConsumoDefault;
use App\Models\Faturamento\ParametroAppConsumoLimiteDiarioDefault;
use App\Models\Faturamento\ParametroAppConsumoLimiteDiarioPessoa;
use App\Models\Faturamento\ParametroAppConsumoPessoa;
use App\Repositories\Faturamento\ParametroAppConsumoLimiteDiarioDefaultRepository;
use App\Repositories\Faturamento\ParametroAppConsumoLimiteDiarioPessoaRepository;
use App\Repositories\Faturamento\ParametroAppConsumoDefaultRepository;
use App\Repositories\Faturamento\ParametroAppConsumoPessoaRepository;
use Illuminate\Support\Facades\DB;

class ParametroAppConsumoService
{
    public function __construct(
        private readonly ParametroAppConsumoDefaultRepository $defaultRepository,
        private readonly ParametroAppConsumoPessoaRepository $pessoaRepository,
        private readonly ParametroAppConsumoLimiteDiarioDefaultRepository $limiteDiarioDefaultRepository,
        private readonly ParametroAppConsumoLimiteDiarioPessoaRepository $limiteDiarioPessoaRepository,
    ) {
    }

    public function inferTipoParceiroFromProfile(MobileRegisterProfile $profile): ?TipoParceiroAppConsumo
    {
        return match ((string) $profile->tipo_pessoa) {
            'PF' => TipoParceiroAppConsumo::MOTORISTA,
            'PJ' => TipoParceiroAppConsumo::FROTISTA,
            default => null,
        };
    }

    public function ensureDefaultsForPessoa(string $pessoaUuid, TipoParceiroAppConsumo $tipoParceiro): void
    {
        $defaults = $this->defaultRepository->listActiveByTipoParceiro($tipoParceiro);

        if ($defaults->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($pessoaUuid, $tipoParceiro, $defaults): void {
            /** @var ParametroAppConsumoDefault $default */
            foreach ($defaults as $default) {
                if ($this->pessoaRepository->existsActiveByPessoaAndProduto($pessoaUuid, $default->produto_servicos_uuid)) {
                    continue;
                }

                $this->pessoaRepository->create([
                    'pessoa_uuid' => $pessoaUuid,
                    'tipo_parceiro' => $tipoParceiro->value,
                    'produto_servicos_uuid' => $default->produto_servicos_uuid,
                    'taxa' => $default->taxa,
                    'max_consumos_total' => $default->max_consumos_total,
                    'tipo_pagamento_default' => $default->tipo_pagamento_default?->value,
                    'origem' => OrigemParametroAppConsumo::DEFAULT->value,
                    'parametro_app_consumo_default_uuid' => $default->uuid,
                    'ativo' => true,
                ]);
            }
        });
    }

    public function ensureDailyLimitForPessoa(string $pessoaUuid, TipoParceiroAppConsumo $tipoParceiro): void
    {
        $default = $this->limiteDiarioDefaultRepository->findActiveByTipoParceiro($tipoParceiro);

        if ($default === null || $this->limiteDiarioPessoaRepository->existsActiveByPessoa($pessoaUuid, $tipoParceiro->value)) {
            return;
        }

        $this->limiteDiarioPessoaRepository->create([
            'pessoa_uuid' => $pessoaUuid,
            'tipo_parceiro' => $tipoParceiro->value,
            'max_consumos_dia' => $default->max_consumos_dia,
            'origem' => OrigemParametroAppConsumo::DEFAULT->value,
            'parametro_app_consumo_limite_diario_default_uuid' => $default->uuid,
            'ativo' => true,
        ]);
    }

    public function resolveForPessoaProduto(
        string $pessoaUuid,
        TipoParceiroAppConsumo $tipoParceiro,
        string $produtoUuid,
    ): ParametroAppConsumoPessoa|ParametroAppConsumoDefault|null {
        $parametroPessoa = $this->pessoaRepository->findActiveByPessoaAndProduto($pessoaUuid, $produtoUuid);

        if ($parametroPessoa !== null) {
            return $parametroPessoa;
        }

        return $this->defaultRepository->findActiveByTipoParceiroAndProduto($tipoParceiro, $produtoUuid);
    }

    public function resolveDailyLimitForPessoa(
        string $pessoaUuid,
        TipoParceiroAppConsumo $tipoParceiro,
    ): ParametroAppConsumoLimiteDiarioPessoa|ParametroAppConsumoLimiteDiarioDefault|null {
        $parametroPessoa = $this->limiteDiarioPessoaRepository->findActiveByPessoa($pessoaUuid, $tipoParceiro->value);

        if ($parametroPessoa !== null) {
            return $parametroPessoa;
        }

        return $this->limiteDiarioDefaultRepository->findActiveByTipoParceiro($tipoParceiro);
    }
}
