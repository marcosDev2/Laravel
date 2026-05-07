<?php

namespace App\Actions\Lancamento\Produtos\Ciot;

use App\Repositories\Lancamento\LancamentoRepository;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CriarLancamentoCiotAction
{
    public function __construct(
        private readonly LancamentoRepository $lancamentoRepository,
    ) {
    }

    /**
     * @return array{lancamento_uuid:string,numero_unico:int}
     */
    public function execute(string $numeroDoc, string $produtoUuid): array
    {
        $lancamentoUuid = $this->lancamentoRepository->createLancamento([
            'numero_doc' => $numeroDoc,
            'produto_uuid' => $produtoUuid,
        ]);

        $numeroUnico = $this->lancamentoRepository->findNumeroUnicoByUuid($lancamentoUuid);

        if ($numeroUnico === null) {
            throw new HttpException(500, 'Numero unico do lancamento nao foi gerado.');
        }

        return [
            'lancamento_uuid' => $lancamentoUuid,
            'numero_unico' => $numeroUnico,
        ];
    }
}
