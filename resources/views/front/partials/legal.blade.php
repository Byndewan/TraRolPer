{{-- Halaman legal (ketentuan / privasi). Param: $title, $html --}}
@include('front.partials.page_hero', ['title' => $title, 'crumbs' => [$title => null], 'compact' => true])

<section class="section-sm">
    <div class="container" style="max-width:880px">
        <div class="content-block surface-pad">
            <div class="prose">{!! $html !!}</div>
        </div>
        <p class="small text-muted text-center">
            {{ __('Ada pertanyaan tentang dokumen ini?') }} <a href="{{ route('contact') }}">{{ __('Hubungi kami') }}</a>
        </p>
    </div>
</section>
