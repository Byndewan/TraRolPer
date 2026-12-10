@extends('user.layout.panel')

@section('title', __('Wishlist'))

@section('panel_content')
    <div class="panel-title">
        <div>
            <h1>{{ __('Wishlist') }}</h1>
            <p>{{ __('Paket yang Anda simpan untuk nanti.') }}</p>
        </div>
    </div>

    @if ($wishlists->isEmpty())
        <div class="card">
            <div class="card-body">
                @include('front.partials.empty', [
                    'icon' => 'far fa-heart',
                    'title' => __('Wishlist masih kosong'),
                    'text' => __('Tekan ikon hati pada paket untuk menyimpannya di sini.'),
                    'actionUrl' => route('packages'),
                    'actionLabel' => __('Jelajahi Paket'),
                ])
            </div>
        </div>
    @else
        <div class="row g-4">
            @foreach ($wishlists as $item)
                @continue(!$item->package)
                @php $pkg = $item->package; @endphp
                <div class="col-sm-6 col-xl-4">
                    <article class="pkg-card">
                        <div class="pkg-media">
                            <img src="{{ asset('uploads/' . $pkg->featured_photo) }}" alt="{{ $pkg->name }}" loading="lazy">
                            <a href="{{ route('user_wishlist_delete', $item->id) }}" class="wish-btn is-active" data-confirm="{{ __('Hapus paket ini dari wishlist?') }}"
                                aria-label="{{ __('Hapus dari wishlist') }}" title="{{ __('Hapus dari wishlist') }}"><i class="fas fa-heart"></i></a>
                        </div>
                        <div class="pkg-body">
                            <h3 class="pkg-title"><a href="{{ route('package', $pkg->slug) }}">{{ $pkg->name }}</a></h3>
                            <div class="pkg-foot">
                                <div>
                                    <div class="price-from">{{ __('Mulai dari') }}</div>
                                    <div class="price">Rp{{ number_format($pkg->price, 0, ',', '.') }}<small> / {{ __('orang') }}</small></div>
                                </div>
                                <span class="btn btn-soft btn-icon btn-sm" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $wishlists->appends(request()->query())->links() }}</div>
    @endif
@endsection
