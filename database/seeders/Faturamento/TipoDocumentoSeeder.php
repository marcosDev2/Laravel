<?php

namespace Database\Seeders\Faturamento;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TipoDocumentoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $rows = [
            ['uuid' => 'e1616344-d559-4ee7-9363-501de9e934e8', 'nome' => 'SALDO', 'sigla' => 'SD'],
            ['uuid' => '4e9b2ea3-d1b4-479c-a609-482ef70a2fbd', 'nome' => 'ADIANTAMENTO', 'sigla' => 'AD'],
            ['uuid' => '2c2b5193-3091-496a-84f6-923682035fa4', 'nome' => 'ADIANTAMENTO 1', 'sigla' => 'AD1'],
            ['uuid' => '28a05147-d9ff-4966-bd93-ebfe3e0cb124', 'nome' => 'ADIANTAMENTO 2', 'sigla' => 'AD2'],
            ['uuid' => '5c3471f9-abf8-4228-8b3c-835afc307747', 'nome' => 'ADIANTAMENTO 3', 'sigla' => 'AD3'],
            ['uuid' => '73dc7eb4-63d3-4235-976c-4b5772e85eeb', 'nome' => 'ADIANTAMENTO 4', 'sigla' => 'AD4'],
            ['uuid' => 'df927177-9bae-4a72-9123-5aa45d6a0ed5', 'nome' => 'ADIANTAMENTO 5', 'sigla' => 'AD5'],
            ['uuid' => 'f9b35c91-183a-4f46-9243-b440ce687ae2', 'nome' => 'ADIANTAMENTO 6', 'sigla' => 'AD6'],
            ['uuid' => 'd779a489-6c2a-4676-93f8-95d4e9139462', 'nome' => 'RECIBO', 'sigla' => 'REC'],
            ['uuid' => '8f4cc9cb-c738-4c02-bc7f-2e5fa1ec969d', 'nome' => 'NOTA FISCAL', 'sigla' => 'NF'],
            ['uuid' => '1ac11025-3462-4bbc-9e5e-2fc488e3bd36', 'nome' => 'PEDÁGIO', 'sigla' => 'PDG'],
            ['uuid' => 'dc35f36b-9f49-4c35-81ca-c744e305678e', 'nome' => 'ESTADIA', 'sigla' => 'EST'],
            ['uuid' => '674fbdf4-3364-4d94-aecd-3124eb16004e', 'nome' => 'ABASTECIMENTO', 'sigla' => 'ABA'],
            ['uuid' => '5b071c67-483f-418d-9368-2a880111b14e', 'nome' => 'COMPLEMENTO', 'sigla' => 'COM'],
            ['uuid' => 'c66dc576-7af3-4b18-9171-4197220a5870', 'nome' => 'COMPLEMENTO 3', 'sigla' => 'CO3'],
            ['uuid' => '61c2ea20-b750-4fe6-906d-e14fc6577bf0', 'nome' => 'COMPLEMENTO 4', 'sigla' => 'CO4'],
            ['uuid' => '7ee25d82-fcad-4ad3-a28b-603bd411a9a4', 'nome' => 'COMPLEMENTO 2', 'sigla' => 'CO2'],
        ];

        $rows = array_map(function (array $row) use ($now) {
            return array_merge($row, ['created_at' => $now, 'updated_at' => $now]);
        }, $rows);

        DB::table('faturamento.tipo_documento')->upsert(
            $rows,
            ['uuid'],
            ['nome', 'sigla', 'updated_at']
        );
    }
}
