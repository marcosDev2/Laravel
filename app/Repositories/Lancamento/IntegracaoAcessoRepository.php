<?php

namespace App\Repositories\Lancamento;

use App\Models\Lancamento\IntegracaoAcesso;
use App\Models\Lancamento\IntegracaoAcessoEmitente;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\NewAccessToken;

class IntegracaoAcessoRepository
{
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, 100));

        $query = IntegracaoAcesso::query()
            ->with(['emitentes.empresa.pessoa', 'transportadora.pessoa', 'produto'])
            ->orderByDesc('created_at');

        if (filled($filters['transportadora_uuid'] ?? null)) {
            $query->where('transportadora_uuid', $filters['transportadora_uuid']);
        }

        if (filled($filters['produto_codigo'] ?? null)) {
            $produtoCodigo = strtoupper(trim((string) $filters['produto_codigo']));

            $query->whereHas('produto', function ($produtoQuery) use ($produtoCodigo): void {
                $produtoQuery->whereRaw('upper(codigo) = ?', [$produtoCodigo]);
            });
        }

        if (array_key_exists('ativo', $filters)) {
            $query->where('ativo', filter_var($filters['ativo'], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? false);
        }

        return $query->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): IntegracaoAcesso
    {
        return IntegracaoAcesso::query()
            ->with(['emitentes.empresa.pessoa', 'transportadora.pessoa', 'produto'])
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function create(array $data, array $emitenteUuids): IntegracaoAcesso
    {
        return DB::transaction(function () use ($data, $emitenteUuids) {
            /** @var IntegracaoAcesso $acesso */
            $acesso = IntegracaoAcesso::query()->create($data);

            $this->syncEmitentes($acesso->uuid, $emitenteUuids);

            return $this->findByUuidOrFail($acesso->uuid);
        });
    }

    public function update(IntegracaoAcesso $acesso, array $data, ?array $emitenteUuids = null): IntegracaoAcesso
    {
        return DB::transaction(function () use ($acesso, $data, $emitenteUuids) {
            $acesso->fill($data);
            $acesso->save();

            if ($emitenteUuids !== null) {
                $this->syncEmitentes($acesso->uuid, $emitenteUuids);
            }

            return $this->findByUuidOrFail($acesso->uuid);
        });
    }

    public function deactivate(IntegracaoAcesso $acesso): void
    {
        DB::transaction(function () use ($acesso): void {
            $acesso->forceFill(['ativo' => false])->save();
            $this->revokeTokens($acesso);
        });
    }

    /**
     * @return array<int, string>
     */
    public function emitenteUuids(string $integracaoAcessoUuid): array
    {
        return IntegracaoAcessoEmitente::query()
            ->where('integracao_acesso_uuid', $integracaoAcessoUuid)
            ->orderBy('empresa_uuid')
            ->pluck('empresa_uuid')
            ->all();
    }

    public function findProdutoByCodigo(string $codigo): ?object
    {
        return DB::table('comercial.produto_servicos')
            ->select(['uuid', 'codigo', 'nome'])
            ->whereRaw('upper(codigo) = ?', [strtoupper(trim($codigo))])
            ->where('ativo', true)
            ->whereNull('deleted_at')
            ->first();
    }

    public function findActiveByProdutoAndEmitenteUuid(string $produtoCodigo, string $empresaUuid): ?IntegracaoAcesso
    {
        return IntegracaoAcesso::query()
            ->with(['emitentes', 'produto'])
            ->where('ativo', true)
            ->whereHas('produto', function ($produtoQuery) use ($produtoCodigo): void {
                $produtoQuery->whereRaw('upper(codigo) = ?', [strtoupper(trim($produtoCodigo))]);
            })
            ->whereHas('emitentes', function ($emitenteQuery) use ($empresaUuid): void {
                $emitenteQuery->where('empresa_uuid', $empresaUuid);
            })
            ->orderByDesc('created_at')
            ->first();
    }

    public function existsByTransportadoraAndProdutoUuid(string $transportadoraUuid, string $produtoUuid, ?string $ignoreUuid = null): bool
    {
        $query = IntegracaoAcesso::query()
            ->where('transportadora_uuid', $transportadoraUuid)
            ->where('produto_uuid', $produtoUuid);

        if ($ignoreUuid !== null) {
            $query->where('uuid', '!=', $ignoreUuid);
        }

        return $query->exists();
    }

    /**
     * @param  array<int, string>  $abilities
     */
    public function issueToken(IntegracaoAcesso $acesso, array $abilities): NewAccessToken
    {
        return DB::transaction(function () use ($acesso, $abilities) {
            $this->revokeTokens($acesso);

            return $acesso->createToken(
                'integracao_acesso:'.strtoupper((string) ($acesso->produto?->codigo ?? 'ACESSO')),
                $abilities
            );
        });
    }

    public function revokeTokens(IntegracaoAcesso $acesso): void
    {
        $acesso->tokens()->delete();
    }

    /**
     * @param  array<int, string>  $emitenteUuids
     */
    private function syncEmitentes(string $integracaoAcessoUuid, array $emitenteUuids): void
    {
        IntegracaoAcessoEmitente::query()
            ->where('integracao_acesso_uuid', $integracaoAcessoUuid)
            ->delete();

        foreach (array_values(array_unique($emitenteUuids)) as $empresaUuid) {
            IntegracaoAcessoEmitente::query()->create([
                'integracao_acesso_uuid' => $integracaoAcessoUuid,
                'empresa_uuid' => $empresaUuid,
            ]);
        }
    }
}
