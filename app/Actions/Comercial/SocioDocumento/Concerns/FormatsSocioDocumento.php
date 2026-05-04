<?php

namespace App\Actions\Comercial\SocioDocumento\Concerns;

use App\Models\Crm\Socio;
use App\Models\Comercial\SocioDocumento;
use App\Support\Comercial\SocioDocumentoTipoCatalog;
use Illuminate\Support\Collection;

trait FormatsSocioDocumento
{
    protected function formatSocioDocumentos(Socio $socio, Collection $documentos): array
    {
        $documentosPorTipo = $documentos->keyBy('tipo');

        return [
            'data' => [
                'socio_uuid' => $socio->pessoa_uuid,
                'pessoa' => [
                    'uuid' => $socio->pessoa?->uuid,
                    'nome' => $socio->pessoa?->nome,
                    'cpf_cnpj' => $socio->pessoa?->cpf_cnpj,
                    'pf_pj' => $socio->pessoa?->pf_pj,
                ],
                'documentos' => collect(SocioDocumentoTipoCatalog::all())
                    ->map(function (string $nome, string $tipo) use ($documentosPorTipo, $socio): array {
                        /** @var SocioDocumento|null $documento */
                        $documento = $documentosPorTipo->get($tipo);

                        return [
                            'tipo' => $tipo,
                            'nome' => $nome,
                            'arquivo' => $documento ? [
                                'uuid' => $documento->uuid,
                                'nome_original' => $documento->nome_original,
                                'visualizar_url' => url(sprintf(
                                    '/api/comercial/socios/%s/documentos/%s/visualizar',
                                    $socio->pessoa_uuid,
                                    $documento->uuid
                                )),
                                'download_url' => url(sprintf(
                                    '/api/comercial/socios/%s/documentos/%s/download',
                                    $socio->pessoa_uuid,
                                    $documento->uuid
                                )),
                                'created_at' => $documento->created_at?->toISOString(),
                            ] : null,
                        ];
                    })
                    ->values()
                    ->all(),
            ],
        ];
    }
}
