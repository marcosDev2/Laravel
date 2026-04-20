<?php

namespace App\Actions\Shared\Lancamento;

use App\Actions\Faturamento\Conferencia\ShowLancamentoAction as ConferenciaShowLancamentoAction;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ShowLancamentoAction
{
    public function __construct(
        private readonly ConferenciaShowLancamentoAction $action
    ) {
    }

    public function execute(string $lancamentoItemUuid, ?string $postoPessoaUuid = null): array
    {
        $this->assertItemBelongsToPosto($lancamentoItemUuid, $postoPessoaUuid);

        return $this->action->execute($lancamentoItemUuid);
    }

    private function assertItemBelongsToPosto(string $lancamentoItemUuid, ?string $postoPessoaUuid): void
    {
        if ($postoPessoaUuid === null) {
            return;
        }

        $belongsToPosto = DB::table('lancamento.lancamento_item as li')
            ->join('crm.empresa as e', 'e.uuid', '=', 'li.empresa_uuid')
            ->where('li.uuid', $lancamentoItemUuid)
            ->where('e.pessoa_uuid', $postoPessoaUuid)
            ->exists();

        if (! $belongsToPosto) {
            throw new HttpException(404, 'Lancamento nao encontrado.');
        }
    }
}
