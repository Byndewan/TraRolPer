@extends('front.layout.master')

@section('title', $package->name)
@section('meta_description', strip_tags($package->description ?? ''))
@section('og_image', asset('uploads/' . $package->featured_photo))
@section('body_class', 'has-buybar')

@push('head')
    @php
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'TouristTrip',
            'name' => $package->name,
            'description' => \Illuminate\Support\Str::limit(trim(strip_tags($package->description ?? '')), 300),
            'image' => asset('uploads/' . $package->featured_photo),
            'url' => route('package', $package->slug),
            'touristType' => $package->destination->name ?? null,
            'offers' => [
                '@type' => 'Offer',
                'price' => (float) $package->price,
                'priceCurrency' => 'IDR',
                'availability' => $tours->contains(fn ($t) => $t->isBookingOpen()) ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut',
                'url' => route('package', $package->slug),
            ],
        ];
        if ($package->total_rating > 0) {
            $schema['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $package->averageRating(), 'reviewCount' => (int) $package->total_rating];
        }
    @endphp
    <script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('main_content')
    @php
        $rating = $package->total_rating > 0 ? round($package->total_score / $package->total_rating, 1) : 0;
        $days = $package_itineraries->count();
        $openTours = $tours->filter(fn ($t) => $t->isBookingOpen())->values();
        $nextTour = $openTours->first(fn ($t) => $t->isUnlimited() || $t->remainingSeats() > 0);
        $discount = ($package->old_price && $package->old_price > $package->price) ? round((1 - $package->price / $package->old_price) * 100) : 0;
        $galleryPhotos = collect([$package->featured_photo])->merge($package_photos->pluck('photo'))->filter()->unique()->values();
        $amenityPhotoCount = $package_amenities->sum(fn ($a) => $a->photo->count());
        $hasGallery = $package_photos->count() > 0 || $package_videos->count() > 0 || $amenityPhotoCount > 0;
        $settingBooking = $setting;
        $sections = array_filter([
            'ringkasan' => __('Ringkasan'),
            'itinerary' => $days ? __('Itinerary') : null,
            'galeri' => $hasGallery ? __('Galeri') : null,
            'lokasi' => $package->map ? __('Lokasi') : null,
            'pesan' => __('Jadwal & Pesan'),
            'ulasan' => __('Ulasan'),
            'faq' => $package_faqs->count() ? __('FAQ') : null,
            'tanya' => __('Tanya'),
        ]);
    @endphp

    <div class="container pt-4 pt-lg-5">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('Beranda') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('packages') }}">{{ __('Paket') }}</a></li>
                <li class="breadcrumb-item active text-truncate" aria-current="page">{{ $package->name }}</li>
            </ol>
        </nav>

        {{-- Galeri utama --}}
        @php $hero = $galleryPhotos->take(5); @endphp
        <div class="pkg-gallery count-{{ min($hero->count(), 5) }}" data-gallery>
            @foreach ($hero as $photo)
                <a href="{{ asset('uploads/' . $photo) }}" class="magnific" aria-label="{{ __('Lihat foto :n', ['n' => $loop->iteration]) }}">
                    <img src="{{ asset('uploads/' . $photo) }}" alt="{{ $package->name }}" @if (!$loop->first) loading="lazy" @endif>
                </a>
            @endforeach
            @foreach ($galleryPhotos->slice(5) as $photo)
                <a href="{{ asset('uploads/' . $photo) }}" class="magnific d-none" aria-hidden="true" tabindex="-1"></a>
            @endforeach
            @if ($galleryPhotos->count() > 1)
                <span class="chip chip-white gallery-more"><i class="far fa-images"></i>{{ __(':n foto', ['n' => $galleryPhotos->count()]) }}</span>
            @endif
        </div>

        {{-- Judul --}}
        <div class="pkg-heading mt-4">
            <div class="min-w-0">
                <div class="meta-row">
                    @if ($package->destination)
                        <a href="{{ route('destination', $package->destination->slug) }}" class="chip chip-primary"><i class="fas fa-map-marker-alt"></i>{{ $package->destination->name }}</a>
                    @endif
                    @if ($discount > 0)
                        <span class="chip chip-accent"><i class="fas fa-tag"></i>{{ __('Hemat :p%', ['p' => $discount]) }}</span>
                    @endif
                </div>
                <h1>{{ $package->name }}</h1>
                <div class="d-flex flex-wrap align-items-center gap-3 text-muted small">
                    @if ($rating > 0)
                        <a href="#ulasan" class="rating-inline text-reset">@include('front.partials.stars', ['rating' => $rating]) <b>{{ number_format($rating, 1) }}</b> ({{ __(':n ulasan', ['n' => $package->total_rating]) }})</a>
                    @else
                        <span class="rating-inline">@include('front.partials.stars', ['rating' => 0]) {{ __('Belum ada ulasan') }}</span>
                    @endif
                    @if ($days)<span><i class="far fa-clock me-1"></i>{{ trans_choice(':n hari|:n hari', $days, ['n' => $days]) }}</span>@endif
                    <span><i class="far fa-calendar-alt me-1"></i>{{ __(':n jadwal tersedia', ['n' => $openTours->count()]) }}</span>
                    <span><i class="fas fa-user-friends me-1"></i>{{ __('Min. :n orang', ['n' => max(1, (int) $package->min_person)]) }}{{ $package->max_person ? ' · ' . __('Maks :n orang', ['n' => $package->max_person]) : '' }}</span>
                </div>
            </div>
            <a href="{{ route('wishlist', $package->id) }}" class="btn btn-ghost"><i class="far fa-heart"></i>{{ __('Simpan') }}</a>
        </div>
    </div>

    <div class="container pb-5 mt-4">
        <div class="row g-4 g-xl-5">
            <div class="col-lg-8">
                <nav class="subnav" data-scrollspy aria-label="{{ __('Bagian halaman') }}">
                    <ul>
                        @foreach ($sections as $id => $label)
                            <li><a href="#{{ $id }}" class="{{ $loop->first ? 'active' : '' }}">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </nav>

                {{-- Ringkasan --}}
                <section id="ringkasan" class="content-block">
                    <h2><span class="h-icon"><i class="fas fa-align-left"></i></span>{{ __('Ringkasan') }}</h2>
                    <div class="prose">{!! clean($package->description) !!}</div>

                    @if ($package_amenities_includes->count() || $package_amenities_excludes->count())
                        <hr class="divider">
                        <div class="row g-4">
                            @if ($package_amenities_includes->count())
                                <div class="col-md-6">
                                    <h3 class="h6 mb-3">{{ __('Termasuk') }}</h3>
                                    <div class="amenity-grid" style="grid-template-columns:1fr">
                                        @foreach ($package_amenities_includes as $item)
                                            <div class="item inc"><i class="fas fa-check"></i>{{ $item->amenities_name }}</div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            @if ($package_amenities_excludes->count())
                                <div class="col-md-6">
                                    <h3 class="h6 mb-3">{{ __('Tidak termasuk') }}</h3>
                                    <div class="amenity-grid" style="grid-template-columns:1fr">
                                        @foreach ($package_amenities_excludes as $item)
                                            <div class="item exc"><i class="fas fa-times"></i>{{ $item->amenities_name }}</div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </section>

                {{-- Itinerary --}}
                @if ($days)
                    <section id="itinerary" class="content-block">
                        <h2><span class="h-icon"><i class="fas fa-route"></i></span>{{ __('Rencana Perjalanan') }}</h2>
                        <ol class="timeline">
                            @foreach ($package_itineraries as $item)
                                <li>
                                    <span class="tl-dot">{{ $loop->iteration }}</span>
                                    <h3>{{ $item->name }}</h3>
                                    <div class="tl-body prose">{!! clean($item->description) !!}</div>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                {{-- Galeri --}}
                @if ($hasGallery)
                    <section id="galeri" class="content-block">
                        <h2><span class="h-icon"><i class="far fa-images"></i></span>{{ __('Galeri') }}</h2>

                        @if ($amenityPhotoCount > 0)
                            <h3 class="h6 mb-2">{{ __('Foto fasilitas') }}</h3>
                            <div class="filter-pills" data-filter-group="amenityGallery" role="group" aria-label="{{ __('Filter foto fasilitas') }}">
                                <button type="button" class="active" data-filter="*" aria-pressed="true">{{ __('Semua') }}</button>
                                @foreach ($package_amenities as $amenity)
                                    @if ($amenity->photo->count())
                                        <button type="button" data-filter="f{{ $amenity->id }}" aria-pressed="false">{{ $amenity->amenities_name }}</button>
                                    @endif
                                @endforeach
                            </div>
                            <div class="media-grid mb-4" id="amenityGallery" data-gallery>
                                @foreach ($package_amenities as $amenity)
                                    @foreach ($amenity->photo as $photo)
                                        <a href="{{ asset('uploads/' . $photo->photo) }}" class="magnific" data-group="f{{ $amenity->id }}" title="{{ $amenity->amenities_name }}">
                                            <img src="{{ asset('uploads/' . $photo->photo) }}" alt="{{ $amenity->amenities_name }}" loading="lazy">
                                        </a>
                                    @endforeach
                                @endforeach
                            </div>
                        @endif

                        @if ($package_photos->count())
                            <h3 class="h6 mb-2">{{ __('Foto perjalanan') }}</h3>
                            <div class="media-grid mb-4" data-gallery>
                                @foreach ($package_photos as $item)
                                    <a href="{{ asset('uploads/' . $item->photo) }}" class="magnific">
                                        <img src="{{ asset('uploads/' . $item->photo) }}" alt="{{ $package->name }}" loading="lazy">
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        @if ($package_videos->count())
                            <h3 class="h6 mb-2">{{ __('Video') }}</h3>
                            <div class="row g-3">
                                @foreach ($package_videos as $item)
                                    <div class="col-sm-6">
                                        <a class="video-thumb video-popup" href="https://www.youtube.com/watch?v={{ $item->video }}" aria-label="{{ __('Putar video') }}">
                                            <img src="https://img.youtube.com/vi/{{ $item->video }}/hqdefault.jpg" alt="" loading="lazy">
                                            <span class="play"><span><i class="fas fa-play"></i></span></span>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @endif

                {{-- Lokasi --}}
                @if ($package->map)
                    <section id="lokasi" class="content-block">
                        <h2><span class="h-icon"><i class="fas fa-map"></i></span>{{ __('Lokasi') }}</h2>
                        <div class="map-embed">{!! clean($package->map, 'embed') !!}</div>
                    </section>
                @endif

                {{-- Pemesanan --}}
                <section id="pesan" class="content-block">
                    <h2><span class="h-icon"><i class="fas fa-calendar-check"></i></span>{{ __('Jadwal & Pemesanan') }}</h2>
                    @include('front.partials.booking_form')
                </section>

                {{-- Ulasan --}}
                <section id="ulasan" class="content-block">
                    @include('front.partials.package_reviews')
                </section>

                {{-- FAQ --}}
                @if ($package_faqs->count())
                    <section id="faq" class="content-block">
                        <h2><span class="h-icon"><i class="far fa-question-circle"></i></span>{{ __('Pertanyaan Umum') }}</h2>
                        <div class="accordion" id="pkgFaq">
                            @foreach ($package_faqs as $item)
                                <div class="accordion-item">
                                    <h3 class="accordion-header" id="pfh{{ $loop->iteration }}">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#pfc{{ $loop->iteration }}"
                                            aria-expanded="false" aria-controls="pfc{{ $loop->iteration }}">{{ $item->question }}</button>
                                    </h3>
                                    <div id="pfc{{ $loop->iteration }}" class="accordion-collapse collapse" aria-labelledby="pfh{{ $loop->iteration }}" data-bs-parent="#pkgFaq">
                                        <div class="accordion-body prose">{!! clean($item->answer) !!}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Tanya --}}
                <section id="tanya" class="content-block">
                    <h2><span class="h-icon"><i class="far fa-comment-dots"></i></span>{{ __('Ada pertanyaan tentang paket ini?') }}</h2>
                    <p class="text-muted">{{ __('Tim kami biasanya membalas dalam 1×24 jam kerja.') }}</p>
                    <form action="{{ route('enquery_form_submit', $package->id) }}" method="post" class="row g-3">
                        @csrf
                        <div class="col-md-6">
                            <label for="eq-name" class="form-label">{{ __('Nama lengkap') }}</label>
                            <input type="text" class="form-control" id="eq-name" name="name" value="{{ old('name', Auth::guard('web')->user()->name ?? '') }}" required autocomplete="name">
                        </div>
                        <div class="col-md-6">
                            <label for="eq-email" class="form-label">{{ __('Email') }}</label>
                            <input type="email" class="form-control" id="eq-email" name="email" value="{{ old('email', Auth::guard('web')->user()->email ?? '') }}" required autocomplete="email">
                        </div>
                        <div class="col-md-6">
                            <label for="eq-phone" class="form-label">{{ __('No. telepon') }}</label>
                            <input type="tel" class="form-control" id="eq-phone" name="phone" value="{{ old('phone') }}" autocomplete="tel">
                        </div>
                        <div class="col-12">
                            <label for="eq-msg" class="form-label">{{ __('Pesan') }}</label>
                            <textarea class="form-control" id="eq-msg" name="message" rows="4" required placeholder="{{ __('Tulis pertanyaan Anda...') }}">{{ old('message') }}</textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="far fa-paper-plane"></i>{{ __('Kirim Pertanyaan') }}</button>
                        </div>
                    </form>
                </section>
            </div>

            {{-- Kartu harga --}}
            <div class="col-lg-4 d-none d-lg-block">
                <aside class="price-card" aria-label="{{ __('Ringkasan harga') }}">
                    <div class="price-from">{{ __('Mulai dari') }}</div>
                    <div class="d-flex align-items-baseline gap-2 flex-wrap">
                        <span class="price">Rp{{ number_format($package->price, 0, ',', '.') }}</span>
                        @if ($discount > 0)<span class="price-old">Rp{{ number_format($package->old_price, 0, ',', '.') }}</span>@endif
                    </div>
                    <div class="small text-muted">{{ __('per orang dewasa') }}@if ($package->child_price !== null) · {{ __('anak') }} Rp{{ number_format($package->child_price, 0, ',', '.') }}@endif</div>

                    @if ($nextTour)
                        @php
                            $start = \Carbon\Carbon::parse($nextTour->tour_start_date);
                            $left = $nextTour->remainingSeats();
                        @endphp
                        <div class="next-trip">
                            <div class="date-tile"><b>{{ $start->format('d') }}</b><span>{{ $start->translatedFormat('M') }}</span></div>
                            <div class="small">
                                <b class="text-ink d-block">{{ __('Keberangkatan terdekat') }}</b>
                                <span class="text-muted">{{ $start->translatedFormat('l, d F Y') }}</span>
                                <div class="mt-1">
                                    @if ($left === null)
                                        <span class="status-pill status-success">{{ __('Kursi tidak terbatas') }}</span>
                                    @else
                                        <span class="status-pill {{ $left <= 5 ? 'status-warning' : 'status-success' }}">{{ __('Sisa :n kursi', ['n' => $left]) }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <a href="#pesan" class="btn btn-primary btn-lg w-100">{{ __('Pilih Jadwal & Pesan') }}</a>
                    @else
                        <div class="alert alert-info my-3"><i class="fas fa-info-circle"></i><span>{{ __('Belum ada jadwal yang bisa dipesan. Tanyakan jadwal berikutnya ke tim kami.') }}</span></div>
                        <a href="#tanya" class="btn btn-primary btn-lg w-100">{{ __('Tanya Jadwal') }}</a>
                    @endif
                    <a href="#tanya" class="btn btn-ghost w-100 mt-2"><i class="far fa-comment-dots"></i>{{ __('Tanya admin') }}</a>

                    <ul class="perks">
                        <li><i class="fas fa-shield-alt"></i><span>{{ __('Harga final dihitung sistem, tanpa biaya tersembunyi') }}</span></li>
                        <li><i class="fas fa-undo-alt"></i><span>{{ __('Refund bisa diajukan hingga H-:d sebelum berangkat', ['d' => $settingBooking->cancellation_days ?? 7]) }}</span></li>
                        <li><i class="fas fa-ticket-alt"></i><span>{{ __('E-ticket dikirim ke email setelah lunas') }}</span></li>
                    </ul>
                </aside>
            </div>
        </div>
    </div>

    {{-- Bar pemesanan mobile --}}
    <div class="buy-bar">
        <div class="min-w-0">
            <div class="price-from">{{ __('Mulai dari') }}</div>
            <div class="price" style="font-size:1.1rem">Rp{{ number_format($package->price, 0, ',', '.') }}<small> / {{ __('orang') }}</small></div>
        </div>
        <a href="#pesan" class="btn btn-primary">{{ $nextTour ? __('Pesan Sekarang') : __('Tanya Jadwal') }}</a>
    </div>

    @if (old('adults') || old('tour_id'))
        <script>document.addEventListener('DOMContentLoaded', () => document.getElementById('pesan')?.scrollIntoView());</script>
    @endif
@endsection
