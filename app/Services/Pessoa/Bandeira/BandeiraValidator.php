<?php
namespace App\Services\Pessoa\Bandeira;

use App\Repositories\Pessoa\Bandeira\BandeiraRepository;
use DomainException;

class BandeiraValidator
{
  public function __construct(private BandeiraRepository $repo) {}

  public function validarNomeUnico(string $nome, ?int $ignoreId = null): void
  {
    if ($this->repo->existsByNome($nome, $ignoreId)) {
      throw new DomainException("Já existe uma bandeira com esse nome.");
    }
  }
}
