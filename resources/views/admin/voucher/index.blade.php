@extends('admin.layout.master')

@section('main_content')
    @include('admin.layout.nav')
    @include('admin.layout.sidebar')
    @php $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.'); @endphp
    <div class="main-content">
        <section class="section">
            <div class="section-header justify-content-between">
                <h1>Voucher / Kode Promo</h1>
                <div class="ml-auto">
                    @if (auth('admin')->user()?->can('tambah.voucher'))
                        <a href="{{ route('admin_voucher_create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Voucher</a>
                    @endif
                </div>
            </div>
            <div class="section-body">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered" id="example1">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Diskon</th>
                                        <th>Syarat</th>
                                        <th>Masa Berlaku</th>
                                        <th>Terpakai</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($vouchers as $v)
                                        <tr>
                                            <td><b>{{ $v->code }}</b><div class="small text-muted">{{ $v->description }}</div></td>
                                            <td>
                                                {{ $v->type === 'percent' ? rtrim(rtrim(number_format($v->value, 2, ',', '.'), '0'), ',') . '%' : $rp($v->value) }}
                                                @if ($v->max_discount)
                                                    <div class="small text-muted">maks. {{ $rp($v->max_discount) }}</div>
                                                @endif
                                            </td>
                                            <td class="small">{{ $v->min_purchase ? 'Min. ' . $rp($v->min_purchase) : '-' }}</td>
                                            <td class="small">
                                                {{ $v->valid_from?->translatedFormat('d M Y') ?? 'Kapan saja' }} –
                                                {{ $v->valid_until?->translatedFormat('d M Y') ?? 'tanpa batas' }}
                                            </td>
                                            <td>{{ $v->used_count }}{{ $v->usage_limit ? ' / ' . $v->usage_limit : '' }}</td>
                                            <td>
                                                @if ($v->is_active)
                                                    <span class="badge" style="background:#11af33; color:#fff">Aktif</span>
                                                @else
                                                    <span class="badge" style="background:#6c757d; color:#fff">Nonaktif</span>
                                                @endif
                                            </td>
                                            <td class="text-nowrap">
                                                @if (auth('admin')->user()?->can('edit.voucher'))
                                                    <a href="{{ route('admin_voucher_edit', $v->id) }}" class="btn btn-primary btn-sm" title="Edit"><i class="fas fa-edit"></i></a>
                                                @endif
                                                @if (auth('admin')->user()?->can('hapus.voucher'))
                                                    <form action="{{ route('admin_voucher_delete', $v->id) }}" method="POST" class="d-inline"
                                                        onsubmit="return confirm('Hapus voucher {{ $v->code }}? Voucher yang sudah dipakai hanya akan dinonaktifkan.');">
                                                        @csrf
                                                        <button class="btn btn-danger btn-sm" title="Hapus"><i class="fas fa-trash"></i></button>
                                                    </form>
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
        </section>
    </div>
@endsection
