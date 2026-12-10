{{-- Kartu artikel. Param: $post, $featured (opsional) --}}
<article class="post-card {{ !empty($featured) ? 'is-featured' : '' }}">
    <div class="post-media">
        <img src="{{ asset('uploads/' . $post->photo) }}" alt="{{ $post->title }}" loading="lazy">
    </div>
    <div class="post-body">
        <div class="post-meta">
            @if ($post->blog_category)
                <span class="chip chip-primary">{{ $post->blog_category->name }}</span>
            @endif
            <span><i class="far fa-calendar me-1"></i>{{ $post->created_at?->translatedFormat('d M Y') }}</span>
        </div>
        <h3 class="post-title"><a href="{{ route('post', $post->slug) }}">{{ $post->title }}</a></h3>
        <p class="post-excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($post->short_description), 180) }}</p>
        <span class="link-arrow">{{ __('Baca selengkapnya') }} <i class="fas fa-arrow-right"></i></span>
    </div>
</article>
