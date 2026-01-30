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
            $cacheKey = $entry['parcelamento_serial']
                ? 'serial:' . $entry['parcelamento_serial']
                : 'documento:' . $entry['documento'];

            if (!isset($faturaCache[$cacheKey])) {
                try {
                    $faturaCache[$cacheKey] = $entry['parcelamento_serial']
                        ? $this->financeiroFaturaRepository->findByParcelamentoSerialOrFail($entry['parcelamento_serial'])
                        : $this->financeiroFaturaRepository->findByDocumentoOrFail($entry['documento']);
                } catch (ModelNotFoundException) {
                    $identifier = $entry['parcelamento_serial']
                        ? "serial {$entry['parcelamento_serial']}"
                        : "documento {$entry['documento']}";

                    throw ValidationException::withMessages([
                        'body' => "Fatura não encontrada para o {$identifier}.",
                    ]);
                }
            }

            $fatura = $faturaCache[$cacheKey];
            $documentoDestino = $entry['documento']
                ?? $fatura->documento
                ?? $fatura->uuid;

            $created->push(
                $this->financeiroFaturaRepository->createAnotacao($fatura, [
                    'documento' => $documentoDestino,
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
    *     documento?: string|null,
    *     parcelamento_serial?: int|null,
    *     anotacao: string,
     *     usuario_anotacao?: string|null,
     * }>
     */
    private function validateAndNormalize(array $entries): array
    {
        $validator = Validator::make(
            ['anotacoes' => $entries],
            [
                'anotacoes' => 'required|array|min:1',
                'anotacoes.*.documento' => 'nullable|string',
                'anotacoes.*.parcelamento_serial' => 'nullable|integer|min:1',
                'anotacoes.*.anotacao' => 'required|string',
                'anotacoes.*.usuario_anotacao' => 'nullable|string',
            ]
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $validated = $validator->validated()['anotacoes'];
        $normalized = [];

        foreach ($validated as $index => $item) {
            $documento = isset($item['documento']) ? trim((string) $item['documento']) : null;
            $serial = isset($item['parcelamento_serial']) ? (int) $item['parcelamento_serial'] : null;

            if (($serial === null || $serial <= 0) && ($documento === null || $documento === '')) {
                throw ValidationException::withMessages([
                    "anotacoes.{$index}.documento" => 'Informe documento ou parcelamento_serial.',
                ]);
            }

            $normalized[] = [
                'documento' => $documento ?: null,
                'parcelamento_serial' => $serial && $serial > 0 ? $serial : null,
                'anotacao' => $item['anotacao'],
                'usuario_anotacao' => $item['usuario_anotacao'] ?? null,
            ];
        }

        return $normalized;
    }
}
