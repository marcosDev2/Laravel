<div class="field-grid">
    <div class="field-row {{ ($field['component'] ?? 'field') === 'empty' ? 'empty' : '' }}">
        <div class="field-label">{{ $field['label'] ?? 'Campo' }}</div>
        <div class="field-value">{{ $field['value'] ?? '' }}</div>
    </div>
</div>
