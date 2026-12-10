{{-- Empty state. Param: $icon, $title, $text (opsional), $actionUrl + $actionLabel (opsional) --}}
<div class="empty-state">
    <div class="es-icon"><i class="{{ $icon ?? 'fas fa-compass' }}"></i></div>
    <h3>{{ $title }}</h3>
    @if (!empty($text))
        <p>{{ $text }}</p>
    @endif
    @if (!empty($actionUrl))
        <a href="{{ $actionUrl }}" class="btn btn-primary">{{ $actionLabel }}</a>
    @endif
</div>
