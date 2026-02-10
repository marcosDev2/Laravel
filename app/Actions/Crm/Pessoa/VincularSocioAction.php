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
            
            // Garantir que a pessoa esteja configurada como sócio
            if (!$pessoaSocio->socio) {
                $pessoaSocio->update(['socio' => true]);
            }

            $socioEspecializacao = Socio::where('pessoa_uuid', $pessoaSocio->uuid)->first();
            if (!$socioEspecializacao) {
                $socioEspecializacao = Socio::create([
                    'uuid' => (string) Str::uuid(),
                    'pessoa_uuid' => $pessoaSocio->uuid,
                ]);
            }
            
            // Verificar se já existe vínculo
            $vinculoExistente = SocioVinculo::where('pessoa_socio_uuid', $pessoaSocio->uuid)
                ->where('pessoa_juridica_uuid', $pessoaJuridica->uuid)
                ->exists();
                
            if ($vinculoExistente) {
                throw new DomainException('Esta pessoa já é sócia desta pessoa jurídica.');
            }
            
            // Criar vínculo (usa qualificacao_socio_uuid diretamente)
            $vinculo = SocioVinculo::create([
                'uuid' => (string) Str::uuid(),
                'pessoa_juridica_uuid' => $pessoaJuridica->uuid,
                'pessoa_socio_uuid' => $pessoaSocio->uuid,
                'qualificacao_socio_uuid' => $data['qualificacao_socio_uuid'] ?? null,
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
                ->where('pessoa_juridica_uuid', $pessoaJuridica->uuid)
                ->first();
            
            if (!$vinculo) {
                throw new DomainException('Vínculo de sócio não encontrado.');
            }
            
            // Mapear qualificação se enviada
            if (array_key_exists('qualificacao_socio_uuid', $data)) {
                if ($data['qualificacao_socio_uuid']) {
                    $qualificacao = QualificacaoSocio::where('uuid', $data['qualificacao_socio_uuid'])->first();
                    $data['qualificacao_socio_uuid'] = $qualificacao?->uuid;
                } else {
                    $data['qualificacao_socio_uuid'] = null;
                }
            }
            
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
                ->where('pessoa_juridica_uuid', $pessoaJuridica->uuid)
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
