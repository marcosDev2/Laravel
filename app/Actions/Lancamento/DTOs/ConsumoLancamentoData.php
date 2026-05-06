<?php

namespace App\Actions\Lancamento\DTOs;

use App\Enums\TipoPagamentoConsumo;

final class ConsumoLancamentoData
{
    public function __construct(
        public readonly string $lancamentoItemUuid,
        public readonly ?float $pesoChegada = null,
        public readonly ?float $valorUtilizado = null,
        public readonly ?string $usuarioUuid = null,
        public readonly array $arquivos = [],
        public readonly ?string $beneficiarioUuid = null,
        public readonly ?string $parametroAppConsumoPessoaUuid = null,
        public readonly ?float $taxaPercentualSnapshot = null,
        public readonly ?float $valorTaxaBeneficiario = null,
        public readonly ?TipoPagamentoConsumo $tipoPagamento = null,
        public readonly ?string $pixUuid = null,
        public readonly ?string $pixTipoChave = null,
        public readonly ?string $pixChave = null,
        public readonly ?string $dadoBancarioUuid = null,
        public readonly ?string $bancoUuid = null,
        public readonly ?string $agencia = null,
        public readonly ?string $conta = null,
        public readonly ?string $tipoConta = null,
        public readonly ?string $favorecidoNome = null,
        public readonly ?string $favorecidoDocumento = null,
    ) {}
}
