@extends('user.layout.panel')

@section('title', __('Obrolan'))

@section('panel_content')
    <div class="panel-title">
        <div>
            <h1>{{ __('Obrolan') }}</h1>
            <p>{{ __('Tanya apa saja ke tim TripSummit, kami balas secepatnya.') }}</p>
        </div>
    </div>

    @if ($message_check)
        <div class="chat-box" data-chat data-poll-url="{{ route('user_message_poll') }}" data-last-id="{{ $message_comments->max('id') ?? 0 }}">
            <div class="chat-head">
                <span class="avatar"><i class="fas fa-headset"></i></span>
                <div>
                    <b class="text-ink d-block">{{ __('Tim TripSummit') }}</b>
                    <span class="xsmall text-muted">{{ __('Biasanya membalas dalam beberapa jam') }}</span>
                </div>
            </div>

            <div class="chat-stream" id="chatStream" aria-live="polite" data-chat-stream>
                @forelse ($message_comments as $item)
                    @php
                        $sender = $senders[$item->type][$item->sender_id] ?? null;
                        $mine = $item->type === 'User';
                        $name = $sender->name ?? ($mine ? __('Anda') : __('Admin'));
                    @endphp
                    <div class="bubble {{ $mine ? 'me' : '' }}" data-id="{{ $item->id }}">
                        @if ($sender && $sender->photo && is_file(public_path('uploads/' . $sender->photo)))
                            <img src="{{ asset('uploads/' . $sender->photo) }}" alt="" class="avatar">
                        @else
                            <span class="avatar">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
                        @endif
                        <div class="b-body">
                            <div class="b-name">{{ $mine ? __('Anda') : $name . ' · ' . __('Admin') }}</div>
                            <div>{!! nl2br(e($item->comment)) !!}</div>
                            <div class="b-time">{{ $item->created_at->translatedFormat('d M Y, H:i') }}</div>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted my-auto" data-chat-empty>
                        <i class="far fa-comments fa-2x mb-2 d-block" style="color:var(--ts-faint)"></i>
                        {{ __('Belum ada pesan. Mulai percakapan di bawah.') }}
                    </div>
                @endforelse
            </div>

            <form action="{{ route('user_message_submit') }}" method="post" class="chat-form" data-chat-form>
                @csrf
                <label for="chatInput" class="visually-hidden">{{ __('Tulis pesan') }}</label>
                <textarea name="comment" id="chatInput" class="form-control" rows="1" required maxlength="2000" placeholder="{{ __('Tulis pesan anda disini...') }}"></textarea>
                <button type="submit" class="btn btn-primary btn-icon" aria-label="{{ __('Kirim') }}"><i class="fas fa-paper-plane"></i></button>
            </form>
        </div>
    @else
        <div class="card">
            <div class="card-body">
                @include('front.partials.empty', [
                    'icon' => 'far fa-comments',
                    'title' => __('Belum ada obrolan'),
                    'text' => __('Punya pertanyaan soal paket atau booking? Mulai obrolan dengan admin kami.'),
                    'actionUrl' => route('user_message_start'),
                    'actionLabel' => __('Mulai Obrolan'),
                ])
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('dist/js/chat-live.js') }}?v={{ filemtime(public_path('dist/js/chat-live.js')) }}"></script>
@endpush
