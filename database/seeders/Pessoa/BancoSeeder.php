<?php

namespace  Database\Seeders\Pessoa;

use App\Models\Pessoa\Banco;
use Illuminate\Database\Seeder;

class BancoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Bancos brasileiros mais comuns
        $bancosReais = [
            ['codigo' => '001', 'nome' => 'Banco do Brasil S.A.'],
            ['codigo' => '033', 'nome' => 'Banco Santander (Brasil) S.A.'],
            ['codigo' => '104', 'nome' => 'Caixa Econômica Federal'],
            ['codigo' => '237', 'nome' => 'Banco Bradesco S.A.'],
            ['codigo' => '341', 'nome' => 'Banco Itaú S.A.'],
            ['codigo' => '422', 'nome' => 'Banco Safra S.A.'],
            ['codigo' => '745', 'nome' => 'Banco Citibank S.A.'],
            ['codigo' => '399', 'nome' => 'HSBC Bank Brasil S.A.'],
            ['codigo' => '756', 'nome' => 'Banco Cooperativo do Brasil S.A. - BANCOOB'],
            ['codigo' => '748', 'nome' => 'Banco Cooperativo Sicredi S.A.'],
            ['codigo' => '041', 'nome' => 'Banco do Estado do Rio Grande do Sul S.A.'],
            ['codigo' => '070', 'nome' => 'Banco de Brasília S.A.'],
            ['codigo' => '077', 'nome' => 'Banco Inter S.A.'],
            ['codigo' => '212', 'nome' => 'Banco Original S.A.'],
            ['codigo' => '260', 'nome' => 'Nu Pagamentos S.A. (Nubank)'],
            ['codigo' => '336', 'nome' => 'Banco C6 S.A.'],
            ['codigo' => '290', 'nome' => 'PagSeguro Internet S.A.'],
            ['codigo' => '380', 'nome' => 'PicPay Serviços S.A.'],
            ['codigo' => '323', 'nome' => 'Mercado Pago'],
            ['codigo' => '655', 'nome' => 'Banco Votorantim S.A.'],
        ];

        foreach ($bancosReais as $banco) {
            Banco::query()->firstOrCreate(
                ['codigo' => $banco['codigo']],
                [
                    'uuid' => \Str::uuid(),
                    'nome' => $banco['nome'],
                    'ativo' => true,
                ]
            );
        }

        // Adiciona mais bancos fictícios via factory apenas se não existirem muitos
        $quantidadeAtual = Banco::count();
        $quantidadeDesejada = 50;
        
        if ($quantidadeAtual < $quantidadeDesejada) {
            Banco::factory()->count($quantidadeDesejada - $quantidadeAtual)->create();
        }
    }
}
