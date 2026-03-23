<?php

namespace Database\Seeders\Comercial;

use Database\Seeders\Faturamento\ConferenciaSeedHelper;
use Illuminate\Support\Facades\DB;

class ComercialSeedHelper
{
    public static function uuid(string $seed): string
    {
        $hash = md5($seed);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 12, 4),
            substr($hash, 16, 4),
            substr($hash, 20, 12)
        );
    }

    public static function resolveEmpresaPessoaUuid(): string
    {
        $preferredEmpresaUuids = [
            'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9f',
            ConferenciaSeedHelper::EMPRESA_A,
            ConferenciaSeedHelper::EMPRESA_B,
        ];

        foreach ($preferredEmpresaUuids as $empresaUuid) {
            $pessoaUuid = DB::table('crm.empresa')
                ->where('uuid', $empresaUuid)
                ->whereNull('deleted_at')
                ->value('pessoa_uuid');

            if ($pessoaUuid) {
                return (string) $pessoaUuid;
            }
        }

        $fallbackPessoaUuid = DB::table('crm.empresa')
            ->whereNull('deleted_at')
            ->orderBy('created_at')
            ->orderBy('uuid')
            ->value('pessoa_uuid');

        if ($fallbackPessoaUuid) {
            return (string) $fallbackPessoaUuid;
        }

        throw new \RuntimeException('Nenhuma empresa disponível para seeds de Comercial.');
    }

    /**
     * @return array<int, string>
     */
    public static function resolveEligiblePessoaUuids(int $limit = 1): array
    {
        $limit = max(1, $limit);
        $selected = [];

        $preferredPessoaUuids = [
            'c0f280c1-f0cd-4c33-8967-d54f21cc7947',
            '9257d08e-ead1-4b60-ad81-4baa1afda9a8',
            '662e82c3-bf42-412b-8db2-3df2bcc168ac',
            'b012ddcc-14c1-4e05-b1ca-1d9d5721f768',
            'e239f90d-8cec-4ad1-97e6-c02df0de3275',
            'c554a3d2-ac43-48fe-9c80-d720525a23eb',
        ];

        foreach ($preferredPessoaUuids as $pessoaUuid) {
            if (count($selected) >= $limit) {
                break;
            }

            $exists = DB::table('crm.pessoa')
                ->where('uuid', $pessoaUuid)
                ->where('ativo', true)
                ->whereNull('deleted_at')
                ->where(function ($query) {
                    $query->where('posto', true)
                        ->orWhere('transportadora', true);
                })
                ->exists();

            if ($exists) {
                $selected[] = $pessoaUuid;
            }
        }

        if (count($selected) < $limit) {
            $fallbacks = DB::table('crm.pessoa')
                ->where('ativo', true)
                ->whereNull('deleted_at')
                ->where(function ($query) {
                    $query->where('posto', true)
                        ->orWhere('transportadora', true);
                })
                ->when(
                    $selected !== [],
                    fn ($query) => $query->whereNotIn('uuid', $selected)
                )
                ->orderBy('nome')
                ->orderBy('uuid')
                ->limit($limit - count($selected))
                ->pluck('uuid')
                ->map(fn (mixed $uuid): string => (string) $uuid)
                ->all();

            $selected = array_values(array_unique([...$selected, ...$fallbacks]));
        }

        if (count($selected) < $limit) {
            throw new \RuntimeException('Nenhuma pessoa elegível disponível para seeds de Comercial.');
        }

        return array_slice($selected, 0, $limit);
    }

    public static function resolveUsuarioUuid(): string
    {
        $adminUuid = DB::table('auth.usuario')
            ->where('email', 'admin@example.com')
            ->whereNull('deleted_at')
            ->value('uuid');

        if ($adminUuid) {
            return (string) $adminUuid;
        }

        $fallbackUuid = DB::table('auth.usuario')
            ->where('ativo', true)
            ->whereNull('deleted_at')
            ->orderBy('created_at')
            ->orderBy('uuid')
            ->value('uuid');

        if ($fallbackUuid) {
            return (string) $fallbackUuid;
        }

        throw new \RuntimeException('Nenhum usuário disponível para seeds de Comercial.');
    }
}
