<?php

namespace App\Repositories\Auth;

use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Autorizacao\PessoaJuridicaNegada;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class UserRepository
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $cpf = $filters['cpf'] ?? null;
        $email = $filters['email'] ?? null;
        $ativo = $filters['ativo'] ?? null;
        $nome = $filters['nome'] ?? null;

        return User::query()
            ->with([
                'gruposEmpresariais:uuid,nome,tipo_pessoa_permitido_uuid',
                'gruposEmpresariais.tipoPessoaPermitido:uuid,tipo,descricao,coluna_validacao,ativo',
                'gruposPermissao:uuid,grupo_nome',
                'pessoasJuridicasNegadas:uuid,usuario_uuid,pessoa_uuid',
                'pessoasJuridicasNegadas.pessoa:uuid,nome,cpf_cnpj',
            ])
            ->when($cpf, fn($query) => $query->where('cpf', preg_replace('/\D/', '', $cpf)))
            ->when($email, fn($query) => $query->whereRaw('lower(email) = lower(?)', [$email]))
            ->when(!is_null($ativo), fn($query) => $query->where('ativo', (bool) $ativo))
            ->when($nome, fn($query) => $query->where('nome', 'ilike', "%{$nome}%"))
            ->orderBy('nome')
            ->paginate($perPage)
            ->through(fn(User $user) => $this->formatPaginatedPayload($user));
    }

    public function findByIdOrFail(string $id): User
    {
        return User::where('uuid', $id)->firstOrFail();
    }

    public function findShowPayloadByIdOrFail(string $id): array
    {
        $user = User::query()
            ->with([
                'gruposEmpresariais:uuid,nome,tipo_pessoa_permitido_uuid',
                'gruposEmpresariais.tipoPessoaPermitido:uuid,tipo,descricao,coluna_validacao,ativo',
                'gruposPermissao:uuid,grupo_nome',
                'pessoasJuridicasNegadas:uuid,usuario_uuid,pessoa_uuid',
                'pessoasJuridicasNegadas.pessoa:uuid,nome,cpf_cnpj',
            ])
            ->where('uuid', $id)
            ->firstOrFail();

        return $this->formatShowPayload($user);
    }

    public function makeMutationPayload(User $user): array
    {
        $this->loadPayloadRelations($user);

        return $this->formatMutationPayload($user);
    }

    public function makeEmpresarialPayload(User $user): array
    {
        $this->loadPayloadRelations($user);

        return [
            'usuario_empresarial_grupo' => $this->usuarioEmpresarialGrupoUuids($user),
            'usuario_empresarial_grupo_resumo' => $this->usuarioEmpresarialGrupoResumo($user),
            'pessoas_juridicas_negadas' => $this->pessoasJuridicasNegadasUuids($user),
            'pessoas_juridicas_negadas_resumo' => $this->pessoasJuridicasNegadasResumo($user),
        ];
    }

    private function formatDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value->format('d/m/Y');
        }

        try {
            return Carbon::parse((string) $value)->format('d/m/Y');
        } catch (\Throwable) {
            return null;
        }
    }

    private function loadPayloadRelations(User $user): void
    {
        $user->loadMissing([
            'gruposEmpresariais:uuid,nome,tipo_pessoa_permitido_uuid',
            'gruposEmpresariais.tipoPessoaPermitido:uuid,tipo,descricao,coluna_validacao,ativo',
            'gruposPermissao:uuid,grupo_nome',
            'pessoasJuridicasNegadas:uuid,usuario_uuid,pessoa_uuid',
            'pessoasJuridicasNegadas.pessoa:uuid,nome,cpf_cnpj',
        ]);
    }

    private function formatPaginatedPayload(User $user): array
    {
        return [
            'uuid' => $user->uuid,
            'pessoa_uuid' => $user->pessoa_uuid,
            'usuario_empresarial_grupo' => $this->usuarioEmpresarialGrupoNomes($user),
            // 'usuario_empresarial_grupo_resumo' => $this->usuarioEmpresarialGrupoResumo($user),
            'usuario_permissao_grupo' => $user->gruposPermissao
                ->pluck('grupo_nome')
                ->values()
                ->all(),
            'pessoas_juridicas_negadas' => $this->pessoasJuridicasNegadasUuids($user),
            // 'pessoas_juridicas_negadas_resumo' => $this->pessoasJuridicasNegadasResumo($user),
            'email' => $user->email,
            'nome' => $user->nome,
            'cpf' => $user->cpf,
            'ativo' => (bool) $user->ativo,
            'created_at' => $this->formatDate($user->created_at),
            'deleted_at' => $this->formatDate($user->deleted_at),
        ];
    }

    private function formatShowPayload(User $user): array
    {
        return [
            'uuid' => $user->uuid,
            'pessoa_uuid' => $user->pessoa_uuid,
            'usuario_empresarial_grupo' => $this->usuarioEmpresarialGrupoUuids($user),
            'usuario_empresarial_grupo_resumo' => $this->usuarioEmpresarialGrupoResumo($user),
            'usuario_permissao_grupo' => $user->gruposPermissao
                ->pluck('uuid')
                ->values()
                ->all(),
            'pessoas_juridicas_negadas' => $this->pessoasJuridicasNegadasUuids($user),
            'pessoas_juridicas_negadas_resumo' => $this->pessoasJuridicasNegadasResumo($user),
            'email' => $user->email,
            'nome' => $user->nome,
            'cpf' => $user->cpf,
            'ativo' => (bool) $user->ativo,
            'created_at' => $this->formatDate($user->created_at),
            'deleted_at' => $this->formatDate($user->deleted_at),
        ];
    }

    private function formatMutationPayload(User $user): array
    {
        return [
            'uuid' => $user->uuid,
            'pessoa_uuid' => $user->pessoa_uuid,
            'usuario_empresarial_grupo' => $this->usuarioEmpresarialGrupoUuids($user),
            'usuario_empresarial_grupo_resumo' => $this->usuarioEmpresarialGrupoResumo($user),
            'usuario_permissao_grupo' => $user->gruposPermissao
                ->pluck('grupo_nome')
                ->values()
                ->all(),
            'pessoas_juridicas_negadas' => $this->pessoasJuridicasNegadasUuids($user),
            'pessoas_juridicas_negadas_resumo' => $this->pessoasJuridicasNegadasResumo($user),
            'email' => $user->email,
            'nome' => $user->nome,
            'cpf' => $user->cpf,
            'ativo' => (bool) $user->ativo,
            'created_at' => $this->formatDate($user->created_at),
            'deleted_at' => $this->formatDate($user->deleted_at),
        ];
    }

    private function usuarioEmpresarialGrupoUuids(User $user): array
    {
        return $user->gruposEmpresariais
            ->pluck('uuid')
            ->values()
            ->all();
    }

    private function usuarioEmpresarialGrupoNomes(User $user): array
    {
        return $user->gruposEmpresariais
            ->pluck('nome')
            ->filter()
            ->values()
            ->all();
    }

    private function usuarioEmpresarialGrupoResumo(User $user): array
    {
        return $user->gruposEmpresariais
            ->map(fn(GrupoEmpresarialGrupo $grupo) => [
                'uuid' => $grupo->uuid,
                'nome' => $grupo->nome,
                'tipo_pessoa_permitido_uuid' => $grupo->tipo_pessoa_permitido_uuid,
                'tipo_pessoa_permitido' => $grupo->tipoPessoaPermitido ? [
                    'uuid' => $grupo->tipoPessoaPermitido->uuid,
                    'tipo' => $grupo->tipoPessoaPermitido->tipo,
                    'descricao' => $grupo->tipoPessoaPermitido->descricao,
                    'coluna_validacao' => $grupo->tipoPessoaPermitido->coluna_validacao,
                    'ativo' => (bool) $grupo->tipoPessoaPermitido->ativo,
                ] : null,
            ])
            ->values()
            ->all();
    }

    private function pessoasJuridicasNegadasUuids(User $user): array
    {
        return $user->pessoasJuridicasNegadas
            ->map(fn(PessoaJuridicaNegada $negada) => $negada->pessoa?->uuid ?? $negada->pessoa_uuid)
            ->filter()
            ->values()
            ->all();
    }

    private function pessoasJuridicasNegadasResumo(User $user): array
    {
        return $user->pessoasJuridicasNegadas
            ->map(fn(PessoaJuridicaNegada $negada) => [
                'uuid' => $negada->pessoa?->uuid ?? $negada->pessoa_uuid,
                'nome' => $negada->pessoa?->nome,
                'cpf_cnpj' => $negada->pessoa?->cpf_cnpj,
            ])
            ->filter(fn(array $pessoa) => !empty($pessoa['uuid']))
            ->values()
            ->all();
    }
}
