<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\User;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Repositories\Crm\DadoBancarioRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SyncMyMobileRegisterBankAccountsAction
{
    public function __construct(
        private readonly MobileRegisterRepository $mobileRegisterRepository,
        private readonly DadoBancarioRepository $dadoBancarioRepository,
        private readonly ListMyMobileRegisterBankAccountsAction $listAction,
    ) {
    }

    public function execute(User $user, array $data): array
    {
        $profile = $this->mobileRegisterRepository->findProfileByUserUuidOrFail($user->uuid);

        $pessoaUuid = (string) $profile->pessoa_uuid;

        if ($pessoaUuid === '') {
            throw ValidationException::withMessages([
                'pessoa_uuid' => ['O usuário autenticado não possui uma pessoa vinculada para gerenciar dados bancários.'],
            ]);
        }

        $items = array_values($data['dados_bancarios'] ?? []);
        $deletedUuids = array_values($data['dados_bancarios_deleted_uuids'] ?? []);

        DB::transaction(function () use ($deletedUuids, $items, $pessoaUuid): void {
            foreach ($deletedUuids as $uuid) {
                $existing = $this->dadoBancarioRepository->findByUuidAndPessoaUuid($uuid, $pessoaUuid);

                if (! $existing) {
                    throw ValidationException::withMessages([
                        'dados_bancarios_deleted_uuids' => ['Uma ou mais contas bancárias informadas para remoção não pertencem ao usuário autenticado.'],
                    ]);
                }

                $this->dadoBancarioRepository->delete($existing);
            }

            foreach ($items as $index => $item) {
                $payload = [
                    'banco_uuid' => $item['banco_uuid'],
                    'agencia' => trim((string) $item['agencia']),
                    'conta' => trim((string) $item['conta']),
                    'tipo_conta' => Str::lower(trim((string) $item['tipo_conta'])),
                    'ativo' => array_key_exists('ativo', $item) ? (bool) $item['ativo'] : true,
                ];

                if ($payload['agencia'] === '') {
                    throw ValidationException::withMessages([
                        "dados_bancarios.{$index}.agencia" => ['A agência é obrigatória.'],
                    ]);
                }

                if ($payload['conta'] === '') {
                    throw ValidationException::withMessages([
                        "dados_bancarios.{$index}.conta" => ['A conta é obrigatória.'],
                    ]);
                }

                if ($payload['tipo_conta'] === '') {
                    throw ValidationException::withMessages([
                        "dados_bancarios.{$index}.tipo_conta" => ['O tipo de conta é obrigatório.'],
                    ]);
                }

                $uuid = isset($item['uuid']) && is_string($item['uuid']) && $item['uuid'] !== '' ? $item['uuid'] : null;

                if ($uuid) {
                    $existing = $this->dadoBancarioRepository->findByUuidAndPessoaUuid($uuid, $pessoaUuid);

                    if (! $existing) {
                        throw ValidationException::withMessages([
                            "dados_bancarios.{$index}.uuid" => ['A conta bancária informada não pertence ao usuário autenticado.'],
                        ]);
                    }

                    $account = $this->dadoBancarioRepository->update($existing, $payload);
                } else {
                    $payload['uuid'] = (string) Str::uuid();
                    $payload['pessoa_uuid'] = $pessoaUuid;
                    $this->dadoBancarioRepository->create($payload);
                }
            }
        });

        return $this->listAction->execute($user);
    }
}
