<?php

namespace App\Repositories\Lancamento;

use App\Enums\LancamentoStatus;
use App\Models\Lancamento\Lancamento;
use App\Models\Lancamento\LancamentoAnexo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class LancamentoRepository
{
    public function findByUuidOrFail(string $uuid, array $with = []): Lancamento
    {
        $lancamento = Lancamento::query()
            ->with($with)
            ->where('uuid', $uuid)
            ->first();

        if (! $lancamento) {
            abort(404, 'Lancamento nao encontrado.');
        }

        return $lancamento;
    }

    public function findByUuidOrItemUuidOrFail(string $uuid, array $with = []): Lancamento
    {
        $lancamento = Lancamento::query()
            ->with($with)
            ->where('uuid', $uuid)
            ->first();

        if (! $lancamento) {
            $lancamentoUuid = DB::table('lancamento.lancamento_item')
                ->where('uuid', $uuid)
                ->value('lancamento_uuid');

            if (is_string($lancamentoUuid) && $lancamentoUuid !== '') {
                $lancamento = Lancamento::query()
                    ->with($with)
                    ->where('uuid', $lancamentoUuid)
                    ->first();
            }
        }

        if (! $lancamento) {
            abort(404, 'Lancamento nao encontrado.');
        }

        return $lancamento;
    }

    public function findItemForAnexosOrFail(string $lancamentoItemUuid): object
    {
        $item = DB::table('lancamento.lancamento_item as li')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->select([
                'li.uuid as lancamento_item_uuid',
                'li.lancamento_uuid',
                'l.uuid as lancamento_uuid',
                'l.numero_doc',
            ])
            ->where('li.uuid', $lancamentoItemUuid)
            ->first();

        if (! $item) {
            abort(404, 'Lancamento item nao encontrado.');
        }

        return $item;
    }

    public function findNumeroDocByUuid(string $uuid): ?string
    {
        return Lancamento::query()
            ->where('uuid', $uuid)
            ->value('numero_doc');
    }

    public function findNumeroUnicoByUuid(string $uuid): ?int
    {
        $numeroUnico = Lancamento::query()
            ->where('uuid', $uuid)
            ->value('numero_unico');

        return is_numeric($numeroUnico) ? (int) $numeroUnico : null;
    }

    public function updateByUuid(string $uuid, array $data): int
    {
        return Lancamento::query()
            ->where('uuid', $uuid)
            ->update($data);
    }

    public function createLancamento(array $data): string
    {
        $payload = [
            'uuid' => $data['uuid'] ?? Str::uuid()->toString(),
            'numero_doc' => $data['numero_doc'],
            'produto_uuid' => $data['produto_uuid'],
        ];

        if (array_key_exists('numero_unico', $data) && $data['numero_unico'] !== null) {
            $payload['numero_unico'] = $data['numero_unico'];
        }

        $lancamento = Lancamento::create($payload);

        return $lancamento->uuid;
    }

    public function findAnexoForLancamentoOrFail(Lancamento $lancamento, string $anexoUuid): LancamentoAnexo
    {
        $anexo = $lancamento->anexos()
            ->where('uuid', $anexoUuid)
            ->first();

        if (! $anexo instanceof LancamentoAnexo) {
            throw new NotFoundHttpException('Anexo nao encontrado.');
        }

        return $anexo;
    }

    /**
     * @return Collection<int, LancamentoAnexo>
     */
    public function findAnexosByNumeroDoc(string $numeroDoc): Collection
    {
        return LancamentoAnexo::query()
            ->where('parcelamento_serial', $numeroDoc)
            ->orderBy('created_at')
            ->get();
    }

    public function findAnexoForItemDocumentOrFail(object $item, string $anexoUuid): LancamentoAnexo
    {
        $anexo = LancamentoAnexo::query()
            ->where('parcelamento_serial', $item->numero_doc)
            ->where('uuid', $anexoUuid)
            ->first();

        if (! $anexo instanceof LancamentoAnexo) {
            throw new NotFoundHttpException('Anexo nao encontrado.');
        }

        return $anexo;
    }

    public function deleteAnexoByUuid(string $anexoUuid): void
    {
        DB::table('lancamento.lancamento_anexos')
            ->where('uuid', $anexoUuid)
            ->delete();
    }

    public function updateAnexoPayloadByUuid(string $anexoUuid, string $payload): void
    {
        DB::table('lancamento.lancamento_anexos')
            ->where('uuid', $anexoUuid)
            ->update([
                'anexo' => $payload,
                'updated_at' => now(),
            ]);
    }

    /**
     * @return array<int, string>
     */
    public function findItemUuidsByLancamentoUuid(string $lancamentoUuid): array
    {
        return DB::table('lancamento.lancamento_item')
            ->where('lancamento_uuid', $lancamentoUuid)
            ->pluck('uuid')
            ->filter(fn ($uuid) => is_string($uuid) && $uuid !== '')
            ->values()
            ->all();
    }

    public function findProdutoServicoByUuid(string $uuid): ?object
    {
        return DB::table('comercial.produto_servicos')
            ->select(['uuid', 'nome', 'codigo', 'ativo'])
            ->where('uuid', $uuid)
            ->first();
    }

    public function findProdutoServicoByCodigo(string $codigo): ?object
    {
        return DB::table('comercial.produto_servicos')
            ->select(['uuid', 'nome', 'codigo', 'ativo'])
            ->whereRaw('upper(codigo) = ?', [strtoupper(trim($codigo))])
            ->first();
    }

    public function existsDuplicate(
        string $transportadoraUuid,
        string $numeroDoc,
        string $tipoDocumentoUuid,
        ?float $valor = null,
        bool $isRodobras = false,
        ?string $ignoreLancamentoItemUuid = null,
    ): ?string
    {
        if ($isRodobras && $valor === null) {
            return null;
        }

        $query = DB::table('lancamento.lancamento_item as li')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->where('li.transportadora_uuid', $transportadoraUuid)
            ->where('l.numero_doc', $numeroDoc)
            ->where('li.tipo_documento_uuid', $tipoDocumentoUuid)
            ->whereIn('li.lancamento_status', [LancamentoStatus::APROVADO->value, LancamentoStatus::LANCADO->value]);

        if (is_string($ignoreLancamentoItemUuid) && $ignoreLancamentoItemUuid !== '') {
            $query->where('li.uuid', '<>', $ignoreLancamentoItemUuid);
        }

        if ($isRodobras && $valor !== null) {
            $query->where('li.valor', $valor);
        }

        return $query->value('li.uuid');
    }
}
