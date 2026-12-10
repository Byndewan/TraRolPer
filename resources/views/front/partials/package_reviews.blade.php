{{-- Ulasan (hanya yang sudah disetujui) + balasan admin + form ulasan --}}
@php $avg = $package->total_rating > 0 ? $package->averageRating() : 0; @endphp
<h2><span class="h-icon"><i class="far fa-star"></i></span>{{ __('Ulasan') }} <span class="text-muted fw-semibold">({{ $reviews->count() }})</span></h2>

@if ($package->total_rating > 0)
    <div class="review-summary">
        <div class="score">{{ number_format($avg, 1) }}</div>
        <div>
            @include('front.partials.stars', ['rating' => $avg])
            <div class="small text-muted mt-1">{{ __('Dari :n ulasan peserta terverifikasi', ['n' => $package->total_rating]) }}</div>
        </div>
    </div>
@endif

@forelse ($reviews as $item)
    <div class="review-item">
        @if ($item->user && $item->user->photo)
            <img src="{{ asset('uploads/' . $item->user->photo) }}" alt="" class="avatar">
        @else
            <span class="avatar">{{ mb_strtoupper(mb_substr($item->user->name ?? 'P', 0, 1)) }}</span>
        @endif
        <div class="min-w-0 flex-grow-1">
            <div class="review-head">
                <b>{{ $item->user->name ?? __('Pengguna') }}</b>
                @include('front.partials.stars', ['rating' => $item->rating])
                <span class="small text-muted">{{ $item->created_at->translatedFormat('d F Y') }}</span>
            </div>
            <div class="text-ink">{!! nl2br(e($item->comment)) !!}</div>
            @if ($item->admin_reply)
                <div class="review-reply">
                    <div class="small fw-bold text-ink mb-1"><i class="fas fa-reply me-1 text-primary"></i>{{ __('Balasan TripSummit') }}
                        @if ($item->replied_at)
                            <span class="text-muted fw-normal">· {{ $item->replied_at->translatedFormat('d F Y') }}</span>
                        @endif
                    </div>
                    <div>{!! nl2br(e($item->admin_reply)) !!}</div>
                </div>
            @endif
        </div>
    </div>
@empty
    <p class="text-muted mb-0"><i class="far fa-comment me-1"></i>{{ __('Belum ada ulasan untuk paket ini.') }}</p>
@endforelse

<hr class="divider">

<h3 class="h5 mb-3">{{ __('Tinggalkan Ulasan Anda') }}</h3>

@if (!Auth::guard('web')->check())
    <p class="mb-0"><a href="{{ route('login') }}" class="fw-semibold">{{ __('Masuk untuk memberi ulasan') }}</a></p>
@elseif ($my_review)
    @if ($my_review->status === \App\Models\Review::PENDING)
        <div class="alert alert-warning mb-0"><i class="far fa-clock"></i><span>{{ __('Ulasan Anda sedang menunggu persetujuan admin.') }}</span></div>
    @else
        <div class="alert alert-success mb-0"><i class="fas fa-check-circle"></i><span>{{ __('Terima kasih, Anda sudah memberikan ulasan.') }}</span></div>
    @endif
@elseif (!$can_review)
    <div class="alert alert-info mb-0"><i class="fas fa-info-circle"></i><span>{{ __('Ulasan bisa diberikan setelah Anda menyelesaikan pembayaran paket ini.') }}</span></div>
@else
    <form action="{{ route('review_submit') }}" method="post">
        @csrf
        <input type="hidden" name="package_id" value="{{ $package->id }}">
        <fieldset class="mb-3">
            <legend class="form-label">{{ __('Rating Anda') }}</legend>
            <div class="star-input">
                @for ($s = 5; $s >= 1; $s--)
                    <input type="radio" id="star{{ $s }}" name="rating" value="{{ $s }}" @checked((int) old('rating') === $s)>
                    <label for="star{{ $s }}" title="{{ $s }} {{ __('bintang') }}"><i class="fas fa-star"></i><span class="visually-hidden">{{ $s }} {{ __('bintang') }}</span></label>
                @endfor
            </div>
        </fieldset>
        <div class="mb-3">
            <label for="review-comment" class="form-label">{{ __('Ulasan') }}</label>
            <textarea class="form-control" id="review-comment" rows="4" name="comment" maxlength="2000" required
                placeholder="{{ __('Ceritakan pengalaman Anda') }}">{{ old('comment') }}</textarea>
        </div>
        <button type="submit" class="btn btn-primary"><i class="far fa-paper-plane"></i>{{ __('Kirim Ulasan') }}</button>
    </form>
@endif
