<?php

namespace App\Actions\Crm\Socio;

use App\Models\Crm\Socio;
use App\Models\Crm\Pessoa;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateSocioAction
{
    public function execute(array $data): Socio
    {
        return DB::transaction(function () use ($data) {
            // Buscar a pessoa
            $pessoa = Pessoa::where('uuid', $data['pessoa_uuid'])->firstOrFail();

            // Verificar se a pessoa já é sócio
            if ($pessoa->socio) {
                throw new DomainException('Esta pessoa já é um sócio.');
            }

            // Verificar se a pessoa é física (sócios devem ser pessoas físicas)
            if ($pessoa->pf_pj !== 'PF') {
                throw new DomainException('Somente pessoas físicas podem ser sócios.');
            }

            // Atualizar a pessoa para indicar que é sócio
            $pessoa->update(['socio' => true]);

            // Criar a especialização de sócio
            $socio = Socio::create([
                'pessoa_uuid' => $pessoa->uuid,
                'uuid' => (string) Str::uuid(),
            ]);

            return $socio->load('pessoa');
        });
    }
}