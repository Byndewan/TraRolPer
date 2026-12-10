@extends('admin.layout.master')

@section('main_content')
    @include('admin.layout.nav')
    @include('admin.layout.sidebar')
    @php $editing = $voucher->exists; @endphp
    <div class="main-content">
        <section class="section">
            <div class="section-header justify-content-between">
                <h1>{{ $editing ? 'Edit Voucher' : 'Tambah Voucher' }}</h1>
                <div class="ml-auto">
                    <a href="{{ route('admin_voucher_index') }}" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Kembali</a>
                </div>
            </div>
            <div class="section-body">
                <div class="card">
                    <div class="card-body">
                        <form action="{{ $editing ? route('admin_voucher_edit_submit', $voucher->id) : route('admin_voucher_create_submit') }}" method="post">
                            @csrf
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="code">Kode Voucher *</label>
                                    <input type="text" class="form-control text-uppercase" id="code" name="code" maxlength="50"
                                        value="{{ old('code', $voucher->code) }}" placeholder="mis. LIBURAN10">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="description">Keterangan</label>
                                    <input type="text" class="form-control" id="description" name="description" maxlength="255"
                                        value="{{ old('description', $voucher->description) }}">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" for="type">Jenis Diskon *</label>
                                    <select class="form-control" id="type" name="type">
                                        <option value="percent" @selected(old('type', $voucher->type) === 'percent')>Persen (%)</option>
                                        <option value="fixed" @selected(old('type', $voucher->type) === 'fixed')>Nominal (Rp)</option>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" for="value">Nilai Diskon *</label>
                                    <input type="number" step="any" min="1" class="form-control" id="value" name="value"
                                        value="{{ old('value', $voucher->value !== null ? (float) $voucher->value : '') }}">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" for="max_discount">Diskon Maksimal (Rp)</label>
                                    <input type="number" step="any" min="0" class="form-control" id="max_discount" name="max_discount"
                                        value="{{ old('max_discount', $voucher->max_discount !== null ? (float) $voucher->max_discount : '') }}" placeholder="Tanpa batas">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" for="min_purchase">Minimal Transaksi (Rp)</label>
                                    <input type="number" step="any" min="0" class="form-control" id="min_purchase" name="min_purchase"
                                        value="{{ old('min_purchase', $voucher->min_purchase !== null ? (float) $voucher->min_purchase : '') }}" placeholder="Tanpa minimal">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" for="usage_limit">Kuota Pemakaian</label>
                                    <input type="number" min="1" class="form-control" id="usage_limit" name="usage_limit"
                                        value="{{ old('usage_limit', $voucher->usage_limit) }}" placeholder="Tanpa batas">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Terpakai</label>
                                    <input type="text" class="form-control" value="{{ $voucher->used_count ?? 0 }}" disabled>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" for="valid_from">Berlaku Mulai</label>
                                    <input type="date" class="form-control" id="valid_from" name="valid_from"
                                        value="{{ old('valid_from', $voucher->valid_from?->format('Y-m-d')) }}">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" for="valid_until">Berlaku Sampai</label>
                                    <input type="date" class="form-control" id="valid_until" name="valid_until"
                                        value="{{ old('valid_until', $voucher->valid_until?->format('Y-m-d')) }}">
                                </div>
                                <div class="col-md-4 mb-3 d-flex align-items-end">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1"
                                            @checked(old('is_active', $voucher->is_active))>
                                        <label class="form-check-label" for="is_active">Aktif</label>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">{{ $editing ? 'Simpan' : 'Buat' }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
