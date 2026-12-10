@extends('front.layout.master')

@section('title', __('Kontak'))
@section('meta_description', __('Hubungi tim TripSummit untuk pertanyaan seputar paket wisata dan pemesanan.'))

@section('main_content')
    @include('front.partials.page_hero', [
        'title' => __('Kontak Kami'),
        'subtitle' => __('Ada pertanyaan soal paket, jadwal, atau pembayaran? Kami siap membantu.'),
        'crumbs' => [__('Kontak') => null],
        'compact' => true,
    ])

    <section class="section-sm">
        <div class="container">
            <div class="row g-3 mb-4">
                @if ($setting->footer_phone)
                    <div class="col-md-4" data-reveal>
                        <div class="contact-card">
                            <span class="cc-icon"><i class="fas fa-phone-alt"></i></span>
                            <div><b>{{ __('Telepon') }}</b><a href="tel:{{ preg_replace('/[^0-9+]/', '', $setting->footer_phone) }}">{{ $setting->footer_phone }}</a></div>
                        </div>
                    </div>
                @endif
                @if ($setting->footer_email)
                    <div class="col-md-4" data-reveal data-reveal-delay="80">
                        <div class="contact-card">
                            <span class="cc-icon"><i class="far fa-envelope"></i></span>
                            <div><b>{{ __('Email') }}</b><a href="mailto:{{ $setting->footer_email }}">{{ $setting->footer_email }}</a></div>
                        </div>
                    </div>
                @endif
                @if ($setting->footer_address)
                    <div class="col-md-4" data-reveal data-reveal-delay="160">
                        <div class="contact-card">
                            <span class="cc-icon"><i class="fas fa-map-marker-alt"></i></span>
                            <div><b>{{ __('Kantor') }}</b><span>{{ $setting->footer_address }}</span></div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="content-block h-100 mb-0">
                        <h2><span class="h-icon"><i class="far fa-paper-plane"></i></span>{{ __('Kirim pesan') }}</h2>
                        <form action="{{ route('contact_submit') }}" method="post" class="row g-3">
                            @csrf
                            <div class="col-sm-6">
                                <label for="c-name" class="form-label">{{ __('Nama') }}</label>
                                <input id="c-name" name="name" type="text" class="form-control" value="{{ old('name', Auth::guard('web')->user()->name ?? '') }}" required autocomplete="name">
                            </div>
                            <div class="col-sm-6">
                                <label for="c-email" class="form-label">{{ __('Email') }}</label>
                                <input id="c-email" name="email" type="email" class="form-control" value="{{ old('email', Auth::guard('web')->user()->email ?? '') }}" required autocomplete="email">
                            </div>
                            <div class="col-12">
                                <label for="c-msg" class="form-label">{{ __('Pesan') }}</label>
                                <textarea id="c-msg" name="comment" class="form-control" rows="6" required placeholder="{{ __('Ceritakan apa yang bisa kami bantu...') }}">{{ old('comment') }}</textarea>
                            </div>
                            <div class="col-12 d-flex flex-wrap align-items-center gap-3">
                                <button type="submit" class="btn btn-primary"><i class="far fa-paper-plane"></i>{{ __('Kirim Pesan') }}</button>
                                <span class="small text-muted">{{ __('Balasan dikirim ke email Anda.') }}</span>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="col-lg-6">
                    @if ($contact_item && $contact_item->map_code)
                        <div class="map-embed h-100" style="min-height:380px">{!! clean($contact_item->map_code, 'embed') !!}</div>
                    @else
                        <div class="content-block h-100 mb-0">
                            <h2><span class="h-icon"><i class="far fa-question-circle"></i></span>{{ __('Cari jawaban cepat') }}</h2>
                            <p class="text-muted">{{ __('Banyak pertanyaan seputar pemesanan, pembayaran, dan pembatalan sudah kami jawab.') }}</p>
                            <a href="{{ route('faq') }}" class="btn btn-ghost">{{ __('Buka FAQ') }}</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
