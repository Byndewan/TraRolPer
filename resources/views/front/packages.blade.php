@extends('front.layout.master')

@section('title', __('Paket Wisata'))
@section('meta_description', __('Bandingkan paket wisata TripSummit berdasarkan harga, destinasi, dan rating.'))

@section('main_content')
    @php
        $activeDest = $destinations->firstWhere('id', $form_destination_id);
        $activeFilters = array_filter([
            'name' => $form_name ? '"' . $form_name . '"' : null,
            'destination_id' => $activeDest?->name,
            'min_price' => $form_min_price ? __('Min') . ' Rp' . number_format((float) $form_min_price, 0, ',', '.') : null,
            'max_price' => $form_max_price ? __('Maks') . ' Rp' . number_format((float) $form_max_price, 0, ',', '.') : null,
            'review' => ($form_review && $form_review !== 'all') ? $form_review . '+ ' . __('bintang') : null,
        ]);
        $ratingOptions = ['all' => __('Semua rating'), '4.5' => '4.5+', '4' => '4+', '3.5' => '3.5+', '3' => '3+'];
    @endphp

    @include('front.partials.page_hero', [
        'title' => __('Paket Wisata'),
        'subtitle' => __('Temukan paket yang pas: filter berdasarkan destinasi, budget, dan rating.'),
        'crumbs' => [__('Paket') => null],
        'compact' => true,
    ])

    <section class="section-sm">
        <div class="container">
            <div class="row g-4">
                {{-- Filter: inline di desktop, offcanvas di mobile --}}
                <div class="col-lg-3">
                    <div class="offcanvas-lg offcanvas-start" tabindex="-1" id="filterPanel" aria-labelledby="filterPanelLabel">
                        <div class="offcanvas-header d-lg-none">
                            <h2 class="h5 m-0" id="filterPanelLabel">{{ __('Filter') }}</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#filterPanel" aria-label="{{ __('Tutup') }}"></button>
                        </div>
                        <div class="offcanvas-body p-3 p-lg-0">
                            <form action="{{ route('packages') }}" method="GET" id="filterForm" class="filter-card w-100">
                                <div class="filter-group">
                                    <h3><label for="f-name">{{ __('Kata kunci') }}</label></h3>
                                    <div class="input-icon">
                                        <i class="fas fa-search"></i>
                                        <input type="text" id="f-name" name="name" class="form-control" placeholder="{{ __('Nama paket') }}" value="{{ $form_name }}">
                                    </div>
                                </div>
                                <div class="filter-group">
                                    <h3><label for="f-dest">{{ __('Destinasi') }}</label></h3>
                                    <select name="destination_id" id="f-dest" class="form-select">
                                        <option value="">{{ __('Semua destinasi') }}</option>
                                        @foreach ($destinations as $destination)
                                            <option value="{{ $destination->id }}" @selected($form_destination_id == $destination->id)>{{ $destination->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="filter-group">
                                    <h3>{{ __('Harga per orang') }}</h3>
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label for="f-min" class="visually-hidden">{{ __('Harga minimum') }}</label>
                                            <input type="number" min="0" step="50000" id="f-min" name="min_price" value="{{ $form_min_price }}" class="form-control" placeholder="{{ __('Min') }}">
                                        </div>
                                        <div class="col-6">
                                            <label for="f-max" class="visually-hidden">{{ __('Harga maksimum') }}</label>
                                            <input type="number" min="0" step="50000" id="f-max" name="max_price" value="{{ $form_max_price }}" class="form-control" placeholder="{{ __('Maks') }}">
                                        </div>
                                    </div>
                                </div>
                                <div class="filter-group">
                                    <h3>{{ __('Rating') }}</h3>
                                    @foreach ($ratingOptions as $value => $label)
                                        <label class="rating-opt">
                                            <input type="radio" class="form-check-input m-0" name="review" value="{{ $value }}"
                                                @checked(($form_review ?? 'all') == $value)>
                                            @if ($value === 'all')
                                                <span>{{ $label }}</span>
                                            @else
                                                @include('front.partials.stars', ['rating' => (float) $value])
                                                <span class="small text-muted">{{ $label }}</span>
                                            @endif
                                        </label>
                                    @endforeach
                                </div>
                                <input type="hidden" name="sort" value="{{ $form_sort }}">
                                <div class="d-grid gap-2 pt-2">
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-sliders-h"></i>{{ __('Terapkan Filter') }}</button>
                                    @if ($activeFilters)
                                        <a href="{{ route('packages') }}" class="btn btn-ghost btn-sm">{{ __('Reset filter') }}</a>
                                    @endif
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-9">
                    <div class="results-bar">
                        <div>
                            <b class="text-ink">{{ __(':n paket ditemukan', ['n' => $packages->total()]) }}</b>
                            @if ($activeFilters)
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    @foreach ($activeFilters as $key => $label)
                                        <a href="{{ request()->fullUrlWithoutQuery([$key, 'page']) }}" class="chip chip-outline" aria-label="{{ __('Hapus filter :f', ['f' => $label]) }}">
                                            {{ $label }} <i class="fas fa-times small"></i>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="d-flex gap-2 align-items-center">
                            <button class="btn btn-ghost btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#filterPanel" aria-controls="filterPanel">
                                <i class="fas fa-sliders-h"></i>{{ __('Filter') }}
                                @if ($activeFilters)<span class="badge bg-primary">{{ count($activeFilters) }}</span>@endif
                            </button>
                            <form action="{{ route('packages') }}" method="GET" class="d-flex align-items-center gap-2">
                                @foreach (request()->except(['sort', 'page']) as $k => $v)
                                    @if (is_scalar($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
                                @endforeach
                                <label for="sort" class="small text-muted d-none d-sm-inline">{{ __('Urutkan') }}</label>
                                <select name="sort" id="sort" class="form-select" data-autosubmit>
                                    <option value="latest" @selected($form_sort === 'latest')>{{ __('Terbaru') }}</option>
                                    <option value="price_asc" @selected($form_sort === 'price_asc')>{{ __('Harga termurah') }}</option>
                                    <option value="price_desc" @selected($form_sort === 'price_desc')>{{ __('Harga termahal') }}</option>
                                    <option value="rating" @selected($form_sort === 'rating')>{{ __('Rating tertinggi') }}</option>
                                    <option value="popular" @selected($form_sort === 'popular')>{{ __('Terpopuler') }}</option>
                                </select>
                                <noscript><button class="btn btn-ghost btn-sm">{{ __('Terapkan') }}</button></noscript>
                            </form>
                        </div>
                    </div>

                    @if ($packages->isEmpty())
                        @include('front.partials.empty', [
                            'icon' => 'fas fa-search-location',
                            'title' => __('Belum ada paket yang cocok'),
                            'text' => __('Coba longgarkan filter atau ganti kata kunci pencarian.'),
                            'actionUrl' => route('packages'),
                            'actionLabel' => __('Lihat Semua Paket'),
                        ])
                    @else
                        <div class="row g-4">
                            @foreach ($packages as $item)
                                <div class="col-md-6 col-xl-4" data-reveal data-reveal-delay="{{ ($loop->index % 3) * 70 }}">
                                    @include('front.partials.package_card', ['item' => $item])
                                </div>
                            @endforeach
                        </div>
                        {{ $packages->links() }}
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
