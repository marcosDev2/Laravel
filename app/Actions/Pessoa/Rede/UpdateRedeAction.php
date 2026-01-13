<?php
namespace App\Actions\Pessoa\Rede;

use App\Repositories\Pessoa\Rede\RedeRepository;
use App\Services\Pessoa\Rede\RedeValidator;
use Illuminate\Support\Facades\DB;

class UpdateRedeAction
{
  public function __construct(
    private RedeRepository $repo,
    private RedeValidator $validator
  ) {
  }

  public function execute(string $uuid, array $data): array
  {
    return DB::transaction(function () use ($uuid, $data) {
      $rede = $this->repo->findByUuidOrFail($uuid);

      $this->validator->validarNomeUnico($data['nome'], $rede->id);

      DB::table('pessoa.rede')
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
