<section
    class="section-block section-block--{{ $section['meta']['presentation'] ?? 'default' }} {{ ($section['meta']['page_break_before'] ?? false) === true ? 'section-block--page-break' : '' }}"
    data-depth="{{ $section['depth'] ?? 0 }}"
>
    @if (($section['label'] ?? '') !== '' && ($section['depth'] ?? 0) > 0)
        <h2 class="section-title" data-depth="{{ $section['depth'] ?? 0 }}">{{ $section['label'] }}</h2>
    @endif

    @if (! empty($section['summary_fields']))
        <div class="section-summary">
            @foreach (($section['summary_fields'] ?? []) as $field)
                <div class="detail-item {{ ($field['component'] ?? 'field') === 'empty' ? 'empty' : '' }}">
                    <div class="detail-label">{{ $field['label'] ?? 'Campo' }}</div>
                    <div class="detail-value">{{ $field['value'] ?? '' }}</div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="section-children">
        @foreach (($section['children'] ?? []) as $node)
            @include('reports.partials.node', ['node' => $node, 'hideEmpty' => $hideEmpty])
        @endforeach
    </div>
</section>
