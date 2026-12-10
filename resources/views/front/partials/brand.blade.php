{{-- Logo situs; jatuh ke wordmark bila file logo tidak ada atau diminta varian terang. --}}
@php
    $logoFile = $setting->logo ?? null;
    $hasLogo = empty($light) && $logoFile && file_exists(public_path('uploads/' . $logoFile));
@endphp
<a href="{{ route('home') }}" class="brand" aria-label="TripSummit — {{ __('Beranda') }}">
    @if ($hasLogo)
        <img src="{{ asset('uploads/' . $logoFile) }}" alt="TripSummit" width="160" height="42">
    @else
        <span class="brand-mark" aria-hidden="true"><i class="fas fa-mountain"></i></span>
        <span class="brand-text">Trip<span>Summit</span></span>
    @endif
</a>
