<?php

namespace App\Actions\Protocolo\Lote;

use App\Repositories\Protocolo\ProtocoloRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class DeleteLoteAction
{
    public function __construct(private readonly ProtocoloRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $lote = $this->repository->findLoteByUuidOrFail($uuid);

        if ($lote->protocolos()->exists()) {
            throw new DomainException('Nao e possivel excluir um lote com protocolos vinculados.');
        }

        DB::transaction(fn () => $this->repository->deleteLote($lote));
    }
}
