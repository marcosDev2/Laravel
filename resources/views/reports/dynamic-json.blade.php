<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $document['title'] ?? 'Documento dinâmico' }}</title>
    <style>
        :root {
            --text: #1f2937;
            --muted: #6b7280;
            --line: #d1d5db;
            --panel: #f8fafc;
            --panel-strong: #eef2ff;
            --accent: #1d4ed8;
            --accent-soft: #dbeafe;
            --warning: #fef3c7;
            --empty: #9ca3af;
        }

        * {
            box-sizing: border-box;
        }

        @page {
            size: A4;
            margin: 14mm;
        }

        body {
            margin: 0;
            color: var(--text);
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            line-height: 1.5;
            background: #ffffff;
        }

        .document-shell {
            width: 100%;
        }

        .document-header {
            margin-bottom: 18px;
            padding-bottom: 14px;
            border-bottom: 2px solid var(--accent);
        }

        .document-title {
            margin: 0;
            font-size: 22px;
            line-height: 1.2;
            color: var(--accent);
        }

        .document-subtitle {
            margin-top: 6px;
            color: var(--muted);
            font-size: 12px;
        }

        .document-meta {
            margin-top: 8px;
            color: var(--muted);
            font-size: 10px;
        }

        .document-content {
            display: block;
        }

        .section-block,
        .table-block,
        .list-block {
            margin-bottom: 16px;
            page-break-inside: avoid;
        }

        .section-block {
            padding: 12px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--panel);
        }

        .section-block[data-depth="0"] {
            padding: 0;
            border: 0;
            background: transparent;
        }

        .section-title,
        .table-title,
        .list-title {
            margin: 0 0 10px;
            color: var(--accent);
            font-weight: 700;
        }

        .section-title[data-depth="1"] {
            font-size: 16px;
        }

        .section-title[data-depth="2"],
        .table-title,
        .list-title {
            font-size: 13px;
        }

        .section-title[data-depth="3"],
        .section-title[data-depth="4"] {
            font-size: 12px;
        }

        .section-children {
            display: block;
        }

        .field-grid {
            display: table;
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 6px;
        }

        .field-row {
            display: table-row;
        }

        .field-label,
        .field-value {
            display: table-cell;
            vertical-align: top;
            padding: 8px 10px;
            border-top: 1px solid var(--line);
            border-bottom: 1px solid var(--line);
            background: #ffffff;
        }

        .field-label {
            width: 28%;
            color: var(--accent);
            font-weight: 700;
            border-left: 3px solid var(--accent);
            border-radius: 6px 0 0 6px;
        }

        .field-value {
            border-right: 1px solid var(--line);
            border-radius: 0 6px 6px 0;
            word-break: break-word;
        }

        .field-row.empty .field-value {
            color: var(--empty);
            font-style: italic;
        }

        .table-wrapper {
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #ffffff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            display: table-header-group;
        }

        th {
            padding: 10px;
            text-align: left;
            font-size: 10px;
            color: var(--accent);
            background: var(--accent-soft);
            border-bottom: 1px solid var(--line);
        }

        td {
            padding: 9px 10px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
            word-break: break-word;
        }

        tbody tr:nth-child(even) td {
            background: #fafafa;
        }

        .table-empty {
            color: var(--empty);
            font-style: italic;
        }

        .list-items {
            margin: 0;
            padding-left: 18px;
        }

        .list-item {
            margin-bottom: 8px;
        }

        .list-item > .field-grid,
        .list-item > .section-block,
        .list-item > .table-block,
        .list-item > .list-block {
            margin-top: 6px;
        }

        .fallback-note {
            display: inline-block;
            margin-left: 8px;
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--warning);
            color: #92400e;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .02em;
        }
    </style>
</head>
<body>
    @php($hideEmpty = (bool) ($document['meta']['hide_empty'] ?? false))

    <div class="document-shell">
        <header class="document-header">
            <h1 class="document-title">{{ $document['title'] ?? 'Documento dinâmico' }}</h1>

            @if (!empty($document['subtitle']))
                <div class="document-subtitle">{{ $document['subtitle'] }}</div>
            @endif

            <div class="document-meta">
                Gerado em {{ $document['generated_at'] ?? now()->format('d/m/Y H:i:s') }}
            </div>
        </header>

        <main class="document-content">
            @foreach (($document['blocks'] ?? []) as $node)
                @include('reports.partials.node', ['node' => $node, 'hideEmpty' => $hideEmpty])
            @endforeach
        </main>
    </div>
</body>
</html>
