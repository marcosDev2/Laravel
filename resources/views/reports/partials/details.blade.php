<section class="details-block" data-depth="{{ $details['depth'] ?? 0 }}">
    @if (($details['label'] ?? '') !== '')
        <h2 class="details-title">{{ $details['label'] }}</h2>
    @endif

    <div class="details-grid">
        @foreach (($details['fields'] ?? []) as $field)
            <div class="detail-item {{ ($field['component'] ?? 'field') === 'empty' ? 'empty' : '' }}">
                <div class="detail-label">{{ $field['label'] ?? 'Campo' }}</div>
                <div class="detail-value">{{ $field['value'] ?? '' }}</div>
            </div>
        @endforeach
    </div>
</section>
