<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class StoreFinanceiroFaturaAnotacoesAction
{
    public function __construct(
        private readonly FinanceiroFaturaRepository $financeiroFaturaRepository
    ) {
    }

    public function execute(Request $request): array
    {
        $entries = $this->decodePayload($request->input('body'));
        $normalized = $this->validateAndNormalize($entries);

        $created = new Collection();
        $faturaCache = [];

        foreach ($normalized as $entry) {
            $documento = $entry['documento'];

            if (!isset($faturaCache[$documento])) {
                try {
                    $faturaCache[$documento] = $this->financeiroFaturaRepository->findByDocumentoOrFail($documento);
                } catch (ModelNotFoundException) {
                    throw ValidationException::withMessages([
                        'body' => "Fatura não encontrada para o documento {$documento}.",
                    ]);
                }
            }

            $created->push(
                $this->financeiroFaturaRepository->createAnotacao($faturaCache[$documento], [
                    'documento' => $documento,
                    'data_anotacao' => $entry['data_anotacao'] ?? now()->toDateString(),
                    'usuario_anotacao' => $entry['usuario_anotacao'] ?? $request->user()?->name,
                    'anotacao' => $entry['anotacao'],
                ])
            );
        }

        return [
            'data' => $created->values(),
        ];
    }

    private function decodePayload(mixed $body): array
    {
        if (is_array($body)) {
            return $body;
        }

        if ($body === null) {
            return [];
        }

        $bodyString = trim((string) $body);
        if ($bodyString === '') {
            return [];
        }

        $decoded = json_decode($bodyString, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw ValidationException::withMessages([
                'body' => 'JSON inválido em body.',
            ]);
        }

        if (!is_array($decoded)) {
            throw ValidationException::withMessages([
                'body' => 'Body deve ser um array de anotações.',
            ]);
        }

        return array_is_list($decoded) ? $decoded : [$decoded];
    }

    /**
     * @param  array<int, mixed>  $entries
     * @return array<int, array{
     *     documento: string,
     *     anotacao: string,
     *     data_anotacao?: string|null,
     *     usuario_anotacao?: string|null,
     * }>
     */
    private function validateAndNormalize(array $entries): array
    {
        $validator = Validator::make(
            ['anotacoes' => $entries],
            [
                'anotacoes' => 'required|array|min:1',
                'anotacoes.*.documento' => 'required|string',
                'anotacoes.*.anotacao' => 'required|string',
                'anotacoes.*.data_anotacao' => 'nullable|date',
                'anotacoes.*.usuario_anotacao' => 'nullable|string',
            ]
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $validated = $validator->validated()['anotacoes'];
        $normalized = [];

        foreach ($validated as $index => $item) {
            $documento = trim((string) $item['documento']);

            if ($documento === '') {
                throw ValidationException::withMessages([
                    "anotacoes.{$index}.documento" => 'Documento não pode ser vazio.',
                ]);
            }

            $normalized[] = [
                'documento' => $documento,
                'anotacao' => $item['anotacao'],
                'data_anotacao' => $item['data_anotacao'] ?? null,
                'usuario_anotacao' => $item['usuario_anotacao'] ?? null,
            ];
        }

        return $normalized;
    }
}
