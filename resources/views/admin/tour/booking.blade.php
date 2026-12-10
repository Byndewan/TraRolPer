@extends('admin.layout.master')

@section('main_content')
    @include('admin.layout.nav')
    @include('admin.layout.sidebar')





    <div class="main-content">
        <section class="section">
            <div class="section-header justify-content-between">
                <h1>Informasi Pemesanan</h1>
                <div class="ml-auto">
                    <a href="{{ route('admin_tour_index') }}" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Kembali</a>
                    <a href="{{ route('admin_booking_index', ['package_id' => request()->route('package_id'), 'tour_id' => request()->route('tour_id')]) }}" class="btn btn-outline-primary"><i class="fas fa-receipt"></i> Buka di Pemesanan</a>
                    @if (auth('admin')->user()?->can('manifest.infoPemesanan'))
                        <a href="{{ route('admin_booking_manifest', ['tour_id' => request()->route('tour_id')]) }}" class="btn btn-outline-secondary"><i class="fas fa-clipboard-list"></i> Manifest</a>
                    @endif
                    <a href="{{ route('admin_booking_trash') }}" class="btn btn-danger"><i class="fas fa-trash"></i> Sampah (
                        {{ $trashCount }} )</a>
                </div>
            </div>
            <div class="section-body">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered" id="example1">
                                        <thead>
                                            <tr>
                                                <th>SL</th>
                                                <th>
                                                    No Faktur
                                                </th>
                                                <th>
                                                    Info Pengguna
                                                </th>
                                                <th style="width: 1%; white-space: nowrap;" class="text-center">
                                                    Jumlah Orang
                                                </th>
                                                <th style="width: 1%; white-space: nowrap;" class="text-center">
                                                    Total Bayar
                                                </th>
                                                <th style="width: 1%; white-space: nowrap;" class="text-center">
                                                    Metode Pembayaran
                                                </th>
                                                <th style="width: 1%; white-space: nowrap;" class="text-center">
                                                    Status Pembayaran
                                                </th>
                                                <th style="width: 1%; white-space: nowrap;" class="text-center">
                                                    Aksi
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($all_data as $data)
                                                @php
                                                    $waMessagePen =
                                                        'Halo ' .
                                                        $data->user->name .
                                                        ', pesanan tour Anda dengan invoice: ' .
                                                        $data->invoice_no .
                                                        ' telah kami setujui. Terima kasih!';
                                                    $waMessage =
                                                    'Halo ' .
                                                    $data->user->name .
                                                    ', pesanan tour Anda dengan invoice: ' .
                                                    $data->invoice_no .
                                                    ' telah kami Konfirmasi, Silahkan cek website nya kembali Terima kasih!';
                                                    $waLinkPen =
                                                        'https://wa.me/' .
                                                        $data->user->phone .
                                                        '?text=' .
                                                        urlencode($waMessagePen);
                                                    $waLink =
                                                    'https://wa.me/' .
                                                    $data->user->phone .
                                                    '?text=' .
                                                    urlencode($waMessage);
                                                @endphp


                                                <tr>
                                                    <td style="width: 1%; white-space: nowrap;"
                                                        class="pt_10 pb_10 text-center">
                                                        {{ $loop->iteration }}
                                                    </td>
                                                    <td>
                                                        {{ $data->invoice_no }}
                                                    </td>
                                                    <td style="max-width: 250px; font-size: 0.85rem;">
                                                        <div class="mb-1 d-flex">
                                                            <strong class="me-1">Nama:</strong>
                                                            <span class="text-truncate">{{ $data->user->name }}</span>
                                                        </div>
                                                        <div class="mb-1 d-flex">
                                                            <strong class="me-1">Email:</strong>
                                                            <a href="mailto:{{ $data->user->email }}"
                                                                class="text-truncate text-decoration-none">
                                                                {{ $data->user->email }}
                                                            </a>
                                                        </div>
                                                        <div class="d-flex">
                                                            <strong class="me-1">Telpon:</strong>
                                                            <a href="https://wa.me/{{ $data->user->phone }}?text={{ urlencode($waMessage) }}"
                                                                class="text-truncate text-decoration-none">
                                                                +62 {{ $data->user->phone }}
                                                            </a>
                                                        </div>
                                                    </td>



                                                    <td style="width: 1%; white-space: nowrap;"
                                                        class="pt_10 pb_10 text-center">
                                                        {{ $data->total_person }}
                                                        <div class="small text-muted">{{ $data->adult_count }} dewasa{{ $data->child_count ? ', ' . $data->child_count . ' anak' : '' }}</div>
                                                        @if ($data->participants->count())
                                                            <a href="#" class="small" data-bs-toggle="modal" data-bs-target="#participants{{ $data->id }}">Lihat peserta</a>
                                                        @endif
                                                    </td>
                                                    <td style="width: 1%; white-space: nowrap;"
                                                        class="pt_10 pb_10 text-center">
                                                        Rp{{ number_format((float) $data->paid_amount, 0, ',', '.') }}
                                                        @if ($data->discount_amount > 0)
                                                            <div class="small text-success">Voucher -Rp{{ number_format($data->discount_amount, 0, ',', '.') }}</div>
                                                        @endif
                                                    </td>
                                                    <td style="width: 1%; white-space: nowrap;"
                                                        class="pt_10 pb_10 text-start">
                                                        <p class="mt-3">{{ $data->paymentMethodLabel() }}</p>
                                                    </td>
                                                    <td style="width: 1%; white-space: nowrap;"
                                                        class="pt_10 pb_10 text-center">
                                                        <span class="badge" style="background: {{ $data->statusColor() }}; color:#fff;">{{ $data->statusLabel() }}</span>
                                                        @if ($data->isPending())
                                                            <br>
                                                            <form id="approveForm-{{ $data->id }}" action="{{ route('admin_tour_booking_approve', $data->id) }}" method="POST" class="mt-2" style="display: inline;">
                                                                @csrf
                                                                <button type="button" class="btn btn-warning btn-sm" onclick="submitAndWa({{ $data->id }}, '{{ $waLinkPen }}')">Setujui & Kirim WA</button>
                                                            </form>
                                                        @elseif ($data->payment_status === \App\Models\Booking::REFUND_REQUESTED)
                                                            <div class="small text-muted mt-1" style="white-space: normal; max-width: 200px;">Alasan: {{ $data->cancel_reason ?: '-' }}</div>
                                                            @if (auth('admin')->user()?->can('refund.infoPemesanan'))
                                                                <form action="{{ route('admin_booking_refund_approve', $data->id) }}" method="POST" class="mt-1"
                                                                    onsubmit="return confirm('Setujui refund {{ $data->invoice_no }}?{{ $data->payment_method === 'Stripe' && $data->stripe_payment_intent ? ' Dana akan dikembalikan otomatis lewat Stripe.' : ' Dana harus dikembalikan manual.' }}');">
                                                                    @csrf
                                                                    <button class="btn btn-success btn-sm">Setujui Refund</button>
                                                                </form>
                                                                <form action="{{ route('admin_booking_refund_reject', $data->id) }}" method="POST" class="mt-1"
                                                                    onsubmit="return confirm('Tolak refund dan aktifkan kembali booking ini?');">
                                                                    @csrf
                                                                    <button class="btn btn-outline-danger btn-sm">Tolak</button>
                                                                </form>
                                                            @endif
                                                        @endif
                                                    </td>
                                                    <td class="pt_10 pb_10">
                                                        <div class="dropdown">
                                                            <button class="btn btn-primary btn-sm dropdown-toggle"
                                                                type="button" data-bs-toggle="dropdown"
                                                                aria-expanded="false">
                                                                Aksi
                                                            </button>
                                                            <ul class="dropdown-menu">
                                                                <li>
                                                                    <a class="dropdown-item text-danger"
                                                                        href="{{ route('admin_tour_booking_delete', $data->id) }}"
                                                                        onclick="return confirm('Pemesanan ini akan dipindahkan ke sampah, apakah Anda yakin?');">
                                                                        <i class="fas fa-trash me-1"></i> Hapus
                                                                    </a>
                                                                </li>
                                                                <li>
                                                                    <a class="dropdown-item text-success" target="_blank"
                                                                        href="https://wa.me/{{ $data->user->phone }}?text={{ urlencode($waMessage) }}"
                                                                        class="text-truncate text-decoration-none">
                                                                    <i class="fab
                                                                        fa-whatsapp me-1"></i> WhatsApp
                                                                    </a>
                                                                </li>
                                                                <li>
                                                                    <a href="{{ route('admin_tour_invoice', $data->invoice_no) }}"
                                                                        class="text-decoration-none dropdown-item text-info"
                                                                        target="_blank"><i
                                                                            class="fas fa-file-invoice-dollar"></i> Lihat
                                                                        Faktur</a>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </td>

                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        @foreach ($all_data as $data)
                            @if ($data->participants->count())
                                <div class="modal fade" id="participants{{ $data->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Peserta {{ $data->invoice_no }}</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                            </div>
                                            <div class="modal-body">
                                                <table class="table table-sm table-bordered">
                                                    <tr><th>#</th><th>Nama</th><th>NIK / Paspor</th><th>Kategori</th></tr>
                                                    @foreach ($data->participants as $p)
                                                        <tr>
                                                            <td>{{ $loop->iteration }}</td>
                                                            <td>{{ $p->name }}</td>
                                                            <td>{{ $p->id_number ?: '-' }}</td>
                                                            <td>{{ $p->type === 'child' ? 'Anak' : 'Dewasa' }}</td>
                                                        </tr>
                                                    @endforeach
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endforeach

                        <div class="card">
                            <div class="card-header"><h4>Daftar Tunggu ({{ $waitlists->count() }})</h4></div>
                            <div class="card-body">
                                @if ($waitlists->count())
                                    <div class="table-responsive">
                                        <table class="table table-bordered">
                                            <tr><th>#</th><th>Pengguna</th><th>Jumlah Orang</th><th>Mendaftar</th><th>Status</th></tr>
                                            @foreach ($waitlists as $w)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>{{ $w->user->name ?? '-' }}<div class="small text-muted">{{ $w->user->email ?? '' }}</div></td>
                                                    <td>{{ $w->total_person }}</td>
                                                    <td>{{ $w->created_at->translatedFormat('d M Y H:i') }}</td>
                                                    <td>{{ $w->notified_at ? 'Sudah diberi tahu ' . $w->notified_at->translatedFormat('d M Y H:i') : 'Menunggu' }}</td>
                                                </tr>
                                            @endforeach
                                        </table>
                                    </div>
                                @else
                                    <p class="text-muted mb-0">Belum ada pengguna di daftar tunggu tur ini.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

<script>
    function submitAndWa(id, waLinkPen) {
        if (confirm('Setujui pesanan dan kirim WhatsApp ke user?')) {
            window.open(waLinkPen, '_blank');

            setTimeout(() => {
                document.getElementById(`approveForm-${id}`).submit();
            }, 250);
        }
    }
</script>
@endsection
