@if (($node['component'] ?? null) === 'section')
    @include('reports.partials.section', ['section' => $node, 'hideEmpty' => $hideEmpty])
@elseif (($node['component'] ?? null) === 'table')
    @include('reports.partials.table', ['table' => $node, 'hideEmpty' => $hideEmpty])
@elseif (($node['component'] ?? null) === 'list')
    @include('reports.partials.list', ['list' => $node, 'hideEmpty' => $hideEmpty])
@elseif (($node['component'] ?? null) === 'field' || (($node['component'] ?? null) === 'empty' && ! $hideEmpty))
    @include('reports.partials.field', ['field' => $node])
@endif
