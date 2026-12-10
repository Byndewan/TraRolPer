@extends('admin.layout.master')

@section('title', 'Booking ' . $booking->invoice_no)

@php

    $adm = auth('admin')->user();
    $b = $booking;
    $u = $b->user;
    $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
    $fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->translatedFormat('d M Y') : '-';
    $dt = fn ($d) => $d ? $d->translatedFormat('d M Y, H:i') : null;
    $adults = $b->adult_count ?: $b->total_person;
    $waLink = $adm?->can('whatsapp.infoPemesanan') ? \App\Support\BookingWhatsapp::link($b) : null;
    $back = str_contains(url()->previous(), '/admin/pemesanan') && !str_contains(url()->previous(), '/admin/pemesanan/' . $b->id)
        ? url()->previous() : route('admin_booking_index');
    $isRefund = $b->payment_status === \App\Models\Booking::REFUND_REQUESTED;
    $canEdit = !$b->trashed() && $adm?->can('ubah.infoPemesanan');
    $nextType = $b->trashed() ? null : $b->nextPaymentType();
    $approveLabel = ['dp' => 'Konfirmasi DP ' . $rp($b->amountDueNow()), 'balance' => 'Konfirmasi pelunasan ' . $rp($b->amountDueNow())][$nextType] ?? 'Setujui pembayaran';

    // Riwayat dari kolom waktu yang tersedia
    $timeline = [[$b->createdByAdmin ? 'Booking dibuat oleh admin ' . $b->createdByAdmin->name : 'Booking dibuat', $dt($b->created_at), 'ok']];
    if ($b->isPending() && $b->expires_at) $timeline[] = ['Batas pembayaran', $dt($b->expires_at), 'warn'];
    $paidPayments = $b->payments->where('status', 'paid');
    foreach ($paidPayments as $pay) {
        $timeline[] = [$pay->typeLabel() . ' ' . $rp($pay->amount) . ' (' . $pay->methodLabel() . ')', $dt($pay->paid_at), 'ok'];
    }
    if ($paidPayments->isEmpty() && $b->paid_at) $timeline[] = ['Pembayaran diterima', $dt($b->paid_at), 'ok'];
    if ($b->isPartial() && $b->balance_due_at) $timeline[] = ['Batas pelunasan', $dt($b->balance_due_at), $b->balance_due_at->isPast() ? 'bad' : 'warn'];
    if ($b->reminder_sent_at) $timeline[] = ['Pengingat keberangkatan dikirim', $dt($b->reminder_sent_at), 'ok'];
    if ($b->cancelled_at) {
        $label = match ($b->payment_status) {
            \App\Models\Booking::REFUND_REQUESTED => 'Pengajuan refund',
            \App\Models\Booking::REFUNDED => 'Dibatalkan, refund disetujui',
            \App\Models\Booking::EXPIRED => 'Kedaluwarsa',
            default => 'Dibatalkan',
        };
        $timeline[] = [$label, $dt($b->cancelled_at), $b->payment_status === \App\Models\Booking::REFUND_REQUESTED ? 'warn' : 'bad'];
    }
    if ($b->trashed()) $timeline[] = ['Dipindahkan ke sampah', $dt($b->deleted_at), 'muted'];
@endphp

@section('main_content')
    @include('admin.layout.nav')
    @include('admin.layout.sidebar')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <a href="{{ $back }}" class="btn btn-light btn-sm" aria-label="Kembali"><i class="fas fa-arrow-left"></i></a>
                <h1>Booking {{ $b->invoice_no }}</h1>
                <span class="adm-status st-{{ $b->statusTone() }}">{{ $b->statusLabel() }}</span>
            </div>

            <div class="section-body">
                @if ($b->trashed())
                    <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2">
                        <i class="fas fa-trash-alt"></i>
                        <span>Booking ini ada di sampah.</span>
                        @if ($adm?->can('sampah.infoPemesanan'))
                            <a href="{{ route('admin_booking_trash_restore', $b->id) }}" class="btn btn-sm btn-light ms-auto">Pulihkan</a>
                        @endif
                    </div>
                @endif

                <div class="row g-4">
                    <div class="col-lg-8">
                        {{-- Perjalanan --}}
                        <div class="card">
                            <div class="card-header"><h4>Perjalanan</h4></div>
                            <div class="card-body">
                                <div class="adm-trip">
                                    @if ($b->package?->featured_photo)
                                        <img src="{{ asset('uploads/' . $b->package->featured_photo) }}" alt="">
                                    @endif
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark fs-6">{{ $b->package->name ?? 'Paket tidak ditemukan' }}</div>
                                        <div class="small text-muted"><i class="far fa-calendar me-1"></i>{{ $fmt($b->tour->tour_start_date ?? null) }} &ndash; {{ $fmt($b->tour->tour_end_date ?? null) }}</div>
                                        <div class="d-flex flex-wrap gap-3 mt-2 small">
                                            @if ($b->tour && $b->package)
                                                <a href="{{ route('admin_booking_index', ['package_id' => $b->package_id, 'tour_id' => $b->tour_id]) }}"><i class="fas fa-list me-1"></i>Booking lain di keberangkatan ini</a>
                                                <a href="{{ route('admin_tour_booking', [$b->tour_id, $b->package_id]) }}"><i class="fas fa-users me-1"></i>Daftar peserta tur</a>
                                            @endif
                                            @if ($b->package?->slug)
                                                <a href="{{ route('package', $b->package->slug) }}" target="_blank" rel="noopener"><i class="fas fa-external-link-alt me-1"></i>Halaman paket</a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Peserta --}}
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h4>Peserta ({{ $b->total_person }})</h4>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="small text-muted">{{ $adults }} dewasa{{ $b->child_count ? ', ' . $b->child_count . ' anak' : '' }}</span>
                                    @if ($canEdit && $b->isActive() && $b->participants->count())
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalPeserta"><i class="fas fa-pen"></i> Ubah</button>
                                    @endif
                                </div>
                            </div>
                            <div class="card-body p-0">
                                @if ($b->participants->count())
                                    <div class="table-responsive">
                                        <table class="table mb-0">
                                            <thead><tr><th style="width:48px">#</th><th>Nama</th><th>NIK / Paspor</th><th>Kategori</th></tr></thead>
                                            <tbody>
                                                @foreach ($b->participants as $p)
                                                    <tr>
                                                        <td>{{ $loop->iteration }}</td>
                                                        <td class="fw-semibold text-dark">{{ $p->name }}</td>
                                                        <td>{{ $p->id_number ?: '-' }}</td>
                                                        <td><span class="badge {{ $p->type === 'child' ? 'bg-info' : 'bg-secondary' }}">{{ $p->type === 'child' ? 'Anak' : 'Dewasa' }}</span></td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <p class="text-muted p-4 mb-0">Data peserta tidak tersedia (booking dibuat sebelum fitur data peserta).</p>
                                @endif
                            </div>
                        </div>

                        {{-- Pembayaran --}}
                        <div class="card">
                            <div class="card-header"><h4>Pembayaran</h4></div>
                            <div class="card-body">
                                <dl class="adm-kv">
                                    <dt>Metode</dt><dd>{{ $b->paymentMethodLabel() ?: '-' }}@if ($b->isDp()) <span class="badge bg-info ms-1">DP</span>@endif</dd>
                                    <dt>Subtotal</dt><dd>{{ $rp($b->subtotal ?? $b->paid_amount) }}</dd>
                                    @if ($b->discount_amount > 0)
                                        <dt>Diskon</dt><dd class="text-success">&minus;{{ $rp($b->discount_amount) }} @if ($b->voucher)<span class="badge bg-success ms-1">{{ $b->voucher->code }}</span>@endif</dd>
                                    @endif
                                    @if ($b->stripe_payment_intent)
                                        <dt>Ref. Stripe</dt><dd class="small font-monospace">{{ $b->stripe_payment_intent }}</dd>
                                    @endif
                                    @if ($b->isPending() && $b->expires_at)
                                        <dt>Batas bayar</dt><dd>{{ $dt($b->expires_at) }}{{ $b->expires_at->isPast() ? ' (lewat)' : '' }}</dd>
                                    @endif
                                    @if ($b->isDp())
                                        <dt>Nominal DP</dt><dd>{{ $rp($b->dp_amount) }}</dd>
                                    @endif
                                    @if ($b->balance_due_at && $b->balance() > 0)
                                        <dt>Batas pelunasan</dt><dd class="{{ $b->balance_due_at->isPast() ? 'text-danger fw-semibold' : '' }}">{{ $fmt($b->balance_due_at) }}{{ $b->balance_due_at->isPast() ? ' (lewat)' : '' }}</dd>
                                    @endif
                                </dl>
                                <div class="adm-total"><span>Total tagihan</span><b>{{ $rp($b->paid_amount) }}</b></div>
                                <div class="d-flex justify-content-between small mt-2 px-1">
                                    <span class="text-muted">Sudah diterima <b class="text-dark">{{ $rp($b->amountPaid()) }}</b></span>
                                    <span class="text-muted">Sisa <b class="{{ $b->balance() > 0 && $b->isActive() ? 'text-danger' : 'text-dark' }}">{{ $rp($b->balance()) }}</b></span>
                                </div>

                                @if ($b->payments->count())
                                    <div class="table-responsive mt-3">
                                        <table class="table table-sm mb-0">
                                            <thead><tr><th>Transaksi</th><th>Jenis</th><th>Metode</th><th>Status</th><th class="text-end">Nominal</th></tr></thead>
                                            <tbody>
                                                @foreach ($b->payments as $pay)
                                                    <tr>
                                                        <td class="small"><span class="font-monospace">{{ $pay->code }}</span>
                                                            <div class="text-muted">{{ $dt($pay->paid_at ?? $pay->created_at) }}@if ($pay->admin) &middot; dicatat {{ $pay->admin->name }}@endif</div>
                                                            @if ($pay->reference)<div class="text-muted">Ref: {{ $pay->reference }}</div>@endif
                                                            @if ($pay->note)<div class="text-muted">{{ $pay->note }}</div>@endif
                                                        </td>
                                                        <td class="small">{{ $pay->typeLabel() }}</td>
                                                        <td class="small">{{ $pay->methodLabel() }}</td>
                                                        <td><span class="adm-status st-{{ ['paid' => 'success', 'pending' => 'warning', 'failed' => 'danger'][$pay->status] ?? 'neutral' }}">{{ $pay->statusLabel() }}</span></td>
                                                        <td class="text-end fw-semibold">{{ $rp($pay->amount) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        {{-- Tindakan --}}
                        <div class="card" id="tindakan">
                            <div class="card-header"><h4>Tindakan</h4></div>
                            <div class="card-body">
                                @if ($isRefund && $b->cancel_reason)
                                    <div class="adm-note mb-3"><b class="d-block text-dark mb-1">Alasan pembatalan</b>{{ $b->cancel_reason }}</div>
                                @elseif ($b->cancel_reason)
                                    <div class="adm-note mb-3"><b class="d-block text-dark mb-1">Catatan pembatalan</b>{{ $b->cancel_reason }}</div>
                                @endif

                                <div class="adm-actions">
                                    @if ($nextType && $adm?->can('approve.infoPemesanan'))
                                        <form action="{{ route('admin_tour_booking_approve', $b->id) }}" method="POST" onsubmit="return confirm(@js('Konfirmasi pembayaran ' . $rp($b->amountDueNow()) . ' untuk ' . $b->invoice_no . '?' . ($nextType === 'dp' ? ' Booking menjadi DP Dibayar.' : ' Booking menjadi LUNAS dan e-ticket dikirim ke pelanggan.')))">
                                            @csrf
                                            <button class="btn btn-primary"><i class="fas fa-check"></i> {{ $approveLabel }}</button>
                                        </form>
                                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalBayar"><i class="fas fa-cash-register"></i> Catat pembayaran lain</button>
                                        @if ($b->isOnline())
                                            <p class="small text-muted mb-0">Pembayaran online terkonfirmasi otomatis. Konfirmasi manual hanya bila dana sudah dipastikan masuk.</p>
                                        @endif
                                    @endif

                                    @if ($canEdit && $b->isActive())
                                        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalJadwal" @disabled($rescheduleTours->isEmpty())>
                                            <i class="far fa-calendar-alt"></i> Pindah jadwal
                                        </button>
                                        @if ($rescheduleTours->isEmpty())
                                            <p class="small text-muted mb-0">Belum ada jadwal lain yang akan datang untuk paket ini.</p>
                                        @endif
                                    @endif

                                    @if (!$b->trashed() && $isRefund && $adm?->can('refund.infoPemesanan'))
                                        <form action="{{ route('admin_booking_refund_approve', $b->id) }}" method="POST"
                                            onsubmit="return confirm(@js('Setujui refund ' . $b->invoice_no . '?' . ($b->payment_method === 'Stripe' && $b->stripe_payment_intent ? ' Dana dikembalikan otomatis lewat Stripe.' : ' Dana harus dikembalikan manual ke pelanggan.')))">
                                            @csrf
                                            <button class="btn btn-primary"><i class="fas fa-undo"></i> Setujui refund {{ $rp($b->paid_amount) }}</button>
                                        </form>
                                        <form action="{{ route('admin_booking_refund_reject', $b->id) }}" method="POST" onsubmit="return confirm('Tolak refund dan aktifkan kembali booking ini?')">
                                            @csrf
                                            <button class="btn btn-outline-danger"><i class="fas fa-times"></i> Tolak refund</button>
                                        </form>
                                        @if ($canCancelDeadline)
                                            <p class="small text-muted mb-0">Batas pengajuan refund: {{ $canCancelDeadline->translatedFormat('d M Y') }}.</p>
                                        @endif
                                    @endif

                                    @if ($waLink)
                                        <a href="{{ $waLink }}" target="_blank" rel="noopener" class="btn btn-success"><i class="fab fa-whatsapp"></i> WhatsApp pemesan</a>
                                    @endif
                                    @if ($adm?->can('infofaktur.infoPemesanan'))
                                        <a href="{{ route('admin_tour_invoice', $b->invoice_no) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary"><i class="fas fa-file-invoice"></i> Lihat faktur</a>
                                    @endif
                                    @if ($canEdit && $b->isActive())
                                        <button type="button" class="btn btn-link text-danger" data-bs-toggle="modal" data-bs-target="#modalBatal"><i class="fas fa-ban"></i> Batalkan booking</button>
                                    @endif
                                    @if (!$b->trashed() && $adm?->can('hapus.infoPemesanan'))
                                        <a href="{{ route('admin_tour_booking_delete', ['id' => $b->id, 'from' => 'manage']) }}" class="btn btn-link text-danger" onclick="return confirm(@js('Pindahkan booking ' . $b->invoice_no . ' ke sampah?'))"><i class="fas fa-trash"></i> Pindahkan ke sampah</a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Pemesan --}}
                        <div class="card">
                            <div class="card-header"><h4>Pemesan</h4></div>
                            <div class="card-body">
                                @if ($u)
                                    <div class="adm-person mb-3">
                                        @if ($u->photo && file_exists(public_path('uploads/' . $u->photo)))
                                            <img src="{{ asset('uploads/' . $u->photo) }}" alt="" class="adm-avatar" style="width:46px;height:46px">
                                        @else
                                            <span class="adm-avatar" style="width:46px;height:46px">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                                        @endif
                                        <div class="min-w-0"><b>{{ $u->name }}</b><span>Pelanggan sejak {{ $u->created_at?->translatedFormat('M Y') }}</span></div>
                                    </div>
                                    <dl class="adm-kv">
                                        <dt>Email</dt><dd><a href="mailto:{{ $u->email }}">{{ $u->email }}</a></dd>
                                        <dt>Telepon</dt><dd>{{ $u->phone ?: '-' }}</dd>
                                        @php $addr = collect([$u->address, $u->city, $u->state, $u->country, $u->zip])->filter(fn ($v) => !preg_match('/^[\s#\-.]*$/', (string) $v))->implode(', '); @endphp
                                        @if ($addr)<dt>Alamat</dt><dd>{{ $addr }}</dd>@endif
                                    </dl>
                                    <a href="{{ route('admin_booking_index', ['q' => $u->email]) }}" class="small d-inline-block mt-3"><i class="fas fa-history me-1"></i>Semua booking pemesan ini</a>
                                @else
                                    <p class="text-muted mb-0">Akun pemesan sudah dihapus.</p>
                                @endif
                            </div>
                        </div>

                        {{-- Riwayat --}}
                        <div class="card">
                            <div class="card-header"><h4>Riwayat</h4></div>
                            <div class="card-body">
                                <ul class="adm-timeline">
                                    @foreach ($timeline as [$label, $when, $tone])
                                        <li><span class="dot {{ $tone === 'ok' ? '' : $tone }}"></span><b>{{ $label }}</b><span>{{ $when }}</span></li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    @if ($nextType && $adm?->can('approve.infoPemesanan'))
        <div class="modal fade" id="modalBayar" tabindex="-1" aria-labelledby="modalBayarLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" action="{{ route('admin_booking_payment', $b->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalBayarLabel">Catat pembayaran</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">Sisa tagihan {{ $rp($b->balance()) }}. Nominal kurang dari sisa tagihan dicatat sebagai DP; booking otomatis lunas bila sisa tagihan terpenuhi.</p>
                        <div class="mb-3">
                            <label class="form-label" for="payAmount">Nominal (Rp)</label>
                            <input type="number" min="1" max="{{ (int) ceil($b->balance()) }}" step="1" class="form-control" id="payAmount" name="amount" value="{{ (int) round($b->amountDueNow()) }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="payMethod">Metode</label>
                            <select class="form-select" id="payMethod" name="method">
                                @foreach ($adminMethods as $m)
                                    <option value="{{ $m }}">{{ \App\Models\Booking::methodLabel($m) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="payNote">Catatan (opsional)</label>
                            <input type="text" class="form-control" id="payNote" name="note" maxlength="250" placeholder="mis. transfer BCA a.n. pemesan">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan pembayaran</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($canEdit && $b->isActive())
        <div class="modal fade" id="modalJadwal" tabindex="-1" aria-labelledby="modalJadwalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" action="{{ route('admin_booking_reschedule', $b->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalJadwalLabel">Pindah jadwal</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">Jadwal sekarang: {{ $fmt($b->tour->tour_start_date ?? null) }}. Butuh {{ $b->total_person }} kursi di jadwal tujuan. Harga tidak berubah; pelanggan diberi tahu lewat email.</p>
                        <label class="form-label" for="newTour">Jadwal tujuan</label>
                        <select class="form-select" id="newTour" name="tour_id" required>
                            @foreach ($rescheduleTours as $t)
                                @php $left = $t->remainingSeats(); @endphp
                                <option value="{{ $t->id }}" @disabled($left !== null && $left < $b->total_person)>
                                    {{ $fmt($t->tour_start_date) }} – {{ $fmt($t->tour_end_date) }} ({{ $left === null ? 'kursi tak terbatas' : 'sisa ' . $left . ' kursi' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Pindahkan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="modalBatal" tabindex="-1" aria-labelledby="modalBatalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" action="{{ route('admin_booking_cancel', $b->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalBatalLabel">Batalkan {{ $b->invoice_no }}?</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small">Kursi dilepas dan pelanggan diberi tahu lewat email.
                            @if ($b->amountPaid() > 0)
                                <b>Dana {{ $rp($b->amountPaid()) }} yang sudah masuk tidak dikembalikan otomatis.</b> Bila perlu dikembalikan, proses manual.
                            @endif
                        </p>
                        <label class="form-label" for="cancelReason">Alasan</label>
                        <textarea class="form-control" id="cancelReason" name="reason" rows="3" maxlength="500" placeholder="mis. pelunasan tidak dibayar sampai batas waktu"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Kembali</button>
                        <button type="submit" class="btn btn-danger">Ya, batalkan</button>
                    </div>
                </form>
            </div>
        </div>

        @if ($b->participants->count())
            <div class="modal fade" id="modalPeserta" tabindex="-1" aria-labelledby="modalPesertaLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                    <form class="modal-content" action="{{ route('admin_booking_participants', $b->id) }}" method="POST">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalPesertaLabel">Ubah data peserta</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-muted">Jumlah dan kategori peserta tidak bisa diubah karena memengaruhi harga.</p>
                            @foreach ($b->participants as $p)
                                <div class="row g-2 mb-2 align-items-center">
                                    <div class="col-sm-2 small text-muted">{{ $loop->iteration }}. {{ $p->type === 'child' ? 'Anak' : 'Dewasa' }}</div>
                                    <div class="col-sm-6">
                                        <label class="visually-hidden" for="ap{{ $p->id }}">Nama</label>
                                        <input type="text" class="form-control" id="ap{{ $p->id }}" name="participants[{{ $p->id }}][name]" value="{{ $p->name }}" maxlength="100" required>
                                    </div>
                                    <div class="col-sm-4">
                                        <label class="visually-hidden" for="ai{{ $p->id }}">NIK / Paspor</label>
                                        <input type="text" class="form-control" id="ai{{ $p->id }}" name="participants[{{ $p->id }}][id_number]" value="{{ $p->id_number }}" maxlength="50" placeholder="NIK / Paspor">
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
@endsection
