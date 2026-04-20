<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Resumo da Proposta Comercial</title>
    <style>
        @page {
            size: A4;
            margin: 14mm 12mm;
        }

        body {
            color: #161616;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            line-height: 1.5;
        }

        h1, h2, p, ul, table {
            margin: 0 0 10px;
        }

        h1 {
            font-size: 22px;
            text-transform: uppercase;
        }

        h2 {
            margin-top: 20px;
            font-size: 15px;
            text-transform: uppercase;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #d3d3d3;
            padding: 8px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f1f1f1;
            font-size: 10px;
            text-transform: uppercase;
        }

        .muted {
            color: #666666;
        }

        .card {
            border: 1px solid #d9d9d9;
            padding: 14px;
            background: #f8f8f8;
        }

        .meta {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .meta td {
            width: 50%;
            border: 0;
            padding: 4px 0;
        }

        .label {
            display: block;
            color: #666666;
            font-size: 10px;
            text-transform: uppercase;
        }

        ul {
            padding-left: 18px;
        }

        .empty {
            color: #686868;
            font-style: italic;
        }
    </style>
</head>
<body>
    <h1>Resumo da Proposta Comercial</h1>
    <p class="muted">PDF base reutilizado: {{ $apresentacao_base_filename }}</p>
    <p>Emitido em {{ $emitido_em->format('d/m/Y H:i') }}</p>

    <div class="card">
        <table class="meta">
            <tbody>
                <tr>
                    <td>
                        <span class="label">Cliente</span>
                        <strong>{{ $cliente_nome }}</strong>
                    </td>
                    <td>
                        <span class="label">Tipo</span>
                        <strong>{{ $tipo_cliente }}</strong>
                    </td>
                </tr>
                <tr>
                    <td>
                        <span class="label">Pipeline</span>
                        <strong>{{ $pipeline->uuid }}</strong>
                    </td>
                    <td>
                        <span class="label">Contato</span>
                        <strong>{{ $pipeline->nome_contato ?: '-' }}</strong>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <h2>Dados da Proposta</h2>
    @if ($produtos === [])
        <p class="empty">Nenhum produto ativo foi vinculado a esta proposta ate o momento.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Produto</th>
                    <th>Tipo de faturamento</th>
                    <th>Taxa</th>
                    <th>Taxa ag.</th>
                    <th>Planos de pagamento</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($produtos as $produto)
                    <tr>
                        <td>{{ $produto['nome'] }}</td>
                        <td>{{ $produto['tipo_faturamento'] }}</td>
                        <td>{{ $produto['taxa'] }}</td>
                        <td>{{ $produto['taxa_pagamento_agencia'] }}</td>
                        <td>{{ $produto['planos_pagamento'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Condicoes e Observacoes</h2>
    <ul>
        @foreach ($observacoes as $observacao)
            <li>{{ $observacao }}</li>
        @endforeach
    </ul>
</body>
</html>
