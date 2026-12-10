{{-- Daftar artikel + filter kategori. Param: $posts (paginator), $categories, $activeCategory (opsional) --}}
<section class="section-sm">
    <div class="container">
        @if ($categories->isNotEmpty())
            <div class="d-flex gap-2 flex-wrap mb-4" role="navigation" aria-label="{{ __('Kategori') }}">
                <a href="{{ route('blog') }}" class="chip {{ empty($activeCategory) ? 'is-active' : 'chip-outline' }}">{{ __('Semua') }}</a>
                @foreach ($categories as $cat)
                    <a href="{{ route('category', $cat->slug) }}" class="chip {{ ($activeCategory->id ?? null) === $cat->id ? 'is-active' : 'chip-outline' }}">{{ $cat->name }}</a>
                @endforeach
            </div>
        @endif

        @if ($posts->isEmpty())
            @include('front.partials.empty', [
                'icon' => 'fas fa-feather-alt',
                'title' => __('Belum ada artikel'),
                'text' => __('Artikel baru akan segera hadir. Sementara itu, intip paket wisata kami.'),
                'actionUrl' => route('packages'),
                'actionLabel' => __('Jelajahi Paket'),
            ])
        @else
            <div class="row g-4">
                @foreach ($posts as $post)
                    @if ($loop->first && $posts->onFirstPage())
                        <div class="col-12" data-reveal>@include('front.partials.post_card', ['post' => $post, 'featured' => true])</div>
                    @else
                        <div class="col-md-6 col-lg-4" data-reveal data-reveal-delay="{{ ($loop->index % 3) * 70 }}">@include('front.partials.post_card', ['post' => $post])</div>
                    @endif
                @endforeach
            </div>
            {{ $posts->links() }}
        @endif
    </div>
</section>
