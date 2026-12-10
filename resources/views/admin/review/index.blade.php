@extends('admin.layout.master')

@section('main_content')
    @include('admin.layout.nav')
    @include('admin.layout.sidebar')
    @php
        $me = auth('admin')->user();
        $canApprove = $me?->can('approve.ulasan');
        $canReply = $me?->can('balas.ulasan');
        $canDelete = $me?->can('hapus.ulasan');
    @endphp
        <div class="main-content">
            <section class="section">
                <div class="section-header justify-content-between">
                    <h1>Ulasan</h1>
                    <div class="ml-auto">
                        <a href="{{ route('admin_review_index') }}" class="btn {{ request('status') ? 'btn-outline-primary' : 'btn-primary' }}">Semua</a>
                        <a href="{{ route('admin_review_index', ['status' => 'pending']) }}" class="btn {{ request('status') === 'pending' ? 'btn-primary' : 'btn-outline-primary' }}">
                            Menunggu Moderasi ({{ $pendingCount }})
                        </a>
                        {{-- sebelumnya salah ketik 'samapah.ulasan' sehingga tombol ini tidak pernah tampil --}}
                        @if ($me?->can('sampah.ulasan'))
                        <a href="{{ route('admin_review_trash') }}" class="btn btn-danger mr_10"><i class="fas fa-trash"></i> Sampah ( {{ $trashCount }} )</a>
                        @endif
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
                                                    <th>Paket</th>
                                                    <th>Pengguna</th>
                                                    <th>Rating</th>
                                                    <th style="min-width: 280px">Komentar & Balasan</th>
                                                    <th>Status</th>
                                                    <th>Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($reviews as $item)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>
                                                        {{ $item->package->name ?? '-' }}<br>
                                                        @if ($item->package)
                                                            <a href="{{ route('package', $item->package->slug) }}" target="_blank">Lihat Paket</a>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        {{ $item->user->name ?? '-' }}<br>
                                                        <span class="small text-muted">{{ $item->user->email ?? '' }}</span>
                                                    </td>
                                                    <td class="text-nowrap">
                                                        @for ($i = 1; $i <= 5; $i++)
                                                            <i class="{{ $i <= $item->rating ? 'fas' : 'far' }} fa-star"></i>
                                                        @endfor
                                                    </td>
                                                    <td>
                                                        <div>{!! nl2br(e($item->comment)) !!}</div>
                                                        <div class="small text-muted mb-2">{{ $item->created_at->translatedFormat('d M Y H:i') }}</div>
                                                        @if ($canReply)
                                                            <form action="{{ route('admin_review_reply', $item->id) }}" method="POST">
                                                                @csrf
                                                                <textarea name="admin_reply" class="form-control form-control-sm mb-1" rows="2" maxlength="2000"
                                                                    placeholder="Tulis balasan untuk pelanggan..." aria-label="Balasan admin">{{ $item->admin_reply }}</textarea>
                                                                <button class="btn btn-sm btn-outline-primary">{{ $item->admin_reply ? 'Perbarui Balasan' : 'Kirim Balasan' }}</button>
                                                            </form>
                                                        @elseif ($item->admin_reply)
                                                            <div class="small p-2" style="background:#efefef">Balasan: {{ $item->admin_reply }}</div>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if ($item->status === \App\Models\Review::PENDING)
                                                            <span class="badge" style="background:#ffc107; color:#2c2c2c">Menunggu</span>
                                                        @else
                                                            <span class="badge" style="background:#11af33; color:#fff">Tampil</span>
                                                        @endif
                                                    </td>
                                                    <td class="pt_10 pb_10 text-nowrap">
                                                        @if ($canApprove && $item->status === \App\Models\Review::PENDING)
                                                            <form action="{{ route('admin_review_approve', $item->id) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <button class="btn btn-success" title="Setujui"><i class="fas fa-check"></i></button>
                                                            </form>
                                                        @endif
                                                        @if ($canDelete)
                                                            <a href="{{ route('admin_review_delete',$item->id) }}" class="btn btn-danger" title="Hapus"
                                                                onClick="return confirm('Ulasan akan dipindahkan ke sampah. Lanjutkan?');"><i class="fas fa-trash"></i></a>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
@endsection
