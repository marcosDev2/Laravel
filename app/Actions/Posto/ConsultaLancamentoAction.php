<?php

namespace App\Actions\Posto;

use App\Enums\LancamentoStatus;
use App\Actions\Lancamento\ListConsultaLancamentoAction;

class ConsultaLancamentoAction
{
    public function __construct(
        private readonly ListConsultaLancamentoAction $listAction
    ) {}

    public function execute(string $postoPessoaUuid, array $filters): array
    {
        return $this->listAction->execute($postoPessoaUuid, $filters);
    }

    public function resumo(string $postoPessoaUuid, array $filters): array
    {
        return $this->buildResumo($this->listAction->summary($postoPessoaUuid, $filters));
    }

    private function buildResumo(array $summary): array
    {
        $situacoes = collect($summary['situacoes'])->keyBy('status');

        return [
            'total_documentos' => (int) ($summary['totals']->total_documentos ?? 0),
            'total_valor_lancado' => $this->formatMoney((float) ($summary['totals']->total_valor_lancado ?? 0)),
            'produtos' => collect($summary['produtos'] ?? [])->map(function ($row): array {
                return [
                    'produto_uuid' => $row->produto_uuid,
                    'codigo' => $row->produto_codigo,
                    'nome' => $row->produto_nome,
                    'quantidade_documentos' => (int) $row->quantidade_documentos,
                    'total_valor' => $this->formatMoney((float) $row->total_valor),
                ];
            })->values()->all(),
            'situacoes' => collect(LancamentoStatus::cases())
                ->reject(fn (LancamentoStatus $status) => $status === LancamentoStatus::PRE_LANCADO)
                ->mapWithKeys(function (LancamentoStatus $status) use ($situacoes) {
                $row = $situacoes->get($status->value);

                return [$this->statusKey($status) => [
                    'status' => $status->value,
                    'descricao' => $status->label(),
                    'total_documentos' => (int) ($row->total_documentos ?? 0),
                    'total_valor' => $this->formatMoney((float) ($row->total_valor ?? 0)),
                ]];
                })->all(),
        ];
    }

    private function statusKey(LancamentoStatus $status): string
    {
        return match ($status) {
            LancamentoStatus::LANCADO => 'lancado',
            LancamentoStatus::APROVADO => 'aprovado',
            LancamentoStatus::REPROVADO => 'reprovado',
            LancamentoStatus::CANCELADO => 'cancelado',
            LancamentoStatus::DIGITALIZACAO => 'digitalizacao',
            LancamentoStatus::BLOQUEADO => 'bloqueado',
        };
    }

    private function formatMoney(float $value): string
    {
        return number_format($value, 2, '.', '');
    }
}
