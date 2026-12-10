@extends('front.layout.master')

@section('title', __('Destinasi'))
@section('meta_description', __('Jelajahi destinasi wisata pilihan bersama TripSummit.'))

@section('main_content')
    @include('front.partials.page_hero', [
        'title' => __('Destinasi'),
        'subtitle' => __('Jelajahi destinasi wisata pilihan bersama TripSummit.'),
        'crumbs' => [__('Destinasi') => null],
        'compact' => true,
    ])

    <section class="section-sm">
        <div class="container">
            @if ($destinations->isEmpty())
                @include('front.partials.empty', ['icon' => 'fas fa-map-marked-alt', 'title' => __('Belum ada destinasi'), 'actionUrl' => route('home'), 'actionLabel' => __('Kembali ke beranda')])
            @else
                <div class="row g-3 g-lg-4">
                    @foreach ($destinations as $destination)
                        <div class="col-6 col-md-4 col-xl-3" data-reveal data-reveal-delay="{{ ($loop->index % 4) * 60 }}">
                            @include('front.partials.destination_card', ['destination' => $destination])
                        </div>
                    @endforeach
                </div>
                {{ $destinations->links() }}
            @endif
        </div>
    </section>
@endsection
