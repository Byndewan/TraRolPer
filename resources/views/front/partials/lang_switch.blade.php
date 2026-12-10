<span class="lang-switch {{ !empty($light) ? 'light' : '' }}" role="group" aria-label="{{ __('Bahasa') }}">
    @foreach (['id' => 'ID', 'en' => 'EN'] as $code => $label)
        @if (app()->getLocale() === $code)
            <b aria-current="true">{{ $label }}</b>
        @else
            <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" hreflang="{{ $code }}" lang="{{ $code }}">{{ $label }}</a>
        @endif
    @endforeach
</span>
