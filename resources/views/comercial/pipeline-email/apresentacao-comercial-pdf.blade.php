<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Apresentacao Comercial</title>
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

        .page-break {
            page-break-before: always;
        }

        h1, h2, h3, p, ul {
            margin: 0 0 10px;
        }

        h1 {
            font-size: 22px;
            text-transform: uppercase;
        }

        h2 {
            margin-top: 22px;
            font-size: 15px;
            text-transform: uppercase;
        }

        h3 {
            margin-top: 18px;
            font-size: 13px;
        }

        .muted {
            color: #666666;
        }

        .shell {
            border: 1px solid #d9d9d9;
            padding: 14px;
            background: #f8f8f8;
        }

        ul {
            padding-left: 18px;
        }
    </style>
</head>
<body>
    <h1>Apresentacao Comercial</h1>
    <p class="muted">Arquivo de referencia utilizado pelo backend: {{ $apresentacao_base_filename }}</p>
    <p>Emitido em {{ $emitido_em->format('d/m/Y H:i') }}</p>

    <div class="shell">
        <p><strong>Cliente:</strong> {{ $pipeline->pessoa?->juridica?->nome_fantasia ?: $pipeline->pessoa?->nome }}</p>
        <p><strong>Pipeline:</strong> {{ $pipeline->uuid }}</p>
        <p><strong>Tipo:</strong> {{ $pipeline->pessoa?->transportadora ? 'Transportadora' : 'Posto' }}</p>
        <p><strong>Contato:</strong> {{ $pipeline->nome_contato ?: '-' }}</p>
    </div>

    <div class="page-break"></div>

    <h2>Proposta Comercial</h2>
    <p>Conforme conversamos anteriormente, seguem as informacoes dos beneficios de ser um associado da Aproms.</p>

    @foreach ($proposta_blocos as $bloco)
        <h3>{{ $bloco['titulo'] }}</h3>
        <ul>
            @foreach ($bloco['linhas'] as $linha)
                <li>{{ $linha }}</li>
            @endforeach
        </ul>
        <p>{{ $bloco['observacao'] }}</p>
    @endforeach
</body>
</html>
