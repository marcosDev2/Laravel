<?php

namespace App\Repositories\Crm;

use App\Models\Crm\DadoBancario;
use Illuminate\Support\Collection;

class DadoBancarioRepository
{
    public function findByPessoaUuid(string $pessoaUuid): Collection
    {
        return DadoBancario::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->with('banco')
            ->orderByDesc('created_at')
            ->get();
    }

    public function findByUuid(string $uuid): ?DadoBancario
    {
        return DadoBancario::where('uuid', $uuid)->first();
    }

    public function findByUuidAndPessoaUuid(string $uuid, string $pessoaUuid): ?DadoBancario
    {
        return DadoBancario::query()
            ->where('uuid', $uuid)
            ->where('pessoa_uuid', $pessoaUuid)
            ->first();
    }

    public function findActiveByUuidAndPessoaUuid(string $uuid, string $pessoaUuid): ?DadoBancario
    {
        return DadoBancario::query()
            ->where('uuid', $uuid)
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('ativo', true)
            ->first();
    }

    public function findByUuidOrFail(string $uuid): DadoBancario
    {
        return DadoBancario::where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): DadoBancario
    {
        return DadoBancario::query()->create($data);
    }

    public function update(DadoBancario $dadoBancario, array $data): DadoBancario
    {
        $dadoBancario->fill($data);
        $dadoBancario->save();
        return $dadoBancario->refresh();
    }

    public function updateOrCreate(array $attributes, array $values): DadoBancario
    {
        return DadoBancario::query()->updateOrCreate($attributes, $values);
    }

    public function delete(DadoBancario $dadoBancario): void
    {
        $dadoBancario->delete();
    }

    public function deleteByUuid(string $uuid): bool
    {
        $dadoBancario = $this->findByUuid($uuid);

        if (!$dadoBancario) {
            return false;
        }

        $dadoBancario->delete();

        return true;
    }

    public function deleteByPessoaUuid(string $pessoaUuid): int
    {
        $dadosBancarios = DadoBancario::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->get();

        $dadosBancarios->each->delete();

        return $dadosBancarios->count();
    }
}
