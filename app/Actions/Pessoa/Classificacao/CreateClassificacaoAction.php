<?php

namespace App\Actions\Pessoa\Classificacao;

use App\Models\Pessoa\Classificacao;
use App\Repositories\Pessoa\Classificacao\ClassificacaoRepository;
use App\Services\Pessoa\Classificacao\ClassificacaoValidator;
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
