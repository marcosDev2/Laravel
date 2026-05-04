<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\User;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Repositories\Crm\PessoaPixRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SyncMyMobileRegisterPixKeysAction
{
    public function __construct(
        private readonly MobileRegisterRepository $mobileRegisterRepository,
        private readonly PessoaPixRepository $pessoaPixRepository,
        private readonly ListMyMobileRegisterPixKeysAction $listAction,
    ) {
    }

    public function execute(User $user, array $data): array
    {
        $profile = $this->mobileRegisterRepository->findProfileByUserUuidOrFail($user->uuid);

        $pessoaUuid = (string) $profile->pessoa_uuid;

        if ($pessoaUuid === '') {
            throw ValidationException::withMessages([
                'pessoa_uuid' => ['O usuário autenticado não possui uma pessoa vinculada para gerenciar PIX.'],
            ]);
        }

        $items = array_values($data['pix'] ?? []);
        $deletedUuids = array_values($data['pix_deleted_uuids'] ?? []);

        DB::transaction(function () use ($items, $deletedUuids, $pessoaUuid): void {
            foreach ($deletedUuids as $uuid) {
                $pix = $this->pessoaPixRepository->findByUuidAndPessoaUuid($uuid, $pessoaUuid);

                if (! $pix) {
                    throw ValidationException::withMessages([
                        'pix_deleted_uuids' => ['Uma ou mais chaves PIX informadas para remoção não pertencem ao usuário autenticado.'],
                    ]);
                }

                $this->pessoaPixRepository->delete($pix);
            }

            foreach ($items as $index => $item) {
                $normalized = $this->normalizeKey((string) $item['tipo_chave'], (string) $item['chave'], $index);
                $uuid = isset($item['uuid']) && is_string($item['uuid']) && $item['uuid'] !== '' ? $item['uuid'] : null;

                if ($this->pessoaPixRepository->existsDuplicate($pessoaUuid, $normalized['tipo_chave'], $normalized['chave'], $uuid)) {
                    throw ValidationException::withMessages([
                        "pix.{$index}.chave" => ['Já existe uma chave PIX com esse valor para o usuário autenticado.'],
                    ]);
                }

                $payload = [
                    'tipo_chave' => $normalized['tipo_chave'],
                    'chave' => $normalized['chave'],
                    'ativo' => array_key_exists('ativo', $item) ? (bool) $item['ativo'] : true,
                    'observacao' => isset($item['observacao']) ? trim((string) $item['observacao']) : null,
                ];

                if ($uuid) {
                    $pix = $this->pessoaPixRepository->findByUuidAndPessoaUuid($uuid, $pessoaUuid);

                    if (! $pix) {
                        throw ValidationException::withMessages([
                            "pix.{$index}.uuid" => ['A chave PIX informada não pertence ao usuário autenticado.'],
                        ]);
                    }

                    $pix = $this->pessoaPixRepository->update($pix, $payload);
                } else {
                    $payload['uuid'] = (string) Str::uuid();
                    $payload['pessoa_uuid'] = $pessoaUuid;
                    $this->pessoaPixRepository->create($payload);
                }
            }
        });

        return $this->listAction->execute($user);
    }

    /**
     * @return array{tipo_chave: string, chave: string}
     */
    private function normalizeKey(string $tipoChave, string $chave, int $index): array
    {
        $tipoChave = Str::lower(trim($tipoChave));
        $rawKey = trim($chave);

        if ($rawKey === '') {
            throw ValidationException::withMessages([
                "pix.{$index}.chave" => ['A chave PIX é obrigatória.'],
            ]);
        }

        return match ($tipoChave) {
            'cpf' => [
                'tipo_chave' => $tipoChave,
                'chave' => $this->normalizeCpf($rawKey, $index),
            ],
            'cnpj' => [
                'tipo_chave' => $tipoChave,
                'chave' => $this->normalizeCnpj($rawKey, $index),
            ],
            'email' => [
                'tipo_chave' => $tipoChave,
                'chave' => $this->normalizeEmail($rawKey, $index),
            ],
            'telefone' => [
                'tipo_chave' => $tipoChave,
                'chave' => $this->normalizePhone($rawKey, $index),
            ],
            'aleatoria' => [
                'tipo_chave' => $tipoChave,
                'chave' => $rawKey,
            ],
            default => throw ValidationException::withMessages([
                "pix.{$index}.tipo_chave" => ['O tipo de chave PIX informado é inválido.'],
            ]),
        };
    }

    private function normalizeCpf(string $value, int $index): string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        if (! $this->isValidCpf($digits)) {
            throw ValidationException::withMessages([
                "pix.{$index}.chave" => ['A chave PIX informada não possui um CPF válido.'],
            ]);
        }

        return $digits;
    }

    private function normalizeCnpj(string $value, int $index): string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        if (! $this->isValidCnpj($digits)) {
            throw ValidationException::withMessages([
                "pix.{$index}.chave" => ['A chave PIX informada não possui um CNPJ válido.'],
            ]);
        }

        return $digits;
    }

    private function normalizeEmail(string $value, int $index): string
    {
        $email = Str::lower($value);

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages([
                "pix.{$index}.chave" => ['A chave PIX informada não possui um e-mail válido.'],
            ]);
        }

        return $email;
    }

    private function normalizePhone(string $value, int $index): string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        if (strlen($digits) < 10 || strlen($digits) > 15) {
            throw ValidationException::withMessages([
                "pix.{$index}.chave" => ['A chave PIX informada não possui um telefone válido.'],
            ]);
        }

        return $digits;
    }

    private function isValidCpf(string $cpf): bool
    {
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1+$/', $cpf) === 1) {
            return false;
        }

        for ($position = 9; $position < 11; $position++) {
            $sum = 0;

            for ($index = 0; $index < $position; $index++) {
                $sum += ((int) $cpf[$index]) * (($position + 1) - $index);
            }

            $digit = ((10 * $sum) % 11) % 10;

            if ((int) $cpf[$position] !== $digit) {
                return false;
            }
        }

        return true;
    }

    private function isValidCnpj(string $cnpj): bool
    {
        if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1+$/', $cnpj) === 1) {
            return false;
        }

        $firstWeights = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $secondWeights = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        $calculateDigit = static function (string $document, array $weights): int {
            $sum = 0;

            foreach ($weights as $digitIndex => $weight) {
                $sum += ((int) $document[$digitIndex]) * $weight;
            }

            $remainder = $sum % 11;

            return $remainder < 2 ? 0 : 11 - $remainder;
        };

        return (int) $cnpj[12] === $calculateDigit($cnpj, $firstWeights)
            && (int) $cnpj[13] === $calculateDigit($cnpj, $secondWeights);
    }
}
