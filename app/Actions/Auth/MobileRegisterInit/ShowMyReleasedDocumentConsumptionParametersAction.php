<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\User;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Repositories\Lancamento\MotoristaDocumentoLiberadoRepository;
use App\Services\Faturamento\ParametroAppConsumoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShowMyReleasedDocumentConsumptionParametersAction
{
    private const VALOR_MAXIMO_SALDO = 25000.00;
    private const VALOR_MAXIMO_PADRAO = 35000.00;

    public function __construct(
        private readonly MobileRegisterRepository $mobileRegisterRepository,
        private readonly MotoristaDocumentoLiberadoRepository $motoristaDocumentoLiberadoRepository,
        private readonly ParametroAppConsumoService $parametroAppConsumoService,
    ) {
    }

    public function execute(User $user, string $lancamentoItemUuid): array
    {
        $profile = $this->mobileRegisterRepository->findProfileByUserUuidOrFail($user->uuid);

        if (! is_string($profile->pessoa_uuid) || $profile->pessoa_uuid === '') {
            throw ValidationException::withMessages([
                'pessoa_uuid' => ['O usuário autenticado não possui uma pessoa vinculada para consultar parâmetros de consumo.'],
            ]);
        }

        $cpf = $this->onlyDigits((string) ($profile->pessoa?->cpf_cnpj ?? $user->cpf ?? ''));
        $documento = $this->motoristaDocumentoLiberadoRepository->findDisponivelForMotorista(
            $lancamentoItemUuid,
            $profile->pessoa_uuid,
            $cpf !== '' ? $cpf : null,
        );

        if ($documento === null) {
            throw ValidationException::withMessages([
                'lancamento_item_uuid' => ['O documento informado não está disponível para consumo para o motorista autenticado.'],
            ]);
        }

        $tipoParceiro = $this->parametroAppConsumoService->inferTipoParceiroFromProfile($profile);

        if ($tipoParceiro === null || ! is_string($documento->produto_uuid) || $documento->produto_uuid === '') {
            throw ValidationException::withMessages([
                'lancamento_item_uuid' => ['Não foi possível resolver a configuração de consumo para o documento informado.'],
            ]);
        }

        $parametroConsumo = $this->parametroAppConsumoService->resolveForPessoaProduto(
            $profile->pessoa_uuid,
            $tipoParceiro,
            $documento->produto_uuid,
        );

        if ($parametroConsumo === null) {
            throw ValidationException::withMessages([
                'lancamento_item_uuid' => ['Não existe configuração de consumo ativa para esse parceiro e produto.'],
            ]);
        }

        return [
            'taxa' => number_format((float) $parametroConsumo->taxa, 2, '.', ''),
            'qtd_maxima_solicitacoes_dia' => $parametroConsumo->max_consumos_dia !== null ? (int) $parametroConsumo->max_consumos_dia : null,
            'qtd_solicitacoes_realizadas_hoje' => $this->countConsumptionsToday($profile->pessoa_uuid, $documento->produto_uuid),
            'valor_maximo_por_solicitacao' => number_format($this->resolveValorMaximoPorSolicitacao($documento), 2, '.', ''),
        ];
    }

    private function countConsumptionsToday(string $pessoaUuid, string $produtoUuid): int
    {
        return DB::table('lancamento.operacoes as op')
            ->join('lancamento.lancamento_item as li', 'li.uuid', '=', 'op.lancamento_item_uuid')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->where('op.beneficiario_uuid', $pessoaUuid)
            ->where('l.produto_uuid', $produtoUuid)
            ->whereDate('op.data_utilizacao', today()->toDateString())
            ->count();
    }

    private function resolveValorMaximoPorSolicitacao(object $documento): float
    {
        $valorDocumento = round((float) ($documento->valor ?? 0), 2);
        $limiteTipoDocumento = $this->isSaldoDocument(
            (string) ($documento->tipo_documento_nome ?? ''),
            (string) ($documento->tipo_documento_sigla ?? ''),
        )
            ? self::VALOR_MAXIMO_SALDO
            : self::VALOR_MAXIMO_PADRAO;

        return min($valorDocumento, $limiteTipoDocumento);
    }

    private function isSaldoDocument(string $nome, string $sigla): bool
    {
        return strtoupper(trim($nome)) === 'SALDO' || strtoupper(trim($sigla)) === 'SD';
    }

    private function onlyDigits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?: '';
    }
}
