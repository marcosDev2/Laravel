<?php

namespace App\Http\Controllers\Controladoria\Financeiro\GestaoFinanceira;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\AttachFinanceiroFaturaAnexoAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\BaixaFinanceiroFaturaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\CreateFinanceiroFaturaAnotacaoAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\CreateFinanceiroFaturaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\GetFinanceiroFaturaResumoAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\DeleteFinanceiroFaturaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\DeleteFinanceiroFaturaAnexoAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\DeleteFinanceiroFaturaAnotacaoAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\DownloadFinanceiroFaturaAnexoAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\ListAdiantamentosPorPessoaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\ListFinanceiroFaturaAnexosAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\ListFinanceiroFaturaAnotacoesAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\ListCategoriasFinanceirasPorPessoaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\ListFinanceiroFaturaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\ShowFinanceiroFaturaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\ShowFinanceiroFaturaAnotacaoAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\StoreEstornoAdiantamentoAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\StoreFinanceiroFaturaAnexosAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\RenegociarFinanceiroFaturaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\UpdateFinanceiroFaturaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\BaixaFinanceiroFaturaRequest;
use App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\ListAdiantamentosPorPessoaRequest;
use App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\ListCategoriasFinanceirasPorPessoaRequest;
use App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\RenegociarFinanceiroFaturaRequest;
use App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\StoreFinanceiroFaturaAnotacaoRequest;
use App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\StoreEstornoAdiantamentoRequest;
use App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\StoreFinanceiroFaturaRequest;
use App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\UpdateFinanceiroFaturaRequest;
use App\Http\Responses\PaginatedResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Request;

class FinanceiroFaturaController extends Controller
{
    public function __construct(
        private ListFinanceiroFaturaAction $listAction,
        private ListFinanceiroFaturaAnexosAction $listAnexosAction,
        private ListFinanceiroFaturaAnotacoesAction $listAnotacoesAction,
        private ShowFinanceiroFaturaAction $showAction,
        private ShowFinanceiroFaturaAnotacaoAction $showAnotacaoAction,
        private CreateFinanceiroFaturaAction $createAction,
        private CreateFinanceiroFaturaAnotacaoAction $createAnotacaoAction,
        private UpdateFinanceiroFaturaAction $updateAction,
        private BaixaFinanceiroFaturaAction $baixaAction,
        private GetFinanceiroFaturaResumoAction $resumoAction,
        private DeleteFinanceiroFaturaAction $deleteAction,
        private DownloadFinanceiroFaturaAnexoAction $downloadAnexoAction,
        private AttachFinanceiroFaturaAnexoAction $attachFinanceiroFaturaAnexoAction,
        private DeleteFinanceiroFaturaAnexoAction $deleteFinanceiroFaturaAnexoAction,
        private DeleteFinanceiroFaturaAnotacaoAction $deleteAnotacaoAction,
        private StoreFinanceiroFaturaAnexosAction $storeFinanceiroFaturaAnexosAction,
        private RenegociarFinanceiroFaturaAction $renegociarAction
    ) {
    }

    public function index(Request $request)
    {
        $paginator = $this->listAction->execute($request->all());

        return PaginatedResponse::make($paginator);
    }

    public function show(string $uuid)
    {
        return $this->showAction->execute($uuid);
    }

    public function resumo(string $uuid)
    {
        return response()->json($this->resumoAction->execute($uuid));
    }

    public function anexos(string $uuid)
    {
        return response()->json($this->listAnexosAction->execute($uuid));
    }

    public function anotacoes(string $uuid)
    {
        return response()->json($this->listAnotacoesAction->execute($uuid));
    }

    public function store(StoreFinanceiroFaturaRequest $request)
    {
        $files = $request->file('arquivos');

        if ($files instanceof UploadedFile) {
            $files = [$files];
        } elseif (!is_array($files)) {
            $files = [];
        }

        $faturas = $this->createAction->execute($request->validated(), $files);

        return response()->json($faturas, 201);
    }

    public function update(UpdateFinanceiroFaturaRequest $request, string $uuid)
    {
        $fatura = $this->updateAction->execute($request->validated(), $uuid);
        return response()->json($fatura);
    }

    public function baixar(BaixaFinanceiroFaturaRequest $request, ?string $uuid = null)
    {
        $data = $request->validated();

        if (!empty($data['faturas'])) {
            $results = collect($data['faturas'])->map(function (array $item) {
                $resultado = $this->baixaAction->execute(
                    $item['uuid'],
                    (float) ($item['valor_pago'] ?? 0),
                    $item['data_baixa'] ?? null,
                    isset($item['juros']) ? (float) $item['juros'] : null,
                    isset($item['multa']) ? (float) $item['multa'] : null,
                    isset($item['desconto']) ? (float) $item['desconto'] : null,
                    $item['adiantamentos'] ?? [],
                    $item['conta_fluxo_uuid'] ?? null,
                    array_key_exists('conta_fluxo_uuid', $item) && ($item['conta_fluxo_uuid'] ?? null) !== null,
                );

                return [
                    'uuid' => $item['uuid'],
                    'resultado' => $resultado,
                ];
            })->values()->all();

            return response()->json([
                'data' => $results,
            ]);
        }

        if ($uuid === null) {
            abort(400, 'Fatura não informada para baixa.');
        }

        $payload = $this->baixaAction->execute(
            $uuid,
            (float) ($data['valor_pago'] ?? 0),
            $data['data_baixa'] ?? null,
            isset($data['juros']) ? (float) $data['juros'] : null,
            isset($data['multa']) ? (float) $data['multa'] : null,
            isset($data['desconto']) ? (float) $data['desconto'] : null,
            $data['adiantamentos'] ?? [],
            $data['conta_fluxo_uuid'] ?? null,
            array_key_exists('conta_fluxo_uuid', $data) && ($data['conta_fluxo_uuid'] ?? null) !== null,
        );

        return response()->json($payload);
    }

    public function destroy(string $uuid)
    {
        $this->deleteAction->execute($uuid);
        return response()->json(null, 204);
    }

    public function renegociar(RenegociarFinanceiroFaturaRequest $request)
    {
        $payload = $this->renegociarAction->execute($request->validated());

        return response()->json($payload, 201);
    }

    public function storeAnexos(Request $request, string $uuid)
    {
        $payload = $this->storeFinanceiroFaturaAnexosAction->execute($request, $uuid);

        return response()->json($payload, 201);
    }

    public function storeAnotacao(StoreFinanceiroFaturaAnotacaoRequest $request, string $uuid)
    {
        $payload = $this->createAnotacaoAction->execute($uuid, $request->validated());

        return response()->json($payload, 201);
    }

    public function downloadAnexo(string $uuid, string $anexoUuid)
    {
        return $this->downloadAnexoAction->execute($uuid, $anexoUuid);
    }

    public function destroyAnexo(string $uuid, string $anexoUuid)
    {
        $this->deleteFinanceiroFaturaAnexoAction->execute($uuid, $anexoUuid);

        return response()->json(null, 204);
    }

    public function showAnotacao(string $uuid, string $anotacaoUuid)
    {
        return response()->json($this->showAnotacaoAction->execute($uuid, $anotacaoUuid));
    }

    public function destroyAnotacao(string $uuid, string $anotacaoUuid)
    {
        $this->deleteAnotacaoAction->execute($uuid, $anotacaoUuid);

        return response()->json(null, 204);
    }

    public function categoriasPorPessoa(
        ListCategoriasFinanceirasPorPessoaRequest $request,
        ListCategoriasFinanceirasPorPessoaAction $action
    ) {
        return response()->json($action->execute($request->validated()));
    }

    public function adiantamentosPorPessoa(
        ListAdiantamentosPorPessoaRequest $request,
        ListAdiantamentosPorPessoaAction $action
    ) {
        return response()->json($action->execute($request->validated()));
    }

    public function estornar(
        StoreEstornoAdiantamentoRequest $request,
        StoreEstornoAdiantamentoAction $action
    ) {
        return response()->json($action->execute($request->validated()), 201);
    }
}
