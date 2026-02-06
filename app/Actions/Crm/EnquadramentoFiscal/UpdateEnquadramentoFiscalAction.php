<?php

namespace App\Actions\Crm\EnquadramentoFiscal;

use App\Models\Crm\EnquadramentoFiscal;
use App\Repositories\Crm\EnquadramentoFiscalRepository;
use App\Services\Crm\EnquadramentoFiscal\EnquadramentoFiscalValidator;

class UpdateEnquadramentoFiscalAction
{
    public function __construct(
        private EnquadramentoFiscalRepository $repo,
        private EnquadramentoFiscalValidator $validator
    ) {}

    public function execute(string $uuid, array $data): EnquadramentoFiscal
    {
        $enquadramentoFiscal = $this->repo->findByUuidOrFail($uuid);

        $enquadramentoFiscal->update([
            'nome' => $data['nome'],
            'ativo' => $data['ativo'],
        ]);

        return $enquadramentoFiscal->fresh();
    }
}
