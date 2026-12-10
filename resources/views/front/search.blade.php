@extends('front.layout.master')

@section('title', $q ? __('Hasil pencarian ":q"', ['q' => $q]) : __('Cari'))
@section('meta_description', __('Cari paket wisata, destinasi, dan artikel di TripSummit.'))
@section('robots', 'noindex, follow')

@section('main_content')
    @include('front.partials.page_hero', [
        'title' => __('Pencarian'),
        'subtitle' => __('Temukan paket, destinasi, dan artikel dalam satu kotak pencarian.'),
        'crumbs' => [__('Beranda') => route('home'), __('Pencarian') => null],
        'compact' => true,
    ])

    <section class="section-sm">
        <div class="container">
            <form action="{{ route('search') }}" method="GET" class="search-panel mb-4" role="search">
                <label for="search-q" class="visually-hidden">{{ __('Kata kunci') }}</label>
                <div class="input-icon flex-grow-1">
                    <i class="fas fa-search"></i>
                    <input type="search" id="search-q" name="q" value="{{ $q }}" class="form-control form-control-lg" minlength="2"
                        placeholder="{{ __('Cari paket, destinasi, atau artikel...') }}" autofocus>
                </div>
                <button class="btn btn-primary btn-lg" type="submit">{{ __('Cari') }}</button>
            </form>

            @if (mb_strlen($q) < 2)
                <p class="text-muted"><i class="fas fa-info-circle me-1"></i>{{ __('Ketik minimal 2 huruf untuk mulai mencari.') }}</p>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <span class="small text-muted me-1 align-self-center">{{ __('Coba:') }}</span>
                    @foreach (['Bali', 'Lombok', 'Raja Ampat', 'Bromo', 'Labuan Bajo'] as $s)
                        <a href="{{ route('search', ['q' => $s]) }}" class="chip">{{ $s }}</a>
                    @endforeach
                </div>
            @elseif ($packages->isEmpty() && $destinations->isEmpty() && $posts->isEmpty())
                @include('front.partials.empty', [
                    'icon' => 'fas fa-search',
                    'title' => __('Tidak ada hasil untuk ":q"', ['q' => $q]),
                    'text' => __('Coba kata kunci lain, atau lihat semua paket kami.'),
                    'actionUrl' => route('packages'),
                    'actionLabel' => __('Lihat Semua Paket'),
                ])
            @else
                <p class="text-muted mb-4">
                    {{ __(':n hasil untuk', ['n' => $packages->count() + $destinations->count() + $posts->count()]) }}
                    <b class="text-ink">"{{ $q }}"</b>
                </p>

                @if ($packages->isNotEmpty())
                    <div class="section-head mb-3">
                        <h2 class="h4 mb-0"><span class="h-icon"><i class="fas fa-suitcase-rolling"></i></span>{{ __('Paket') }} <span class="text-muted fw-normal">({{ $packages->count() }})</span></h2>
                    </div>
                    <div class="row g-4 mb-5">
                        @foreach ($packages as $item)
                            <div class="col-sm-6 col-lg-4 col-xl-3">
                                @include('front.partials.package_card', ['item' => $item])
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($destinations->isNotEmpty())
                    <div class="section-head mb-3">
                        <h2 class="h4 mb-0"><span class="h-icon"><i class="fas fa-map-marked-alt"></i></span>{{ __('Destinasi') }} <span class="text-muted fw-normal">({{ $destinations->count() }})</span></h2>
                    </div>
                    <div class="row g-4 mb-5">
                        @foreach ($destinations as $item)
                            <div class="col-6 col-lg-3">
                                @include('front.partials.destination_card', ['destination' => $item])
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($posts->isNotEmpty())
                    <div class="section-head mb-3">
                        <h2 class="h4 mb-0"><span class="h-icon"><i class="far fa-newspaper"></i></span>{{ __('Artikel') }} <span class="text-muted fw-normal">({{ $posts->count() }})</span></h2>
                    </div>
                    <div class="row g-4">
                        @foreach ($posts as $item)
                            <div class="col-md-6 col-lg-4">
                                @include('front.partials.post_card', ['post' => $item])
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
