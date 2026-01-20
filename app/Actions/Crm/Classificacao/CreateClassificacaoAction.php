<?php

namespace App\Actions\Crm\Classificacao;

use App\Models\Crm\Classificacao;
use App\Repositories\Crm\Classificacao\ClassificacaoRepository;
use App\Services\Crm\Classificacao\ClassificacaoValidator;
use Illuminate\Support\Str;

class CreateClassificacaoAction
{
    public function __construct(
        private ClassificacaoRepository $repo,
        private ClassificacaoValidator $validator
    ) {}

    public function execute(array $data): Classificacao
    {
        return Classificacao::create([
            'uuid' => (string) Str::uuid(),
            'nome' => $data['nome'],
            'ativo' => $data['ativo'] ?? true,
        ]);
    }
}
