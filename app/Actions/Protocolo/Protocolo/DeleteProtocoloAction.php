<?php

namespace App\Actions\Protocolo\Protocolo;

use App\Repositories\Protocolo\ProtocoloRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class DeleteProtocoloAction
{
    public function __construct(private readonly ProtocoloRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $protocolo = $this->repository->findByUuidOrFail($uuid);

        if ($protocolo->lancamentos()->exists() || $protocolo->recepcaoProtocolo()->exists() || $protocolo->despachoProtocolo()->exists()) {
            throw new DomainException('Nao e possivel excluir um protocolo com registros vinculados.');
        }

        DB::transaction(fn () => $this->repository->deleteProtocolo($protocolo));
    }
}
