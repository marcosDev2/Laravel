<?php

namespace App\Repositories\Lancamento;

use App\Models\Lancamento\IntegracaoToken;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IntegracaoTokenRepository
{
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, 100));

        $query = IntegracaoToken::query()
            ->with(['transportadora.pessoa', 'tms', 'produtos'])
            ->orderByDesc('created_at');

        if (filled($filters['pessoa_uuid_transportadora'] ?? null)) {
            $query->where('pessoa_uuid_transportadora', $filters['pessoa_uuid_transportadora']);
        }

        if (filled($filters['tms_uuid'] ?? null)) {
            $query->where('tms_uuid', $filters['tms_uuid']);
        }

        if (filled($filters['produto_uuid'] ?? null)) {
            $query->whereHas('produtos', function ($produtoQuery) use ($filters): void {
                $produtoQuery->where('comercial.produto_servicos.uuid', $filters['produto_uuid']);
            });
        }

        if (array_key_exists('ativo', $filters)) {
            $query->where('ativo', filter_var($filters['ativo'], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? false);
        }

        return $query->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): IntegracaoToken
    {
        return IntegracaoToken::query()
            ->with(['transportadora.pessoa', 'tms', 'produtos', 'createdBy', 'invalidatedBy'])
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    /**
     * @param  array<int, string>  $produtoUuids
     * @return array{token:IntegracaoToken,plain_text_token:string}
     */
    public function create(array $data, array $produtoUuids, ?string $createdBy): array
    {
        return DB::transaction(function () use ($data, $produtoUuids, $createdBy): array {
            $plainTextToken = $this->generateUniquePlainTextToken();

            /** @var IntegracaoToken $token */
            $token = IntegracaoToken::query()->create([
                'pessoa_uuid_transportadora' => $data['pessoa_uuid_transportadora'],
                'tms_uuid' => $data['tms_uuid'],
                'token_hash' => hash('sha256', $plainTextToken),
                'token_prefix' => substr($plainTextToken, 0, 12),
                'ativo' => array_key_exists('ativo', $data) ? (bool) $data['ativo'] : true,
                'created_by' => $createdBy,
            ]);

            $token->produtos()->sync(array_values(array_unique($produtoUuids)));

            return [
                'token' => $this->findByUuidOrFail($token->uuid),
                'plain_text_token' => $plainTextToken,
            ];
        });
    }

    public function invalidate(IntegracaoToken $token, ?string $invalidatedBy): IntegracaoToken
    {
        $token->forceFill([
            'ativo' => false,
            'invalidated_at' => now(),
            'invalidated_by' => $invalidatedBy,
        ])->save();

        return $this->findByUuidOrFail($token->uuid);
    }

    public function findByPlainTextToken(string $plainTextToken): ?IntegracaoToken
    {
        return IntegracaoToken::query()
            ->with(['transportadora.pessoa'])
            ->where('token_hash', hash('sha256', $plainTextToken))
            ->first();
    }

    public function produtoUuidByCodigo(string $codigo): ?string
    {
        return DB::table('comercial.produto_servicos')
            ->whereRaw('upper(codigo) = ?', [strtoupper(trim($codigo))])
            ->where('ativo', true)
            ->whereNull('deleted_at')
            ->value('uuid');
    }

    public function tokenHasProduto(string $tokenUuid, string $produtoUuid): bool
    {
        return DB::table('lancamento.integracao_token_produtos')
            ->where('integracao_token_uuid', $tokenUuid)
            ->where('produto_uuid', $produtoUuid)
            ->exists();
    }

    public function markUsed(string $tokenUuid): void
    {
        IntegracaoToken::query()
            ->where('uuid', $tokenUuid)
            ->update(['last_used_at' => now()]);
    }

    private function generateUniquePlainTextToken(): string
    {
        do {
            $plainTextToken = 'it_'.Str::random(80);
            $exists = IntegracaoToken::query()
                ->where('token_hash', hash('sha256', $plainTextToken))
                ->exists();
        } while ($exists);

        return $plainTextToken;
    }
}
