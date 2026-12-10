@extends('front.layout.master')

@section('robots', 'noindex, nofollow')

@section('main_content')
    <section class="panel-wrap">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-3">
                    @include('user.sidebar')
                </div>
                <div class="col-lg-9">
                    @yield('panel_content')
                </div>
            </div>
        </div>
    </section>
@endsection
