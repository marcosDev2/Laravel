<?php

namespace Database\Seeders;

use Database\Seeders\Auth\AdminUserSeeder;
use Database\Seeders\Auth\UsuariosAuthSeeder;
use Database\Seeders\Autorizacao\AdminEmpresarialScopeSeeder;
use Database\Seeders\Autorizacao\AdminPermissaoSeeder;
use Database\Seeders\Autorizacao\GrupoEmpresarialGrupoSeeder;
use Database\Seeders\Autorizacao\GrupoEmpresarialTipoPessoaPermitidoSeeder;
use Database\Seeders\Autorizacao\PermissaoGrupoSeeder;
use Database\Seeders\Comercial\ComercialSeeder;
use Database\Seeders\Controladoria\Financeiro\FinanceiroCategoriaSeeder;
use Database\Seeders\Controladoria\Financeiro\StatusFaturaPersonalizadoSeeder;
use Database\Seeders\Controladoria\OperacaoPadraoSeeder;
use Database\Seeders\Controladoria\PlanoDeContas\EmpresaPlanoDeContasSeeder;
use Database\Seeders\Controladoria\PlanoDeContas\HistoricoSeeder;
use Database\Seeders\Controladoria\PlanoDeContas\PlanoDeContasSeeder;
use Database\Seeders\Controladoria\PlanoDeContas\SaldoInicialContaSeeder;
use Database\Seeders\Crm\BancoSeeder;
use Database\Seeders\Crm\BandeiraSeeder;
use Database\Seeders\Crm\CidadeSeeder;
use Database\Seeders\Crm\ClassificacaoSeeder;
use Database\Seeders\Crm\EmpresaSeeder;
use Database\Seeders\Crm\EnquadramentoFiscalSeeder;
use Database\Seeders\Crm\EstadoSeeder;
use Database\Seeders\Crm\GrupoEmpresarialSeeder;
use Database\Seeders\Crm\PessoaSeeder;
use Database\Seeders\Crm\PostoConsultaLancamentoSeeder;
use Database\Seeders\Crm\QualificacaoSocioSeeder;
use Database\Seeders\Crm\RedeSeeder;
use Database\Seeders\Crm\RegiaoSeeder;
use Database\Seeders\Crm\SocioSeeder;
use Database\Seeders\Crm\TmsSeeder;
use Database\Seeders\Protocolo\PostoProtocoloSeeder;
use Database\Seeders\Protocolo\ProtocoloFluxoSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            BancoSeeder::class,
            EstadoSeeder::class,
            CidadeSeeder::class,

            RegiaoSeeder::class,
            BandeiraSeeder::class,
            ClassificacaoSeeder::class,
            RedeSeeder::class,
            QualificacaoSocioSeeder::class,
            GrupoEmpresarialSeeder::class,
            TmsSeeder::class,
            EnquadramentoFiscalSeeder::class,
            GrupoEmpresarialTipoPessoaPermitidoSeeder::class,
            GrupoEmpresarialGrupoSeeder::class,
            PermissaoGrupoSeeder::class,

            // Pessoas (depende de lookups)
            PessoaSeeder::class,
            SocioSeeder::class,

            // Empresas e Controladoria
            EmpresaSeeder::class,
            ComercialSeeder::class,
            PlanoDeContasSeeder::class,
            EmpresaPlanoDeContasSeeder::class,
            SaldoInicialContaSeeder::class,
            HistoricoSeeder::class,
            CentroDeCustoSeeder::class,
            OperacaoPadraoSeeder::class,
            FinanceiroCategoriaSeeder::class,
            StatusFaturaPersonalizadoSeeder::class,
            AdminEmpresarialScopeSeeder::class,
            UsuariosAuthSeeder::class,
            AdminPermissaoSeeder::class,
            PostoConsultaLancamentoSeeder::class,
            PostoProtocoloSeeder::class,
            ProtocoloFluxoSeeder::class,

            // Garantia final para ambiente seedado: toda pessoa PJ deve ter especializacao de empresa.
            EmpresaSeeder::class,
        ]);
    }
}
