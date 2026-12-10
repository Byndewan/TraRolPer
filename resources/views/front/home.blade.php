@extends('front.layout.master')

@section('meta_description', __('TripSummit: pesan paket wisata domestik dan mancanegara, lihat jadwal tur, dan bayar dengan mudah.'))

@section('main_content')
    @php
        $slides = $sliders->isNotEmpty() ? $sliders : collect([(object) [
            'photo' => $setting->banner, 'heading' => __('Temukan petualangan berikutnya'),
            'text' => __('Paket wisata pilihan dengan jadwal pasti, harga transparan, dan pembayaran aman.'),
            'button_text' => '', 'button_link' => '',
        ]]);
        $show = fn ($key) => $home_item && $home_item->$key === 'Show';
    @endphp

    {{-- HERO --}}
    <section class="hero" data-hero aria-label="{{ __('Sorotan') }}">
        <div class="hero-slides" aria-hidden="true">
            @foreach ($slides as $slide)
                <div class="hero-slide {{ $loop->first ? 'is-active' : '' }}" style="background-image:url('{{ asset('uploads/' . $slide->photo) }}')"></div>
            @endforeach
        </div>
        <div class="container">
            <div class="hero-content">
                @foreach ($slides as $slide)
                    <div data-hero-text @if (!$loop->first) hidden @endif>
                        <span class="hero-eyebrow"><i class="fas fa-mountain"></i>{{ __('Jelajahi Indonesia & dunia') }}</span>
                        <h1>{{ $slide->heading }}</h1>
                        @if ($slide->text)
                            <div class="lead">{!! clean(nl2br($slide->text)) !!}</div>
                        @endif
                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <a href="{{ route('packages') }}" class="btn btn-accent btn-lg">{{ __('Lihat Paket') }} <i class="fas fa-arrow-right"></i></a>
                            @if ($slide->button_text)
                                <a href="{{ $slide->button_link }}" class="btn btn-glass btn-lg" target="_blank" rel="noopener">{{ $slide->button_text }}</a>
                            @endif
                        </div>
                    </div>
                @endforeach
                @if ($slides->count() > 1)
                    <div class="hero-dots">
                        @foreach ($slides as $slide)
                            <button type="button" class="{{ $loop->first ? 'is-active' : '' }}" aria-label="{{ __('Slide :n', ['n' => $loop->iteration]) }}"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- PENCARIAN CEPAT --}}
    <div class="container">
        <div class="hero-search" data-reveal>
            <form action="{{ route('packages') }}" method="GET" role="search">
                <div class="field">
                    <i class="fas fa-search"></i>
                    <div class="flex-grow-1">
                        <label for="hs-name">{{ __('Mau ke mana?') }}</label>
                        <input type="text" id="hs-name" name="name" placeholder="{{ __('Cari nama paket') }}">
                    </div>
                </div>
                <div class="field">
                    <i class="fas fa-map-marker-alt"></i>
                    <div class="flex-grow-1">
                        <label for="hs-dest">{{ __('Destinasi') }}</label>
                        <select id="hs-dest" name="destination_id">
                            <option value="">{{ __('Semua destinasi') }}</option>
                            @foreach ($search_destinations as $d)
                                <option value="{{ $d->id }}">{{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="field">
                    <i class="fas fa-wallet"></i>
                    <div class="flex-grow-1">
                        <label for="hs-budget">{{ __('Budget per orang') }}</label>
                        <select id="hs-budget" name="max_price">
                            <option value="">{{ __('Bebas') }}</option>
                            <option value="1000000">{{ __('Hingga Rp1 juta') }}</option>
                            <option value="3000000">{{ __('Hingga Rp3 juta') }}</option>
                            <option value="5000000">{{ __('Hingga Rp5 juta') }}</option>
                            <option value="10000000">{{ __('Hingga Rp10 juta') }}</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg">{{ __('Cari Paket') }}</button>
            </form>
        </div>
    </div>

    {{-- NILAI UTAMA --}}
    <section class="section-sm">
        <div class="container">
            <div class="row g-3 g-lg-4">
                @foreach ([
                    ['fas fa-tags', __('Harga transparan'), __('Harga dihitung di sistem, tanpa biaya tersembunyi.')],
                    ['far fa-calendar-check', __('Jadwal pasti'), __('Lihat sisa kursi tiap keberangkatan secara langsung.')],
                    ['fas fa-undo-alt', __('Pembatalan jelas'), __('Ajukan refund sebelum batas waktu, langsung dari akun Anda.')],
                    ['fas fa-ticket-alt', __('E-ticket instan'), __('E-ticket PDF dikirim ke email setelah pembayaran lunas.')],
                ] as $i => [$icon, $title, $text])
                    <div class="col-6 col-lg-3" data-reveal data-reveal-delay="{{ $i * 80 }}">
                        <div class="d-flex gap-3 align-items-start">
                            <span class="feature-icon flex-shrink-0 mb-0" style="width:46px;height:46px;font-size:1.05rem"><i class="{{ $icon }}"></i></span>
                            <div>
                                <b class="text-ink d-block">{{ $title }}</b>
                                <span class="small text-muted d-none d-md-block">{{ $text }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- DESTINASI --}}
    @if ($show('destination_status') && $destinations->isNotEmpty())
        <section class="section section-tight">
            <div class="container">
                <div class="section-head" data-reveal>
                    <div>
                        <span class="eyebrow">{{ __('Destinasi populer') }}</span>
                        <h2>{{ $home_item->destination_heading }}</h2>
                        @if ($home_item->destination_subheading)
                            <p>{{ $home_item->destination_subheading }}</p>
                        @endif
                    </div>
                    <a href="{{ route('destinations') }}" class="link-arrow">{{ __('Semua destinasi') }} <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="dest-grid">
                    @foreach ($destinations->take(7) as $destination)
                        <div class="{{ $loop->first ? 'span-2' : '' }}" data-reveal data-reveal-delay="{{ $loop->index * 60 }}">
                            @include('front.partials.destination_card', ['wide' => $loop->first])
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- PAKET --}}
    @if ($show('package_status') && $packages->isNotEmpty())
        <section class="section section-alt">
            <div class="container">
                <div class="section-head" data-reveal>
                    <div>
                        <span class="eyebrow">{{ __('Paket terbaru') }}</span>
                        <h2>{{ $home_item->package_heading }}</h2>
                        @if ($home_item->package_subheading)
                            <p>{{ $home_item->package_subheading }}</p>
                        @endif
                    </div>
                    <a href="{{ route('packages') }}" class="link-arrow">{{ __('Lihat Semua Paket') }} <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="row g-4">
                    @foreach ($packages as $item)
                        <div class="col-md-6 col-lg-4" data-reveal data-reveal-delay="{{ ($loop->index % 3) * 80 }}">
                            @include('front.partials.package_card', ['item' => $item])
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- SELAMAT DATANG --}}
    @if ($welcome_items && $welcome_items->status == 'Show')
        <section class="section">
            <div class="container">
                <div class="row g-5 align-items-center">
                    <div class="col-lg-6" data-reveal>
                        <div class="split-media" style="background-image:url('{{ asset('uploads/' . $welcome_items->photo) }}')">
                            @if ($welcome_items->video)
                                <a class="play-btn video-popup" href="https://www.youtube.com/watch?v={{ $welcome_items->video }}" aria-label="{{ __('Putar video') }}"><i class="fas fa-play"></i></a>
                            @endif
                            <div class="split-badge">
                                <span class="feature-icon"><i class="fas fa-route"></i></span>
                                <div class="small"><b class="text-ink d-block">{{ __('Perjalanan terkurasi') }}</b><span class="text-muted">{{ __('Itinerary disusun tim lokal') }}</span></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6" data-reveal data-reveal-delay="120">
                        <div class="section-head mb-3"><div><span class="eyebrow">{{ __('Tentang TripSummit') }}</span><h2>{{ $welcome_items->heading }}</h2></div></div>
                        <div class="prose text-muted mb-4">{!! clean(nl2br($welcome_items->description)) !!}</div>
                        <div class="d-flex flex-wrap gap-2">
                            @if ($welcome_items->button_text)
                                <a href="{{ $welcome_items->button_link }}" class="btn btn-primary">{{ $welcome_items->button_text }} <i class="fas fa-arrow-right"></i></a>
                            @endif
                            <a href="{{ route('about') }}" class="btn btn-ghost">{{ __('Kenali kami') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- KEUNGGULAN --}}
    @if ($show('featured_status') && $features->isNotEmpty())
        <section class="section section-tight">
            <div class="container">
                <div class="section-head center" data-reveal>
                    <span class="eyebrow">{{ __('Kenapa kami') }}</span>
                    <h2>{{ __('Liburan lebih tenang bersama TripSummit') }}</h2>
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

    {{-- TESTIMONI --}}
    @if ($show('testimonial_status') && $testimonials->isNotEmpty())
        <section class="section section-alt" data-carousel>
            <div class="container">
                <div class="section-head" data-reveal>
                    <div>
                        <span class="eyebrow">{{ __('Cerita pelanggan') }}</span>
                        <h2>{{ $home_item->testimonial_heading }}</h2>
                        @if ($home_item->testimonial_subheading)
                            <p>{{ $home_item->testimonial_subheading }}</p>
                        @endif
                    </div>
                    <div class="carousel-nav">
                        <button type="button" class="btn btn-icon" data-prev aria-label="{{ __('Sebelumnya') }}"><i class="fas fa-arrow-left"></i></button>
                        <button type="button" class="btn btn-icon" data-next aria-label="{{ __('Berikutnya') }}"><i class="fas fa-arrow-right"></i></button>
                    </div>
                </div>
                <div class="carousel-track">
                    @foreach ($testimonials as $testimonial)
                        <figure class="testi-card m-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <i class="fas fa-quote-left quote-icon"></i>
                                @include('front.partials.stars', ['rating' => 5])
                            </div>
                            <blockquote class="testi-text m-0">{!! clean($testimonial->comment) !!}</blockquote>
                            <figcaption class="testi-person">
                                <img src="{{ asset('uploads/' . $testimonial->photo) }}" alt="" loading="lazy">
                                <div><b>{{ $testimonial->name }}</b><span>{{ $testimonial->designation }}</span></div>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- BLOG --}}
    @if ($show('blog_status') && $posts->isNotEmpty())
        <section class="section">
            <div class="container">
                <div class="section-head" data-reveal>
                    <div>
                        <span class="eyebrow">{{ __('Inspirasi perjalanan') }}</span>
                        <h2>{{ $home_item->blog_heading }}</h2>
                        @if ($home_item->blog_subheading)
                            <p>{{ $home_item->blog_subheading }}</p>
                        @endif
                    </div>
                    <a href="{{ route('blog') }}" class="link-arrow">{{ __('Semua artikel') }} <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="row g-4">
                    @foreach ($posts as $post)
                        <div class="col-md-6 col-lg-4" data-reveal data-reveal-delay="{{ $loop->index * 80 }}">
                            @include('front.partials.post_card', ['post' => $post])
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- SPONSOR --}}
    @if ($show('sponsor_status') && $sponsors->isNotEmpty())
        <section class="section-sm section-tight">
            <div class="container">
                <p class="text-center small fw-semibold text-muted text-uppercase mb-4" style="letter-spacing:.12em">{{ $home_item->sponsor_heading }}</p>
                <div class="logo-marquee">
                    <div class="track">
                        @foreach ([1, 2] as $pass)
                            @foreach ($sponsors as $sponsor)
                                <img src="{{ asset('uploads/' . $sponsor->photo) }}" alt="{{ $pass === 1 ? ($sponsor->name ?? __('Mitra')) : '' }}" loading="lazy" @if ($pass === 2) aria-hidden="true" @endif>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- CTA --}}
    <section class="section">
        <div class="container">
            <div class="cta-band" data-reveal>
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <h2>{{ __('Siap berangkat? Kursi terbatas setiap jadwal.') }}</h2>
                        <p>{{ __('Pilih paket, amankan kursimu, dan bayar dengan cara yang paling nyaman.') }}</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="{{ route('packages') }}" class="btn btn-white btn-lg">{{ __('Mulai Jelajah') }} <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
