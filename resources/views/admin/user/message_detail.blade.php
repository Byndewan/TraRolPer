@extends('admin.layout.master')

@section('title', 'Obrolan ' . ($user->name ?? ''))

@section('main_content')
    @include('admin.layout.nav')
    @include('admin.layout.sidebar')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <a href="{{ route('admin_message') }}" class="btn btn-light btn-sm" aria-label="Kembali"><i class="fas fa-arrow-left"></i></a>
                <h1>Obrolan dengan {{ $user->name ?? 'pengguna terhapus' }}</h1>
                @if ($user && auth('admin')->user()?->can('lihat.infoPemesanan'))
                    <div class="ml-auto">
                        <a href="{{ route('admin_booking_index', ['q' => $user->email]) }}" class="btn btn-outline-secondary"><i class="fas fa-receipt"></i> Booking pengguna ini</a>
                    </div>
                @endif
            </div>
            <div class="section-body">
                <div class="adm-chat" data-chat data-poll-url="{{ route('admin_message_poll', $id) }}" data-last-id="{{ $message_comments->max('id') ?? 0 }}">
                    <div class="adm-chat-head">
                        @if ($user?->photo && is_file(public_path('uploads/' . $user->photo)))
                            <img src="{{ asset('uploads/' . $user->photo) }}" alt="" class="adm-avatar">
                        @else
                            <span class="adm-avatar">{{ mb_strtoupper(mb_substr($user->name ?? '?', 0, 1)) }}</span>
                        @endif
                        <div class="min-w-0">
                            <b class="d-block text-dark">{{ $user->name ?? '-' }}</b>
                            <span class="small text-muted">{{ $user->email ?? '' }}{{ $user?->phone ? ' · ' . $user->phone : '' }}</span>
                        </div>
                        <span class="adm-live ms-auto" title="Pesan baru muncul otomatis"><i class="fas fa-circle"></i> Langsung</span>
                    </div>

                    <div class="chat-stream" data-chat-stream aria-live="polite">
                        @forelse ($chat as $m)
                            <div class="bubble {{ $m['mine'] ? 'me' : '' }}" data-id="{{ $m['id'] }}">
                                @if ($m['avatar'])
                                    <img src="{{ $m['avatar'] }}" alt="" class="avatar">
                                @else
                                    <span class="avatar">{{ $m['initial'] }}</span>
                                @endif
                                <div class="b-body">
                                    <div class="b-name">{{ $m['label'] }}</div>
                                    <div>{!! $m['html'] !!}</div>
                                    <div class="b-time">{{ $m['time'] }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted my-auto" data-chat-empty>Belum ada pesan.</div>
                        @endforelse
                    </div>

                    <form action="{{ route('admin_message_submit', $id) }}" method="post" class="chat-form" data-chat-form>
                        @csrf
                        <label for="adminChatInput" class="visually-hidden">Tulis balasan</label>
                        <textarea name="comment" id="adminChatInput" class="form-control" rows="1" required maxlength="2000" placeholder="Tulis balasan... (Enter kirim, Shift+Enter baris baru)"></textarea>
                        <button type="submit" class="btn btn-primary" aria-label="Kirim"><i class="fas fa-paper-plane"></i></button>
                    </form>
                </div>
            </div>
        </section>
    </div>
    <script src="{{ asset('dist/js/chat-live.js') }}?v={{ filemtime(public_path('dist/js/chat-live.js')) }}"></script>
@endsection
