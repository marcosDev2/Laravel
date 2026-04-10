<section class="list-block" data-depth="{{ $list['depth'] ?? 0 }}">
    @if (($list['label'] ?? '') !== '' || (($list['meta']['fallback'] ?? false) === true))
        <h2 class="list-title">
            {{ $list['label'] ?? 'Lista' }}
            @if (($list['meta']['fallback'] ?? false) === true)
                <span class="fallback-note">Fallback</span>
            @endif
        </h2>
    @endif

    @if (($list['meta']['presentation'] ?? 'structured') === 'badges')
        <div class="list-badges">
            @foreach (($list['items'] ?? []) as $item)
                <span class="list-badge">{{ $item['value'] ?? '' }}</span>
            @endforeach
        </div>
    @else
        <ul class="list-items list-items--{{ $list['meta']['presentation'] ?? 'structured' }}">
            @foreach (($list['items'] ?? []) as $item)
                <li class="list-item">
                    @if (in_array(($item['component'] ?? null), ['field', 'empty'], true))
                        <div class="list-item-simple {{ ($item['component'] ?? 'field') === 'empty' ? 'empty' : '' }}">
                            @if (($item['display_label'] ?? false) === true)
                                <span class="list-item-label">{{ $item['label'] ?? 'Item' }}</span>
                            @endif
                            <span class="list-item-value">{{ $item['value'] ?? '' }}</span>
                        </div>
                    @else
                        <div class="list-item-complex">
                            @include('reports.partials.node', [
                                'node' => ($item['display_label'] ?? false) === true
                                    ? $item
                                    : array_merge($item, ['label' => '']),
                                'hideEmpty' => $hideEmpty,
                            ])
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
