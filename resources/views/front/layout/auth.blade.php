@extends('front.layout.master')

@section('main_content')
    <section class="auth-wrap">
        <div class="container">
            <div class="auth-card" data-reveal>
                <div class="auth-visual" style="background-image:url('{{ asset('uploads/' . $setting->banner) }}')">
                    <span class="chip chip-white mb-3 align-self-start"><i class="fas fa-mountain text-primary"></i>TripSummit</span>
                    <h2>@yield('auth_visual_title', __('Perjalanan impian dimulai dari sini.'))</h2>
                    <p class="mb-4">@yield('auth_visual_text', __('Simpan paket favorit, pantau booking, dan unduh e-ticket dari satu tempat.'))</p>
                    <ul class="check-list small" style="color:rgba(255,255,255,.9)">
                        <li><i class="fas fa-check-circle" style="color:#7fe0d3"></i><span>{{ __('Pembayaran aman & e-ticket instan') }}</span></li>
                        <li><i class="fas fa-check-circle" style="color:#7fe0d3"></i><span>{{ __('Refund jelas sebelum batas waktu') }}</span></li>
                        <li><i class="fas fa-check-circle" style="color:#7fe0d3"></i><span>{{ __('Notifikasi saat kursi tersedia') }}</span></li>
                    </ul>
                </div>
                <div class="auth-form">
                    @yield('auth_form')
                </div>
            </div>
        </div>
    </section>
@endsection
