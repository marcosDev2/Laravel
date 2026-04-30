<?php

namespace App\Repositories\Lancamento\Ciot;

use App\DTOs\Lancamento\Ciot\CiotParcelaData;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CiotRepository
{
    public function findProdutoUuidByCodigo(string $codigo): ?string
    {
        return DB::table('comercial.produto_servicos')
            ->where(function ($query) use ($codigo) {
                $query->whereRaw('upper(codigo) = ?', [mb_strtoupper($codigo)])
                    ->orWhereRaw('upper(nome) = ?', [mb_strtoupper($codigo)]);
            })
            ->where('ativo', true)
            ->value('uuid');
    }

    public function findEmpresaByCpfCnpj(string $cpfCnpj): ?object
    {
        return DB::table('crm.empresa as e')
            ->join('crm.pessoa as p', 'p.uuid', '=', 'e.pessoa_uuid')
            ->whereRaw("regexp_replace(p.cpf_cnpj, '[^0-9]', '', 'g') = ?", [$cpfCnpj])
            ->where('e.ativo', true)
            ->where('p.ativo', true)
            ->select([
                'e.uuid',
                'e.pessoa_uuid',
                'p.cpf_cnpj',
                'p.nome',
            ])
            ->first();
    }

    public function findEmpresaByPessoaUuid(string $pessoaUuid): ?object
    {
        return DB::table('crm.empresa as e')
            ->join('crm.pessoa as p', 'p.uuid', '=', 'e.pessoa_uuid')
            ->where('e.pessoa_uuid', $pessoaUuid)
            ->where('e.ativo', true)
            ->where('p.ativo', true)
            ->select([
                'e.uuid',
                'e.pessoa_uuid',
                'p.cpf_cnpj',
                'p.nome',
            ])
            ->first();
    }

    public function findTransportadoraByCpfCnpj(string $cpfCnpj): ?object
    {
        return DB::table('crm.transportadora as t')
            ->join('crm.pessoa as p', 'p.uuid', '=', 't.pessoa_uuid')
            ->whereRaw("regexp_replace(p.cpf_cnpj, '[^0-9]', '', 'g') = ?", [$cpfCnpj])
            ->where('p.ativo', true)
            ->select([
                't.pessoa_uuid as uuid',
                't.rntrc',
                'p.cpf_cnpj',
                'p.nome',
            ])
            ->first();
    }

    public function findTransportadoraByUuid(string $uuid): ?object
    {
        return DB::table('crm.transportadora as t')
            ->join('crm.pessoa as p', 'p.uuid', '=', 't.pessoa_uuid')
            ->where('t.pessoa_uuid', $uuid)
            ->where('p.ativo', true)
            ->select([
                't.pessoa_uuid as uuid',
                't.rntrc',
                'p.cpf_cnpj',
                'p.nome',
            ])
            ->first();
    }

    public function findMotoristaByCpf(string $cpf): ?object
    {
        return DB::table('crm.pessoa as p')
            ->join('crm.motorista as m', 'm.pessoa_uuid', '=', 'p.uuid')
            ->whereRaw("regexp_replace(p.cpf_cnpj, '[^0-9]', '', 'g') = ?", [$cpf])
            ->select(['p.uuid', 'p.nome', 'p.cpf_cnpj'])
            ->first();
    }

    public function findCidadeByIbgeCodigo(string $codigo): ?object
    {
        return DB::table('public.cidades')
            ->select(['uuid', 'nome', 'ibge_cod'])
            ->where('ibge_cod', (int) $codigo)
            ->whereNull('deleted_at')
            ->first();
    }

    public function findTipoDocumentoBySigla(string $sigla): ?object
    {
        return DB::table('faturamento.tipo_documento')
            ->select(['uuid', 'nome', 'sigla'])
            ->whereRaw('upper(sigla) = ?', [mb_strtoupper($sigla)])
            ->first();
    }

    public function documentoDuplicado(
        string $contratanteTransportadoraUuid,
        string $tipoReferencia,
        string $numero,
        ?string $serie = null,
    ): bool {
        return DB::table('lancamento.lancamento_detalhado_documentos as ref')
            ->join('lancamento.lancamento_detalhado_contratante as contratante', 'contratante.lancamento_uuid', '=', 'ref.lancamento_uuid')
            ->join('lancamento.lancamento_item as li', 'li.lancamento_uuid', '=', 'ref.lancamento_uuid')
            ->where('contratante.pessoa_uuid_transportadora', $contratanteTransportadoraUuid)
            ->where('ref.tipo_referencia', $tipoReferencia)
            ->where('ref.numero', $numero)
            ->where('ref.serie', $serie)
            ->where('li.lancamento_status', '!=', 'C')
            ->exists();
    }

    public function hasTipo3Pendencia(
        string $contratanteTransportadoraUuid,
        string $contratadoCpfCnpj,
        string $contratadoRntrc,
    ): bool
    {
        $contratadoCpfCnpj = preg_replace('/\D/', '', $contratadoCpfCnpj) ?: '';
        $contratadoRntrc = preg_replace('/\D/', '', $contratadoRntrc) ?: '';

        if ($contratadoCpfCnpj === '' || $contratadoRntrc === '') {
            return false;
        }

        $rows = DB::table('lancamento.lancamento_detalhado_contratante as contratante')
            ->join('lancamento.lancamento_integracao as integracao', 'integracao.lancamento_uuid', '=', 'contratante.lancamento_uuid')
            ->join('lancamento.lancamento_detalhado_documentos as ciot', function ($join): void {
                $join->on('ciot.lancamento_uuid', '=', 'contratante.lancamento_uuid')
                    ->where('ciot.tipo_referencia', '=', 'CIOT');
            })
            ->join('lancamento.lancamento_detalhado_proprietario as proprietario', 'proprietario.lancamento_uuid', '=', 'contratante.lancamento_uuid')
            ->join('lancamento.lancamento_item as li', 'li.lancamento_uuid', '=', 'contratante.lancamento_uuid')
            ->where('contratante.pessoa_uuid_transportadora', $contratanteTransportadoraUuid)
            ->whereRaw("regexp_replace(coalesce(proprietario.cpf_cnpj, ''), '[^0-9]', '', 'g') = ?", [$contratadoCpfCnpj])
            ->whereRaw("regexp_replace(coalesce(integracao.payload_entrada_json #>> '{contratado,rntrc}', ''), '[^0-9]', '', 'g') = ?", [$contratadoRntrc])
            ->where('li.lancamento_status', '!=', 'C')
            ->select([
                'contratante.lancamento_uuid',
                DB::raw("integracao.payload_entrada_json #>> '{data_fim}' as data_fim"),
            ])
            ->distinct()
            ->get();

        $limitePendencia = Carbon::now()->subDays(30)->startOfDay();

        foreach ($rows as $row) {
            $dataFim = $row->data_fim;

            if (! is_string($dataFim) || trim($dataFim) === '') {
                continue;
            }

            try {
                if (Carbon::createFromFormat('Y-m-d', $dataFim)->startOfDay()->lte($limitePendencia)) {
                    return true;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $placas
     */
    public function placasEmConflitoTipo3(
        array $placas,
        string $contratanteTransportadoraUuid,
        string $contratadoCpfCnpj,
        string $contratadoRntrc,
    ): array
    {
        if ($placas === []) {
            return [];
        }

        $contratadoCpfCnpj = preg_replace('/\D/', '', $contratadoCpfCnpj) ?: '';
        $contratadoRntrc = preg_replace('/\D/', '', $contratadoRntrc) ?: '';

        $rows = DB::table('lancamento.lancamento_detalhado_veiculo as ldv')
            ->join('lancamento.veiculo as v', 'v.uuid', '=', 'ldv.veiculo_uuid')
            ->join('lancamento.lancamento_item as li', 'li.lancamento_uuid', '=', 'ldv.lancamento_uuid')
            ->join('lancamento.lancamento_integracao as integracao', 'integracao.lancamento_uuid', '=', 'ldv.lancamento_uuid')
            ->join('lancamento.lancamento_detalhado_contratante as contratante', 'contratante.lancamento_uuid', '=', 'ldv.lancamento_uuid')
            ->join('lancamento.lancamento_detalhado_documentos as ciot', function ($join): void {
                $join->on('ciot.lancamento_uuid', '=', 'ldv.lancamento_uuid')
                    ->where('ciot.tipo_referencia', '=', 'CIOT');
            })
            ->leftJoin('lancamento.lancamento_detalhado_proprietario as proprietario', 'proprietario.lancamento_uuid', '=', 'integracao.lancamento_uuid')
            ->whereIn('v.placa', $placas)
            ->where('li.lancamento_status', '!=', 'C')
            ->select([
                'v.placa',
                'integracao.lancamento_uuid',
                'contratante.pessoa_uuid_transportadora as contratante_transportadora_uuid',
                'proprietario.cpf_cnpj as contratado_cpf_cnpj',
                DB::raw("integracao.payload_entrada_json #>> '{contratado,rntrc}' as contratado_rntrc"),
            ])
            ->distinct()
            ->orderBy('v.placa')
            ->get();

        $contagemMesmaRelacaoPorPlaca = [];
        $conflitos = [];

        foreach ($rows as $row) {
            $placa = strtoupper((string) $row->placa);
            $rowContratadoCpfCnpj = preg_replace('/\D/', '', (string) ($row->contratado_cpf_cnpj ?? '')) ?: '';
            $rowContratadoRntrc = preg_replace('/\D/', '', (string) ($row->contratado_rntrc ?? '')) ?: '';

            $mesmaRelacao = $row->contratante_transportadora_uuid === $contratanteTransportadoraUuid
                && $rowContratadoCpfCnpj === $contratadoCpfCnpj
                && $rowContratadoRntrc === $contratadoRntrc;

            if (! $mesmaRelacao) {
                $conflitos[$placa] = true;

                continue;
            }

            $chaveRelacao = $placa.'|'.$row->lancamento_uuid;
            $contagemMesmaRelacaoPorPlaca[$placa][$chaveRelacao] = true;
        }

        foreach ($contagemMesmaRelacaoPorPlaca as $placa => $lancamentos) {
            if (count($lancamentos) >= 2) {
                $conflitos[$placa] = true;
            }
        }

        $placasConflitantes = array_keys($conflitos);
        sort($placasConflitantes);

        return $placasConflitantes;
    }

    /**
     * @return array<int, object>
     */
    public function tipoDocumentoRows(array $siglas): array
    {
        if ($siglas === []) {
            return [];
        }

        return DB::table('faturamento.tipo_documento')
            ->select(['uuid', 'sigla'])
            ->whereIn(DB::raw('upper(sigla)'), array_map('mb_strtoupper', $siglas))
            ->get()
            ->all();
    }

    /**
     * @param  array<int, CiotParcelaData>  $parcelas
     * @return array<int, array{tipo_documento_uuid:string,parcela:CiotParcelaData}>
     */
    public function resolveParcelaTipos(array $parcelas): array
    {
        $rows = $this->tipoDocumentoRows(array_map(
            static fn (CiotParcelaData $parcela) => $parcela->tipo,
            $parcelas
        ));

        $map = [];

        foreach ($rows as $row) {
            $map[mb_strtoupper((string) $row->sigla)] = (string) $row->uuid;
        }

        $result = [];

        foreach ($parcelas as $parcela) {
            $tipoDocumentoUuid = $map[$parcela->tipo] ?? null;

            if ($tipoDocumentoUuid === null) {
                continue;
            }

            $result[] = [
                'tipo_documento_uuid' => $tipoDocumentoUuid,
                'parcela' => $parcela,
            ];
        }

        return $result;
    }
}
