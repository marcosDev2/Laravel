<?php

use App\Http\Controllers\Comercial\ComercialModuleController;
use App\Http\Controllers\Comercial\DocusignWebhookController;
use App\Http\Controllers\Comercial\PipelineController;
use App\Http\Controllers\Comercial\PipelineDocumentoTipoController;
use App\Http\Controllers\Comercial\PessoaSocioController;
use App\Http\Controllers\Comercial\SocioDocumentoController;
use App\Http\Controllers\Comercial\TabelaDeApoio\CanalOrigemController;
use App\Http\Controllers\Comercial\TabelaDeApoio\CategoriaProdutoServicoController;
use App\Http\Controllers\Comercial\TabelaDeApoio\ConsultorVendaController;
use App\Http\Controllers\Comercial\TabelaDeApoio\MotivoReprovacaoController;
use App\Http\Controllers\Comercial\TabelaDeApoio\PipelineSlaFunilController;
use App\Http\Controllers\Comercial\TabelaDeApoio\PlanoPagamentoController;
use App\Http\Controllers\Comercial\TabelaDeApoio\ProdutoServicoController;
use App\Http\Controllers\Comercial\TabelaDeApoio\ResponsavelAltaDirecaoController;
use App\Http\Controllers\Comercial\TabelaDeApoio\TipoFaturamentoController;
use Illuminate\Support\Facades\Route;

Route::prefix('comercial')->group(function () {
    Route::post('docusign/webhook', [DocusignWebhookController::class, 'handle']);
});

Route::middleware('auth:sanctum')->prefix('comercial')->group(function () {
    Route::get('health', [ComercialModuleController::class, 'health']);

    Route::apiResource('canais-origem', CanalOrigemController::class)
        ->parameters(['canais-origem' => 'uuid']);
    Route::apiResource('consultores-venda', ConsultorVendaController::class)
        ->parameters(['consultores-venda' => 'uuid']);
    Route::apiResource('responsaveis-alta-direcao', ResponsavelAltaDirecaoController::class)
        ->parameters(['responsaveis-alta-direcao' => 'uuid']);
    Route::apiResource('planos-pagamento', PlanoPagamentoController::class)
        ->parameters(['planos-pagamento' => 'uuid']);
    Route::apiResource('categoria-produto-servicos', CategoriaProdutoServicoController::class)
        ->parameters(['categoria-produto-servicos' => 'uuid']);
    Route::apiResource('produto-servicos', ProdutoServicoController::class)
        ->parameters(['produto-servicos' => 'uuid']);
    Route::apiResource('motivos-reprovacao', MotivoReprovacaoController::class)
        ->parameters(['motivos-reprovacao' => 'uuid']);
    Route::apiResource('tipos-faturamento', TipoFaturamentoController::class)
        ->parameters(['tipos-faturamento' => 'uuid']);
    Route::apiResource('documento-tipos', PipelineDocumentoTipoController::class)
        ->parameters(['documento-tipos' => 'uuid']);

    Route::get('sla-funis', [PipelineSlaFunilController::class, 'index']);
    Route::post('sla-funis', [PipelineSlaFunilController::class, 'store']);
    Route::match(['put', 'patch'], 'sla-funis/{uuid}', [PipelineSlaFunilController::class, 'update']);

    Route::put('pipelines/{uuid}/socios', [PessoaSocioController::class, 'upsert']);
    Route::get('socios/{socio_uuid}/documentos', [SocioDocumentoController::class, 'index']);
    Route::put('socios/{socio_uuid}/documentos', [SocioDocumentoController::class, 'upsert']);
    Route::get('socios/{socio_uuid}/documentos/{documento_uuid}/visualizar', [SocioDocumentoController::class, 'visualizar']);
    Route::get('socios/{socio_uuid}/documentos/{documento_uuid}/download', [SocioDocumentoController::class, 'download']);

    Route::get('pipelines/pessoa', [PipelineController::class, 'pessoas']);
    Route::get('pipelines/cadastradas', [PipelineController::class, 'cadastradas']);
    Route::post('pipelines/emissao-direta', [PipelineController::class, 'storeEmissaoDireta']);
    Route::get('pipelines/{uuid}/transacoes-funil', [PipelineController::class, 'transacoesFunil']);
    Route::get('pipelines/{uuid}/logs', [PipelineController::class, 'logs']);
    Route::get('pipelines/{uuid}/documentos', [PipelineController::class, 'documentos']);
    Route::post('pipelines/{uuid}/documentos', [PipelineController::class, 'storeDocumento']);
    Route::get('pipelines/{uuid}/contrato/preview', [PipelineController::class, 'previewContratoPdf']);
    Route::post('pipelines/{uuid}/contrato/enviar', [PipelineController::class, 'enviarContrato']);
    Route::get('pipelines/{uuid}/contrato/participantes', [PipelineController::class, 'contratoParticipantes']);
    Route::put('pipelines/{uuid}/contrato/participantes', [PipelineController::class, 'upsertContratoParticipantes']);
    Route::delete(
        'pipelines/{uuid}/contrato/participantes/{participante}',
        [PipelineController::class, 'destroyContratoParticipante']
    );
    Route::get('pipelines/{uuid}/enviar-email/preview/{tipo}', [PipelineController::class, 'previewEmailPdf']);
    Route::post('pipelines/{uuid}/enviar-email', [PipelineController::class, 'enviarEmail']);
    Route::delete('pipelines/{uuid}/documentos/{documento}', [PipelineController::class, 'destroyDocumento']);
    Route::get('pipelines/{uuid}/documentos/{documento}/download', [PipelineController::class, 'downloadDocumento']);
    Route::get(
        'pipelines/{uuid}/analise-credito/anexos/{anexo}/download',
        [PipelineController::class, 'downloadAnaliseCreditoAnexo']
    );
    Route::post('pipelines/{uuid}/produtos', [PipelineController::class, 'storeProduto']);
    Route::delete('pipelines/{uuid}/produtos/{produto}', [PipelineController::class, 'destroyProduto']);
    Route::get('pipelines/{uuid}/anotacoes', [PipelineController::class, 'anotacoes']);
    Route::post('pipelines/{uuid}/anotacoes', [PipelineController::class, 'storeAnotacao']);
    Route::get('pipelines/{uuid}/anotacoes/{anotacao}', [PipelineController::class, 'showAnotacao']);
    Route::get('pipelines/{uuid}/anotacoes/{anotacao}/anexos/{anexo}/download', [PipelineController::class, 'downloadAnotacaoAnexo']);
    Route::patch('pipelines/{uuid}/funil', [PipelineController::class, 'updateFunil']);
    Route::patch('pipelines/{uuid}/inativar', [PipelineController::class, 'deactivate']);
    Route::put('pipelines/{uuid}/parecer-alta-direcao', [PipelineController::class, 'updateParecerAltaDirecao']);
    Route::apiResource('pipelines', PipelineController::class)
        ->parameters(['pipelines' => 'uuid']);
});
