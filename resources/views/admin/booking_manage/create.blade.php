@extends('admin.layout.master')

@section('title', 'Booking Manual')

@section('main_content')
    @include('admin.layout.nav')
    @include('admin.layout.sidebar')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <a href="{{ route('admin_booking_index') }}" class="btn btn-light btn-sm" aria-label="Kembali"><i class="fas fa-arrow-left"></i></a>
                <h1>Booking Manual</h1>
            </div>

            <div class="section-body">
                <p class="text-muted mb-4">Untuk pelanggan yang memesan lewat telepon, WhatsApp, atau datang langsung. Kursi dan harga dicek dengan aturan yang sama seperti booking online.</p>

                <form action="{{ route('admin_booking_store') }}" method="POST" id="manualForm" novalidate>
                    @csrf
                    <div class="row g-4">
                        <div class="col-lg-8">
                            <div class="card">
                                <div class="card-header"><h4>1. Pelanggan</h4></div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label" for="email">Email *</label>
                                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autocomplete="off">
                                            <small class="text-muted">Bila email sudah terdaftar, booking masuk ke akun tersebut.</small>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" for="name">Nama (untuk pelanggan baru)</label>
                                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" maxlength="100">
                                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" for="phone">No. WhatsApp</label>
                                            <input type="text" class="form-control" id="phone" name="phone" value="{{ old('phone') }}" maxlength="30" placeholder="08xxxxxxxxxx">
                                        </div>
                                    </div>
                                    <p class="small text-muted mt-3 mb-0"><i class="fas fa-info-circle me-1"></i>Akun baru dibuat aktif dengan kata sandi acak. Pelanggan bisa masuk lewat "Lupa kata sandi" atau login Google dengan email yang sama.</p>
                                </div>
                            </div>

                            <div class="card">
                                <div class="card-header"><h4>2. Paket &amp; Jadwal</h4></div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label" for="package_id">Paket *</label>
                                            <select class="form-select" id="package_id" name="package_id" required>
                                                <option value="">Pilih paket</option>
                                                @foreach ($packages as $p)
                                                    <option value="{{ $p->id }}" @selected((int) old('package_id') === $p->id)>{{ $p->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" for="tour_id">Jadwal keberangkatan *</label>
                                            <select class="form-select" id="tour_id" name="tour_id" required>
                                                <option value="">Pilih paket dulu</option>
                                            </select>
                                            <small class="text-muted">Admin boleh memesan setelah pendaftaran online ditutup, selama tur belum mulai.</small>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label" for="adults">Dewasa *</label>
                                            <input type="number" class="form-control" id="adults" name="adults" min="1" max="100" value="{{ old('adults', 1) }}" required>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label" for="children">Anak</label>
                                            <input type="number" class="form-control" id="children" name="children" min="0" max="100" value="{{ old('children', 0) }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" for="voucher_code">Kode voucher</label>
                                            <input type="text" class="form-control text-uppercase" id="voucher_code" name="voucher_code" value="{{ old('voucher_code') }}" maxlength="50" placeholder="Opsional">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card">
                                <div class="card-header"><h4>3. Data Peserta</h4></div>
                                <div class="card-body" id="participants"></div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="card">
                                <div class="card-header"><h4>4. Pembayaran</h4></div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label" for="payment_method">Metode *</label>
                                        <select class="form-select" id="payment_method" name="payment_method">
                                            @foreach ($methods as $m)
                                                <option value="{{ $m }}" @selected(old('payment_method') === $m)>{{ \App\Models\Booking::methodLabel($m) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <span class="form-label d-block">Skema</span>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="payment_plan" id="planFull" value="full" @checked(old('payment_plan', 'full') === 'full')>
                                            <label class="form-check-label" for="planFull">Bayar lunas</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="payment_plan" id="planDp" value="dp" @checked(old('payment_plan') === 'dp') @disabled($dpPercent < 1)>
                                            <label class="form-check-label" for="planDp">DP {{ $dpPercent }}% <span class="text-muted small" id="dpNote"></span></label>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <span class="form-label d-block">Sudah dibayar sekarang?</span>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="initial_payment" id="payNone" value="none" @checked(old('initial_payment', 'none') === 'none')>
                                            <label class="form-check-label" for="payNone">Belum, catat nanti</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="initial_payment" id="payDue" value="due" @checked(old('initial_payment') === 'due')>
                                            <label class="form-check-label" for="payDue">Sudah (lunas, atau DP bila skema DP)</label>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label" for="note">Catatan pembayaran</label>
                                        <input type="text" class="form-control" id="note" name="note" value="{{ old('note') }}" maxlength="250" placeholder="mis. transfer BCA 12/12">
                                    </div>

                                    <div class="adm-total"><span>Perkiraan total</span><b id="estTotal">Rp0</b></div>
                                    <p class="small text-muted mt-2 mb-3">Harga final dihitung ulang oleh sistem (termasuk voucher).</p>
                                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save"></i> Buat Booking</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    </div>

    <script>
        (function () {
            const packages = @json($packages->keyBy('id'));
            const tours = @json($tours);
            const oldTour = @json((int) old('tour_id'));
            const oldParticipants = @json(array_values(old('participants', [])));
            const pkgEl = document.getElementById('package_id');
            const tourEl = document.getElementById('tour_id');
            const adultsEl = document.getElementById('adults');
            const childrenEl = document.getElementById('children');
            const box = document.getElementById('participants');
            const planDp = document.getElementById('planDp');
            const count = el => Math.max(0, parseInt(el.value) || 0);
            const rupiah = v => 'Rp' + Math.round(v).toLocaleString('id-ID');
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            function fillTours() {
                const list = tours.filter(t => String(t.package_id) === pkgEl.value);
                tourEl.innerHTML = list.length ? '' : '<option value="">Tidak ada jadwal mendatang</option>';
                list.forEach(t => {
                    const o = document.createElement('option');
                    o.value = t.id;
                    o.textContent = t.label + (t.remaining === null ? ' (tak terbatas)' : ' (sisa ' + t.remaining + ' kursi)');
                    o.dataset.dp = t.dp ? '1' : '';
                    if (t.id === oldTour) o.selected = true;
                    tourEl.appendChild(o);
                });
                syncDp();
                estimate();
            }

            function syncDp() {
                if (!planDp) return;
                const opt = tourEl.selectedOptions[0];
                const ok = opt && opt.dataset.dp === '1';
                planDp.disabled = !ok;
                document.getElementById('dpNote').textContent = ok ? '' : '(tidak tersedia untuk jadwal ini)';
                if (!ok && planDp.checked) document.getElementById('planFull').checked = true;
            }

            function estimate() {
                const p = packages[pkgEl.value];
                if (!p) { document.getElementById('estTotal').textContent = 'Rp0'; return; }
                const child = p.child_price !== null ? parseFloat(p.child_price) : parseFloat(p.price);
                document.getElementById('estTotal').textContent = rupiah(count(adultsEl) * parseFloat(p.price) + count(childrenEl) * child);
            }

            function renderParticipants() {
                const current = Array.from(box.querySelectorAll('.mp-row')).map(r => ({
                    name: r.querySelector('[data-f=name]').value, id_number: r.querySelector('[data-f=id]').value,
                }));
                const source = current.length ? current : oldParticipants;
                const types = [...Array(count(adultsEl)).fill('adult'), ...Array(count(childrenEl)).fill('child')];
                box.innerHTML = '';
                types.forEach((type, i) => {
                    const prev = source[i] || {};
                    const row = document.createElement('div');
                    row.className = 'row g-2 mb-2 align-items-center mp-row';
                    row.innerHTML =
                        '<div class="col-sm-2 small text-muted">' + (i + 1) + '. ' + (type === 'adult' ? 'Dewasa' : 'Anak') + '</div>' +
                        '<input type="hidden" name="participants[' + i + '][type]" value="' + type + '">' +
                        '<div class="col-sm-6"><label class="visually-hidden" for="mpn' + i + '">Nama</label>' +
                        '<input type="text" id="mpn' + i + '" data-f="name" class="form-control" name="participants[' + i + '][name]" maxlength="100" required placeholder="Nama lengkap"></div>' +
                        '<div class="col-sm-4"><label class="visually-hidden" for="mpi' + i + '">NIK</label>' +
                        '<input type="text" id="mpi' + i + '" data-f="id" class="form-control" name="participants[' + i + '][id_number]" maxlength="50" placeholder="NIK / Paspor"></div>';
                    row.querySelector('[data-f=name]').value = prev.name || '';
                    row.querySelector('[data-f=id]').value = prev.id_number || '';
                    box.appendChild(row);
                });
                if (!types.length) box.innerHTML = '<p class="text-muted mb-0">Isi jumlah peserta.</p>';
            }

            pkgEl.addEventListener('change', fillTours);
            tourEl.addEventListener('change', syncDp);
            [adultsEl, childrenEl].forEach(el => el.addEventListener('input', () => { renderParticipants(); estimate(); }));
            fillTours();
            renderParticipants();
        })();
    </script>
@endsection
