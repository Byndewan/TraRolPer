@extends('front.layout.master')

@section('title', __('Tim Kami'))

@section('main_content')
    @include('front.partials.page_hero', [
        'title' => __('Tim Kami'),
        'subtitle' => __('Orang-orang yang menyiapkan setiap detail perjalanan Anda.'),
        'crumbs' => [__('Tim Kami') => null],
        'compact' => true,
    ])

    <section class="section-sm">
        <div class="container">
            @if ($team_members->isEmpty())
                @include('front.partials.empty', ['icon' => 'fas fa-users', 'title' => __('Belum ada anggota tim')])
            @else
                <div class="row g-4">
                    @foreach ($team_members as $team_member)
                        <div class="col-6 col-md-4 col-xl-3" data-reveal data-reveal-delay="{{ ($loop->index % 4) * 60 }}">
                            @include('front.partials.team_card', ['member' => $team_member])
                        </div>
                    @endforeach
                </div>
                {{ $team_members->links() }}
            @endif
        </div>
    </section>
@endsection
