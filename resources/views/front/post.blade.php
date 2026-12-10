@extends('front.layout.master')

@section('title', $post->title)
@section('meta_description', strip_tags($post->short_description ?? ''))
@section('og_type', 'article')
@section('og_image', asset('uploads/' . $post->photo))

@push('head')
    @php
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'description' => \Illuminate\Support\Str::limit(trim(strip_tags($post->short_description ?? '')), 300),
            'image' => asset('uploads/' . $post->photo),
            'datePublished' => optional($post->created_at)->toIso8601String(),
            'dateModified' => optional($post->updated_at)->toIso8601String(),
            'mainEntityOfPage' => route('post', $post->slug),
            'publisher' => ['@type' => 'Organization', 'name' => 'TripSummit'],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('main_content')
    @php
        $comments = $post->comments->where('parent_id', null)->where('status', 'approved')->values();
        $readMinutes = max(1, (int) ceil(str_word_count(strip_tags($post->description ?? '')) / 200));
        $shareUrl = urlencode(route('post', $post->slug));
        $shareText = urlencode($post->title);
        $loggedIn = Auth::guard('web')->check();
        $initial = fn ($name) => mb_strtoupper(mb_substr($name ?: '?', 0, 1));
    @endphp

    <article>
        <header class="container pt-4 pt-lg-5" style="max-width:880px">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('Beranda') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('blog') }}">{{ __('Blog') }}</a></li>
                    @if ($post->blog_category)
                        <li class="breadcrumb-item"><a href="{{ route('category', $post->blog_category->slug) }}">{{ $post->blog_category->name }}</a></li>
                    @endif
                </ol>
            </nav>
            <h1 class="display-6 fw-extrabold mb-3">{{ $post->title }}</h1>
            @if ($post->short_description)
                <p class="lead text-muted">{{ $post->short_description }}</p>
            @endif
            <div class="post-meta mb-4">
                @if ($post->blog_category)
                    <a href="{{ route('category', $post->blog_category->slug) }}" class="chip chip-primary">{{ $post->blog_category->name }}</a>
                @endif
                <span><i class="far fa-calendar me-1"></i>{{ $post->created_at->translatedFormat('d F Y') }}</span>
                <span><i class="far fa-clock me-1"></i>{{ __(':n menit baca', ['n' => $readMinutes]) }}</span>
                <span><i class="far fa-comment me-1"></i>{{ __(':n komentar', ['n' => $comments->count()]) }}</span>
            </div>
        </header>

        <div class="container" style="max-width:1080px">
            <img src="{{ asset('uploads/' . $post->photo) }}" alt="{{ $post->title }}" class="w-100 rounded-xl" style="max-height:520px;object-fit:cover">
        </div>

        <div class="container section-sm" style="max-width:1240px">
            <div class="row g-5">
                <div class="col-lg-8">
                    <div class="prose" style="font-size:1.06rem">{!! clean($post->description) !!}</div>

                    <div class="d-flex flex-wrap align-items-center gap-2 mt-5 pt-4 border-top">
                        <span class="fw-semibold text-ink me-2">{{ __('Bagikan') }}</span>
                        <div class="social-links dark">
                            <a href="https://wa.me/?text={{ $shareText }}%20{{ $shareUrl }}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                            <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                            <a href="https://twitter.com/intent/tweet?url={{ $shareUrl }}&text={{ $shareText }}" target="_blank" rel="noopener" aria-label="X / Twitter"><i class="fab fa-twitter"></i></a>
                            <a href="#" data-copy="{{ route('post', $post->slug) }}" aria-label="{{ __('Salin tautan') }}" title="{{ __('Salin tautan') }}"><i class="fas fa-link"></i></a>
                        </div>
                        <span class="small text-success ms-2 d-none" data-copied><i class="fas fa-check"></i> {{ __('Tautan disalin') }}</span>
                    </div>

                    {{-- Komentar --}}
                    <section class="content-block mt-5" id="komentar" aria-labelledby="komentarTitle">
                        <h2 id="komentarTitle"><span class="h-icon"><i class="far fa-comments"></i></span>{{ __('Komentar') }} <span class="text-muted fw-semibold">({{ $comments->count() }})</span></h2>

                        @if ($loggedIn)
                            <form action="{{ route('comment.store', $post->id) }}" method="POST" class="d-flex gap-3 mb-4">
                                @csrf
                                @php $me = Auth::guard('web')->user(); @endphp
                                @if ($me->photo)
                                    <img src="{{ asset('uploads/' . $me->photo) }}" alt="" class="avatar d-none d-sm-block">
                                @else
                                    <span class="avatar d-none d-sm-grid">{{ $initial($me->name) }}</span>
                                @endif
                                <div class="flex-grow-1">
                                    <label for="comment-new" class="visually-hidden">{{ __('Tulis komentar') }}</label>
                                    <textarea name="comment" id="comment-new" class="form-control mb-2" rows="3" maxlength="2000" required placeholder="{{ __('Bagikan pendapat atau pengalaman Anda...') }}"></textarea>
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="far fa-paper-plane"></i>{{ __('Kirim Komentar') }}</button>
                                </div>
                            </form>
                        @else
                            <div class="alert alert-info mb-4"><i class="fas fa-info-circle"></i><span>{{ __('Silakan') }} <a href="{{ route('login') }}" class="fw-semibold">{{ __('masuk') }}</a> {{ __('untuk ikut berdiskusi.') }}</span></div>
                        @endif

                        @if ($comments->isEmpty())
                            <p class="text-muted mb-0">{{ __('Belum ada komentar. Jadilah yang pertama!') }}</p>
                        @else
                            <div id="commentList">
                                @foreach ($comments as $comment)
                                    @php $replies = $comment->replies->where('status', 'approved')->values(); @endphp
                                    <div class="comment {{ $loop->index >= 10 ? 'is-hidden' : '' }}" @if ($loop->index >= 10) data-more @endif>
                                        <span class="avatar">{{ $initial($comment->name) }}</span>
                                        <div class="c-body">
                                            <div class="d-flex flex-wrap gap-2 align-items-baseline">
                                                <b class="text-ink">{{ $comment->name }}</b>
                                                <span class="xsmall text-muted">{{ $comment->created_at?->diffForHumans() }}</span>
                                            </div>
                                            <div class="mt-1">{!! nl2br(e($comment->comment)) !!}</div>
                                            <div class="c-actions">
                                                @if ($loggedIn)
                                                    <button type="button" data-bs-toggle="modal" data-bs-target="#replyModal" data-comment-id="{{ $comment->id }}" data-comment-name="{{ $comment->name }}"><i class="fas fa-reply me-1"></i>{{ __('Balas') }}</button>
                                                @endif
                                                @if ($replies->count())
                                                    <button type="button" data-bs-toggle="collapse" data-bs-target="#replies-{{ $comment->id }}" aria-expanded="false">
                                                        {{ __('Lihat :n balasan', ['n' => $replies->count()]) }}
                                                    </button>
                                                @endif
                                            </div>
                                            @if ($replies->count())
                                                <div class="collapse" id="replies-{{ $comment->id }}">
                                                    <div class="replies">
                                                        @foreach ($replies as $reply)
                                                            <div class="comment">
                                                                <span class="avatar avatar-sm">{{ $initial($reply->name) }}</span>
                                                                <div class="c-body">
                                                                    <div class="d-flex flex-wrap gap-2 align-items-baseline">
                                                                        <b class="text-ink small">{{ $reply->name }}</b>
                                                                        <span class="xsmall text-muted">{{ $reply->created_at?->diffForHumans() }}</span>
                                                                    </div>
                                                                    <div class="small mt-1">{!! nl2br(e($reply->comment)) !!}</div>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @if ($comments->count() > 10)
                                <div class="text-center mt-3">
                                    <button type="button" class="btn btn-ghost btn-sm" data-show-more="commentList" data-step="10">{{ __('Tampilkan komentar lainnya') }}</button>
                                </div>
                            @endif
                        @endif
                    </section>
                </div>

                <aside class="col-lg-4">
                    <div class="sidebar-sticky d-grid gap-4">
                        @if ($latest_posts->count())
                            <div class="content-block mb-0">
                                <h2 class="h5">{{ __('Artikel terbaru') }}</h2>
                                <ul class="side-list">
                                    @foreach ($latest_posts as $item)
                                        <li><a href="{{ route('post', $item->slug) }}" class="side-post">
                                            <img src="{{ asset('uploads/' . $item->photo) }}" alt="" loading="lazy">
                                            <span class="line-clamp-2">{{ $item->title }}</span>
                                        </a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($categories->count())
                            <div class="content-block mb-0">
                                <h2 class="h5">{{ __('Kategori') }}</h2>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach ($categories as $category)
                                        <a href="{{ route('category', $category->slug) }}" class="chip chip-outline">{{ $category->name }}</a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        <div class="cta-band p-4">
                            <h2 class="h4">{{ __('Terinspirasi untuk berangkat?') }}</h2>
                            <p class="small mb-3">{{ __('Temukan paket dengan jadwal pasti dan harga transparan.') }}</p>
                            <a href="{{ route('packages') }}" class="btn btn-white">{{ __('Lihat Paket') }} <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </article>

    @if ($loggedIn)
        <div class="modal fade" id="replyModal" tabindex="-1" aria-labelledby="replyModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" action="{{ route('reply.store', $post->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="parent_id" id="modal-parent-id">
                    <div class="modal-header">
                        <h2 class="modal-title" id="replyModalLabel">{{ __('Balas komentar') }} <span id="modal-comment-name" class="text-primary"></span></h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                    </div>
                    <div class="modal-body">
                        <label for="reply-text" class="visually-hidden">{{ __('Balasan') }}</label>
                        <textarea name="comment" id="reply-text" class="form-control" rows="4" maxlength="2000" required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Kirim Balasan') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        document.getElementById('replyModal')?.addEventListener('show.bs.modal', e => {
            const b = e.relatedTarget;
            document.getElementById('modal-parent-id').value = b.dataset.commentId;
            document.getElementById('modal-comment-name').textContent = b.dataset.commentName;
        });
        document.querySelector('[data-copy]')?.addEventListener('click', async e => {
            e.preventDefault();
            try {
                await navigator.clipboard.writeText(e.currentTarget.dataset.copy);
                document.querySelector('[data-copied]').classList.remove('d-none');
            } catch (err) { /* clipboard tidak tersedia */ }
        });
    </script>
@endpush
