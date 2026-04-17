<?php

namespace App\Actions\Lancamento\Validators;

use App\Enums\LancamentoStatus;
use App\Repositories\Lancamento\LancamentoRepository;
use App\Repositories\Lancamento\OperacaoRepository;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ValidarEdicaoLancamentoPadraoAction
{
    public function __construct(
        private readonly OperacaoRepository $operacaoRepository,
        private readonly LancamentoRepository $lancamentoRepository,
    ) {
    }

    /**
     * @param  array{numero_doc:string,tipo_documento_uuid:string}  $payload
     */
    public function execute(object $lancamento, array $payload, string $lancamentoItemUuid): void
    {
        if (! $this->isStatusPermitidoParaEdicao((string) $lancamento->lancamento_status, (bool) $lancamento->conferido)) {
            throw new HttpException(422, 'Nao e possivel alterar esse documento');
        }

        if (! $this->isInsideConferencePeriod($lancamento->data)) {
            throw new HttpException(422, 'Este lancamento ja passou do periodo de conferencia, impossivel realizar alteracao!');
        }

        if ($this->wasUpdatedInLastFiveMinutes($lancamento->updated_at)) {
            throw new HttpException(422, 'Ainda nao passaram 5 minutos desde a ultima alteracao.');
        }

        if ((bool) $lancamento->faturado_transportadora || $lancamento->fatura_transportadora_uuid !== null) {
            throw new HttpException(422, 'Nao e possivel alterar esse documento');
        }

        if ($this->operacaoRepository->hasFaturaVinculadaByLancamentoItemUuid($lancamentoItemUuid)) {
            throw new HttpException(422, 'Nao e possivel alterar esse documento');
        }

        if ($this->hasDuplicidade($lancamento, $payload, $lancamentoItemUuid)) {
            throw new HttpException(422, 'Ja existe um lancamento com o mesmo CTE, transportadora e tipo.');
        }
    }

    private function isStatusPermitidoParaEdicao(string $status, bool $conferido): bool
    {
        if ($conferido) {
            return false;
        }

        return $status === LancamentoStatus::LANCADO->value;
    }

    private function isInsideConferencePeriod(mixed $lancamentoDate): bool
    {
        if ($lancamentoDate === null) {
            return false;
        }

        $dataLancamento = Carbon::parse($lancamentoDate);
        $inicioPeriodo = now()->startOfMonth();

        return $dataLancamento->greaterThanOrEqualTo($inicioPeriodo);
    }

    private function wasUpdatedInLastFiveMinutes(mixed $updatedAt): bool
    {
        if ($updatedAt === null) {
            return false;
        }

        return Carbon::parse($updatedAt)->greaterThan(now()->subMinutes(5));
    }

    /**
     * @param  array{numero_doc:string,tipo_documento_uuid:string}  $payload
     */
    private function hasDuplicidade(object $lancamento, array $payload, string $lancamentoItemUuid): bool
    {
        if (! is_string($lancamento->transportadora_uuid) || $lancamento->transportadora_uuid === '') {
            return false;
        }

        $duplicado = $this->lancamentoRepository->existsDuplicate(
            transportadoraUuid: $lancamento->transportadora_uuid,
            numeroDoc: $payload['numero_doc'],
            tipoDocumentoUuid: $payload['tipo_documento_uuid'],
            ignoreLancamentoItemUuid: $lancamentoItemUuid,
        );

        return $duplicado !== null;
    }
}
