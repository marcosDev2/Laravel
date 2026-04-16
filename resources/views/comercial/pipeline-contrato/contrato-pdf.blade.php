<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Contrato Comercial</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1f2937;
            font-size: 12px;
            line-height: 1.5;
        }
        h1, h2, h3 {
            margin: 0 0 12px;
            color: #0f172a;
        }
        .header {
            margin-bottom: 24px;
            padding-bottom: 12px;
            border-bottom: 2px solid #0f172a;
        }
        .section {
            margin-bottom: 18px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 8px;
            vertical-align: top;
        }
        th {
            background: #e2e8f0;
            text-align: left;
        }
        .signatures {
            margin-top: 32px;
        }
        .signature-box {
            margin-bottom: 28px;
        }
        .anchor {
            color: #475569;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Contrato Comercial</h1>
        <div>Pipeline: {{ $pipeline->uuid }}</div>
        <div>Emitido em: {{ $emitido_em->format('d/m/Y H:i') }}</div>
        <div>Cliente: {{ $cliente_nome }}</div>
        <div>Funil atual: {{ $pipeline->funil }} - Contrato</div>
    </div>

    <div class="section">
        <h2>Objeto</h2>
        <p>
            Este documento resume a proposta comercial registrada no módulo Comercial e será utilizado
            como base para o fluxo de assinatura digital do contrato no funil 5.
        </p>
    </div>

    <div class="section">
        <h2>Dados da Pipeline</h2>
        <table>
            <tr>
                <th>Contato</th>
                <td>{{ $pipeline->nome_contato ?: '-' }}</td>
            </tr>
            <tr>
                <th>Canal de origem</th>
                <td>{{ $pipeline->canalOrigem?->nome ?: '-' }}</td>
            </tr>
            <tr>
                <th>Consultor</th>
                <td>{{ $pipeline->consultorVenda?->nome ?: '-' }}</td>
            </tr>
            <tr>
                <th>Documento</th>
                <td>{{ $pipeline->pessoa?->cpf_cnpj ?: '-' }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h2>Produtos da Proposta</h2>
        <table>
            <thead>
                <tr>
                    <th>Produto</th>
                    <th>Tipo de faturamento</th>
                    <th>Taxa</th>
                    <th>Taxa pagamento agencia</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($produtos as $produto)
                    <tr>
                        <td>{{ $produto->produtoServico?->nome ?: '-' }}</td>
                        <td>{{ $produto->detalhe?->tipoFaturamento?->nome ?: '-' }}</td>
                        <td>{{ $produto->detalhe?->taxa !== null ? number_format((float) $produto->detalhe->taxa, 2, ',', '.') . '%' : '-' }}</td>
                        <td>{{ $produto->detalhe?->taxa_pagamento_agencia !== null ? number_format((float) $produto->detalhe->taxa_pagamento_agencia, 2, ',', '.') . '%' : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">Nenhum produto configurado na proposta.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Signatários</h2>
        <table>
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>E-mail</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($signatarios as $signatario)
                    <tr>
                        <td>{{ $signatario['name'] }}</td>
                        <td>{{ $signatario['email'] ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="signatures">
        <h2>Assinaturas</h2>
        @foreach ($signatarios as $signatario)
            <div class="signature-box">
                <div>Assinatura de {{ $signatario['name'] }}</div>
                <div class="anchor">{{ $signatario['anchor'] }}</div>
            </div>
        @endforeach
    </div>
</body>
</html>
