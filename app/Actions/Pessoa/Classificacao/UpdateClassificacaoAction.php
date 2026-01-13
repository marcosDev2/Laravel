<?php
namespace App\Actions\Pessoa\Classificacao;

use App\Repositories\Pessoa\Classificacao\ClassificacaoRepository;
use App\Services\Pessoa\Classificacao\ClassificacaoValidator;
use Illuminate\Support\Facades\DB;

class UpdateClassificacaoAction
{
  public function __construct(
    private ClassificacaoRepository $repo,
    private ClassificacaoValidator $validator
  ) {}

  public function execute(string $uuid, array $data): array
  {
    return DB::transaction(function () use ($uuid, $data) {
      DB::table('pessoa.classificacao')
        ->where('uuid', $uuid)
        ->update([
          'nome'       => $data['nome'],
          'ativo'      => $data['ativo'],
          'updated_at' => now(),
        ]);

      $updated = $this->repo->findByUuidOrFail($uuid);

      return [
        'uuid'  => $updated->uuid,
        'nome'  => $updated->nome,
        'ativo' => $updated->ativo,
      ];
    });
  }
}
