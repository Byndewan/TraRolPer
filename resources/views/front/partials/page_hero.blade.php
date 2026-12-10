{{-- Header halaman dalam. Param: $title, $subtitle (opsional), $crumbs [label => url|null], $image (opsional), $compact --}}
@php
    $heroImage = $image ?? (($setting->banner ?? null) ? asset('uploads/' . $setting->banner) : null);
@endphp
<section class="page-hero {{ !empty($compact) ? 'compact' : '' }}" @if ($heroImage) style="background-image:url('{{ $heroImage }}')" @endif>
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('Beranda') }}</a></li>
                @foreach ($crumbs ?? [] as $label => $url)
                    @if ($url)
                        <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                    @else
                        <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
                    @endif
                @endforeach
            </ol>
        </nav>
        <h1>{{ $title }}</h1>
        @if (!empty($subtitle))
            <p>{{ $subtitle }}</p>
        @endif
    </div>
</section>
