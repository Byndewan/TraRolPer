@extends('user.layout.panel')

@section('title', __('Booking Saya'))

@section('panel_content')
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->translatedFormat('d M Y') : '-';
    @endphp

    <div class="panel-title">
        <div>
            <h1>{{ __('Booking Saya') }}</h1>
            <p>{{ __('Pantau status pembayaran, unduh e-ticket, dan kelola pembatalan.') }}</p>
        </div>
    </div>

    @forelse ($all_data as $data)
        <article class="booking-card">
            <div class="bc-main">
                <a href="{{ $data->package ? route('package', $data->package->slug) : '#' }}" class="bc-thumb">
                    @if ($data->package)
                        <img src="{{ asset('uploads/' . $data->package->featured_photo) }}" alt="{{ $data->package->name }}" loading="lazy">
                    @endif
                </a>
                <div class="min-w-0">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div class="min-w-0">
                            <h2 class="h5 mb-1">{{ $data->package->name ?? __('Paket tidak ditemukan') }}</h2>
                            <div class="xsmall text-muted">{{ __('No. Invoice') }}: <span class="fw-semibold">{{ $data->invoice_no }}</span></div>
                        </div>
                        <span class="status-pill status-{{ $data->statusTone() }}">{{ __($data->statusLabel()) }}</span>
                    </div>

                    <div class="bc-facts">
                        <div>{{ __('Tanggal Tur') }}<b>{{ $fmt($data->tour->tour_start_date ?? null) }}</b></div>
                        <div>
                            {{ __('Peserta') }}
                            <b>{{ $data->adult_count ?: $data->total_person }} {{ __('dewasa') }}@if ($data->child_count), {{ $data->child_count }} {{ __('anak') }}@endif</b>
                        </div>
                        <div>
                            {{ __('Total') }}<b>{{ $rp($data->paid_amount) }}</b>
                            @if ($data->discount_amount > 0)
                                <span class="text-success xsmall">{{ __('Hemat') }} {{ $rp($data->discount_amount) }}</span>
                            @endif
                        </div>
                        <div>{{ __('Pembayaran') }}<b>{{ $data->paymentMethodLabel() ?: '-' }}@if ($data->isDp()) · DP @endif</b></div>
                    </div>

                    @if ($data->isDp() || ($data->amountPaid() > 0 && $data->balance() > 0))
                        @php $pct = $data->total() > 0 ? min(100, round($data->amountPaid() / $data->total() * 100)) : 0; @endphp
                        <div class="pay-progress mt-3">
                            <div class="d-flex justify-content-between xsmall mb-1">
                                <span>{{ __('Terbayar') }} <b>{{ $rp($data->amountPaid()) }}</b></span>
                                <span>{{ __('Sisa') }} <b>{{ $rp($data->balance()) }}</b></span>
                            </div>
                            <div class="progress" role="progressbar" aria-label="{{ __('Progres pembayaran') }}" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endif

                    @if ($data->isPending() && $data->expires_at)
                        <div class="alert alert-warning d-flex gap-2 align-items-start py-2 small mt-3 mb-0">
                            <i class="far fa-clock mt-1"></i>
                            <div>
                                @if ($data->isDp())
                                    {{ __('Bayar DP :a sebelum :t untuk mengamankan kursi.', ['a' => $rp($data->amountDueNow()), 't' => $data->expires_at->translatedFormat('d M Y H:i')]) }}
                                @else
                                    {{ __('Selesaikan pembayaran sebelum :t.', ['t' => $data->expires_at->translatedFormat('d M Y H:i')]) }}
                                @endif
                                @if ($data->payment_method === 'Cash')
                                    {{ __('Pembayaran tunai dilakukan di kantor kami.') }}
                                @endif
                            </div>
                        </div>
                    @elseif ($data->isPartial())
                        <div class="alert {{ $data->balance_due_at && $data->balance_due_at->isPast() ? 'alert-danger' : 'alert-info' }} d-flex gap-2 align-items-start py-2 small mt-3 mb-0">
                            <i class="fas fa-shield-alt mt-1"></i>
                            <div>
                                {{ __('DP diterima, kursi Anda aman.') }}
                                @if ($data->balance_due_at)
                                    {{ __('Lunasi :a paling lambat :t. E-ticket terbit setelah lunas.', ['a' => $rp($data->balance()), 't' => $data->balance_due_at->translatedFormat('d M Y')]) }}
                                @endif
                                @if ($data->payment_method === 'Cash')
                                    {{ __('Pelunasan tunai dilakukan di kantor kami.') }}
                                @endif
                            </div>
                        </div>
                    @elseif ($data->payment_status === \App\Models\Booking::REFUND_REQUESTED)
                        <div class="alert alert-info d-flex gap-2 align-items-start py-2 small mt-3 mb-0">
                            <i class="fas fa-info-circle mt-1"></i><div>{{ __('Pengajuan refund Anda sedang diproses admin.') }}</div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="bc-actions">
                @if ($data->isOnline() && $data->nextPaymentType())
                    <form action="{{ route('user_booking_pay', $data->id) }}" method="POST">
                        @csrf
                        <button class="btn btn-primary btn-sm">
                            <i class="fas fa-credit-card me-1"></i>
                            @switch($data->nextPaymentType())
                                @case('dp') {{ __('Bayar DP :a', ['a' => $rp($data->amountDueNow())]) }} @break
                                @case('balance') {{ __('Lunasi :a', ['a' => $rp($data->amountDueNow())]) }} @break
                                @default {{ __('Bayar Sekarang') }}
                            @endswitch
                        </button>
                    </form>
                @endif
                @if ($data->isPaid())
                    <a href="{{ route('user_booking_eticket', $data->id) }}" class="btn btn-primary btn-sm"><i class="fas fa-ticket-alt me-1"></i>{{ __('Unduh E-Ticket') }}</a>
                @endif
                <a href="{{ route('user_invoice', $data->invoice_no) }}" class="btn btn-ghost btn-sm"><i class="far fa-file-alt me-1"></i>{{ __('Invoice') }}</a>
                <button type="button" class="btn btn-ghost btn-sm" data-bs-toggle="collapse" data-bs-target="#detail{{ $data->id }}" aria-expanded="false" aria-controls="detail{{ $data->id }}">
                    <i class="fas fa-users me-1"></i>{{ __('Detail Peserta') }}
                </button>
                @if ($bookings->canCancel($data))
                    <button type="button" class="btn btn-sm btn-outline-danger ms-sm-auto" data-bs-toggle="modal" data-bs-target="#cancel{{ $data->id }}">
                        {{ $data->isPending() ? __('Batalkan') : __('Batalkan & Refund') }}
                    </button>
                @endif
            </div>

            @php $canEditPeople = $data->isActive() && $data->tour && $data->tour->tour_start_date > date('Y-m-d') && $data->participants->count(); @endphp
            <div class="collapse" id="detail{{ $data->id }}">
                <div class="px-3 pb-3 pt-1">
                    @if ($canEditPeople)
                        <form action="{{ route('user_booking_participants', $data->id) }}" method="POST" class="border rounded-3 p-3">
                            @csrf
                            <p class="xsmall text-muted mb-3"><i class="fas fa-pen me-1"></i>{{ __('Perbaiki nama atau nomor identitas peserta bila ada yang salah ketik. Jumlah peserta tidak bisa diubah di sini.') }}</p>
                            @foreach ($data->participants as $p)
                                <div class="row g-2 mb-2 align-items-center">
                                    <div class="col-12 col-sm-auto xsmall text-muted" style="min-width:70px">{{ $loop->iteration }}. {{ $p->type === 'child' ? __('Anak') : __('Dewasa') }}</div>
                                    <div class="col-sm">
                                        <label class="visually-hidden" for="pn{{ $p->id }}">{{ __('Nama lengkap') }}</label>
                                        <input type="text" id="pn{{ $p->id }}" name="participants[{{ $p->id }}][name]" value="{{ $p->name }}" class="form-control form-control-sm" required maxlength="100" placeholder="{{ __('Nama lengkap') }}">
                                    </div>
                                    <div class="col-sm-5">
                                        <label class="visually-hidden" for="pi{{ $p->id }}">{{ __('NIK / No. Paspor') }}</label>
                                        <input type="text" id="pi{{ $p->id }}" name="participants[{{ $p->id }}][id_number]" value="{{ $p->id_number }}" class="form-control form-control-sm" maxlength="50" placeholder="{{ __('NIK / No. Paspor') }}">
                                    </div>
                                </div>
                            @endforeach
                            <button type="submit" class="btn btn-primary btn-sm mt-1"><i class="far fa-save me-1"></i>{{ __('Simpan Data Peserta') }}</button>
                        </form>
                    @elseif ($data->participants->count())
                        <div class="table-responsive border rounded-3">
                            <table class="data-table">
                                <thead><tr><th>#</th><th>{{ __('Nama') }}</th><th>{{ __('NIK / Paspor') }}</th><th>{{ __('Kategori') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($data->participants as $p)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $p->name }}</td>
                                            <td>{{ $p->id_number ?: '-' }}</td>
                                            <td>{{ $p->type === 'child' ? __('Anak') : __('Dewasa') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="small text-muted mb-0">{{ __('Data peserta tidak tersedia untuk booking ini.') }}</p>
                    @endif
                    @php $paidRows = $data->payments->where('status', 'paid'); @endphp
                    @if ($paidRows->count())
                        <div class="mt-3">
                            <b class="small text-ink">{{ __('Riwayat Pembayaran') }}</b>
                            <ul class="list-unstyled small mb-0 mt-1">
                                @foreach ($paidRows as $pay)
                                    <li class="d-flex justify-content-between border-bottom py-1 gap-2">
                                        <span>{{ __($pay->typeLabel()) }} · {{ $pay->methodLabel() }} <span class="text-muted">· {{ $pay->paid_at?->translatedFormat('d M Y H:i') }}</span></span>
                                        <b>{{ $rp($pay->amount) }}</b>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($data->cancel_reason)
                        <p class="small mt-2 mb-0"><b>{{ __('Alasan pembatalan') }}:</b> {{ $data->cancel_reason }}</p>
                    @endif
                </div>
            </div>
        </article>

        @if ($bookings->canCancel($data))
            <div class="modal fade" id="cancel{{ $data->id }}" tabindex="-1" aria-labelledby="cancelLabel{{ $data->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" action="{{ route('user_booking_cancel', $data->id) }}" method="POST">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="cancelLabel{{ $data->id }}">{{ __('Batalkan booking :inv?', ['inv' => $data->invoice_no]) }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                        </div>
                        <div class="modal-body">
                            @if ($data->isPending())
                                <p>{{ __('Booking akan langsung dibatalkan dan kursi dilepas.') }}</p>
                            @else
                                <p>{{ __('Booking yang sudah dibayar akan diajukan refund dan diproses admin. Batas pengajuan: :d.', ['d' => $bookings->cancellationDeadline($data)->translatedFormat('d M Y')]) }}</p>
                            @endif
                            <label for="reason{{ $data->id }}" class="form-label">{{ __('Alasan (opsional)') }}</label>
                            <textarea name="cancel_reason" id="reason{{ $data->id }}" class="form-control" rows="3" maxlength="500"></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">{{ __('Kembali') }}</button>
                            <button type="submit" class="btn btn-danger">{{ __('Ya, batalkan') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @empty
        <div class="card">
            <div class="card-body">
                @include('front.partials.empty', [
                    'icon' => 'fas fa-suitcase-rolling',
                    'title' => __('Belum ada booking'),
                    'text' => __('Yuk cari paket wisata pertamamu!'),
                    'actionUrl' => route('packages'),
                    'actionLabel' => __('Jelajahi Paket'),
                ])
            </div>
        </div>
    @endforelse

    <div class="mt-3">{{ $all_data->appends(request()->query())->links() }}</div>

    @if ($waitlists->count())
        <h2 class="h5 mt-5 mb-3"><span class="h-icon"><i class="far fa-hourglass"></i></span>{{ __('Daftar Tunggu') }}</h2>
        <div class="card">
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>{{ __('Paket') }}</th><th>{{ __('Tanggal Tur') }}</th><th>{{ __('Jumlah') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($waitlists as $w)
                            <tr>
                                <td>
                                    @if ($w->tour?->package)
                                        <a href="{{ route('package', $w->tour->package->slug) }}" class="fw-semibold">{{ $w->tour->package->name }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ $fmt($w->tour->tour_start_date ?? null) }}</td>
                                <td class="text-nowrap">{{ $w->total_person }} {{ __('orang') }}</td>
                                <td>
                                    @if ($w->notified_at)
                                        <span class="status-pill status-success">{{ __('Kursi tersedia — segera pesan!') }}</span>
                                    @else
                                        <span class="status-pill status-neutral">{{ __('Menunggu kursi') }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <form action="{{ route('user_waitlist_leave', $w->id) }}" method="POST">
                                        @csrf
                                        <button class="btn btn-link btn-sm text-danger p-0">{{ __('Keluar') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
