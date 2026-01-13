<?php
namespace App\Actions\Pessoa\Bandeira;

use App\Repositories\Pessoa\Bandeira\BandeiraRepository;
use App\Services\Pessoa\Bandeira\BandeiraValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpdateBandeiraAction
{
  public function __construct(
    private BandeiraRepository $repo,
    private BandeiraValidator $validator
  ) {
  }

  public function execute(string $uuid, array $data): array
  {
    return DB::transaction(function () use ($uuid, $data) {

      DB::table('pessoa.bandeira')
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
