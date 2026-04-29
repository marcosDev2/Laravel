<?php

namespace App\Services\Shared\MobileUploadSession;

use App\Models\Shared\MobileUploadSession;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class PostoLancamentoManualMobileUploadHandler implements MobileUploadContextHandlerInterface
{
    private const REQUIRED_DOCUMENT_FIELDS = [
        'numero_documento',
        'posto_uuid',
        'produto_uuid',
    ];

    public function origin(): string
    {
        return 'posto-lancamento.manual';
    }

    public function handle(MobileUploadSession $session, int $filesCount): array
    {
        $origin = (string) data_get($session->context, 'origin', '');
        $document = data_get($session->context, 'document');

        if (!is_array($document)) {
            $result = [
                'status' => 'invalid_context',
                'missingFields' => ['document'],
            ];

            Log::warning('mobile_upload.context_handler.posto_lancamento_manual.invalid_context', [
                'sessionId' => $session->session_id,
                'origin' => $origin,
                'filesCount' => $filesCount,
                'handlerResult' => $result['status'],
                'missingFields' => $result['missingFields'],
            ]);

            return $result;
        }

        $missingFields = [];

        foreach (self::REQUIRED_DOCUMENT_FIELDS as $field) {
            $value = $document[$field] ?? null;

            if ($value === null || $value === '') {
                $missingFields[] = $field;
            }
        }

        if ($missingFields !== []) {
            $result = [
                'status' => 'invalid_context',
                'missingFields' => $missingFields,
            ];

            Log::warning('mobile_upload.context_handler.posto_lancamento_manual.invalid_context', [
                'sessionId' => $session->session_id,
                'origin' => $origin,
                'filesCount' => $filesCount,
                'handlerResult' => $result['status'],
                'missingFields' => $missingFields,
                'document' => Arr::only($document, self::REQUIRED_DOCUMENT_FIELDS),
            ]);

            return $result;
        }

        Log::info('mobile_upload.context_handler.posto_lancamento_manual.received', [
            'sessionId' => $session->session_id,
            'origin' => $origin,
            'filesCount' => $filesCount,
            'handlerResult' => 'logged',
            'document' => Arr::only($document, [
                'numero_documento',
                'posto_uuid',
                'transportadora_uuid',
                'produto_codigo',
                'produto_uuid',
                'peso_chegada',
                'valor',
            ]),
        ]);

        return [
            'status' => 'logged',
        ];
    }
}
