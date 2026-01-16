<?php

namespace App\Actions\Pessoa\Empresa;

use App\Models\Pessoa\Empresa;
use App\Models\Pessoa\Pessoa;
use App\Repositories\Pessoa\Empresa\EmpresaRepository;
use DomainException;
use Illuminate\Support\Str;

class CreateEmpresaAction
{
    public function __construct(
        private EmpresaRepository $repo
    ) {}

    public function execute(array $data): Empresa
    {
        $pessoa = Pessoa::find($data['pessoa_id']);

        if (!$pessoa) {
            throw new DomainException('Pessoa não encontrada.');
        }

        if ($pessoa->pf_pj !== 'PJ') {
            throw new DomainException('Apenas pessoas jurídicas podem ser empresas.');
        }

        if ($this->repo->existsByPessoaId($data['pessoa_id'])) {
            throw new DomainException('Esta pessoa já está vinculada a uma empresa.');
        }

        $empresa = Empresa::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_id' => $data['pessoa_id'],
            'ativo' => $data['ativo'] ?? true,
        ]);

        return $empresa->load('pessoa');
    }
}
