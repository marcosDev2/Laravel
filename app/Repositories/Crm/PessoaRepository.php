<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Pessoa;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PessoaRepository
{
    public function paginate(array $searchFilters = [], array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Pessoa::query()
            ->with([
                'grupoEmpresarial',
                'classificacao',
                'regiao',
                'juridica',
                'telefones',
                'emails',
            ])
            ->when(!empty($searchFilters['nome']), fn($query) => $query->where('nome', 'ilike', "%{$searchFilters['nome']}%"))
            ->when(!empty($searchFilters['cpf_cnpj']), fn($query) => $query->where('cpf_cnpj', 'ilike', "%{$searchFilters['cpf_cnpj']}%"))
            ->when(!empty($searchFilters['ruc']), fn($query) => $query->where('ruc', 'ilike', "%{$searchFilters['ruc']}%"))
            ->when(isset($filters['pf_pj']), fn($query) => $query->where('pf_pj', $filters['pf_pj']))
            ->when(isset($filters['cliente']), fn($query) => $query->where('cliente', $filters['cliente']))
            ->when(isset($filters['fornecedor']), fn($query) => $query->where('fornecedor', $filters['fornecedor']))
            ->when(isset($filters['transportadora']), fn($query) => $query->where('transportadora', $filters['transportadora']))
            ->when(isset($filters['posto']), fn($query) => $query->where('posto', $filters['posto']))
            ->when(isset($filters['motorista']), fn($query) => $query->where('motorista', $filters['motorista']))
            ->when(isset($filters['frota']), fn($query) => $query->where('frota', $filters['frota']))
            ->when(isset($filters['socio']), fn($query) => $query->where('socio', $filters['socio']))
            ->when(isset($filters['prospect']), fn($query) => $query->where('prospect', $filters['prospect']))
            ->when(isset($filters['ativo']), fn($query) => $query->where('ativo', $filters['ativo']))
            ->orderBy('nome')
            ->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): Pessoa
    {
        return Pessoa::where('uuid', $uuid)
            ->with([
                'grupoEmpresarial',
                'classificacao',
                'regiao',
                'fisica',
                'juridica',
                'posto.rede',
                'posto.bandeira',
                'transportadora.tms',
                'motorista',
                'socio', // especialização - indica que esta pessoa é um sócio
                'pessoaEmpresa', // especialização - indica que esta pessoa é uma empresa
                'cliente.financeiroCategoria',
                'fornecedor.financeiroCategoria',
                'enderecos.cidade.estado',
                'telefones',
                'emails',
                'contatos',
                'dadosBancarios.banco',
                // Quando é PJ: lista os sócios vinculados
                'sociosVinculos.pessoaSocio',
                'sociosVinculos.qualificacaoSocio',
                // Quando é sócio: lista as empresas onde participa
                'empresasComoSocio.pessoaJuridica',
                'empresasComoSocio.qualificacaoSocio',
            ])
            ->firstOrFail();
    }

    public function findById(int $id): ?Pessoa
    {
        return Pessoa::find($id);
    }

    public function findByUuid(string $uuid): ?Pessoa
    {
        return Pessoa::query()->where('uuid', $uuid)->first();
    }

    public function existsByCpfCnpj(string $cpfCnpj, ?int $ignoreId = null): bool
    {
        return Pessoa::query()
            ->where('cpf_cnpj', $cpfCnpj)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    public function existsByRuc(string $ruc, ?int $ignoreId = null): bool
    {
        return Pessoa::query()
            ->where('ruc', $ruc)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    public function create(array $data): Pessoa
    {
        return Pessoa::query()->create($data);
    }

    public function update(Pessoa $pessoa, array $data): Pessoa
    {
        $pessoa->fill($data);
        $pessoa->save();
        return $pessoa->refresh();
    }

    public function delete(Pessoa $pessoa): void
    {
        $pessoa->delete();
    }
    public function listEmpresas(int $limit = 5): Collection
    {
        return DB::table('pessoa.empresa as e')
            ->join('pessoa.pessoa as p', 'p.id', '=', 'e.pessoa_id')
            ->select([
                'e.uuid as empresa_uuid',
                'p.uuid as pessoa_uuid',
                'p.nome',
            ])
            ->whereNull('e.deleted_at')
            ->whereNull('p.deleted_at')
            ->where('p.pf_pj', 'PJ')
            ->orderBy('p.nome')
            ->limit($limit)
            ->get();
    }

}
