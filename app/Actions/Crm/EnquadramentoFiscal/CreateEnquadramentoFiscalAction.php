<?php

namespace App\Actions\Crm\EnquadramentoFiscal;

use App\Models\Crm\EnquadramentoFiscal;
use App\Repositories\Crm\EnquadramentoFiscalRepository;
use App\Services\Crm\EnquadramentoFiscal\EnquadramentoFiscalValidator;
use Illuminate\Support\Str;

class CreateEnquadramentoFiscalAction
{
    public function __construct(
        private EnquadramentoFiscalRepository $repo,
        private EnquadramentoFiscalValidator $validator
    ) {}

    public function execute(array $data): EnquadramentoFiscal
    {
        return EnquadramentoFiscal::create([
            'uuid' => (string) Str::uuid(),
            'nome' => $data['nome'],
            'ativo' => $data['ativo'] ?? true,
        ]);
    }
}
