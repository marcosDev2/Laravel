<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Email;
use Illuminate\Support\Collection;

class EmailRepository
{
    public function findByPessoaUuid(string $pessoaUuid): Collection
    {
        return Email::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->orderBy('tipo')
            ->get();
    }

    public function findByUuid(string $uuid): ?Email
    {
        return Email::where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Email
    {
        return Email::where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): Email
    {
        return Email::query()->create($data);
    }

    public function update(Email $email, array $data): Email
    {
        $email->fill($data);
        $email->save();
        return $email->refresh();
    }

    public function updateOrCreate(array $attributes, array $values): Email
    {
        return Email::query()->updateOrCreate($attributes, $values);
    }

    public function delete(Email $email): void
    {
        $email->delete();
    }

    public function deleteByUuid(string $uuid): bool
    {
        return Email::where('uuid', $uuid)->delete() > 0;
    }

    public function deleteByPessoaUuid(string $pessoaUuid): int
    {
        return Email::where('pessoa_uuid', $pessoaUuid)->delete();
    }
}
