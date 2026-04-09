<section class="list-block" data-depth="{{ $list['depth'] ?? 0 }}">
    <h2 class="list-title">
        {{ $list['label'] ?? 'Lista' }}
        @if (($list['meta']['fallback'] ?? false) === true)
            <span class="fallback-note">Fallback</span>
        @endif
    </h2>

    <ul class="list-items">
        @foreach (($list['items'] ?? []) as $item)
            <li class="list-item">
                @include('reports.partials.node', ['node' => $item, 'hideEmpty' => $hideEmpty])
            </li>
        @endforeach
    </ul>
</section>
