<?php

namespace Database\Seeders\Autorizacao;

use App\Models\Autorizacao\GrupoEmpresarial;
use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class AdminEmpresarialScopeSeeder extends Seeder
{
    private const ADMIN_EMAIL = 'admin@example.com';

    private const MANAGED_GROUPS = [
        'MATRIZ',
        'FILIAIS',
        'FRANQUIAS',
        'E-COMMERCE',
        'LOGISTICA',
        'POSTOS',
    ];

    private const MATRIZ_CNPJ = '11.111.111/0001-11';

    private const FILIAL_NORTE_CNPJ = '22.222.222/0001-22';

    private const FILIAL_SUL_CNPJ = '33.333.333/0001-33';

    public function run(): void
    {
        DB::transaction(function (): void {
            $admin = User::query()
                ->where('email', self::ADMIN_EMAIL)
                ->first();

            if (!$admin instanceof User) {
                throw new RuntimeException('Usuário admin@example.com não encontrado para semear o escopo empresarial.');
            }

            $grupos = GrupoEmpresarialGrupo::query()
                ->whereIn('nome', self::MANAGED_GROUPS)
                ->get()
                ->keyBy(fn (GrupoEmpresarialGrupo $grupo): string => mb_strtoupper($grupo->nome));

            $missingGroups = array_values(array_diff(self::MANAGED_GROUPS, $grupos->keys()->all()));

            if ($missingGroups !== []) {
                throw new RuntimeException(
                    'Grupos empresariais obrigatórios não encontrados: ' . implode(', ', $missingGroups)
                );
            }

            $targets = $this->buildTargets();

            foreach (self::MANAGED_GROUPS as $groupName) {
                $this->syncGrupoPessoas($grupos[$groupName], $targets[$groupName]);
            }

            $admin->gruposEmpresariais()->syncWithoutDetaching(
                collect(self::MANAGED_GROUPS)
                    ->map(fn (string $groupName): string => $grupos[$groupName]->uuid)
                    ->mapWithKeys(fn (string $uuid): array => [
                        $uuid => ['uuid' => (string) Str::uuid()],
                    ])
                    ->all()
            );

            $admin->pessoasJuridicasNegadas()->delete();

            $this->command?->info('Escopo empresarial do admin@example.com semeado com sucesso.');
        });
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function buildTargets(): array
    {
        $matrizUuid = $this->requiredEmpresaPessoaUuid(self::MATRIZ_CNPJ, 'MATRIZ');
        $filialNorteUuid = $this->requiredEmpresaPessoaUuid(self::FILIAL_NORTE_CNPJ, 'FILIAIS');
        $filialSulUuid = $this->requiredEmpresaPessoaUuid(self::FILIAL_SUL_CNPJ, 'FILIAIS');

        $empresaUuidsFixos = [
            $matrizUuid,
            $filialNorteUuid,
            $filialSulUuid,
        ];

        $remainingEmpresaUuids = $this->eligiblePessoaUuidsByFlag('empresa', $empresaUuidsFixos);

        $empresaDistribuida = [
            'FRANQUIAS' => [],
            'E-COMMERCE' => [],
        ];

        foreach ($remainingEmpresaUuids as $index => $pessoaUuid) {
            $targetGroup = $index % 2 === 0 ? 'FRANQUIAS' : 'E-COMMERCE';
            $empresaDistribuida[$targetGroup][] = $pessoaUuid;
        }

        return [
            'MATRIZ' => [$matrizUuid],
            'FILIAIS' => [$filialNorteUuid, $filialSulUuid],
            'FRANQUIAS' => $empresaDistribuida['FRANQUIAS'],
            'E-COMMERCE' => $empresaDistribuida['E-COMMERCE'],
            'LOGISTICA' => $this->eligiblePessoaUuidsByFlag('transportadora'),
            'POSTOS' => $this->eligiblePessoaUuidsByFlag('posto'),
        ];
    }

    private function requiredEmpresaPessoaUuid(string $cnpj, string $groupName): string
    {
        $uuid = Pessoa::query()
            ->where('pf_pj', 'PJ')
            ->where('ativo', true)
            ->where('empresa', true)
            ->where('cpf_cnpj', $cnpj)
            ->value('uuid');

        if (!is_string($uuid) || $uuid === '') {
            throw new RuntimeException(
                "Pessoa jurídica obrigatória não encontrada para o grupo {$groupName}: {$cnpj}"
            );
        }

        return $uuid;
    }

    /**
     * @param array<int, string> $excludedPessoaUuids
     * @return array<int, string>
     */
    private function eligiblePessoaUuidsByFlag(string $flag, array $excludedPessoaUuids = []): array
    {
        return Pessoa::query()
            ->where('pf_pj', 'PJ')
            ->where('ativo', true)
            ->where($flag, true)
            ->when(
                $excludedPessoaUuids !== [],
                fn ($query) => $query->whereNotIn('uuid', $excludedPessoaUuids)
            )
            ->orderBy('nome')
            ->orderBy('cpf_cnpj')
            ->orderBy('uuid')
            ->pluck('uuid')
            ->map(fn (mixed $uuid): string => (string) $uuid)
            ->values()
            ->all();
    }

    /**
     * @param array<int, string> $targetPessoaUuids
     */
    private function syncGrupoPessoas(GrupoEmpresarialGrupo $grupo, array $targetPessoaUuids): void
    {
        $targetPessoaUuids = array_values(array_unique($targetPessoaUuids));

        $currentPessoaUuids = GrupoEmpresarial::query()
            ->where('grupo_empresarial_uuid', $grupo->uuid)
            ->pluck('pessoa_uuid')
            ->map(fn (mixed $uuid): string => (string) $uuid)
            ->all();

        $scopedQuery = GrupoEmpresarial::query()
            ->where('grupo_empresarial_uuid', $grupo->uuid);

        if ($targetPessoaUuids === []) {
            $scopedQuery->delete();

            return;
        }

        $scopedQuery
            ->whereNotIn('pessoa_uuid', $targetPessoaUuids)
            ->delete();

        foreach (array_diff($targetPessoaUuids, $currentPessoaUuids) as $pessoaUuid) {
            GrupoEmpresarial::query()->create([
                'uuid' => (string) Str::uuid(),
                'grupo_empresarial_uuid' => $grupo->uuid,
                'pessoa_uuid' => $pessoaUuid,
            ]);
        }
    }
}
