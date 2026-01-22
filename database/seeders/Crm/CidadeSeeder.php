<?php

namespace Database\Seeders\Crm;

use App\Models\Crm\Cidade;
use App\Models\Crm\Estado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CidadeSeeder extends Seeder
{
    public function run(): void
    {
        $csvFile = base_path('Data Importacao/data-1769006020531.csv');
        
        if (!file_exists($csvFile)) {
            $this->command->error("Arquivo CSV de cidades não encontrado em: $csvFile");
            return;
        }

        $handle = fopen($csvFile, 'r');
        
        // Skip header
        fgetcsv($handle);

        $this->command->info('Iniciando importação de cidades...');

        // Preload estados by ibge_cod to speed up lookup
        $estados = Estado::all()->pluck('id', 'ibge_cod');

        $count = 0;
        while (($data = fgetcsv($handle)) !== FALSE) {
            // "id_cidade","nome_cidade","id_uf","id_cidade_ibge"
            
            $nome = $data[1];
            $id_uf = (int) $data[2];
            $ibge_cod = !empty($data[3]) && $data[3] !== 'NULL' ? (int) $data[3] : null;

            $estado_id = $estados[$id_uf] ?? null;

            if ($estado_id) {
                // If it has IBGE cod, use it as unique identifier, otherwise use name + state
                $matchAttributes = $ibge_cod ? ['ibge_cod' => $ibge_cod] : ['nome' => $nome, 'estado_id' => $estado_id];

                Cidade::updateOrCreate(
                    $matchAttributes,
                    [
                        'uuid' => (string) Str::uuid(),
                        'nome' => $nome,
                        'estado_id' => $estado_id,
                        'ibge_cod' => $ibge_cod,
                        'ativo' => true
                    ]
                );
                $count++;
            }
        }

        fclose($handle);
        $this->command->info("Importação concluída: $count cidades importadas.");
    }
}
