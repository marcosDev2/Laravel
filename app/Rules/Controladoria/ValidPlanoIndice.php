<?php

namespace App\Rules\Controladoria;

use App\Repositories\Controladoria\PlanoDeContaRepository;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPlanoIndice implements ValidationRule
{
    public function __construct(private ?string $currentUuid = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $indice = trim((string) $value);

        if ($indice === '' || !preg_match('/^\d+(\.\d+)*$/', $indice)) {
            $fail('O índice deve conter apenas números separados por ponto.');
            return;
        }

        $parentIndice = $this->extractParentIndice($indice);
        if ($parentIndice === null) {
            return;
        }

        /** @var PlanoDeContaRepository $repo */
        $repo = app(PlanoDeContaRepository::class);
        $parentPlano = $repo->findByIndice($parentIndice);

        if (!$parentPlano || ($this->currentUuid && $parentPlano->uuid === $this->currentUuid)) {
            $fail("Índice pai {$parentIndice} não encontrado.");
        }
    }

    private function extractParentIndice(string $indice): ?string
    {
        $pos = strrpos($indice, '.');

        if ($pos === false) {
            return null;
        }

        return substr($indice, 0, $pos);
    }
}
