<?php

namespace App\Actions\Crm\Pessoa;

use App\Models\Crm\Pessoa;
use App\Models\Crm\Socio;
use App\Models\Crm\SocioVinculo;
use App\Models\Crm\QualificacaoSocio;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VincularSocioAction
{
    /**
     * Vincula uma pessoa (sócio) a uma pessoa jurídica
     */
    public function execute(string $pessoaJuridicaUuid, array $data): SocioVinculo
    {
        return DB::transaction(function () use ($pessoaJuridicaUuid, $data) {
            // Buscar a pessoa jurídica
            $pessoaJuridica = Pessoa::where('uuid', $pessoaJuridicaUuid)->first();
            
            if (!$pessoaJuridica) {
                throw new DomainException('Pessoa jurídica não encontrada.');
            }
            
            if ($pessoaJuridica->pf_pj !== 'PJ') {
                throw new DomainException('Somente pessoas jurídicas podem ter sócios vinculados.');
            }
            
            // Buscar a pessoa que será o sócio
            $pessoaSocio = Pessoa::where('uuid', $data['pessoa_uuid'])->first();
            
            if (!$pessoaSocio) {
                throw new DomainException('Pessoa sócio não encontrada.');
            }
            
            // Verificar se a pessoa é um sócio (tem flag socio=true)
            if (!$pessoaSocio->socio) {
                throw new DomainException('A pessoa informada não é um sócio. Primeiro cadastre-a como sócio.');
            }
            
            // Verificar se já existe vínculo
            $vinculoExistente = SocioVinculo::where('pessoa_socio_id', $pessoaSocio->id)
                ->where('pessoa_juridica_id', $pessoaJuridica->id)
                ->exists();
                
            if ($vinculoExistente) {
                throw new DomainException('Esta pessoa já é sócia desta pessoa jurídica.');
            }
            
            // Mapear qualificação se enviada
            $qualificacaoId = null;
            if (!empty($data['qualificacao_socio_uuid'])) {
                $qualificacao = QualificacaoSocio::where('uuid', $data['qualificacao_socio_uuid'])->first();
                $qualificacaoId = $qualificacao?->id;
            }
            
            // Criar vínculo
            $vinculo = SocioVinculo::create([
                'uuid' => (string) Str::uuid(),
                'pessoa_juridica_id' => $pessoaJuridica->id,
                'pessoa_socio_id' => $pessoaSocio->id,
                'qualificacao_socio_id' => $qualificacaoId,
                'cota' => $data['cota'] ?? null,
            ]);
            
            return $vinculo->load(['pessoaSocio', 'pessoaJuridica', 'qualificacaoSocio']);
        });
    }
    
    /**
     * Atualiza os dados de um vínculo de sócio
     */
    public function update(string $pessoaJuridicaUuid, string $vinculoUuid, array $data): SocioVinculo
    {
        return DB::transaction(function () use ($pessoaJuridicaUuid, $vinculoUuid, $data) {
            $pessoaJuridica = Pessoa::where('uuid', $pessoaJuridicaUuid)->first();
            
            if (!$pessoaJuridica) {
                throw new DomainException('Pessoa jurídica não encontrada.');
            }
            
            $vinculo = SocioVinculo::where('uuid', $vinculoUuid)
                ->where('pessoa_juridica_id', $pessoaJuridica->id)
                ->first();
            
            if (!$vinculo) {
                throw new DomainException('Vínculo de sócio não encontrado.');
            }
            
            // Mapear qualificação se enviada
            if (array_key_exists('qualificacao_socio_uuid', $data)) {
                if ($data['qualificacao_socio_uuid']) {
                    $qualificacao = QualificacaoSocio::where('uuid', $data['qualificacao_socio_uuid'])->first();
                    $data['qualificacao_socio_id'] = $qualificacao?->id;
                } else {
                    $data['qualificacao_socio_id'] = null;
                }
            }
            
            // Sempre remover qualificacao_socio_uuid se existir
            unset($data['qualificacao_socio_uuid']);
            
            $vinculo->update($data);
            
            return $vinculo->load(['pessoaSocio', 'pessoaJuridica', 'qualificacaoSocio']);
        });
    }
    
    /**
     * Remove o vínculo de sócio
     */
    public function desvincular(string $pessoaJuridicaUuid, string $vinculoUuid): void
    {
        DB::transaction(function () use ($pessoaJuridicaUuid, $vinculoUuid) {
            $pessoaJuridica = Pessoa::where('uuid', $pessoaJuridicaUuid)->first();
            
            if (!$pessoaJuridica) {
                throw new DomainException('Pessoa jurídica não encontrada.');
            }
            
            $vinculo = SocioVinculo::where('uuid', $vinculoUuid)
                ->where('pessoa_juridica_id', $pessoaJuridica->id)
                ->first();
            
            if (!$vinculo) {
                throw new DomainException('Vínculo de sócio não encontrado.');
            }
            
            $vinculo->delete();
        });
    }

    /**
     * Lista sócios disponíveis para vinculação a uma pessoa jurídica
     * Sócios são pessoas físicas ou jurídicas com flag socio=true
     * que não estão vinculadas à pessoa jurídica específica
     */
    public function listarSociosDisponiveis(string $pessoaJuridicaUuid, ?string $q = null, int $perPage = 15): LengthAwarePaginator
    {
        $pessoaJuridica = Pessoa::where('uuid', $pessoaJuridicaUuid)->firstOrFail();

        // IDs dos sócios já vinculados a esta pessoa jurídica
        $sociosVinculadosIds = SocioVinculo::where('pessoa_juridica_id', $pessoaJuridica->id)
            ->pluck('pessoa_socio_id')
            ->toArray();

        $query = Pessoa::where('socio', true)
            ->where('ativo', true)
            ->whereNotIn('id', $sociosVinculadosIds)
            ->where('id', '!=', $pessoaJuridica->id); // Não incluir a própria pessoa jurídica

        // Aplicar filtro de busca se fornecido
        if (!empty($q)) {
            $query->where(function (Builder $query) use ($q) {
                $query->where('nome', 'ILIKE', "%{$q}%")
                    ->orWhere('cpf_cnpj', 'ILIKE', "%{$q}%");
            });
        }

        return $query->orderBy('nome')
            ->paginate($perPage);
    }
}
