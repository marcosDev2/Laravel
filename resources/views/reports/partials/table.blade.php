<section class="table-block" data-depth="{{ $table['depth'] ?? 0 }}">
    @if (($table['label'] ?? '') !== '' || (($table['meta']['fallback'] ?? false) === true))
        <h2 class="table-title">
            {{ $table['label'] ?? 'Tabela' }}
            @if (($table['meta']['fallback'] ?? false) === true)
                <span class="fallback-note">Fallback</span>
            @endif
        </h2>
    @endif

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    @foreach (($table['headers'] ?? []) as $header)
                        <th>{{ $header['label'] ?? $header['key'] ?? 'Coluna' }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse (($table['rows'] ?? []) as $row)
                    <tr>
                        @foreach (($row['cells'] ?? []) as $cell)
                            <td class="{{ ($cell['component'] ?? 'field') === 'empty' ? 'table-empty' : '' }}">
                                {{ $cell['value'] ?? '' }}
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ max(count($table['headers'] ?? []), 1) }}" class="table-empty">
                            Nenhum dado disponível.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
