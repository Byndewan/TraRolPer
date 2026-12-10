{{-- Kartu destinasi. Param: $destination, $wide (opsional) --}}
<a href="{{ route('destination', $destination->slug) }}" class="dest-card {{ !empty($wide) ? 'is-wide' : '' }}">
    <img src="{{ asset('uploads/' . $destination->featured_photo) }}" alt="{{ $destination->name }}" loading="lazy">
    <div class="dest-info">
        <h3>{{ $destination->name }}</h3>
        @if ($destination->country)
            <div class="dest-sub"><i class="fas fa-map-marker-alt"></i>{{ $destination->country }}</div>
        @endif
    </div>
    <span class="dest-go" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
</a>
