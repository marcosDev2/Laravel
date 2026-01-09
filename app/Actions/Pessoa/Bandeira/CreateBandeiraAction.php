<?php
namespace App\Actions\Pessoa\Bandeira;


use App\Models\Pessoa\BandeiraPosto;
use App\Repositories\Pessoa\Bandeira\BandeiraRepository;
use App\Services\Pessoa\Bandeira\BandeiraValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;


class CreateBandeiraAction
{
  public function __construct(
    private BandeiraRepository $repo,
    private BandeiraValidator $validator
  ) {}

  public function execute(array $data): BandeiraPosto
  {
    return DB::transaction(function () use ($data) {
      $nome = trim($data['nome_bandeira']);
      $this->validator->validarNomeUnico($nome);

      return $this->repo->create([
            'uuid_bandeira' => Str::uuid(),
            'nome_bandeira' => $data['nome_bandeira'],
      ]);
    });
  }
}
