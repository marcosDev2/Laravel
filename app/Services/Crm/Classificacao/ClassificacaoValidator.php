<?php
namespace App\Services\Crm\Classificacao;

use App\Repositories\Crm\Classificacao\ClassificacaoRepository;
use DomainException;

class ClassificacaoValidator
{
  public function __construct(private ClassificacaoRepository $repo) {}

  public function validarNomeUnico(string $nome, ?int $ignoreId = null): void
  {
    if ($this->repo->existsByNome($nome, $ignoreId)) {
      throw new DomainException("Já existe uma classificação com esse nome.");
    }
  }
}
