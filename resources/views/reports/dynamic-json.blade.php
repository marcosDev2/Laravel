<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $document['title'] ?? 'Documento dinâmico' }}</title>
    <style>
        :root {
            --ink: #111111;
            --muted: #5f5f5f;
            --line: #222222;
            --line-soft: #c9c9c9;
            --panel: #f6f6f6;
            --panel-strong: #ececec;
            --empty: #7a7a7a;
        }

        * {
            box-sizing: border-box;
        }

        @page {
            size: A4;
            margin: 12mm 10mm 22mm;
        }

        body {
            margin: 0;
            color: var(--ink);
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            line-height: 1.38;
            background: #ffffff;
        }

        .document-shell {
            width: 100%;
            padding-bottom: 62px;
        }

        .document-letterhead {
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--line);
        }

        .brand-row {
            display: table;
            width: 100%;
        }

        .brand-logo-cell,
        .brand-copy-cell {
            display: table-cell;
            vertical-align: top;
        }

        .brand-logo-cell {
            width: 118px;
            padding-right: 10px;
        }

        .brand-logo {
            max-width: 108px;
            max-height: 48px;
            display: block;
        }

        .brand-copy {
            text-align: center;
        }

        .brand-name {
            font-size: 15px;
            font-weight: 700;
            line-height: 1.05;
            text-transform: uppercase;
        }

        .brand-subname {
            font-size: 15px;
            font-weight: 700;
            line-height: 1.05;
            text-transform: uppercase;
        }

        .brand-registration,
        .brand-address {
            margin-top: 2px;
            font-size: 10px;
            font-style: italic;
        }

        .document-summary {
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--line);
        }

        .document-kicker {
            margin-bottom: 4px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .document-title {
            margin: 0;
            font-size: 15px;
            line-height: 1.1;
            text-transform: uppercase;
        }

        .document-subtitle {
            margin-top: 4px;
            color: var(--muted);
            font-size: 10px;
        }

        .document-issued-at {
            margin-top: 6px;
            font-size: 10px;
            font-weight: 700;
        }

        .document-meta-list {
            display: flex;
            flex-wrap: wrap;
            gap: 4px 12px;
            margin-top: 6px;
        }

        .document-meta-item {
            font-size: 10px;
            font-weight: 700;
        }

        .document-meta-item strong {
            margin-right: 4px;
        }

        .document-content {
            display: block;
        }

        .section-block,
        .table-block,
        .list-block,
        .details-block,
        .field-grid {
            margin-bottom: 10px;
        }

        .section-block,
        .details-block,
        .list-block,
        .table-block {
            page-break-inside: auto;
        }

        .section-block {
            padding-top: 8px;
            border-top: 1px solid var(--line);
        }

        .section-block[data-depth="0"] {
            padding-top: 0;
            border-top: 0;
        }

        .section-block--summary {
            padding-top: 6px;
        }

        .section-block--nested-light,
        .section-block[data-depth="3"],
        .section-block[data-depth="4"],
        .section-block[data-depth="5"],
        .section-block[data-depth="6"] {
            padding-left: 10px;
            border-left: 1px solid var(--line-soft);
            border-top: 0;
        }

        .section-block--page-break {
            break-before: page;
            page-break-before: always;
        }

        .section-title,
        .details-title,
        .table-title,
        .list-title {
            margin: 0 0 6px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .section-title[data-depth="1"] {
            font-size: 12px;
        }

        .section-title[data-depth="2"] {
            font-size: 11px;
        }

        .section-summary,
        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 4px 12px;
        }

        .detail-item {
            min-width: 0;
            padding: 4px 0;
            border-bottom: 1px solid var(--line-soft);
        }

        .details-block--totals .details-grid {
            display: block;
        }

        .details-block--totals .detail-item {
            width: 100%;
        }

        .detail-item.empty .detail-value {
            color: var(--empty);
            font-style: italic;
        }

        .detail-label {
            margin-bottom: 2px;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .detail-value {
            word-break: break-word;
        }

        .field-grid {
            display: table;
            width: 100%;
            border-collapse: collapse;
        }

        .field-row {
            display: table-row;
        }

        .field-label,
        .field-value {
            display: table-cell;
            padding: 5px 6px;
            vertical-align: top;
            border-top: 1px solid var(--line-soft);
        }

        .field-label {
            width: 28%;
            font-weight: 700;
            text-transform: uppercase;
        }

        .field-row.empty .field-value {
            color: var(--empty);
            font-style: italic;
        }

        .table-wrapper {
            overflow: hidden;
            border-top: 1px solid var(--line);
            border-bottom: 1px solid var(--line);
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
            padding: 5px 6px;
            text-align: left;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            background: var(--panel);
            border-bottom: 1px solid var(--line);
        }

        td {
            padding: 4px 6px;
            border-bottom: 1px solid #dddddd;
            vertical-align: top;
            word-break: break-word;
        }

        tbody tr:nth-child(even) td {
            background: #fbfbfb;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        .table-empty {
            color: var(--empty);
            font-style: italic;
        }

        .list-items {
            margin: 0;
            padding-left: 16px;
        }

        .list-items--structured,
        .list-items--mixed {
            margin: 0;
            padding-left: 0;
            list-style: none;
        }

        .list-items--mixed {
            padding-left: 0;
        }

        .list-items--grouped-records {
            margin: 0;
            padding-left: 0;
            list-style: none;
        }

        .list-items--grouped-records > .list-item {
            margin-bottom: 12px;
            page-break-inside: avoid;
        }

        .list-items--grouped-records > .list-item:last-child {
            margin-bottom: 0;
        }

        .list-items--grouped-records > .list-item > .list-item-complex {
            margin-top: 0;
        }

        .list-items--mixed {
            padding-left: 18px;
        }

        .list-item {
            margin-bottom: 5px;
        }

        .list-item > .field-grid,
        .list-item > .section-block,
        .list-item > .details-block,
        .list-item > .table-block,
        .list-item > .list-block {
            margin-top: 4px;
        }

        .list-item-simple.empty .list-item-value {
            color: var(--empty);
            font-style: italic;
        }

        .list-item-label {
            margin-right: 6px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .list-item-value {
            word-break: break-word;
        }

        .list-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .list-badge {
            display: inline-block;
            padding: 3px 8px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: var(--panel-strong);
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .fallback-note {
            display: inline-block;
            margin-left: 6px;
            padding: 1px 7px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: var(--panel-strong);
            font-size: 8px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .document-footer {
            position: fixed;
            right: 0;
            bottom: 0;
            left: 0;
            padding-top: 6px;
            border-top: 1px solid var(--line);
            background: #ffffff;
        }

        .document-footer-table {
            display: table;
            width: 100%;
        }

        .document-footer-cell {
            display: table-cell;
            vertical-align: middle;
        }

        .document-footer-cell--logo {
            width: 88px;
        }

        .document-footer-cell--center {
            text-align: center;
            font-size: 9px;
        }

        .document-footer-cell--right {
            width: 86px;
            text-align: right;
            font-size: 9px;
            font-style: italic;
        }

        .document-footer-logo {
            max-width: 70px;
            max-height: 24px;
            display: inline-block;
        }

        .document-footer-contact {
            font-weight: 700;
        }

        .document-footer-meta {
            margin-top: 2px;
            color: var(--muted);
        }

        @media print {
            .section-summary,
            .details-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
    </style>
</head>
<body>
    @php
        $hideEmpty = (bool) ($document['meta']['hide_empty'] ?? false);
        $generatedAt = $document['generated_at'] ?? now()->format('d/m/Y H:i:s');
        $valueFormatter = app(\App\Services\Reports\ValueFormatter::class);
        $logoPath = base_path('temp/logoAproms.png');
        $logoDataUri = null;

        if (is_file($logoPath)) {
            $logoBinary = file_get_contents($logoPath);

            if ($logoBinary !== false) {
                $logoDataUri = 'data:image/png;base64,'.base64_encode($logoBinary);
            }
        }

        $brandName = 'APROMS ASSOCIAÇÃO DOS POSTOS DE COMBUSTÍVEIS';
        $brandSubname = 'RODOVIÁRIOS DE MATO GROSSO DO SUL';
        $brandRegistration = 'CNPJ: 04.369.329/0001-85';
        $brandAddress = 'Rua Doutor Nelson de Araújo, 340, 1º andar - CEP 79804-040 - Jardim América - Dourados, MS';
        $brandFooterContact = 'atendimento@aproms.com.br';
        $brandFooterPhones = '(67) 3244-9876  ·  (67) 3242-9874  ·  0800 770 7029';
        $header = is_array($document['header'] ?? null) ? $document['header'] : [];
        $documentKicker = trim((string) (data_get($header, 'report_type')
            ?? data_get($header, 'type')
            ?? 'Relatório PDF'));
        $headerHighlights = [];
        $highlightCandidates = [
            'Tipo' => data_get($header, 'report.type'),
            'Produto' => data_get($header, 'report.product'),
            'Número' => data_get($header, 'report.number'),
            'Empresa' => data_get($header, 'company.name'),
            'CNPJ' => data_get($header, 'company.document'),
            'Emissão' => data_get($header, 'report.issue_date') ?? data_get($header, 'issue_date'),
            'Vencimento' => data_get($header, 'report.due_date') ?? data_get($header, 'due_date'),
            'Banco' => data_get($header, 'bank.name'),
            'Agência' => data_get($header, 'bank.agency'),
            'Conta' => data_get($header, 'bank.account'),
        ];

        foreach ($highlightCandidates as $label => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $headerHighlights[] = [
                'label' => $label,
                'value' => $valueFormatter->format($value, (string) \Illuminate\Support\Str::snake($label)),
            ];
        }
    @endphp

    <div class="document-shell">
        <header class="document-letterhead">
            <div class="brand-row">
                <div class="brand-logo-cell">
                    @if ($logoDataUri !== null)
                        <img class="brand-logo" src="{{ $logoDataUri }}" alt="Logo APROMS">
                    @endif
                </div>

                <div class="brand-copy-cell">
                    <div class="brand-copy">
                        <div class="brand-name">{{ $brandName }}</div>
                        <div class="brand-subname">{{ $brandSubname }}</div>
                        <div class="brand-registration">{{ $brandRegistration }}</div>
                        <div class="brand-address">{{ $brandAddress }}</div>
                    </div>
                </div>
            </div>
        </header>

        <section class="document-summary">
            <div class="document-kicker">{{ $documentKicker }}</div>
            <h1 class="document-title">{{ $document['title'] ?? 'Documento dinâmico' }}</h1>

            @if (! empty($document['subtitle']))
                <div class="document-subtitle">{{ $document['subtitle'] }}</div>
            @endif

            <div class="document-issued-at">Emitido em {{ $generatedAt }}</div>

            @if ($headerHighlights !== [])
                <div class="document-meta-list">
                    @foreach ($headerHighlights as $item)
                        <div class="document-meta-item">
                            <strong>{{ $item['label'] }}:</strong>{{ $item['value'] }}
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <main class="document-content">
            @if (($document['meta']['root_component'] ?? null) === 'section' && ! empty($document['document']['summary_fields'] ?? []))
                <section class="section-block section-block--summary" data-depth="0">
                    <div class="section-summary">
                        @foreach (($document['document']['summary_fields'] ?? []) as $field)
                            <div class="detail-item {{ ($field['component'] ?? 'field') === 'empty' ? 'empty' : '' }}">
                                <div class="detail-label">{{ $field['label'] ?? 'Campo' }}</div>
                                <div class="detail-value">{{ $field['value'] ?? '' }}</div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @foreach (($document['blocks'] ?? []) as $node)
                @include('reports.partials.node', ['node' => $node, 'hideEmpty' => $hideEmpty])
            @endforeach
        </main>
    </div>

    <footer class="document-footer">
        <div class="document-footer-table">
            <div class="document-footer-cell document-footer-cell--logo">
                @if ($logoDataUri !== null)
                    <img class="document-footer-logo" src="{{ $logoDataUri }}" alt="Logo APROMS">
                @endif
            </div>

            <div class="document-footer-cell document-footer-cell--center">
                <div class="document-footer-contact">{{ $brandFooterContact }}</div>
                <div class="document-footer-meta">{{ $brandFooterPhones }}</div>
            </div>

            <div class="document-footer-cell document-footer-cell--right">
                Emitido em {{ $generatedAt }}
            </div>
        </div>
    </footer>
</body>
</html>
