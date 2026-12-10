@php
    $memberSocials = array_filter([
        'facebook' => 'fab fa-facebook-f', 'twitter' => 'fab fa-twitter',
        'linkedin' => 'fab fa-linkedin-in', 'instagram' => 'fab fa-instagram',
    ], fn ($icon, $key) => !empty($member->$key), ARRAY_FILTER_USE_BOTH);
@endphp
<div class="team-card">
    <div class="tc-photo"><img src="{{ asset('uploads/' . $member->photo) }}" alt="{{ $member->name }}" loading="lazy"></div>
    <h3><a href="{{ route('team_member', $member->slug) }}" class="stretched-link">{{ $member->name }}</a></h3>
    <div class="tc-role">{{ $member->designation }}</div>
    @if ($memberSocials)
        <div class="social-links dark">
            @foreach ($memberSocials as $key => $icon)
                <a href="{{ $member->$key }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($key) }}"><i class="{{ $icon }}"></i></a>
            @endforeach
        </div>
    @endif
</div>
