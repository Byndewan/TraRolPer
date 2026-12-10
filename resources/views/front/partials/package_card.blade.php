{{-- Kartu paket. Param: $item (Package; relasi destination, tours, package_itinerary sebaiknya sudah di-load) --}}
@php
    $rating = $item->total_rating > 0 ? round($item->total_score / $item->total_rating, 1) : 0;
    $days = $item->relationLoaded('package_itinerary') ? $item->package_itinerary->count() : null;
    $tourCount = $item->relationLoaded('tours') ? $item->tours->count() : null;
    $discount = ($item->old_price && $item->old_price > $item->price) ? round((1 - $item->price / $item->old_price) * 100) : 0;
@endphp
<article class="pkg-card">
    <div class="pkg-media">
        <img src="{{ asset('uploads/' . $item->featured_photo) }}" alt="{{ $item->name }}" loading="lazy">
        @if ($item->destination)
            <span class="chip chip-white"><i class="fas fa-map-marker-alt text-accent"></i>{{ $item->destination->name }}</span>
        @endif
        @if ($discount > 0)
            <span class="chip discount">{{ __('Hemat :p%', ['p' => $discount]) }}</span>
        @endif
        <a href="{{ route('wishlist', $item->id) }}" class="wish-btn" aria-label="{{ __('Simpan ke wishlist') }}" title="{{ __('Simpan ke wishlist') }}"><i class="far fa-heart"></i></a>
    </div>
    <div class="pkg-body">
        <div class="d-flex align-items-center justify-content-between gap-2">
            @if ($rating > 0)
                <span class="rating-inline"><i class="fas fa-star" style="color:var(--ts-star)"></i><b>{{ number_format($rating, 1) }}</b>({{ $item->total_rating }})</span>
            @else
                <span class="rating-inline">{{ __('Belum ada ulasan') }}</span>
            @endif
        </div>
        <h3 class="pkg-title"><a href="{{ route('package', $item->slug) }}">{{ $item->name }}</a></h3>
        <div class="pkg-meta">
            @if ($days)
                <span><i class="far fa-clock"></i>{{ trans_choice(':n hari|:n hari', $days, ['n' => $days]) }}</span>
            @endif
            @if ($tourCount !== null)
                <span><i class="far fa-calendar-alt"></i>{{ __(':n jadwal', ['n' => $tourCount]) }}</span>
            @endif
            @if ($item->max_person)
                <span><i class="fas fa-user-friends"></i>{{ __('Maks :n orang', ['n' => $item->max_person]) }}</span>
            @endif
        </div>
        <div class="pkg-foot">
            <div>
                <div class="price-from">{{ __('Mulai dari') }}</div>
                <div class="price">Rp{{ number_format($item->price, 0, ',', '.') }}<small> / {{ __('orang') }}</small></div>
                @if ($discount > 0)
                    <div class="price-old">Rp{{ number_format($item->old_price, 0, ',', '.') }}</div>
                @endif
            </div>
            <span class="btn btn-soft btn-icon btn-sm" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
        </div>
    </div>
</article>
