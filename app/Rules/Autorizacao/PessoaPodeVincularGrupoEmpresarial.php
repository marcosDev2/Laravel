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
     * @var array<int, string>|null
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
            ->where(function ($query) use ($tiposPermitidos): void {
                foreach ($tiposPermitidos as $tipo) {
                    $query->orWhere($tipo, true);
                }
            })
            ->exists();

        if (!$podeVincular) {
            $tipos = implode(', ', $tiposPermitidos);
            $fail("A pessoa informada não pode ser vinculada. Tipos permitidos: {$tipos}.");
        }
    }

    /**
     * @return array<int, string>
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
            $tipo = GrupoEmpresarialTipoPessoaPermitido::findAtivoByUuid($tipoUuid);
            $this->tiposPermitidos = $tipo ? [mb_strtolower($tipo->tipo)] : [];

            return $this->tiposPermitidos;
        }

        $this->tiposPermitidos = GrupoEmpresarialTipoPessoaPermitido::tiposAtivos();

        return $this->tiposPermitidos;
    }
}
