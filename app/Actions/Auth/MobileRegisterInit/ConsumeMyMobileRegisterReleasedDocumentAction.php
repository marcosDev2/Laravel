<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Actions\Lancamento\ConsumirLancamentosAction;
use App\Actions\Lancamento\DTOs\ConsumoLancamentoData;
use App\Enums\TipoPagamentoConsumo;
use App\Models\User;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Repositories\Crm\DadoBancarioRepository;
use App\Repositories\Crm\PessoaPixRepository;
use App\Repositories\Lancamento\MotoristaDocumentoLiberadoRepository;
use Illuminate\Validation\ValidationException;

class ConsumeMyMobileRegisterReleasedDocumentAction
{
    public function __construct(
        private readonly MobileRegisterRepository $mobileRegisterRepository,
        private readonly DadoBancarioRepository $dadoBancarioRepository,
        private readonly PessoaPixRepository $pessoaPixRepository,
        private readonly MotoristaDocumentoLiberadoRepository $motoristaDocumentoLiberadoRepository,
        private readonly ConsumirLancamentosAction $consumirLancamentosAction,
    ) {
    }

    public function execute(
        User $user,
        string $lancamentoItemUuid,
        ?float $pesoChegada,
        TipoPagamentoConsumo $tipoPagamento,
        ?string $pixUuid,
        ?string $dadoBancarioUuid,
    ): array {
        $profile = $this->mobileRegisterRepository->findProfileByUserUuidOrFail($user->uuid);

        if (! is_string($profile->pessoa_uuid) || $profile->pessoa_uuid === '') {
            throw ValidationException::withMessages([
                'pessoa_uuid' => ['O usuário autenticado não possui uma pessoa vinculada para consumir documentos liberados.'],
            ]);
        }

        $cpf = $this->onlyDigits((string) ($profile->pessoa?->cpf_cnpj ?? $user->cpf ?? ''));
        $documento = $this->motoristaDocumentoLiberadoRepository->findDisponivelForMotorista(
            $lancamentoItemUuid,
            $profile->pessoa_uuid,
            $cpf !== '' ? $cpf : null,
        );

        if ($documento === null) {
            throw ValidationException::withMessages([
                'lancamento_item_uuid' => ['O documento informado não está disponível para consumo para o motorista autenticado.'],
            ]);
        }

        return match ($tipoPagamento) {
            TipoPagamentoConsumo::PIX => $this->consumeWithPix(
                user: $user,
                pessoaUuid: $profile->pessoa_uuid,
                lancamentoItemUuid: $lancamentoItemUuid,
                pesoChegada: $pesoChegada,
                pixUuid: $pixUuid,
                favorecidoNome: (string) ($profile->pessoa?->nome ?? $user->nome ?? ''),
                favorecidoDocumento: $cpf !== '' ? $cpf : null,
            ),
            TipoPagamentoConsumo::DEPOSITO_CONTA => $this->consumeWithBankAccount(
                user: $user,
                pessoaUuid: $profile->pessoa_uuid,
                lancamentoItemUuid: $lancamentoItemUuid,
                pesoChegada: $pesoChegada,
                dadoBancarioUuid: $dadoBancarioUuid,
                favorecidoNome: (string) ($profile->pessoa?->nome ?? $user->nome ?? ''),
                favorecidoDocumento: $cpf !== '' ? $cpf : null,
            ),
        };
    }

    private function onlyDigits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?: '';
    }

    private function consumeWithPix(
        User $user,
        string $pessoaUuid,
        string $lancamentoItemUuid,
        ?float $pesoChegada,
        ?string $pixUuid,
        string $favorecidoNome,
        ?string $favorecidoDocumento,
    ): array {
        $pix = $pixUuid !== null
            ? $this->pessoaPixRepository->findActiveByUuidAndPessoaUuid($pixUuid, $pessoaUuid)
            : null;

        if ($pix === null) {
            throw ValidationException::withMessages([
                'pix_uuid' => ['A chave PIX informada não pertence ao parceiro autenticado ou está inativa.'],
            ]);
        }

        return $this->consumirLancamentosAction->execute(new ConsumoLancamentoData(
            lancamentoItemUuid: $lancamentoItemUuid,
            pesoChegada: $pesoChegada,
            usuarioUuid: $user->uuid,
            tipoPagamento: TipoPagamentoConsumo::PIX,
            pixUuid: $pix->uuid,
            pixTipoChave: $pix->tipo_chave,
            pixChave: $pix->chave,
            favorecidoNome: $favorecidoNome,
            favorecidoDocumento: $favorecidoDocumento,
        ));
    }

    private function consumeWithBankAccount(
        User $user,
        string $pessoaUuid,
        string $lancamentoItemUuid,
        ?float $pesoChegada,
        ?string $dadoBancarioUuid,
        string $favorecidoNome,
        ?string $favorecidoDocumento,
    ): array {
        $dadoBancario = $dadoBancarioUuid !== null
            ? $this->dadoBancarioRepository->findActiveByUuidAndPessoaUuid($dadoBancarioUuid, $pessoaUuid)
            : null;

        if ($dadoBancario === null) {
            throw ValidationException::withMessages([
                'dado_bancario_uuid' => ['A conta bancária informada não pertence ao parceiro autenticado ou está inativa.'],
            ]);
        }

        return $this->consumirLancamentosAction->execute(new ConsumoLancamentoData(
            lancamentoItemUuid: $lancamentoItemUuid,
            pesoChegada: $pesoChegada,
            usuarioUuid: $user->uuid,
            tipoPagamento: TipoPagamentoConsumo::DEPOSITO_CONTA,
            dadoBancarioUuid: $dadoBancario->uuid,
            bancoUuid: $dadoBancario->banco_uuid,
            agencia: $dadoBancario->agencia,
            conta: $dadoBancario->conta,
            tipoConta: $dadoBancario->tipo_conta,
            favorecidoNome: $favorecidoNome,
            favorecidoDocumento: $favorecidoDocumento,
        ));
    }
}
