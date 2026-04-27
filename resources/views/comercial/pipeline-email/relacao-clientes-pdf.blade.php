<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relacao de Clientes Ativos</title>
    <style>
        @page {
            size: A4;
            margin: 14mm 12mm;
        }

        body {
            color: #161616;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            line-height: 1.4;
        }

        h1, h2, p {
            margin: 0 0 10px;
        }

        h1 {
            font-size: 20px;
            text-transform: uppercase;
        }

        h2 {
            margin-top: 20px;
            font-size: 14px;
            text-transform: uppercase;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }

        th, td {
            border: 1px solid #cfcfcf;
            padding: 8px;
            text-align: left;
        }

        th {
            background: #f0f0f0;
            font-size: 10px;
            text-transform: uppercase;
        }

        .empty {
            color: #686868;
            font-style: italic;
        }
    </style>
</head>
<body>
    <h1>Relacao de Clientes Ativos</h1>
    <p>Emitido em {{ $emitido_em->format('d/m/Y H:i') }}</p>

    @if ($mostrar_postos)
        <h2>Postos ativos</h2>
        @if ($postos === [])
            <p class="empty">Nenhum posto ativo encontrado.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>CNPJ</th>
                        <th>Cidade</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($postos as $posto)
                        <tr>
                            <td>{{ $posto['nome'] }}</td>
                            <td>{{ $posto['cnpj'] }}</td>
                            <td>{{ $posto['cidade'] }}</td>
                            <td>{{ $posto['estado'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    @if ($mostrar_transportadoras)
        <h2>Transportadoras ativas</h2>
        @if ($transportadoras === [])
            <p class="empty">Nenhuma transportadora ativa encontrada.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>CNPJ</th>
                        <th>Cidade</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transportadoras as $transportadora)
                        <tr>
                            <td>{{ $transportadora['nome'] }}</td>
                            <td>{{ $transportadora['cnpj'] }}</td>
                            <td>{{ $transportadora['cidade'] }}</td>
                            <td>{{ $transportadora['estado'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif
</body>
</html>
