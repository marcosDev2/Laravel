<?php

namespace App\Repositories\Faturamento;

use App\Models\Faturamento\ParametroAppConsumoLimiteDiarioPessoa;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ParametroAppConsumoLimiteDiarioPessoaRepository
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        return ParametroAppConsumoLimiteDiarioPessoa::query()
            ->with(['pessoa.juridica', 'parametroDefault'])
            ->when($filters['pessoa_uuid'] ?? null, fn ($query, $pessoaUuid) => $query->where('pessoa_uuid', $pessoaUuid))
            ->when($filters['tipo_parceiro'] ?? null, fn ($query, $tipoParceiro) => $query->where('tipo_parceiro', $tipoParceiro))
            ->when($filters['nome_pessoa'] ?? null, function ($query, $nomePessoa) {
                $nomePessoa = trim((string) $nomePessoa);

                if ($nomePessoa !== '') {
                    $query->whereHas('pessoa', function ($pessoaQuery) use ($nomePessoa) {
                        $pessoaQuery->where('nome', 'ilike', '%'.$nomePessoa.'%')
                            ->orWhereHas('juridica', fn ($juridicaQuery) => $juridicaQuery->where('nome_fantasia', 'ilike', '%'.$nomePessoa.'%'));
                    });
                }
            })
            ->when($filters['documento'] ?? null, function ($query, $documento) {
                $documento = preg_replace('/\D+/', '', (string) $documento) ?: '';

                if ($documento !== '') {
                    $query->whereHas('pessoa', fn ($pessoaQuery) => $pessoaQuery->whereRaw(
                        "regexp_replace(coalesce(cpf_cnpj, ''), '\\D', '', 'g') = ?",
                        [$documento]
                    ));
                }
            })
            ->when(array_key_exists('ativo', $filters), fn ($query) => $query->where('ativo', filter_var($filters['ativo'], FILTER_VALIDATE_BOOL)))
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): ParametroAppConsumoLimiteDiarioPessoa
    {
        return ParametroAppConsumoLimiteDiarioPessoa::query()
            ->with(['pessoa.juridica', 'parametroDefault'])
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function findActiveByPessoa(string $pessoaUuid, string $tipoParceiro): ?ParametroAppConsumoLimiteDiarioPessoa
    {
        return ParametroAppConsumoLimiteDiarioPessoa::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('tipo_parceiro', $tipoParceiro)
            ->where('ativo', true)
            ->latest('updated_at')
            ->first();
    }

    public function create(array $payload): ParametroAppConsumoLimiteDiarioPessoa
    {
        return ParametroAppConsumoLimiteDiarioPessoa::query()->create($payload);
    }

    public function deactivateActiveByPessoa(string $pessoaUuid, string $tipoParceiro, ?string $ignoreUuid = null): int
    {
        return ParametroAppConsumoLimiteDiarioPessoa::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('tipo_parceiro', $tipoParceiro)
            ->where('ativo', true)
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '<>', $ignoreUuid))
            ->update([
                'ativo' => false,
                'updated_at' => now(),
            ]);
    }

    public function update(ParametroAppConsumoLimiteDiarioPessoa $model, array $payload): ParametroAppConsumoLimiteDiarioPessoa
    {
        $model->fill($payload);
        $model->save();

        return $model->refresh();
    }

    public function existsActiveByPessoa(string $pessoaUuid, string $tipoParceiro): bool
    {
        return ParametroAppConsumoLimiteDiarioPessoa::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('tipo_parceiro', $tipoParceiro)
            ->where('ativo', true)
            ->exists();
    }
}
