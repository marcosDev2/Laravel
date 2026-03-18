<?php

namespace App\Rules\Autorizacao;

use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use App\Models\Crm\Pessoa;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PessoaPodeVincularGrupoEmpresarial implements ValidationRule
{
    /**
     * @var array<int, array{tipo: string, coluna_validacao: string}>|null
     */
    private ?array $tiposPermitidos = null;

    public function __construct(
        private readonly ?string $tipoPessoaPermitidoUuid = null,
        private readonly ?string $grupoEmpresarialGrupoUuid = null,
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $tiposPermitidos = $this->getTiposPermitidos();

        if (empty($tiposPermitidos)) {
            $fail('Nenhum tipo de pessoa está habilitado para vínculo em grupo empresarial.');
            return;
        }

        $podeVincular = Pessoa::query()
            ->where('uuid', (string) $value)
            ->where('pf_pj', 'PJ')
            ->where('ativo', true)
            ->where(function ($query) use ($tiposPermitidos): void {
                foreach ($tiposPermitidos as $tipo) {
                    $query->orWhere($tipo['coluna_validacao'], true);
                }
            })
            ->exists();

        if (!$podeVincular) {
            $tipos = implode(', ', array_column($tiposPermitidos, 'tipo'));
            $fail("A pessoa informada não pode ser vinculada. Tipos permitidos: {$tipos}.");
        }
    }

    /**
     * @return array<int, array{tipo: string, coluna_validacao: string}>
     */
    private function getTiposPermitidos(): array
    {
        if ($this->tiposPermitidos !== null) {
            return $this->tiposPermitidos;
        }

        $tipoUuid = $this->tipoPessoaPermitidoUuid;

        if ($tipoUuid === null && $this->grupoEmpresarialGrupoUuid !== null) {
            $tipoUuid = GrupoEmpresarialGrupo::query()
                ->where('uuid', $this->grupoEmpresarialGrupoUuid)
                ->value('tipo_pessoa_permitido_uuid');
        }

        if ($tipoUuid !== null) {
            $tipo = GrupoEmpresarialTipoPessoaPermitido::findAvailableByUuid(
                $tipoUuid,
                $this->grupoEmpresarialGrupoUuid
            );

            $this->tiposPermitidos = $this->mapTipos($tipo ? [$tipo] : []);

            return $this->tiposPermitidos;
        }

        $this->tiposPermitidos = $this->mapTipos(
            GrupoEmpresarialTipoPessoaPermitido::query()
                ->where('ativo', true)
                ->get(['tipo', 'coluna_validacao'])
                ->all()
        );

        return $this->tiposPermitidos;
    }

    /**
     * @param array<int, GrupoEmpresarialTipoPessoaPermitido> $tipos
     * @return array<int, array{tipo: string, coluna_validacao: string}>
     */
    private function mapTipos(array $tipos): array
    {
        return collect($tipos)
            ->filter(function (GrupoEmpresarialTipoPessoaPermitido $tipo): bool {
                return GrupoEmpresarialTipoPessoaPermitido::isPessoaBooleanColumn($tipo->coluna_validacao);
            })
            ->map(fn(GrupoEmpresarialTipoPessoaPermitido $tipo): array => [
                'tipo' => $tipo->tipo,
                'coluna_validacao' => $tipo->coluna_validacao,
            ])
            ->unique('coluna_validacao')
            ->values()
            ->all();
    }
}
