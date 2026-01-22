<?php

namespace Database\Seeders\Crm;

use Illuminate\Database\Seeder;
use App\Models\Crm\QualificacaoSocio;
use Illuminate\Support\Str;

class QualificacaoSocioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Códigos QSA da Receita Federal
     */
    public function run(): void
    {
        $qualificacoes = [
            ['codigo' => '05', 'nome' => 'Administrador'],
            ['codigo' => '08', 'nome' => 'Conselheiro de Administração'],
            ['codigo' => '10', 'nome' => 'Diretor'],
            ['codigo' => '16', 'nome' => 'Presidente'],
            ['codigo' => '17', 'nome' => 'Procurador'],
            ['codigo' => '20', 'nome' => 'Sociedade Consorciada'],
            ['codigo' => '21', 'nome' => 'Sociedade Filiada'],
            ['codigo' => '22', 'nome' => 'Sócio'],
            ['codigo' => '23', 'nome' => 'Sócio Capitalista'],
            ['codigo' => '24', 'nome' => 'Sócio Comanditado'],
            ['codigo' => '25', 'nome' => 'Sócio Comanditário'],
            ['codigo' => '26', 'nome' => 'Sócio de Indústria'],
            ['codigo' => '28', 'nome' => 'Sócio Gerente'],
            ['codigo' => '29', 'nome' => 'Sócio Incapaz ou Relativamente Incapaz'],
            ['codigo' => '30', 'nome' => 'Sócio Menor (Assistido/Representado)'],
            ['codigo' => '31', 'nome' => 'Sócio Ostensivo'],
            ['codigo' => '32', 'nome' => 'Sócio com Capital'],
            ['codigo' => '33', 'nome' => 'Sócio sem Capital'],
            ['codigo' => '34', 'nome' => 'Sócio de Capital e Indústria'],
            ['codigo' => '35', 'nome' => 'Sócio Comanditário/Residente ou Domiciliado no Exterior'],
            ['codigo' => '37', 'nome' => 'Sócio Pessoa Jurídica Domiciliado no Exterior'],
            ['codigo' => '38', 'nome' => 'Sócio Pessoa Física Residente ou Domiciliado no Exterior'],
            ['codigo' => '39', 'nome' => 'Diplomata'],
            ['codigo' => '40', 'nome' => 'Cônsul'],
            ['codigo' => '41', 'nome' => 'Representante de Organização Internacional'],
            ['codigo' => '42', 'nome' => 'Oficial de Registro'],
            ['codigo' => '43', 'nome' => 'Responsável'],
            ['codigo' => '46', 'nome' => 'Ministro de Estado das Relações Exteriores'],
            ['codigo' => '47', 'nome' => 'Sócio Pessoa Física Residente no Brasil'],
            ['codigo' => '48', 'nome' => 'Sócio Pessoa Jurídica Domiciliado no Brasil'],
            ['codigo' => '49', 'nome' => 'Sócio-Administrador'],
            ['codigo' => '50', 'nome' => 'Empresário'],
            ['codigo' => '51', 'nome' => 'Candidato a Cargo Político Eletivo'],
            ['codigo' => '52', 'nome' => 'Sócio com Capital Social Integralizado'],
            ['codigo' => '53', 'nome' => 'Sócio com Capital Social a Integralizar'],
            ['codigo' => '54', 'nome' => 'Titular Pessoa Física Residente ou Domiciliado no Brasil'],
            ['codigo' => '55', 'nome' => 'Titular Pessoa Física Residente ou Domiciliado no Exterior'],
            ['codigo' => '56', 'nome' => 'Titular Pessoa Física Incapaz ou Relativamente Incapaz'],
            ['codigo' => '57', 'nome' => 'Produtor Rural'],
            ['codigo' => '58', 'nome' => 'Fundador'],
            ['codigo' => '59', 'nome' => 'Sócio-Diretor'],
            ['codigo' => '60', 'nome' => 'Sócio-Presidente'],
            ['codigo' => '61', 'nome' => 'Sócio-Gerente'],
            ['codigo' => '62', 'nome' => 'Responsável Indígena'],
            ['codigo' => '63', 'nome' => 'Responsável de Microempreendedor Individual'],
            ['codigo' => '64', 'nome' => 'Administrador Judicial'],
            ['codigo' => '65', 'nome' => 'Titular Pessoa Física Menor (Assistido/Representado)'],
            ['codigo' => '66', 'nome' => 'Beneficiário de Holding'],
            ['codigo' => '67', 'nome' => 'Administrador Residente ou Domiciliado no Exterior'],
            ['codigo' => '68', 'nome' => 'Administrador Residente ou Domiciliado no Brasil'],
            ['codigo' => '70', 'nome' => 'Administrador Não-Sócio'],
            ['codigo' => '71', 'nome' => 'Procurador Não-Sócio'],
            ['codigo' => '72', 'nome' => 'Diretor Não-Sócio'],
            ['codigo' => '73', 'nome' => 'Presidente Não-Sócio'],
            ['codigo' => '74', 'nome' => 'Conselheiro de Administração Não-Sócio'],
        ];

        foreach ($qualificacoes as $qualificacao) {
            QualificacaoSocio::updateOrCreate(
                ['codigo' => $qualificacao['codigo']],
                [
                    'uuid' => (string) Str::uuid(),
                    'nome' => $qualificacao['nome'],
                ]
            );
        }
    }
}
