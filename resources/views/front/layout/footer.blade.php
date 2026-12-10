@php
    $socials = array_filter([
        'facebook' => ['fab fa-facebook-f', 'Facebook'],
        'twitter' => ['fab fa-twitter', 'Twitter'],
        'instagram' => ['fab fa-instagram', 'Instagram'],
        'youtube' => ['fab fa-youtube', 'YouTube'],
        'linkedin' => ['fab fa-linkedin-in', 'LinkedIn'],
    ], fn ($v, $k) => !empty($setting->$k), ARRAY_FILTER_USE_BOTH);
@endphp
<footer class="site-footer">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-4">
                @include('front.partials.brand', ['light' => true])
                <p class="mt-3 mb-4" style="max-width:340px">{{ __('Rencanakan perjalanan tanpa ribet: pilih paket, tentukan jadwal, dan bayar dengan aman dalam beberapa menit.') }}</p>
                @if ($socials)
                    <div class="social-links">
                        @foreach ($socials as $key => [$icon, $label])
                            <a href="{{ $setting->$key }}" target="_blank" rel="noopener" aria-label="{{ $label }}"><i class="{{ $icon }}"></i></a>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="col-6 col-lg-2">
                <h3>{{ __('Jelajahi') }}</h3>
                <ul class="footer-links">
                    <li><a href="{{ route('destinations') }}">{{ __('Destinasi') }}</a></li>
                    <li><a href="{{ route('packages') }}">{{ __('Paket Wisata') }}</a></li>
                    <li><a href="{{ route('blog') }}">{{ __('Blog') }}</a></li>
                    <li><a href="{{ route('about') }}">{{ __('Tentang Kami') }}</a></li>
                    <li><a href="{{ route('team_members') }}">{{ __('Tim Kami') }}</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h3>{{ __('Bantuan') }}</h3>
                <ul class="footer-links">
                    <li><a href="{{ route('faq') }}">{{ __('Pertanyaan Umum') }}</a></li>
                    <li><a href="{{ route('contact') }}">{{ __('Kontak Kami') }}</a></li>
                    <li><a href="{{ route('terms') }}">{{ __('Ketentuan Penggunaan') }}</a></li>
                    <li><a href="{{ route('privacy') }}">{{ __('Kebijakan Privasi') }}</a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <h3>{{ __('Kabar & promo terbaru') }}</h3>
                <p class="small mb-3">{{ __('Untuk mendapatkan berita terbaru dari situs web kami, silakan berlangganan kami di sini:') }}</p>
                <form action="{{ route('subscriber_submit') }}" method="POST" class="newsletter mb-4">
                    @csrf
                    <label for="newsletter-email" class="visually-hidden">{{ __('Alamat Email Anda') }}</label>
                    <input type="email" name="email" id="newsletter-email" required placeholder="{{ __('Alamat Email Anda') }}" autocomplete="email">
                    <button type="submit" class="btn btn-accent btn-sm">{{ __('Berlangganan') }}</button>
                </form>
                <ul class="footer-contact">
                    @if ($setting->footer_address)
                        <li><i class="fas fa-map-marker-alt"></i><span>{{ $setting->footer_address }}</span></li>
                    @endif
                    @if ($setting->footer_phone)
                        <li><i class="fas fa-phone-alt"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', $setting->footer_phone) }}">{{ $setting->footer_phone }}</a></li>
                    @endif
                    @if ($setting->footer_email)
                        <li><i class="fas fa-envelope"></i><a href="mailto:{{ $setting->footer_email }}">{{ $setting->footer_email }}</a></li>
                    @endif
                </ul>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <span>{{ $setting->copyright ?: '© ' . date('Y') . ' TripSummit' }}</span>
            <span class="d-inline-flex align-items-center gap-3">
                <span class="d-inline-flex align-items-center gap-2" title="{{ __('Pembayaran aman') }}">
                    <i class="fas fa-shield-alt"></i>{{ __('Pembayaran aman') }}
                    <i class="fab fa-cc-stripe fa-lg"></i><i class="fab fa-cc-visa fa-lg"></i><i class="fab fa-cc-mastercard fa-lg"></i>
                </span>
            </span>
        </div>
    </div>
</footer>
