@extends('user.layout.panel')

@section('title', __('Ulasan Saya'))

@section('panel_content')
    <div class="panel-title">
        <div>
            <h1>{{ __('Ulasan Saya') }}</h1>
            <p>{{ __('Ulasan yang pernah Anda tulis untuk paket perjalanan.') }}</p>
        </div>
    </div>

    @forelse ($reviews as $item)
        <article class="review-card">
            @if ($item->package)
                <a href="{{ route('package', $item->package->slug) }}" class="rc-thumb">
                    <img src="{{ asset('uploads/' . $item->package->featured_photo) }}" alt="{{ $item->package->name }}" loading="lazy">
                </a>
            @endif
            <div class="min-w-0 flex-grow-1">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-1">
                    <div class="min-w-0">
                        @if ($item->package)
                            <a href="{{ route('package', $item->package->slug) }}" class="fw-bold text-ink">{{ $item->package->name }}</a>
                        @else
                            <span class="fw-bold text-ink">{{ __('Paket tidak ditemukan') }}</span>
                        @endif
                        <div class="d-flex align-items-center gap-2 mt-1">
                            @include('front.partials.stars', ['rating' => $item->rating])
                            <span class="xsmall text-muted">{{ $item->created_at?->translatedFormat('d M Y') }}</span>
                        </div>
                    </div>
                    @if ($item->status === \App\Models\Review::PENDING)
                        <span class="status-pill status-warning align-self-start">{{ __('Menunggu persetujuan') }}</span>
                    @else
                        <span class="status-pill status-success align-self-start">{{ __('Dipublikasikan') }}</span>
                    @endif
                </div>
                <p class="mb-0 mt-2">{!! nl2br(e($item->comment)) !!}</p>
                @if ($item->admin_reply)
                    <div class="review-reply mt-3">
                        <b><i class="fas fa-reply me-1"></i>{{ __('Balasan TripSummit') }}</b>
                        <div>{!! nl2br(e($item->admin_reply)) !!}</div>
                    </div>
                @endif
            </div>
        </article>
    @empty
        <div class="card">
            <div class="card-body">
                @include('front.partials.empty', [
                    'icon' => 'far fa-star',
                    'title' => __('Belum ada ulasan'),
                    'text' => __('Setelah perjalanan selesai, bagikan pengalaman Anda di halaman paket.'),
                    'actionUrl' => route('user_booking'),
                    'actionLabel' => __('Lihat Booking'),
                ])
            </div>
        </div>
    @endforelse

    <div class="mt-3">{{ $reviews->appends(request()->query())->links() }}</div>
@endsection
