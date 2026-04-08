<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>{{ $layout['title'] ?? 'Documento dinâmico' }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #1f2937;
            font-size: 12px;
            line-height: 1.5;
            margin: 24px;
        }

        h1 {
            font-size: 20px;
            margin-bottom: 4px;
        }

        h2 {
            font-size: 14px;
            margin-top: 24px;
            margin-bottom: 8px;
        }

        .subtitle,
        .meta {
            color: #6b7280;
        }

        pre {
            white-space: pre-wrap;
            word-break: break-word;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            padding: 12px;
        }
    </style>
</head>
<body>
    <h1>{{ $layout['title'] ?? 'Documento dinâmico' }}</h1>

    @if (! empty($layout['subtitle']))
        <div class="subtitle">{{ $layout['subtitle'] }}</div>
    @endif

    <div class="meta">Gerado em {{ $layout['generated_at'] ?? now()->format('d/m/Y H:i:s') }}</div>

    <h2>Estrutura normalizada</h2>
    <pre>{{ json_encode($layout['document'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
</body>
</html>
