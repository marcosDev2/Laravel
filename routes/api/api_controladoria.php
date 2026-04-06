<?php

use App\Http\Controllers\Controladoria\CentroDeCustoController;
use App\Http\Controllers\Controladoria\Contabilidade\GestaoContabil\LancamentoController;
use App\Http\Controllers\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFaturaController;
use App\Http\Controllers\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesaController;
use App\Http\Controllers\Controladoria\Financeiro\Relatorios\FinanceiroRelatorioController;
use App\Http\Controllers\Controladoria\Financeiro\StatusFaturaPersonalizadoController;
use App\Http\Controllers\Controladoria\PlanoDeContasController;
use App\Http\Controllers\Controladoria\HistoricoController;
use App\Http\Controllers\Controladoria\OperacaoPadraoController;
use App\Http\Controllers\Controladoria\OperacaoPadraoEmpresaController;
use App\Http\Controllers\Controladoria\ParametroGlobalController;
use App\Http\Controllers\Controladoria\ParametroPorEmpresaController;
use App\Http\Controllers\Controladoria\TabelaDeApoio\FinanceiroCategoriaController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('controladoria')->group(function () {
    Route::apiResource('plano-de-contas', PlanoDeContasController::class);
    // Enum list for historico types
    Route::get('tipos', [HistoricoController::class, 'tipos']);
    Route::apiResource('historicos', HistoricoController::class);
    Route::apiResource('centro-de-custos', CentroDeCustoController::class);
    Route::apiResource('parametros-globais', ParametroGlobalController::class)
        ->parameters(['parametros-globais' => 'parametro_global']);
    Route::apiResource('parametros-por-empresas', ParametroPorEmpresaController::class)
        ->parameters(['parametros-por-empresas' => 'parametro_por_empresa']);

    Route::get('operacoes-padrao', [OperacaoPadraoController::class, 'index']);
    // Route::get('operacoes-padrao-empresas', [OperacaoPadraoEmpresaController::class, 'indexAll']);
    Route::get('operacoes-padrao/{operacao_padrao}/empresas', [OperacaoPadraoEmpresaController::class, 'index']);
    Route::get('operacoes-padrao-empresas/resumo/{uuid_pessoa}', [OperacaoPadraoEmpresaController::class, 'resumoPorEmpresa']);
    Route::post('operacoes-padrao-empresas/replicar', [OperacaoPadraoEmpresaController::class, 'replicar']);
    Route::post('operacoes-padrao-empresas', [OperacaoPadraoEmpresaController::class, 'store']);
    Route::patch('operacoes-padrao-empresas/{operacao_padrao_empresa}', [OperacaoPadraoEmpresaController::class, 'update']);
    Route::delete('operacoes-padrao-empresas/{operacao_padrao_empresa}', [OperacaoPadraoEmpresaController::class, 'destroy']);


    Route::prefix('tabela-de-apoio')->group(function () {
        Route::apiResource('financeiro-categorias', FinanceiroCategoriaController::class);
    });
    Route::get('financeiro-categorias/pessoas/{uuid_pessoa}', [FinanceiroFaturaController::class, 'categoriasPorPessoa'])
        ->name('financeiro-categorias.pessoas.index');

    Route::prefix('contabilidade/gestao-contabil')->group(function () {
        Route::get('lancamentos', [LancamentoController::class, 'index']);
        Route::get('lancamentos/{uuid}', [LancamentoController::class, 'show']);
        Route::post('lancamentos/historico', [LancamentoController::class, 'storeByHistorico']);
        Route::post('lancamentos/conta', [LancamentoController::class, 'storeByConta']);
        if (app()->environment(['local', 'testing'])) {
            Route::post('contabilizacao-teste', [LancamentoController::class, 'contabilizacaoTeste']);
        }
        Route::match(['put', 'patch'], 'lancamentos/{uuid}', [LancamentoController::class, 'update']);
        Route::delete('lancamentos/{uuid}', [LancamentoController::class, 'destroy']);
    });

    Route::prefix('financeiro')->group(function () {
        Route::apiResource('financeiro-faturas', FinanceiroFaturaController::class);
        Route::apiResource('previsoes-despesas', PrevisaoDespesaController::class);
        Route::post(
            'previsoes-despesas/competencias/{competencia_uuid}/efetivacoes',
            [PrevisaoDespesaController::class, 'efetivarCompetencia']
        )->name('previsoes-despesas.competencias.efetivacoes.store');

        Route::get('financeiro-faturas/pessoas/{uuid_pessoa}/adiantamentos', [FinanceiroFaturaController::class, 'adiantamentosPorPessoa'])
            ->name('financeiro-faturas.pessoas.adiantamentos');

        Route::get('financeiro-faturas/{uuid}/resumo', [FinanceiroFaturaController::class, 'resumo'])
            ->name('financeiro-faturas.resumo');

        Route::post('financeiro-faturas/baixas', [FinanceiroFaturaController::class, 'baixar'])
            ->name('financeiro-faturas.baixas.bulk');

        Route::post('financeiro-faturas/{uuid}/baixas', [FinanceiroFaturaController::class, 'baixar'])
            ->name('financeiro-faturas.baixas.store');

        Route::post('financeiro-faturas/renegociacoes', [FinanceiroFaturaController::class, 'renegociar'])
            ->name('financeiro-faturas.renegociacoes.store');

        Route::post('financeiro-faturas/estornos', [FinanceiroFaturaController::class, 'estornar'])
            ->name('financeiro-faturas.estornos.store');

        Route::get('relatorios/fluxo-diario', [FinanceiroRelatorioController::class, 'fluxoDiario'])
            ->name('financeiro-relatorios.fluxo-diario');

        Route::apiResource('status-fatura-personalizados', StatusFaturaPersonalizadoController::class);

        Route::get('financeiro-faturas/{uuid}/anexos', [FinanceiroFaturaController::class, 'anexos'])
            ->name('financeiro-faturas.anexos.index');
        Route::post('financeiro-faturas/{uuid}/anexos', [FinanceiroFaturaController::class, 'storeAnexos'])
            ->name('financeiro-faturas.anexos.store');
        Route::get('financeiro-faturas/{uuid}/anexos/{anexo}/download', [FinanceiroFaturaController::class, 'downloadAnexo'])
            ->name('financeiro-faturas.anexos.download');
        Route::delete('financeiro-faturas/{uuid}/anexos/{anexo}', [FinanceiroFaturaController::class, 'destroyAnexo'])
            ->name('financeiro-faturas.anexos.destroy');

        // Anotações routes
        Route::get('financeiro-faturas/{uuid}/anotacoes', [FinanceiroFaturaController::class, 'anotacoes'])
            ->name('financeiro-faturas.anotacoes.index');
        Route::post('financeiro-faturas/{uuid}/anotacoes', [FinanceiroFaturaController::class, 'storeAnotacao'])
            ->name('financeiro-faturas.anotacoes.store');
        Route::get('financeiro-faturas/{uuid}/anotacoes/{anotacao}', [FinanceiroFaturaController::class, 'showAnotacao'])
            ->name('financeiro-faturas.anotacoes.show');
        Route::delete('financeiro-faturas/{uuid}/anotacoes/{anotacao}', [FinanceiroFaturaController::class, 'destroyAnotacao'])
            ->name('financeiro-faturas.anotacoes.destroy');
    });
});
