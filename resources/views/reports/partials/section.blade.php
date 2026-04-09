<section class="section-block" data-depth="{{ $section['depth'] ?? 0 }}">
    @if (($section['label'] ?? '') !== '' && ($section['depth'] ?? 0) > 0)
        <h2 class="section-title" data-depth="{{ $section['depth'] ?? 0 }}">{{ $section['label'] }}</h2>
    @endif

    <div class="section-children">
        @foreach (($section['children'] ?? []) as $node)
            @include('reports.partials.node', ['node' => $node, 'hideEmpty' => $hideEmpty])
        @endforeach
    </div>
</section>
