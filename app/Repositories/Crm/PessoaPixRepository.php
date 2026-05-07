<?php

namespace App\Repositories\Crm;

use App\Models\Crm\PessoaPix;
use Illuminate\Support\Collection;

class PessoaPixRepository
{
    public function listByPessoaUuid(string $pessoaUuid): Collection
    {
        return PessoaPix::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->orderByDesc('created_at')
            ->get();
    }

    public function findByUuidAndPessoaUuid(string $uuid, string $pessoaUuid): ?PessoaPix
    {
        return PessoaPix::query()
            ->where('uuid', $uuid)
            ->where('pessoa_uuid', $pessoaUuid)
            ->first();
    }

    public function findActiveByUuidAndPessoaUuid(string $uuid, string $pessoaUuid): ?PessoaPix
    {
        return PessoaPix::query()
            ->where('uuid', $uuid)
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('ativo', true)
            ->first();
    }

    public function create(array $payload): PessoaPix
    {
        return PessoaPix::query()->create($payload);
    }

    public function update(PessoaPix $pix, array $payload): PessoaPix
    {
        $pix->fill($payload);
        $pix->save();

        return $pix->refresh();
    }

    public function delete(PessoaPix $pix): void
    {
        $pix->delete();
    }
    public function existsDuplicate(string $pessoaUuid, string $tipoChave, string $chave, ?string $ignoreUuid = null): bool
    {
        return PessoaPix::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('tipo_chave', $tipoChave)
            ->where('chave', $chave)
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '!=', $ignoreUuid))
            ->exists();
    }
}
