<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class UserEmpresarialScopeService
{
    public function allowedPessoaUuids(string|User $user): array
    {
        return $this->baseAllowedPessoaQuery($user)
            ->pluck('uuid')
            ->map(fn(mixed $uuid): string => (string) $uuid)
            ->values()
            ->all();
    }

    public function invalidPessoaUuidsForUser(string|User $user, array $pessoaUuids): array
    {
        $pessoaUuids = array_values(array_unique($pessoaUuids));

        if ($pessoaUuids === []) {
            return [];
        }

        $allowed = $this->baseAllowedPessoaQuery($user)
            ->whereIn('crm.pessoa.uuid', $pessoaUuids)
            ->pluck('uuid')
            ->map(fn(mixed $uuid): string => (string) $uuid)
            ->all();

        return array_values(array_diff($pessoaUuids, $allowed));
    }

    public function pruneNegadasOutsideScope(User $user): void
    {
        $allowedPessoaUuids = $this->allowedPessoaUuids($user);

        $user->pessoasJuridicasNegadas()
            ->when(
                $allowedPessoaUuids !== [],
                fn($query) => $query->whereNotIn('pessoa_uuid', $allowedPessoaUuids),
                fn($query) => $query
            )
            ->delete();
    }

    private function baseAllowedPessoaQuery(string|User $user): Builder
    {
        $userUuid = $user instanceof User ? $user->uuid : $user;

        return DB::table('crm.pessoa')
            ->join(
                'autorizacao.grupo_empresarial',
                'autorizacao.grupo_empresarial.pessoa_uuid',
                '=',
                'crm.pessoa.uuid'
            )
            ->join(
                'autorizacao.usuario_empresarial_grupo',
                'autorizacao.usuario_empresarial_grupo.grupo_empresarial_uuid',
                '=',
                'autorizacao.grupo_empresarial.grupo_empresarial_uuid'
            )
            ->join(
                'autorizacao.grupo_empresarial_grupo',
                'autorizacao.grupo_empresarial_grupo.uuid',
                '=',
                'autorizacao.usuario_empresarial_grupo.grupo_empresarial_uuid'
            )
            ->where('autorizacao.usuario_empresarial_grupo.usuario_uuid', $userUuid)
            ->where('crm.pessoa.pf_pj', 'PJ')
            ->where('crm.pessoa.ativo', true)
            ->whereNull('crm.pessoa.deleted_at')
            ->whereNull('autorizacao.grupo_empresarial_grupo.deleted_at')
            ->distinct()
            ->select('crm.pessoa.uuid as uuid');
    }
}
