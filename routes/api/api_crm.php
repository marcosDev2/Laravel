<?php

use App\Http\Controllers\Crm\BancoController;
use App\Http\Controllers\Crm\BandeiraController;
use App\Http\Controllers\Crm\CidadeController;
use App\Http\Controllers\Crm\ClassificacaoController;
use App\Http\Controllers\Crm\EmpresaController;
use App\Http\Controllers\Crm\GrupoEmpresarialController;
use App\Http\Controllers\Crm\PessoaController;
use App\Http\Controllers\Crm\QualificacaoSocioController;
use App\Http\Controllers\Crm\RedeController;
use App\Http\Controllers\Crm\SocioController;
use App\Http\Controllers\Crm\RegiaoController;
use App\Http\Controllers\Crm\SocioVinculoController;
use App\Http\Controllers\Crm\TmsController;
use App\Http\Controllers\Crm\UploadController;
use App\Http\Controllers\Crm\EnquadramentoFiscalController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('crm')->group(function () {

    // ============ TABELAS AUXILIARES ============

    // Bancos
    Route::get('bancos', [BancoController::class, 'index']);
    Route::post('bancos', [BancoController::class, 'store']);
    Route::get('bancos/{uuid}', [BancoController::class, 'show']);
    Route::put('bancos/{uuid}', [BancoController::class, 'update']);
    Route::delete('bancos/{uuid}', [BancoController::class, 'destroy']);

    // Regiões
    Route::get('regioes', [RegiaoController::class, 'index']);
    Route::post('regioes', [RegiaoController::class, 'store']);
    Route::get('regioes/{uuid}', [RegiaoController::class, 'show']);
    Route::put('regioes/{uuid}', [RegiaoController::class, 'update']);
    Route::delete('regioes/{uuid}', [RegiaoController::class, 'destroy']);

    // Bandeiras
    Route::get('bandeiras', [BandeiraController::class, 'index']);
    Route::get('bandeiras/ativos', [BandeiraController::class, 'ativos']);
    Route::post('bandeiras', [BandeiraController::class, 'store']);
    Route::get('bandeiras/{uuid}', [BandeiraController::class, 'show']);
    Route::put('bandeiras/{uuid}', [BandeiraController::class, 'update']);
    Route::delete('bandeiras/{uuid}', [BandeiraController::class, 'destroy']);

    // Enquadramentos Fiscais
    Route::get('enquadramento-fiscal', [EnquadramentoFiscalController::class, 'index']);
    Route::get('enquadramento-fiscal/ativos', [EnquadramentoFiscalController::class, 'ativos']);
    Route::post('enquadramento-fiscal', [EnquadramentoFiscalController::class, 'store']);
    Route::get('enquadramento-fiscal/{uuid}', [EnquadramentoFiscalController::class, 'show']);
    Route::put('enquadramento-fiscal/{uuid}', [EnquadramentoFiscalController::class, 'update']);
    Route::delete('enquadramento-fiscal/{uuid}', [EnquadramentoFiscalController::class, 'destroy']);

    // Classificações
    Route::get('classificacoes', [ClassificacaoController::class, 'index']);
    Route::get('classificacoes/ativos', [ClassificacaoController::class, 'ativos']);
    Route::post('classificacoes', [ClassificacaoController::class, 'store']);
    Route::get('classificacoes/{uuid}', [ClassificacaoController::class, 'show']);
    Route::put('classificacoes/{uuid}', [ClassificacaoController::class, 'update']);
    Route::delete('classificacoes/{uuid}', [ClassificacaoController::class, 'destroy']);

    // Redes
    Route::get('redes', [RedeController::class, 'index']);
    Route::get('redes/ativos', [RedeController::class, 'ativos']);
    Route::post('redes', [RedeController::class, 'store']);
    Route::get('redes/{uuid}', [RedeController::class, 'show']);
    Route::put('redes/{uuid}', [RedeController::class, 'update']);
    Route::delete('redes/{uuid}', [RedeController::class, 'destroy']);

    // Qualificação Sócio
    Route::get('qualificacao-socios', [QualificacaoSocioController::class, 'index']);
    Route::get('qualificacao-socios/ativos', [QualificacaoSocioController::class, 'ativos']);
    Route::post('qualificacao-socios', [QualificacaoSocioController::class, 'store']);
    Route::get('qualificacao-socios/{uuid}', [QualificacaoSocioController::class, 'show']);
    Route::put('qualificacao-socios/{uuid}', [QualificacaoSocioController::class, 'update']);
    Route::delete('qualificacao-socios/{uuid}', [QualificacaoSocioController::class, 'destroy']);
    // Sócios
    Route::get('socios', [SocioController::class, 'index']);
    Route::get('socios/ativos', [SocioController::class, 'ativos']);
    Route::post('socios', [SocioController::class, 'store']);
    Route::get('socios/{uuid}', [SocioController::class, 'show']);
    Route::put('socios/{uuid}', [SocioController::class, 'update']);
    Route::delete('socios/{uuid}', [SocioController::class, 'destroy']);
    // Grupos Empresariais
    Route::get('grupos-empresariais', [GrupoEmpresarialController::class, 'index']);
    Route::get('grupos-empresariais/ativos', [GrupoEmpresarialController::class, 'ativos']);
    Route::post('grupos-empresariais', [GrupoEmpresarialController::class, 'store']);
    Route::get('grupos-empresariais/{uuid}', [GrupoEmpresarialController::class, 'show']);
    Route::put('grupos-empresariais/{uuid}', [GrupoEmpresarialController::class, 'update']);
    Route::delete('grupos-empresariais/{uuid}', [GrupoEmpresarialController::class, 'destroy']);

    // TMS
    Route::get('tms', [TmsController::class, 'index']);
    Route::get('tms/ativos', [TmsController::class, 'ativos']);
    Route::post('tms', [TmsController::class, 'store']);
    Route::get('tms/{uuid}', [TmsController::class, 'show']);
    Route::put('tms/{uuid}', [TmsController::class, 'update']);
    Route::delete('tms/{uuid}', [TmsController::class, 'destroy']);

    // Cidades
    Route::get('cidades', [CidadeController::class, 'index']);
    Route::get('cidades/ativos', [CidadeController::class, 'ativos']);
    Route::get('cidades/estado/{estadoUuid}', [CidadeController::class, 'porEstado']);
    Route::get('cidades/{uuid}', [CidadeController::class, 'show']);

    // Empresas (do sistema)
    Route::get('empresas', [EmpresaController::class, 'index']);
    Route::get('empresas/list', [EmpresaController::class, 'listEmpresas']);
    Route::post('empresas', [EmpresaController::class, 'store']);
    Route::get('empresas/{uuid}', [EmpresaController::class, 'show']);
    Route::put('empresas/{uuid}', [EmpresaController::class, 'update']);
    Route::delete('empresas/{uuid}', [EmpresaController::class, 'destroy']);

    Route::post('upload', [UploadController::class, 'upload']);
    Route::get('/pessoas/empresa', [EmpresaController::class, 'listEmpresas']);

    // ============ CADASTRO PRINCIPAL DE PESSOAS ============

    Route::get('/pessoas', [PessoaController::class, 'index']);
    Route::post('/pessoas', [PessoaController::class, 'store']);
    Route::get('/pessoas/{uuid}', [PessoaController::class, 'show']);
    Route::put('/pessoas/{uuid}', [PessoaController::class, 'update']);
    Route::delete('/pessoas/{uuid}', [PessoaController::class, 'destroy']);

    // ============ SÓCIOS DE PESSOA JURÍDICA ============

    Route::get('/pessoas/{pessoaJuridicaUuid}/socios/disponiveis', [SocioVinculoController::class, 'listarSociosDisponiveis']);
    Route::get('/pessoas/{pessoaJuridicaUuid}/socios', [SocioVinculoController::class, 'index']);
    Route::post('/pessoas/{pessoaJuridicaUuid}/socios', [SocioVinculoController::class, 'store']);
    Route::get('/pessoas/{pessoaJuridicaUuid}/socios/{socioUuid}', [SocioVinculoController::class, 'show']);
    Route::put('/pessoas/{pessoaJuridicaUuid}/socios/{socioUuid}', [SocioVinculoController::class, 'update']);
    Route::delete('/pessoas/{pessoaJuridicaUuid}/socios/{socioUuid}', [SocioVinculoController::class, 'destroy']);

});
