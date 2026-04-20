<?php

namespace App\Actions\Shared\Lancamento;

use App\Models\Faturamento\Conferencia\ConferenciaLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ListLancamentoLogsAction
{
    public function execute(string $lancamentoItemUuid, ?string $postoPessoaUuid = null): array
    {
        $this->assertItemBelongsToPosto($lancamentoItemUuid, $postoPessoaUuid);

        $rows = ConferenciaLog::query()
            ->where('lancamento_item_uuid', $lancamentoItemUuid)
            ->orderBy('created_at')
            ->get();

        $mudancasList = $rows->map(fn (ConferenciaLog $row) => $this->formatMudancas($row->mudancas));
        [$transportadoraMap, $motivoMap] = $this->loadMudancaMaps($mudancasList->all());

        $usuarioUuids = $rows->pluck('usuario_uuid')->filter()->unique()->values()->all();
        $usuarios = [];
        if (!empty($usuarioUuids)) {
            $usuarios = DB::table('auth.usuario')
                ->whereIn('uuid', $usuarioUuids)
                ->get(['uuid', 'nome', 'email'])
                ->keyBy('uuid');
        }

        return [
            'data' => $rows->map(function (ConferenciaLog $row) use ($usuarios, $transportadoraMap, $motivoMap) {
                $usuario = $usuarios[$row->usuario_uuid] ?? null;

                return [
                    'uuid' => $row->uuid,
                    'acao' => $row->acao,
                    'usuario_nome' => $usuario?->nome,
                    'usuario_email' => $usuario?->email,
                    'mudancas' => $this->mapMudancas(
                        $this->formatMudancas($row->mudancas),
                        $transportadoraMap,
                        $motivoMap
                    ),
                    'data' => $row->created_at ? Carbon::parse($row->created_at)->toDateTimeString() : null,
                ];
            })->all(),
        ];
    }

    private function assertItemBelongsToPosto(string $lancamentoItemUuid, ?string $postoPessoaUuid): void
    {
        if ($postoPessoaUuid === null) {
            return;
        }

        $belongsToPosto = DB::table('lancamento.lancamento_item as li')
            ->join('crm.empresa as e', 'e.uuid', '=', 'li.empresa_uuid')
            ->where('li.uuid', $lancamentoItemUuid)
            ->where('e.pessoa_uuid', $postoPessoaUuid)
            ->exists();

        if (! $belongsToPosto) {
            throw new HttpException(404, 'Lancamento nao encontrado.');
        }
    }

    private function formatMudancas(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $normalized = preg_replace('/:\\s*NULL\\b/i', ':null', $value);
            $normalized = preg_replace('/:\\s*TRUE\\b/i', ':true', $normalized);
            $normalized = preg_replace('/:\\s*FALSE\\b/i', ':false', $normalized);

            $decoded = json_decode($normalized, true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                return $value;
            }

            return $this->normalizeKeys($decoded);
        }

        if (is_array($value)) {
            return $this->normalizeKeys($value);
        }

        return $value;
    }

    private function normalizeKeys(array $data): array
    {
        $normalized = [];
        foreach ($data as $key => $value) {
            $newKey = is_string($key) ? mb_strtolower($key) : $key;
            if (is_array($value)) {
                $normalized[$newKey] = $this->normalizeKeys($value);
            } else {
                $normalized[$newKey] = $value;
            }
        }

        return $normalized;
    }

    private function loadMudancaMaps(array $mudancasList): array
    {
        $transportadoraUuids = [];
        $motivoUuids = [];

        foreach ($mudancasList as $mudancas) {
            if (!is_array($mudancas)) {
                continue;
            }

            foreach ($mudancas as $campo => $valor) {
                if (!is_array($valor)) {
                    continue;
                }

                if ($campo === 'transportadora_uuid') {
                    foreach (['before', 'after'] as $pos) {
                        if (!empty($valor[$pos])) {
                            $transportadoraUuids[] = mb_strtolower((string) $valor[$pos]);
                        }
                    }
                }

                if ($campo === 'motivo_reprovacao_uuid') {
                    foreach (['before', 'after'] as $pos) {
                        if (!empty($valor[$pos])) {
                            $motivoUuids[] = mb_strtolower((string) $valor[$pos]);
                        }
                    }
                }
            }
        }

        $transportadoraUuids = array_values(array_unique($transportadoraUuids));
        $motivoUuids = array_values(array_unique($motivoUuids));

        $transportadoraMap = [];
        if (!empty($transportadoraUuids)) {
            $transportadoraMap = DB::table('crm.transportadora as t')
                ->join('crm.pessoa as p', 'p.uuid', '=', 't.pessoa_uuid')
                ->whereIn('t.pessoa_uuid', $transportadoraUuids)
                ->get(['t.pessoa_uuid as uuid', 'p.nome'])
                ->keyBy('uuid')
                ->mapWithKeys(fn ($row) => [mb_strtolower($row->uuid) => $row->nome])
                ->all();
        }

        $motivoMap = [];
        if (!empty($motivoUuids)) {
            $motivoMap = DB::table('faturamento.motivo_reprovacao')
                ->whereIn('uuid', $motivoUuids)
                ->get(['uuid', 'descricao'])
                ->keyBy('uuid')
                ->mapWithKeys(fn ($row) => [mb_strtolower($row->uuid) => $row->descricao])
                ->all();
        }

        return [$transportadoraMap, $motivoMap];
    }

    private function mapMudancas(mixed $mudancas, array $transportadoraMap, array $motivoMap): mixed
    {
        if (!is_array($mudancas)) {
            return $mudancas;
        }

        $mapped = [];
        foreach ($mudancas as $campo => $valor) {
            if (!is_array($valor)) {
                $mapped[$campo] = $valor;
                continue;
            }

            if ($campo === 'transportadora_uuid') {
                $mapped[$campo] = [
                    'before' => isset($valor['before'])
                        ? ($transportadoraMap[mb_strtolower((string) $valor['before'])] ?? null)
                        : null,
                    'after' => isset($valor['after'])
                        ? ($transportadoraMap[mb_strtolower((string) $valor['after'])] ?? null)
                        : null,
                ];
                continue;
            }

            if ($campo === 'motivo_reprovacao_uuid') {
                $mapped[$campo] = [
                    'before' => isset($valor['before'])
                        ? ($motivoMap[mb_strtolower((string) $valor['before'])] ?? null)
                        : null,
                    'after' => isset($valor['after'])
                        ? ($motivoMap[mb_strtolower((string) $valor['after'])] ?? null)
                        : null,
                ];
                continue;
            }

            $mapped[$campo] = $valor;
        }

        return $mapped;
    }
}
