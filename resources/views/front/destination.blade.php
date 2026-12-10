@extends('front.layout.master')

@section('title', $destination->name)
@section('meta_description', strip_tags($destination->description ?? ''))
@section('og_image', asset('uploads/' . $destination->featured_photo))

@section('main_content')
    @php
        $facts = array_filter([
            ['fas fa-flag', __('Negara'), $destination->country, false],
            ['fas fa-language', __('Bahasa'), $destination->language, false],
            ['fas fa-coins', __('Mata uang'), $destination->currency, false],
            ['far fa-clock', __('Zona waktu'), $destination->timezone, false],
            ['fas fa-vector-square', __('Luas wilayah'), $destination->area, false],
            ['far fa-calendar-check', __('Waktu terbaik berkunjung'), $destination->best_time, true],
            ['fas fa-passport', __('Persyaratan visa'), $destination->visa_requirement, true],
            ['fas fa-hiking', __('Kegiatan'), $destination->activity, true],
            ['fas fa-heartbeat', __('Kesehatan & keselamatan'), $destination->health_safety, true],
        ], fn ($f) => trim(strip_tags((string) $f[2])) !== '');
    @endphp

    @include('front.partials.page_hero', [
        'title' => $destination->name,
        'subtitle' => $destination->country,
        'crumbs' => [__('Destinasi') => route('destinations'), $destination->name => null],
        'image' => asset('uploads/' . $destination->featured_photo),
    ])

    <section class="section-sm">
        <div class="container">
            <div class="row g-4 g-xl-5">
                <div class="col-lg-8">
                    <div class="content-block">
                        <h2><span class="h-icon"><i class="fas fa-compass"></i></span>{{ __('Tentang :n', ['n' => $destination->name]) }}</h2>
                        <div class="prose">{!! clean($destination->description) !!}</div>
                    </div>

                    @if ($packages->count())
                        <div class="content-block">
                            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                                <h2 class="m-0 d-flex align-items-center gap-2 h4"><span class="h-icon"><i class="fas fa-suitcase-rolling"></i></span>{{ __('Paket ke :n', ['n' => $destination->name]) }}</h2>
                                <a href="{{ route('packages', ['destination_id' => $destination->id]) }}" class="link-arrow small">{{ __('Lihat semua') }} <i class="fas fa-arrow-right"></i></a>
                            </div>
                            <div class="row g-3">
                                @foreach ($packages as $item)
                                    <div class="col-md-6">@include('front.partials.package_card', ['item' => $item])</div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($destination_photos->count())
                        <div class="content-block">
                            <h2><span class="h-icon"><i class="far fa-images"></i></span>{{ __('Galeri') }}</h2>
                            <div class="media-grid" data-gallery>
                                @foreach ($destination_photos as $photo)
                                    <a href="{{ asset('uploads/' . $photo->photo) }}" class="magnific">
                                        <img src="{{ asset('uploads/' . $photo->photo) }}" alt="{{ $destination->name }}" loading="lazy">
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($destination_videos->count())
                        <div class="content-block">
                            <h2><span class="h-icon"><i class="fas fa-film"></i></span>{{ __('Video') }}</h2>
                            <div class="row g-3">
                                @foreach ($destination_videos as $video)
                                    <div class="col-sm-6">
                                        <a class="video-thumb video-popup" href="https://www.youtube.com/watch?v={{ $video->video }}" aria-label="{{ __('Putar video') }}">
                                            <img src="https://img.youtube.com/vi/{{ $video->video }}/hqdefault.jpg" alt="" loading="lazy">
                                            <span class="play"><span><i class="fas fa-play"></i></span></span>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($destination->map)
                        <div class="content-block">
                            <h2><span class="h-icon"><i class="fas fa-map"></i></span>{{ __('Peta') }}</h2>
                            <div class="map-embed">{!! clean($destination->map, 'embed') !!}</div>
                        </div>
                    @endif
                </div>

                <div class="col-lg-4">
                    <div class="sidebar-sticky d-grid gap-3">
                        @if ($facts)
                            <div class="content-block mb-0">
                                <h2 class="h5"><span class="h-icon"><i class="fas fa-info"></i></span>{{ __('Info penting') }}</h2>
                                <div class="d-grid gap-2">
                                    @foreach ($facts as [$icon, $label, $value, $rich])
                                        <div class="info-tile">
                                            <span class="it-icon"><i class="{{ $icon }}"></i></span>
                                            <div class="min-w-0">
                                                <div class="it-label">{{ $label }}</div>
                                                <div class="it-value">@if ($rich){!! clean($value) !!}@else{{ $value }}@endif</div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        <div class="cta-band p-4">
                            <h2 class="h4">{{ __('Tertarik ke :n?', ['n' => $destination->name]) }}</h2>
                            <p class="small mb-3">{{ __('Lihat jadwal keberangkatan dan amankan kursimu.') }}</p>
                            <a href="{{ route('packages', ['destination_id' => $destination->id]) }}" class="btn btn-white">{{ __('Lihat Paket') }} <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
