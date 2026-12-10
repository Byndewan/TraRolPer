@extends('front.layout.master')

@section('title', __('Tentang Kami'))

@section('main_content')
    @include('front.partials.page_hero', [
        'title' => __('Tentang Kami'),
        'subtitle' => __('Kami membantu ribuan wisatawan menemukan perjalanan yang berkesan, dengan proses pemesanan yang sederhana dan jujur.'),
        'crumbs' => [__('Tentang Kami') => null],
    ])

    @if ($welcome_items)
        <section class="section">
            <div class="container">
                <div class="row g-5 align-items-center">
                    <div class="col-lg-6" data-reveal>
                        <div class="split-media" style="background-image:url('{{ asset('uploads/' . $welcome_items->photo) }}')">
                            @if ($welcome_items->video)
                                <a class="play-btn video-popup" href="https://www.youtube.com/watch?v={{ $welcome_items->video }}" aria-label="{{ __('Putar video') }}"><i class="fas fa-play"></i></a>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-6" data-reveal data-reveal-delay="120">
                        <div class="section-head mb-3"><div><span class="eyebrow">{{ __('Cerita kami') }}</span><h2>{{ $welcome_items->heading }}</h2></div></div>
                        <div class="prose text-muted mb-4">{!! clean(nl2br($welcome_items->description)) !!}</div>
                        <ul class="check-list mb-4">
                            <li><i class="fas fa-check-circle"></i><span>{{ __('Itinerary disusun bersama pemandu lokal berpengalaman') }}</span></li>
                            <li><i class="fas fa-check-circle"></i><span>{{ __('Harga final transparan sejak awal pemesanan') }}</span></li>
                            <li><i class="fas fa-check-circle"></i><span>{{ __('Dukungan tim kami sebelum dan selama perjalanan') }}</span></li>
                        </ul>
                        @if ($welcome_items->button_text)
                            <a href="{{ $welcome_items->button_link }}" class="btn btn-primary">{{ $welcome_items->button_text }} <i class="fas fa-arrow-right"></i></a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if ($counter_items && $counter_items->status == 'Show')
        <section class="section-sm section-tight">
            <div class="container">
                <div class="stats-band" data-reveal>
                    <div class="row g-4">
                        @foreach ([1, 2, 3, 4] as $n)
                            <div class="col-6 col-md-3 stat">
                                <div class="num">{{ $counter_items->{'item' . $n . '_number'} }}</div>
                                <div class="lbl">{{ $counter_items->{'item' . $n . '_text'} }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if ($about_item && $about_item->featured_status == 'Show' && $features->isNotEmpty())
        <section class="section">
            <div class="container">
                <div class="section-head center" data-reveal>
                    <span class="eyebrow">{{ __('Nilai kami') }}</span>
                    <h2>{{ __('Yang membuat perjalanan Anda berbeda') }}</h2>
                </div>
                <div class="row g-4">
                    @foreach ($features as $feature)
                        <div class="col-md-6 col-lg-4" data-reveal data-reveal-delay="{{ ($loop->index % 3) * 80 }}">
                            <div class="feature-card">
                                <div class="feature-icon"><i class="{{ $feature->icon }}"></i></div>
                                <h3>{{ $feature->heading }}</h3>
                                <div>{!! clean(nl2br($feature->description)) !!}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section section-tight">
        <div class="container">
            <div class="cta-band" data-reveal>
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <h2>{{ __('Kenali orang-orang di balik TripSummit') }}</h2>
                        <p>{{ __('Tim kecil yang bersemangat menyusun perjalanan terbaik untuk Anda.') }}</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="{{ route('team_members') }}" class="btn btn-white btn-lg">{{ __('Lihat Tim') }} <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
