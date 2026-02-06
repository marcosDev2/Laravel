<?php

namespace App\Actions\Crm\Empresa;

use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Repositories\Crm\EmpresaRepository;
use DomainException;
use Illuminate\Support\Str;

class CreateEmpresaAction
{
    public function __construct(
        private EmpresaRepository $repo
    ) {}

    public function execute(array $data): Empresa
    {
        $pessoa = Pessoa::where('uuid', $data['pessoa_uuid'])->first();

        if (!$pessoa) {
            throw new DomainException('Pessoa não encontrada.');
        }

        if ($pessoa->pf_pj !== 'PJ') {
            throw new DomainException('Apenas pessoas jurídicas podem ser empresas.');
        }

        if ($this->repo->existsByPessoaUuid($data['pessoa_uuid'])) {
            throw new DomainException('Esta pessoa já está vinculada a uma empresa.');
        }

        $empresa = Empresa::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $data['pessoa_uuid'],
            'ativo' => $data['ativo'] ?? true,
        ]);

        return $empresa->load('pessoa');
    }
}
