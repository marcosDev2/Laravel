<?php
namespace App\Services\Crm\Rede;

use App\Repositories\Crm\Rede\RedeRepository;
use DomainException;

class RedeValidator
{
  public function __construct(private RedeRepository $repo) {}

  public function validarNomeUnico(string $nome, ?int $ignoreId = null): void
  {
    if ($this->repo->existsByNome($nome, $ignoreId)) {
      throw new DomainException("Já existe uma rede com esse nome.");
    }
  }
}
