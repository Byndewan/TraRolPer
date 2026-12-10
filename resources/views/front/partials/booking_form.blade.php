{{--
    Form pemesanan paket: 1) jadwal (kalender + daftar tur / daftar tunggu),
    2) peserta (dewasa/anak + data per kursi), 3) pembayaran (voucher, metode, ringkasan).
    Harga di sini hanya tampilan; semua dihitung ulang di server.
--}}
@php
    $setting_booking = $setting ?? \App\Models\Setting::first();
    $isLoggedIn = Auth::guard('web')->check();
    $openTours = $tours->filter(fn ($t) => $t->isBookingOpen())->values();
    $hasChildPrice = $package->child_price !== null;
    $minPerson = max(1, (int) $package->min_person);
    $maxPerson = $package->max_person ? (int) $package->max_person : 100;

    // Kalender: kelompokkan tanggal mulai tur per bulan
    $calendarMonths = $openTours
        ->groupBy(fn ($t) => \Carbon\Carbon::parse($t->tour_start_date)->format('Y-m'))
        ->sortKeys();
    $firstSelectable = $openTours->first(fn ($t) => $t->isUnlimited() || $t->remainingSeats() > 0);
    $selectedTourId = (int) old('tour_id', $firstSelectable?->id);
    $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');

    $bookingService = app(\App\Services\BookingService::class);
    $payMethods = $bookingService->customerMethods();
    $dpPercent = $bookingService->dpPercent();
    // DP hanya untuk jadwal yang batas pelunasannya masih cukup jauh
    $dpTours = $dpPercent > 0 ? $openTours->filter(fn ($t) => $bookingService->dpAvailable($t))->pluck('id')->all() : [];
    $methodCards = [
        'Duitku' => ['fas fa-qrcode', __('Transfer VA, QRIS & e-wallet'), __('Bayar online via Duitku (BCA, Mandiri, BNI, BRI, OVO, DANA, ShopeePay, dll.)')],
        'Stripe' => ['far fa-credit-card', __('Kartu kredit/debit'), __('Bayar online via Stripe, langsung terkonfirmasi')],
        'Cash' => ['fas fa-money-bill-wave', __('Tunai di kantor'), __('Dikonfirmasi admin setelah pembayaran diterima')],
    ];
    $defaultMethod = old('payment_method', $payMethods[0] ?? 'Cash');
@endphp

@if ($openTours->count() === 0)
    @include('front.partials.empty', [
        'icon' => 'far fa-calendar-times',
        'title' => __('Belum ada jadwal tur yang bisa dipesan untuk paket ini.'),
        'text' => __('Tinggalkan pertanyaan di bawah, kami kabari saat jadwal baru dibuka.'),
        'actionUrl' => '#tanya',
        'actionLabel' => __('Tanya Jadwal'),
    ])
@else
    {{-- Langkah 1: jadwal --}}
    <div class="step-head">
        <span class="step-num">1</span>
        <div>
            <h3>{{ __('Kalender Keberangkatan') }}</h3>
            <p>{{ __('Klik tanggal berwarna untuk memilih tur.') }}</p>
        </div>
    </div>
    <div class="ts-calendar">
        @foreach ($calendarMonths as $ym => $monthTours)
            @php
                $month = \Carbon\Carbon::createFromFormat('Y-m-d', $ym . '-01');
                $byDay = $monthTours->keyBy(fn ($t) => (int) \Carbon\Carbon::parse($t->tour_start_date)->format('j'));
                $leading = $month->dayOfWeekIso - 1; // Senin = kolom pertama
            @endphp
            <div class="ts-month">
                <h4>{{ $month->translatedFormat('F Y') }}</h4>
                <div class="ts-grid">
                    @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dow)
                        <div class="dow">{{ __($dow) }}</div>
                    @endforeach
                    @for ($i = 0; $i < $leading; $i++)
                        <div></div>
                    @endfor
                    @for ($d = 1; $d <= $month->daysInMonth; $d++)
                        @if ($t = $byDay->get($d))
                            @php $full = !$t->isUnlimited() && $t->remainingSeats() < 1; @endphp
                            <div class="day has-tour {{ $full ? 'full' : '' }} {{ $t->id === $selectedTourId ? 'selected' : '' }}"
                                data-tour="{{ $t->id }}" role="button" tabindex="0"
                                title="{{ $full ? __('Penuh') : __('Tersedia') }}">{{ $d }}</div>
                        @else
                            <div class="day">{{ $d }}</div>
                        @endif
                    @endfor
                </div>
            </div>
        @endforeach
    </div>
    <div class="cal-legend">
        <span><i style="background:var(--ts-primary-50)"></i>{{ __('Tersedia') }}</span>
        <span><i style="background:var(--ts-primary)"></i>{{ __('Dipilih') }}</span>
        <span><i style="background:var(--ts-danger-50)"></i>{{ __('Penuh') }}</span>
    </div>

    <h4 class="h6 mb-2">{{ __('Pilih Tur') }}</h4>
    <div class="row g-2 mb-4">
        @foreach ($openTours as $tour)
            @php
                $remaining = $tour->remainingSeats();
                $full = $remaining !== null && $remaining < 1;
                $start = \Carbon\Carbon::parse($tour->tour_start_date);
                $end = \Carbon\Carbon::parse($tour->tour_end_date);
            @endphp
            <div class="col-md-6">
                <div class="ts-tour h-100 mb-0 {{ $tour->id === $selectedTourId ? 'active' : '' }} {{ $full ? 'is-full' : '' }}" id="tour-card-{{ $tour->id }}">
                    <label>
                        <input type="radio" name="tour_id" value="{{ $tour->id }}" form="bookingForm"
                            class="form-check-input m-0 tour-radio" @checked($tour->id === $selectedTourId) @disabled($full)>
                        <span>{{ $start->translatedFormat('d M') }} – {{ $end->translatedFormat('d M Y') }}</span>
                    </label>
                    <div class="tour-meta">
                        @if ($remaining === null)
                            <span class="status-pill status-success">{{ __('Kursi tidak terbatas') }}</span>
                        @elseif ($full)
                            <span class="status-pill status-danger">{{ __('Penuh') }}</span>
                        @else
                            <span class="status-pill {{ $remaining <= 5 ? 'status-warning' : 'status-success' }}">{{ __('Sisa :n kursi', ['n' => $remaining]) }}</span>
                        @endif
                        <span><i class="far fa-clock me-1"></i>{{ __('Pemesanan ditutup') }} {{ \Carbon\Carbon::parse($tour->booking_end_date)->translatedFormat('d M') }}</span>
                    </div>

                    @if ($full)
                        <div class="mt-2" style="padding-left:2rem">
                            @if (!$isLoggedIn)
                                <a href="{{ route('login') }}" class="small fw-semibold">{{ __('Login untuk masuk daftar tunggu') }}</a>
                            @elseif (in_array($tour->id, $my_waitlist_tour_ids ?? []))
                                <span class="small text-success fw-semibold"><i class="fas fa-check-circle"></i> {{ __('Anda sudah di daftar tunggu tur ini.') }}</span>
                            @else
                                <form action="{{ route('waitlist_join', $tour->id) }}" method="POST" class="d-flex gap-2 align-items-center">
                                    @csrf
                                    <input type="number" name="total_person" value="{{ $minPerson }}" min="1" max="{{ $maxPerson }}"
                                        class="form-control form-control-sm" style="width:80px" aria-label="{{ __('Jumlah orang') }}">
                                    <button type="submit" class="btn btn-sm btn-outline-primary"><i class="far fa-bell"></i>{{ __('Masuk Daftar Tunggu') }}</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <form action="{{ route('payment') }}" method="POST" id="bookingForm" novalidate>
        @csrf
        <input type="hidden" name="package_id" value="{{ $package->id }}">

        {{-- Langkah 2: peserta --}}
        <div class="step-head">
            <span class="step-num">2</span>
            <div>
                <h3>{{ __('Peserta') }}</h3>
                <p>{{ __('Jumlah peserta') }}: {{ $minPerson }}{{ $package->max_person ? ' – ' . $maxPerson : '+' }} {{ __('orang') }}</p>
            </div>
        </div>
        <div class="mb-3">
            <div class="guest-row">
                <div>
                    <label for="adults" class="m-0"><b>{{ __('Dewasa') }}</b></label>
                    <span class="small text-muted">{{ $rp($package->price) }} / {{ __('orang') }}</span>
                </div>
                <div class="ts-stepper">
                    <button type="button" data-step="-1" data-target="adults" aria-label="{{ __('Kurangi') }}"><i class="fas fa-minus small"></i></button>
                    <input type="number" name="adults" id="adults" class="form-control" min="1" max="{{ $maxPerson }}" inputmode="numeric"
                        value="{{ old('adults', $minPerson) }}">
                    <button type="button" data-step="1" data-target="adults" aria-label="{{ __('Tambah') }}"><i class="fas fa-plus small"></i></button>
                </div>
            </div>
            @if ($hasChildPrice)
                <div class="guest-row">
                    <div>
                        <label for="children" class="m-0"><b>{{ __('Anak') }}</b></label>
                        <span class="small text-muted">{{ $rp($package->child_price) }} / {{ __('orang') }}</span>
                    </div>
                    <div class="ts-stepper">
                        <button type="button" data-step="-1" data-target="children" aria-label="{{ __('Kurangi') }}"><i class="fas fa-minus small"></i></button>
                        <input type="number" name="children" id="children" class="form-control" min="0" max="{{ $maxPerson }}" inputmode="numeric"
                            value="{{ old('children', 0) }}">
                        <button type="button" data-step="1" data-target="children" aria-label="{{ __('Tambah') }}"><i class="fas fa-plus small"></i></button>
                    </div>
                </div>
            @else
                <input type="hidden" name="children" id="children" value="0">
            @endif
        </div>

        <div class="mb-4">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <b class="text-ink">{{ __('Data Peserta') }}</b>
                <span class="small text-muted">{{ __('Isi sesuai kartu identitas (KTP/paspor).') }}</span>
            </div>
            <div id="participants"></div>
        </div>

        {{-- Langkah 3: pembayaran --}}
        <div class="step-head">
            <span class="step-num">3</span>
            <div>
                <h3>{{ __('Pembayaran') }}</h3>
                <p>{{ __('Pilih metode dan pakai voucher bila ada.') }}</p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-7">
                @if ($dpPercent > 0)
                    <b class="d-block text-ink small mb-2">{{ __('Skema pembayaran') }}</b>
                    <div class="plan-options" id="planOptions">
                        <label class="pay-option" for="plan-full">
                            <input type="radio" name="payment_plan" id="plan-full" value="full" @checked(old('payment_plan', 'full') === 'full')>
                            <span class="po-icon"><i class="fas fa-check-double"></i></span>
                            <span><b>{{ __('Bayar lunas') }}</b><span>{{ __('E-ticket langsung terbit') }}</span></span>
                            <span class="po-check" aria-hidden="true"></span>
                        </label>
                        <label class="pay-option" for="plan-dp" id="planDpLabel">
                            <input type="radio" name="payment_plan" id="plan-dp" value="dp" @checked(old('payment_plan') === 'dp')>
                            <span class="po-icon"><i class="fas fa-percentage"></i></span>
                            <span><b>{{ __('Bayar DP :p%', ['p' => $dpPercent]) }}</b><span id="planDpHint">{{ __('Sisanya dilunasi sebelum berangkat') }}</span></span>
                            <span class="po-check" aria-hidden="true"></span>
                        </label>
                    </div>
                @endif

                <b class="d-block text-ink small mb-2">{{ __('Metode pembayaran') }}</b>
                @foreach ($payMethods as $m)
                    @php [$icon, $title, $desc] = $methodCards[$m]; @endphp
                    <label class="pay-option" for="pm-{{ strtolower($m) }}">
                        <input type="radio" name="payment_method" id="pm-{{ strtolower($m) }}" value="{{ $m }}" @checked($defaultMethod === $m)>
                        <span class="po-icon"><i class="{{ $icon }}"></i></span>
                        <span><b>{{ $title }}</b><span>{{ $desc }}</span></span>
                        <span class="po-check" aria-hidden="true"></span>
                    </label>
                @endforeach

                <label class="form-label mt-3" for="voucher_code">{{ __('Kode Voucher') }}</label>
                <div class="input-group">
                    <input type="text" name="voucher_code" id="voucher_code" class="form-control text-uppercase"
                        value="{{ old('voucher_code') }}" placeholder="{{ __('Opsional') }}" autocomplete="off">
                    <button type="button" class="btn btn-ghost" id="applyVoucher">{{ __('Pakai') }}</button>
                </div>
                <div id="voucherMessage" class="small mt-1" role="status" aria-live="polite"></div>
            </div>

            <div class="col-md-5">
                <div class="summary-box">
                    <div class="s-row"><span class="text-muted">{{ __('Subtotal') }}</span><span id="sumSubtotal">-</span></div>
                    <div class="s-row" id="rowDiscount" style="display:none"><span class="text-muted">{{ __('Diskon') }}</span><span class="text-success fw-semibold" id="sumDiscount">-</span></div>
                    <div class="s-row s-total"><span>{{ __('Total') }}</span><span id="sumTotal">-</span></div>
                    <div class="s-row" id="rowDp" style="display:none"><span class="text-muted">{{ __('Bayar sekarang (DP)') }}</span><span class="fw-semibold text-ink" id="sumDp">-</span></div>
                    <div class="s-row" id="rowRest" style="display:none"><span class="text-muted">{{ __('Sisa dilunasi nanti') }}</span><span id="sumRest">-</span></div>
                </div>

                <p class="xsmall text-muted mt-3 mb-3 d-flex gap-2">
                    <i class="fas fa-info-circle mt-1"></i>
                    <span>{{ __('Selesaikan pembayaran dalam :h jam. Pembatalan dengan refund bisa diajukan paling lambat H-:d sebelum keberangkatan.', [
                        'h' => $setting_booking->payment_expiry_hours ?? 24,
                        'd' => $setting_booking->cancellation_days ?? 7,
                    ]) }}</span>
                </p>

                @if ($isLoggedIn)
                    <button type="submit" class="btn btn-primary btn-lg w-100" id="payButton" @disabled(!$firstSelectable && !old('tour_id'))>
                        <i class="fas fa-lock"></i>{{ __('Pesan Sekarang') }}
                    </button>
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary btn-lg w-100">{{ __('Login untuk Memesan') }}</a>
                    <p class="xsmall text-muted text-center mt-2 mb-0">{{ __('Belum punya akun?') }} <a href="{{ route('registration') }}">{{ __('Daftar gratis') }}</a></p>
                @endif
            </div>
        </div>
    </form>

    <script>
        (function () {
            const adultPrice = {{ (int) $package->price }};
            const childPrice = {{ (int) $package->childPrice() }};
            const minPerson = {{ $minPerson }};
            const maxPerson = {{ $maxPerson }};
            const oldParticipants = @json(array_values(old('participants', [])));
            const voucherUrl = @json(route('voucher_check'));
            const packageId = {{ $package->id }};
            const dpPercent = {{ $dpPercent }};
            const dpTours = @json(array_map('intval', $dpTours));
            const t = {
                adult: @json(__('Dewasa')),
                child: @json(__('Anak')),
                name: @json(__('Nama lengkap')),
                idNumber: @json(__('NIK / No. Paspor')),
                checking: @json(__('Mengecek voucher...')),
                processing: @json(__('Memproses...')),
                range: @json(__('Jumlah peserta harus antara :min dan :max orang.')),
                required: @json(__('Nama setiap peserta wajib diisi.')),
                dpHint: @json(__('Sisanya dilunasi sebelum berangkat')),
                dpNone: @json(__('Tidak tersedia untuk jadwal yang terlalu dekat')),
            };

            const adultsEl = document.getElementById('adults');
            const childrenEl = document.getElementById('children');
            const box = document.getElementById('participants');
            const voucherEl = document.getElementById('voucher_code');
            const voucherMsg = document.getElementById('voucherMessage');
            let discount = 0;
            const rupiah = v => 'Rp' + Math.round(v).toLocaleString('id-ID');
            const count = el => Math.max(0, parseInt(el.value) || 0);
            const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            function renderParticipants() {
                // simpan isian yang sudah diketik sebelum menggambar ulang
                const current = Array.from(box.querySelectorAll('.ts-participant')).map(row => ({
                    name: row.querySelector('[data-f=name]').value,
                    id_number: row.querySelector('[data-f=id]').value,
                }));
                const source = current.length ? current : oldParticipants;
                const types = [...Array(count(adultsEl)).fill('adult'), ...Array(count(childrenEl)).fill('child')];
                box.innerHTML = '';
                types.forEach((type, i) => {
                    const prev = source[i] || {};
                    const label = type === 'adult' ? t.adult : t.child;
                    const row = document.createElement('div');
                    row.className = 'ts-participant';
                    row.innerHTML =
                        '<div class="p-head"><span class="avatar">' + (i + 1) + '</span>' + esc(label) + '</div>' +
                        '<input type="hidden" name="participants[' + i + '][type]" value="' + type + '">' +
                        '<div class="row">' +
                        '<div class="col-sm-7"><label class="visually-hidden" for="pn' + i + '">' + esc(t.name) + '</label>' +
                        '<input type="text" id="pn' + i + '" data-f="name" name="participants[' + i + '][name]" class="form-control" required maxlength="100" autocomplete="off" placeholder="' + esc(t.name) + '"></div>' +
                        '<div class="col-sm-5"><label class="visually-hidden" for="pi' + i + '">' + esc(t.idNumber) + '</label>' +
                        '<input type="text" id="pi' + i + '" data-f="id" name="participants[' + i + '][id_number]" class="form-control" maxlength="50" autocomplete="off" placeholder="' + esc(t.idNumber) + '"></div>' +
                        '</div>';
                    row.querySelector('[data-f=name]').value = prev.name || '';
                    row.querySelector('[data-f=id]').value = prev.id_number || '';
                    box.appendChild(row);
                });
            }

            function subtotal() {
                return count(adultsEl) * adultPrice + count(childrenEl) * childPrice;
            }

            function renderSummary() {
                const sub = subtotal();
                document.getElementById('sumSubtotal').textContent = rupiah(sub);
                document.getElementById('rowDiscount').style.display = discount > 0 ? '' : 'none';
                document.getElementById('sumDiscount').textContent = '-' + rupiah(discount);
                const total = Math.max(0, sub - discount);
                document.getElementById('sumTotal').textContent = rupiah(total);

                const dpEl = document.getElementById('plan-dp');
                const useDp = dpEl && dpEl.checked && !dpEl.disabled;
                const dp = Math.min(total, Math.ceil(total * dpPercent / 100 / 1000) * 1000);
                document.getElementById('rowDp').style.display = useDp ? '' : 'none';
                document.getElementById('rowRest').style.display = useDp ? '' : 'none';
                document.getElementById('sumDp').textContent = rupiah(dp);
                document.getElementById('sumRest').textContent = rupiah(total - dp);
            }

            function syncPlan() {
                const dpEl = document.getElementById('plan-dp');
                if (!dpEl) return;
                const checked = document.querySelector('.tour-radio:checked');
                const allowed = checked && dpTours.includes(parseInt(checked.value));
                dpEl.disabled = !allowed;
                document.getElementById('planDpLabel').classList.toggle('is-disabled', !allowed);
                document.getElementById('planDpHint').textContent = allowed ? t.dpHint : t.dpNone;
                if (!allowed && dpEl.checked) document.getElementById('plan-full').checked = true;
                renderSummary();
            }
            document.querySelectorAll('input[name=payment_plan]').forEach(r => r.addEventListener('change', renderSummary));

            function onCountChange() {
                renderParticipants();
                discount = 0; // voucher dicek ulang karena subtotal berubah
                if (voucherEl.value.trim()) {
                    checkVoucher();
                }
                renderSummary();
            }

            async function checkVoucher() {
                const code = voucherEl.value.trim();
                if (!code) {
                    discount = 0; voucherMsg.textContent = ''; renderSummary();
                    return;
                }
                voucherMsg.textContent = t.checking;
                voucherMsg.className = 'small mt-1 text-muted';
                const params = new URLSearchParams({ code, package_id: packageId, adults: count(adultsEl), children: count(childrenEl) });
                try {
                    const res = await fetch(voucherUrl + '?' + params, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    discount = data.valid ? data.discount : 0;
                    voucherMsg.textContent = data.message || '';
                    voucherMsg.className = 'small mt-1 fw-semibold ' + (data.valid ? 'text-success' : 'text-danger');
                } catch (e) {
                    discount = 0;
                    voucherMsg.textContent = '';
                }
                renderSummary();
            }

            document.querySelectorAll('.ts-stepper button').forEach(btn => {
                btn.addEventListener('click', () => {
                    const el = document.getElementById(btn.dataset.target);
                    const min = parseInt(el.min) || 0;
                    el.value = Math.min(maxPerson, Math.max(min, count(el) + parseInt(btn.dataset.step)));
                    onCountChange();
                });
            });
            [adultsEl, childrenEl].forEach(el => el.addEventListener('change', onCountChange));
            document.getElementById('applyVoucher').addEventListener('click', checkVoucher);
            voucherEl.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); checkVoucher(); } });

            function selectTour(id) {
                const radio = document.querySelector('.tour-radio[value="' + id + '"]');
                if (!radio || radio.disabled) {
                    document.getElementById('tour-card-' + id)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
                radio.checked = true;
                document.querySelectorAll('.ts-tour').forEach(c => c.classList.remove('active'));
                document.getElementById('tour-card-' + id).classList.add('active');
                document.querySelectorAll('.ts-grid .day.selected').forEach(d => d.classList.remove('selected'));
                document.querySelectorAll('.ts-grid .day[data-tour="' + id + '"]').forEach(d => d.classList.add('selected'));
                const pay = document.getElementById('payButton');
                if (pay) pay.disabled = false;
                syncPlan();
            }
            document.querySelectorAll('.ts-grid .day.has-tour').forEach(d => {
                d.addEventListener('click', () => selectTour(d.dataset.tour));
                d.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); selectTour(d.dataset.tour); } });
            });
            document.querySelectorAll('.tour-radio').forEach(r => r.addEventListener('change', () => selectTour(r.value)));

            document.getElementById('bookingForm').addEventListener('submit', function (e) {
                const total = count(adultsEl) + count(childrenEl);
                if (total < minPerson || total > maxPerson) {
                    e.preventDefault();
                    alert(t.range.replace(':min', minPerson).replace(':max', maxPerson));
                    return;
                }
                const emptyName = Array.from(box.querySelectorAll('[data-f=name]')).find(i => !i.value.trim());
                if (emptyName) {
                    e.preventDefault();
                    emptyName.focus();
                    emptyName.classList.add('is-invalid');
                    alert(t.required);
                    return;
                }
                const pay = document.getElementById('payButton');
                if (pay) { pay.disabled = true; pay.textContent = t.processing; }
            });

            renderParticipants();
            syncPlan();
            renderSummary();
            if (voucherEl.value.trim()) checkVoucher();
        })();
    </script>
@endif
