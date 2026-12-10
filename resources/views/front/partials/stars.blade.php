{{-- Bintang rating. Param: $rating (0–5, boleh desimal) --}}
<span class="stars" aria-label="{{ __('Rating :n dari 5', ['n' => round($rating, 1)]) }}" role="img">
    @for ($i = 1; $i <= 5; $i++)
        @if ($i <= $rating)
            <i class="fas fa-star"></i>
        @elseif ($i - 0.5 <= $rating)
            <i class="fas fa-star-half-alt"></i>
        @else
            <i class="far fa-star"></i>
        @endif
    @endfor
</span>
