<?php

namespace App\Actions\Posto;

use App\Repositories\Crm\TransportadoraRepository;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ShowTransportadoraAction
{
    public function __construct(
        private readonly TransportadoraRepository $transportadoraRepository,
    ) {
    }

    public function execute(string $cpfCnpj, array $filters = []): array
    {
        $cpfCnpj = preg_replace('/\D/', '', $cpfCnpj) ?? $cpfCnpj;

        $transportadora = $this->transportadoraRepository->findByCpfCnpj($cpfCnpj);

        if ($transportadora === null) {
            throw new HttpException(404, 'Transportadora nao encontrada.');
        }

        $pessoa = $transportadora->pessoa;

        if ($pessoa === null) {
            throw new HttpException(404, 'Transportadora nao encontrada.');
        }

        if (array_key_exists('internacional', $filters) && (bool) $filters['internacional'] !== (bool) $pessoa->internacional) {
            throw new HttpException(404, 'Transportadora nao encontrada.');
        }

        return [
            'transportadora_uuid' => $transportadora->pessoa_uuid,
            'razao_social_transportadora' => $pessoa->nome,
            'nome_fantasia_transportadora' => $pessoa->juridica?->nome_fantasia,
            'cpf_cnpj_transportadora' => $pessoa->cpf_cnpj,
            'internacional' => (bool) $pessoa->internacional,
            'status_atividade' => $pessoa->ativo ? 'A' : 'I',
            //TODO: validacao quando o limite estiver disponivel
            'limite' => null,
            'validacao' => null,
            'saldo' => null,
        ];
    }
}
