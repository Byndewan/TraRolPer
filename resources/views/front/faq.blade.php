@extends('front.layout.master')

@section('title', __('Pertanyaan Umum'))

@push('head')
    @php
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $faqs->map(fn ($f) => [
                '@type' => 'Question',
                'name' => $f->question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(strip_tags($f->answer ?? ''))],
            ])->values()->all(),
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('main_content')
    @include('front.partials.page_hero', [
        'title' => __('Pertanyaan Umum'),
        'subtitle' => __('Jawaban singkat untuk hal yang paling sering ditanyakan.'),
        'crumbs' => [__('Pertanyaan Umum') => null],
        'compact' => true,
    ])

    <section class="section-sm">
        <div class="container" style="max-width:860px">
            @if ($faqs->isEmpty())
                @include('front.partials.empty', ['icon' => 'far fa-question-circle', 'title' => __('Belum ada pertanyaan'), 'actionUrl' => route('contact'), 'actionLabel' => __('Hubungi Kami')])
            @else
                <div class="input-icon mb-4">
                    <i class="fas fa-search"></i>
                    <label for="faq-search" class="visually-hidden">{{ __('Cari pertanyaan') }}</label>
                    <input type="search" id="faq-search" class="form-control form-control-lg" placeholder="{{ __('Cari pertanyaan...') }}">
                </div>
                <div class="accordion" id="faqList">
                    @foreach ($faqs as $faq)
                        <div class="accordion-item" data-faq>
                            <h2 class="accordion-header" id="fh{{ $loop->iteration }}">
                                <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#fc{{ $loop->iteration }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="fc{{ $loop->iteration }}">
                                    {{ $faq->question }}
                                </button>
                            </h2>
                            <div id="fc{{ $loop->iteration }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" aria-labelledby="fh{{ $loop->iteration }}" data-bs-parent="#faqList">
                                <div class="accordion-body prose">{!! clean($faq->answer) !!}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="text-center text-muted mt-3 d-none" id="faq-empty">{{ __('Tidak ada pertanyaan yang cocok.') }}</p>
            @endif

            <div class="content-block text-center mt-5 mb-0">
                <div class="feature-icon mx-auto"><i class="fas fa-headset"></i></div>
                <h2 class="h4 justify-content-center">{{ __('Masih ada pertanyaan?') }}</h2>
                <p class="text-muted">{{ __('Tim kami siap membantu lewat email atau telepon.') }}</p>
                <a href="{{ route('contact') }}" class="btn btn-primary">{{ __('Hubungi Kami') }}</a>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.getElementById('faq-search')?.addEventListener('input', e => {
            const q = e.target.value.trim().toLowerCase();
            let shown = 0;
            document.querySelectorAll('[data-faq]').forEach(item => {
                const match = !q || item.textContent.toLowerCase().includes(q);
                item.classList.toggle('d-none', !match);
                if (match) shown++;
            });
            document.getElementById('faq-empty').classList.toggle('d-none', shown > 0);
        });
    </script>
@endpush
