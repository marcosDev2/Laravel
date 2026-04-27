<?php

namespace App\Http\Controllers\Comercial;

use App\Actions\Comercial\Pipeline\UpdatePipelineContratoStatusAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DocusignWebhookController extends Controller
{
    public function __construct(
        private readonly UpdatePipelineContratoStatusAction $updatePipelineContratoStatusAction,
    ) {
    }

    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();
        $envelopeId = (string) (
            data_get($payload, 'envelopeId')
            ?? data_get($payload, 'envelope_id')
            ?? data_get($payload, 'data.envelopeId')
            ?? data_get($payload, 'data.envelopeSummary.envelopeId')
            ?? ''
        );
        $status = (string) (
            data_get($payload, 'status')
            ?? data_get($payload, 'event')
            ?? data_get($payload, 'envelopeStatus')
            ?? data_get($payload, 'data.status')
            ?? data_get($payload, 'data.envelopeSummary.status')
            ?? ''
        );

        if ($envelopeId === '' || $status === '') {
            return response()->json([
                'message' => 'Payload da DocuSign sem envelopeId ou status.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json($this->updatePipelineContratoStatusAction->execute($envelopeId, $status));
    }
}
