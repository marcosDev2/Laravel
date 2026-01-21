<?php

namespace Database\Seeders\Support;

use App\Models\Pessoa\Empresa;
use App\Models\Pessoa\Pessoa;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

trait EnsuresEmpresas
{
    protected function ensureEmpresas(int $min = 1): Collection
    {
        $currentCount = Empresa::query()->count();

        if ($currentCount < $min) {
            $needed = $min - $currentCount;

            for ($i = 0; $i < $needed; $i++) {
                $pessoa = Pessoa::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'cpf_cnpj' => $this->generateUniqueCnpj(),
                    'pf_pj' => 'PJ',
                    'nome' => 'Empresa Seed ' . Str::random(6),
                    'cliente' => false,
                    'fornecedor' => false,
                    'frota' => false,
                    'motorista' => false,
                    'transportadora' => false,
                    'posto' => false,
                    'prospect' => false,
                    'socio' => false,
                    'ativo' => true,
                ]);

                Empresa::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'pessoa_id' => $pessoa->id,
                    'ativo' => true,
                ]);
            }
        }

        return Empresa::query()->orderBy('id')->get();
    }

    private function generateUniqueCnpj(): string
    {
        do {
            $cnpj = str_pad((string) random_int(1, 99999999999999), 14, '0', STR_PAD_LEFT);
        } while (Pessoa::query()->where('cpf_cnpj', $cnpj)->exists());

        return $cnpj;
    }
}
