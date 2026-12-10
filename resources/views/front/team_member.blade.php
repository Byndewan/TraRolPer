@extends('front.layout.master')

@section('title', $team_member->name)
@section('meta_description', strip_tags($team_member->biography ?? ''))

@section('main_content')
    @php
        $memberSocials = array_filter([
            'facebook' => 'fab fa-facebook-f', 'twitter' => 'fab fa-twitter',
            'linkedin' => 'fab fa-linkedin-in', 'instagram' => 'fab fa-instagram',
        ], fn ($icon, $key) => !empty($team_member->$key), ARRAY_FILTER_USE_BOTH);
        $details = array_filter([
            ['fas fa-briefcase', __('Jabatan'), $team_member->designation, null],
            ['far fa-envelope', __('Email'), $team_member->email, $team_member->email ? 'mailto:' . $team_member->email : null],
            ['fas fa-phone-alt', __('Telepon'), $team_member->phone, $team_member->phone ? 'tel:' . preg_replace('/[^0-9+]/', '', $team_member->phone) : null],
            ['fas fa-map-marker-alt', __('Alamat'), $team_member->address, null],
        ], fn ($d) => !empty($d[2]));
    @endphp

    @include('front.partials.page_hero', [
        'title' => $team_member->name,
        'subtitle' => $team_member->designation,
        'crumbs' => [__('Tim Kami') => route('team_members'), $team_member->name => null],
        'compact' => true,
    ])

    <section class="section-sm">
        <div class="container">
            <div class="row g-4 g-xl-5">
                <div class="col-lg-4">
                    <div class="content-block sidebar-sticky">
                        <img src="{{ asset('uploads/' . $team_member->photo) }}" alt="{{ $team_member->name }}" class="w-100 rounded-lg mb-3" style="aspect-ratio:1;object-fit:cover">
                        <div class="d-grid gap-2">
                            @foreach ($details as [$icon, $label, $value, $href])
                                <div class="info-tile">
                                    <span class="it-icon"><i class="{{ $icon }}"></i></span>
                                    <div class="min-w-0">
                                        <div class="it-label">{{ $label }}</div>
                                        <div class="it-value text-break">@if ($href)<a href="{{ $href }}">{{ $value }}</a>@else{{ $value }}@endif</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @if ($memberSocials)
                            <div class="social-links dark mt-3">
                                @foreach ($memberSocials as $key => $icon)
                                    <a href="{{ $team_member->$key }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($key) }}"><i class="{{ $icon }}"></i></a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="content-block">
                        <h2><span class="h-icon"><i class="far fa-user"></i></span>{{ __('Biografi') }}</h2>
                        <div class="prose">{!! clean($team_member->biography) !!}</div>
                    </div>
                    <a href="{{ route('team_members') }}" class="link-arrow"><i class="fas fa-arrow-left"></i> {{ __('Kembali ke tim') }}</a>
                </div>
            </div>
        </div>
    </section>
@endsection
