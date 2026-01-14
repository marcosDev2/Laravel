<?php
namespace App\Actions\Pessoa\Classificacao;

use App\Repositories\Pessoa\Classificacao\ClassificacaoRepository;
use App\Services\Pessoa\Classificacao\ClassificacaoValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateClassificacaoAction
{
  public function __construct(
    private ClassificacaoRepository $repo,
    private ClassificacaoValidator $validator
  ) {}

  public function execute(array $data): array
  {
    return DB::transaction(function () use ($data) {
      $uuid = (string) Str::uuid();

      DB::table('pessoa.classificacao')->insert([
        'uuid'       => $uuid,
        'nome'       => $data['nome'],
        'ativo'      => $data['ativo'],
        'created_at' => now(),
        'updated_at' => now(),
      ]);

      return [
        'uuid'  => $uuid,
        'nome'  => $data['nome'],
        'ativo' => $data['ativo'],
      ];
    });
  }
}
