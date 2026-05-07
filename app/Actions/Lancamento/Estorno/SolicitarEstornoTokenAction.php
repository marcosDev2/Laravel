<?php

namespace App\Actions\Lancamento\Estorno;

use App\Repositories\Lancamento\Ciot\CiotEstornoRepository;
use App\Repositories\Lancamento\EstornoTokenRepository;
use App\Services\WhatsApp\EstornoTokenNotificationService;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class SolicitarEstornoTokenAction
{
    private const PRODUTO_CIOT = 'CIOT';
    private const TOKEN_LENGTH = 6;
    private const COOLDOWN_SECONDS = 300;

    public function __construct(
        private readonly CiotEstornoRepository $ciotRepository,
        private readonly EstornoTokenRepository $tokenRepository,
        private readonly EstornoTokenNotificationService $notificationService,
    ) {
    }

    /**
     * @param  array{produto:string,operacao_uuid:string}  $payload
     * @return array{message:string}
     */
    public function execute(array $payload, string $postoPessoaUuid, ?string $usuarioUuid): array
    {
        $produto = strtoupper(trim($payload['produto']));

        if ($produto !== self::PRODUTO_CIOT) {
            throw new HttpException(422, 'Produto indisponivel para estorno');
        }

        $operacao = $this->ciotRepository->findOperacaoByUuidForPosto($payload['operacao_uuid'], $postoPessoaUuid);

        if ($operacao === null) {
            throw new HttpException(422, 'Operação não encontrada para o estorno!');
        }

        $latest = $this->tokenRepository->latestActiveForOperacao($payload['operacao_uuid'], $postoPessoaUuid, $produto);

        if ($latest !== null && $latest->created_at !== null && $latest->created_at->gt(now()->subSeconds(self::COOLDOWN_SECONDS))) {
            throw new HttpException(422, 'É necessário um intervalo de 5 minutos para gerar um novo token!');
        }

        $token = $this->generateToken();
        $expiresAt = now()->addMinutes(5);

        DB::transaction(function () use ($payload, $postoPessoaUuid, $usuarioUuid, $produto, $operacao, $token, $expiresAt): void {
            $this->tokenRepository->invalidateActiveForOperacao($payload['operacao_uuid'], $postoPessoaUuid, $produto);

            $this->tokenRepository->create([
                'operacao_uuid' => $payload['operacao_uuid'],
                'lancamento_item_uuid' => $operacao->lancamento_item_uuid,
                'lancamento_uuid' => $operacao->lancamento_uuid,
                'posto_pessoa_uuid' => $postoPessoaUuid,
                'usuario_uuid' => $usuarioUuid,
                'produto_codigo' => $produto,
                'telefone' => (string) $operacao->telefone_beneficiado,
                'token_hash' => hash('sha256', $token),
                'attempts' => 0,
                'max_attempts' => 5,
                'expires_at' => $expiresAt,
            ]);
        });

        try {
            $this->notificationService->sendCiotEstornoToken(
                (string) $operacao->telefone_beneficiado,
                (string) $operacao->posto_nome,
                (string) $operacao->tipo_documento_nome,
                (string) $operacao->numero_doc,
                (float) $operacao->valor_utilizado,
                $token,
            );
        } catch (Throwable $throwable) {
            $this->tokenRepository->invalidateActiveForOperacao($payload['operacao_uuid'], $postoPessoaUuid, $produto);

            throw new HttpException(503, 'Nao foi possivel enviar o token de estorno por WhatsApp.', $throwable);
        }

        return [
            'message' => 'Token gerado!',
        ];
    }

    private function generateToken(): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $token = '';
        $lastIndex = strlen($alphabet) - 1;

        for ($i = 0; $i < self::TOKEN_LENGTH; $i++) {
            $token .= $alphabet[random_int(0, $lastIndex)];
        }

        return $token;
    }
}
