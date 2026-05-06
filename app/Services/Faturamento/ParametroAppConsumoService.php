<?php

namespace App\Services\Faturamento;

use App\Enums\OrigemParametroAppConsumo;
use App\Enums\TipoParceiroAppConsumo;
use App\Models\Auth\MobileRegisterProfile;
use App\Models\Faturamento\ParametroAppConsumoDefault;
use App\Models\Faturamento\ParametroAppConsumoPessoa;
use App\Repositories\Faturamento\ParametroAppConsumoDefaultRepository;
use App\Repositories\Faturamento\ParametroAppConsumoPessoaRepository;
use Illuminate\Support\Facades\DB;

class ParametroAppConsumoService
{
    public function __construct(
        private readonly ParametroAppConsumoDefaultRepository $defaultRepository,
        private readonly ParametroAppConsumoPessoaRepository $pessoaRepository,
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
                    'max_consumos_dia' => $default->max_consumos_dia,
                    'tipo_pagamento_default' => $default->tipo_pagamento_default?->value,
                    'origem' => OrigemParametroAppConsumo::DEFAULT->value,
                    'parametro_app_consumo_default_uuid' => $default->uuid,
                    'ativo' => true,
                ]);
            }
        });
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
}
