<?php

namespace App\Actions\Crm\Socio;

use App\Models\Crm\Socio;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdateSocioAction
{
    public function execute(string $uuid, array $data): Socio
    {
        return DB::transaction(function () use ($uuid, $data) {
            $socio = Socio::where('uuid', $uuid)->first();

            if (!$socio) {
                throw new DomainException('Sócio não encontrado.');
            }

            // Por enquanto não há campos específicos para atualizar na especialização Socio
            // Mas mantemos a estrutura para futuras expansões

            return $socio->load('pessoa');
        });
    }
}