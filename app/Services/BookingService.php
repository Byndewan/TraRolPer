<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Mail\BookingMail;
use App\Mail\Websitemail;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\BookingPayment;
use App\Models\Package;
use App\Models\Setting;
use App\Models\Tour;
use App\Models\TourWaitlist;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Payments\DuitkuClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(private DuitkuClient $duitku)
    {
    }

    /* ------------------------------------------------------------------
     | Harga, DP & metode pembayaran
     * ------------------------------------------------------------------ */

    /**
     * Hitung harga di server: dewasa + anak - diskon voucher.
     *
     * @return array{subtotal:int, discount:int, total:int, voucher:?Voucher, voucher_error:?string}
     */
    public function quote(Package $package, int $adults, int $children, ?string $voucherCode = null, bool $lockVoucher = false): array
    {
        $subtotal = (int) round($adults * (float) $package->price + $children * $package->childPrice());
        $discount = 0;
        $voucher = null;
        $voucherError = null;

        $voucherCode = trim((string) $voucherCode);
        if ($voucherCode !== '') {
            $query = Voucher::where('code', strtoupper($voucherCode));
            $voucher = $lockVoucher ? $query->lockForUpdate()->first() : $query->first();

            if (!$voucher) {
                $voucherError = __('Kode voucher tidak ditemukan.');
            } elseif ($reason = $voucher->invalidReason($subtotal)) {
                $voucherError = $reason;
                $voucher = null;
            } else {
                $discount = $voucher->discountFor($subtotal);
            }
        }

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => max(0, $subtotal - $discount),
            'voucher' => $voucher,
            'voucher_error' => $voucherError,
        ];
    }

    /** Metode online yang aktif (kredensialnya terisi). */
    public function onlineMethods(): array
    {
        $methods = [];
        if (filled(config('stripe.stripe_sk')) || app()->bound('stripe.client')) {
            $methods[] = 'Stripe';
        }
        if ($this->duitku->isConfigured()) {
            $methods[] = 'Duitku';
        }

        return $methods;
    }

    /** Metode yang boleh dipilih pelanggan di form booking. */
    public function customerMethods(): array
    {
        return array_merge($this->onlineMethods(), ['Cash']);
    }

    /** Metode yang boleh dipilih admin saat membuat booking / mencatat pembayaran. */
    public function adminMethods(): array
    {
        return ['Cash', 'Transfer'];
    }

    public function dpPercent(): int
    {
        return min(90, max(0, $this->setting('dp_percent', 30)));
    }

    /** Batas pelunasan untuk booking DP: H-n sebelum tur dimulai (akhir hari). */
    public function balanceDueDate(Tour $tour): Carbon
    {
        return Carbon::parse($tour->tour_start_date)->subDays($this->setting('balance_due_days', 14))->endOfDay();
    }

    /** DP hanya ditawarkan bila aktif dan batas pelunasan masih lebih dari sehari lagi. */
    public function dpAvailable(Tour $tour): bool
    {
        return $this->dpPercent() > 0 && $this->balanceDueDate($tour)->gt(now()->addDay());
    }

    /** Nominal DP dibulatkan ke atas per Rp1.000 dan tidak melebihi total. */
    public function dpAmountFor(float $total): int
    {
        $dp = (int) (ceil($total * $this->dpPercent() / 100 / 1000) * 1000);

        return (int) min($dp, $total);
    }

    /* ------------------------------------------------------------------
     | Membuat booking
     * ------------------------------------------------------------------ */

    /**
     * Buat booking berstatus Pending. Kursi dan kuota voucher dikunci di dalam transaksi
     * supaya dua orang tidak bisa mengambil kursi terakhir bersamaan.
     *
     * @param array{adults:int, children:int, participants:array, voucher_code:?string, payment_method:string,
     *              payment_plan?:string, admin_id?:int} $data
     *        admin_id: booking dibuat admin (boleh setelah pendaftaran ditutup selama tur belum mulai, tanpa batas waktu bayar)
     */
    public function create(User $user, Package $package, Tour $tour, array $data): Booking
    {
        $adults = (int) $data['adults'];
        $children = (int) $data['children'];
        $totalPerson = $adults + $children;
        $plan = ($data['payment_plan'] ?? Booking::PLAN_FULL) === Booking::PLAN_DP ? Booking::PLAN_DP : Booking::PLAN_FULL;
        $adminId = $data['admin_id'] ?? null;

        if ($tour->package_id !== $package->id) {
            throw new BookingException(__('Tur yang dipilih tidak valid untuk paket ini.'));
        }
        if ($adults < 1) {
            throw new BookingException(__('Minimal harus ada 1 peserta dewasa.'));
        }
        if ($package->min_person && $totalPerson < (int) $package->min_person) {
            throw new BookingException(__('Minimal pemesanan untuk paket ini adalah :n orang.', ['n' => $package->min_person]));
        }
        if ($package->max_person && $totalPerson > (int) $package->max_person) {
            throw new BookingException(__('Maksimal pemesanan untuk paket ini adalah :n orang.', ['n' => $package->max_person]));
        }
        if (count($data['participants']) !== $totalPerson) {
            throw new BookingException(__('Data peserta harus diisi untuk setiap orang.'));
        }
        if ($plan === Booking::PLAN_DP && !$this->dpAvailable($tour)) {
            throw new BookingException(__('Pembayaran DP tidak tersedia untuk jadwal ini. Silakan pilih bayar lunas.'));
        }

        $booking = DB::transaction(function () use ($user, $package, $tour, $data, $adults, $children, $totalPerson, $plan, $adminId) {
            $tour = Tour::whereKey($tour->id)->lockForUpdate()->firstOrFail();

            $open = $adminId ? Carbon::parse($tour->tour_start_date)->gte(today()) : $tour->isBookingOpen();
            if (!$open) {
                throw new BookingException(__('Pemesanan untuk tur ini sudah ditutup.'));
            }

            $remaining = $tour->remainingSeats();
            if ($remaining !== null && $totalPerson > $remaining) {
                throw new BookingException(__('Maaf, hanya tersisa :n kursi untuk tur ini. Silakan pilih tur lain atau masuk daftar tunggu.', ['n' => $remaining]));
            }

            $quote = $this->quote($package, $adults, $children, $data['voucher_code'] ?? null, true);
            if ($quote['voucher_error']) {
                throw new BookingException($quote['voucher_error']);
            }

            $booking = new Booking();
            $booking->tour_id = $tour->id;
            $booking->package_id = $package->id;
            $booking->user_id = $user->id;
            $booking->created_by_admin_id = $adminId;
            $booking->total_person = $totalPerson;
            $booking->adult_count = $adults;
            $booking->child_count = $children;
            $booking->subtotal = $quote['subtotal'];
            $booking->discount_amount = $quote['discount'];
            $booking->voucher_id = $quote['voucher']?->id;
            $booking->paid_amount = $quote['total'];
            $booking->amount_paid = 0;
            $booking->payment_method = $data['payment_method'];
            $booking->payment_plan = $plan;
            $booking->dp_amount = $plan === Booking::PLAN_DP ? $this->dpAmountFor($quote['total']) : null;
            $booking->payment_status = Booking::PENDING;
            $booking->invoice_no = $this->generateInvoiceNo();
            $booking->expires_at = $adminId ? null : now()->addHours($this->setting('payment_expiry_hours', 24));
            $booking->save();

            foreach ($data['participants'] as $p) {
                BookingParticipant::create([
                    'booking_id' => $booking->id,
                    'name' => $p['name'],
                    'id_number' => $p['id_number'] ?? null,
                    'type' => $p['type'],
                ]);
            }

            if ($quote['voucher']) {
                $quote['voucher']->increment('used_count');
            }

            // user yang berhasil booking tidak perlu lagi ada di daftar tunggu tur ini
            TourWaitlist::where('tour_id', $tour->id)->where('user_id', $user->id)->delete();

            return $booking;
        });

        $this->mail($booking, 'created');
        if (!$adminId) {
            $this->notifyAdmin($booking, 'Booking baru masuk');
        }

        return $booking;
    }

    public function generateInvoiceNo(): string
    {
        do {
            $invoice = 'TRV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (Booking::withTrashed()->where('invoice_no', $invoice)->exists());

        return $invoice;
    }

    /* ------------------------------------------------------------------
     | Pembayaran online (Stripe / Duitku)
     * ------------------------------------------------------------------ */

    /** Buka (atau pakai ulang) tagihan online untuk pembayaran berikutnya dan kembalikan URL-nya. */
    public function startOnlinePayment(Booking $booking): string
    {
        $type = $booking->nextPaymentType();
        if (!$type || !$booking->isOnline()) {
            throw new BookingException(__('Booking ini tidak memiliki tagihan yang bisa dibayar online.'));
        }
        if (!in_array($booking->payment_method, $this->onlineMethods(), true)) {
            throw new BookingException(__('Metode pembayaran ini sedang tidak tersedia. Silakan hubungi admin.'));
        }
        if ($booking->isPending() && $booking->expires_at && $booking->expires_at->isPast()) {
            throw new BookingException(__('Batas waktu pembayaran booking ini sudah lewat.'));
        }

        $amount = (int) round($booking->amountDueNow());

        // Tagihan yang sama masih berlaku: pakai lagi supaya pelanggan tidak membuat transaksi ganda
        $existing = $booking->payments()
            ->where('status', BookingPayment::PENDING)
            ->where('method', $booking->payment_method)
            ->where('type', $type)
            ->where('amount', $amount)
            ->whereNotNull('checkout_url')
            ->where('expires_at', '>', now()->addMinutes(5))
            ->latest('id')
            ->first();
        if ($existing) {
            return $existing->checkout_url;
        }

        $payment = $booking->payments()->create([
            'code' => $this->generatePaymentCode($booking, $type),
            'type' => $type,
            'method' => $booking->payment_method,
            'amount' => $amount,
            'status' => BookingPayment::PENDING,
        ]);

        try {
            return $booking->payment_method === 'Stripe'
                ? $this->openStripeCheckout($booking, $payment)
                : $this->openDuitkuInvoice($booking, $payment);
        } catch (\Throwable $e) {
            $payment->update(['status' => BookingPayment::FAILED, 'note' => mb_substr($e->getMessage(), 0, 250)]);
            throw $e;
        }
    }

    /** Kompatibilitas: alur lama memanggil ini untuk booking Stripe. */
    public function createStripeCheckout(Booking $booking): string
    {
        if ($booking->payment_method !== 'Stripe') {
            throw new BookingException(__('Booking ini tidak bisa dibayar lewat Stripe.'));
        }

        return $this->startOnlinePayment($booking);
    }

    private function openStripeCheckout(Booking $booking, BookingPayment $payment): string
    {
        // Stripe mensyaratkan masa berlaku sesi 30 menit s/d 24 jam
        $sessionExpiry = $booking->isPending() && $booking->expires_at
            ? $booking->expires_at->copy()->max(now()->addMinutes(31))->min(now()->addHours(23))
            : now()->addHours(23);

        $session = $this->stripe()->checkout->sessions->create([
            'line_items' => [[
                'price_data' => [
                    'currency' => 'idr',
                    'product_data' => [
                        'name' => $this->productName($booking, $payment),
                        'description' => 'Invoice ' . $booking->invoice_no,
                    ],
                    'unit_amount' => (int) round((float) $payment->amount) * 100,
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',
            'client_reference_id' => (string) $booking->user_id,
            'metadata' => [
                'booking_id' => $booking->id,
                'payment_id' => $payment->id,
                'user_id' => $booking->user_id,
            ],
            'expires_at' => $sessionExpiry->timestamp,
            'success_url' => route('stripe_success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('stripe_cancel'),
        ]);

        $payment->update(['reference' => $session->id, 'checkout_url' => $session->url, 'expires_at' => $sessionExpiry]);

        $booking->order_id = $session->id;
        $booking->checkout_url = $session->url;
        $booking->save();

        return $session->url;
    }

    private function openDuitkuInvoice(Booking $booking, BookingPayment $payment): string
    {
        $booking->loadMissing(['user', 'package']);
        $user = $booking->user;

        $minutes = $booking->isPending() && $booking->expires_at
            ? (int) max(10, now()->diffInMinutes($booking->expires_at, false))
            : (int) config('duitku.default_expiry_minutes', 1440);
        $minutes = min($minutes, 60 * 24 * 7);

        [$first, $last] = array_pad(explode(' ', trim((string) $user->name), 2), 2, '');
        $name = $this->productName($booking, $payment);
        $amount = (int) round((float) $payment->amount);

        $data = $this->duitku->createInvoice([
            'paymentAmount' => $amount,
            'merchantOrderId' => $payment->code,
            'productDetails' => mb_substr($name, 0, 255),
            'additionalParam' => (string) $booking->id,
            'merchantUserInfo' => (string) $user->id,
            'customerVaName' => mb_substr(trim((string) $user->name) ?: 'Pelanggan', 0, 20),
            'email' => (string) $user->email,
            'phoneNumber' => (string) ($user->phone ?? ''),
            'itemDetails' => [['name' => mb_substr($name, 0, 50), 'price' => $amount, 'quantity' => 1]],
            'customerDetail' => [
                'firstName' => $first ?: 'Pelanggan',
                'lastName' => $last,
                'email' => (string) $user->email,
                'phoneNumber' => (string) ($user->phone ?? ''),
            ],
            'callbackUrl' => route('duitku_callback'),
            'returnUrl' => route('duitku_return'),
            'expiryPeriod' => $minutes,
        ]);

        $payment->update([
            'reference' => $data['reference'],
            'checkout_url' => $data['paymentUrl'],
            'expires_at' => now()->addMinutes($minutes),
        ]);

        return $data['paymentUrl'];
    }

    /**
     * Konfirmasi pembayaran Stripe dari halaman sukses.
     * Hanya sesi yang benar-benar "paid" dan milik user tersebut yang diterima.
     */
    public function confirmStripePayment(string $sessionId, User $user): Booking
    {
        $session = $this->stripe()->checkout->sessions->retrieve($sessionId);

        $payment = BookingPayment::where('reference', $session->id)->where('method', 'Stripe')->first();
        $booking = $payment?->booking ?? Booking::where('order_id', $session->id)->first();

        if (!$booking || (int) $booking->user_id !== (int) $user->id || $session->payment_status !== 'paid'
            || (string) $session->metadata->user_id !== (string) $user->id) {
            throw new BookingException(__('Pembayaran tidak valid atau belum selesai.'));
        }

        // Sesi dari versi lama (sebelum ada tabel pembayaran)
        $payment ??= $booking->payments()->create([
            'code' => $this->generatePaymentCode($booking, BookingPayment::TYPE_FULL),
            'type' => BookingPayment::TYPE_FULL,
            'method' => 'Stripe',
            'amount' => ((int) $session->amount_total) / 100,
            'status' => BookingPayment::PENDING,
            'reference' => $session->id,
        ]);

        $result = $this->recordPayment($payment, ['external_id' => $session->payment_intent]);
        if ($result === 'late') {
            throw new BookingException(__('Pembayaran diterima, tetapi booking sudah kedaluwarsa. Dana akan dikembalikan oleh admin.'));
        }

        return $booking->fresh();
    }

    /**
     * Notifikasi server-to-server dari Duitku. Mengembalikan hasil pencatatan
     * (paid, partial, late, duplicate, already, ignored).
     */
    public function handleDuitkuCallback(array $data): string
    {
        $payment = BookingPayment::where('code', (string) ($data['merchantOrderId'] ?? ''))->where('method', 'Duitku')->first();
        if (!$payment) {
            throw new BookingException('Transaksi tidak ditemukan.');
        }
        if ((int) round((float) $payment->amount) !== (int) round((float) ($data['amount'] ?? -1))) {
            Log::warning('Duitku callback: nominal tidak cocok', ['code' => $payment->code, 'amount' => $data['amount'] ?? null]);
            throw new BookingException('Nominal tidak cocok.');
        }

        if (($data['resultCode'] ?? '') !== '00') {
            // Selain 00 tidak dianggap lunas; tagihan dibiarkan sampai kedaluwarsa atau dicek ulang
            Log::info('Duitku callback non-sukses', ['code' => $payment->code, 'resultCode' => $data['resultCode'] ?? null]);

            return 'ignored';
        }

        return $this->recordPayment($payment, array_filter([
            'reference' => $data['reference'] ?? null,
            'note' => isset($data['paymentCode']) ? 'Kanal: ' . mb_substr((string) $data['paymentCode'], 0, 20) : null,
        ]));
    }

    /**
     * Pelanggan kembali dari halaman Duitku: status dicek langsung ke API Duitku (parameter URL tidak dipercaya).
     *
     * @return string paid|partial|late|duplicate|already|pending|failed
     */
    public function verifyDuitkuPayment(BookingPayment $payment): string
    {
        if ($payment->isPaid()) {
            return 'already';
        }

        $status = $this->duitku->transactionStatus($payment->code);
        $code = (string) ($status['statusCode'] ?? '');

        if ($code === '00') {
            if (isset($status['amount']) && (int) round((float) $status['amount']) !== (int) round((float) $payment->amount)) {
                Log::warning('Duitku status: nominal tidak cocok', ['code' => $payment->code, 'amount' => $status['amount']]);

                return 'failed';
            }

            return $this->recordPayment($payment, array_filter(['reference' => $status['reference'] ?? null]));
        }
        if ($code === '01') {
            return 'pending';
        }

        $payment->update(['status' => BookingPayment::FAILED]);

        return 'failed';
    }

    /* ------------------------------------------------------------------
     | Pencatatan pembayaran
     * ------------------------------------------------------------------ */

    /**
     * Tandai satu transaksi berhasil dan perbarui booking. Aman dipanggil berulang (idempoten).
     *
     * @return string paid (lunas) | partial (DP masuk) | late (booking sudah tidak aktif) | duplicate (sudah lunas) | already (transaksi sudah dicatat)
     */
    public function recordPayment(BookingPayment $payment, array $attrs = [], bool $notifyAdmin = true): string
    {
        [$result, $booking] = DB::transaction(function () use ($payment, $attrs) {
            $payment = BookingPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->isPaid()) {
                return ['already', null];
            }

            $booking = Booking::withTrashed()->whereKey($payment->booking_id)->lockForUpdate()->firstOrFail();

            $payment->fill($attrs);
            $payment->status = BookingPayment::PAID;
            $payment->paid_at = now();
            $payment->save();

            $booking->amount_paid = $booking->amountPaid() + (float) $payment->amount;
            if ($payment->method === 'Stripe' && $payment->external_id) {
                $booking->stripe_payment_intent = $payment->external_id;
            }

            if (in_array($booking->payment_status, [Booking::PENDING, Booking::PARTIAL], true)) {
                $booking->expires_at = null;
                if ($booking->amountPaid() >= $booking->total() - 0.5) {
                    $booking->payment_status = Booking::COMPLETED;
                    $booking->paid_at = now();
                    $booking->balance_due_at = null;
                    $result = 'paid';
                } else {
                    $booking->payment_status = Booking::PARTIAL;
                    $booking->balance_due_at ??= $booking->tour ? $this->balanceDueDate($booking->tour) : null;
                    $result = 'partial';
                }
            } elseif ($booking->payment_status === Booking::COMPLETED) {
                $result = 'duplicate';
            } else {
                // Dibayar setelah booking kedaluwarsa/dibatalkan: uang diterima tetapi kursi sudah dilepas,
                // jadi diteruskan ke admin untuk di-refund.
                $booking->cancel_reason = 'Pembayaran diterima setelah booking ' . strtolower($booking->statusLabel()) . '.';
                $booking->payment_status = Booking::REFUND_REQUESTED;
                $booking->paid_at = now();
                $result = 'late';
            }
            $booking->save();

            return [$result, $booking];
        });

        if (!$booking) {
            return $result;
        }

        match ($result) {
            'paid' => $this->mail($booking, 'paid'),
            'partial' => $this->mail($booking, 'dp_paid'),
            default => null,
        };

        if ($result === 'late' || $result === 'duplicate') {
            $this->notifyAdmin($booking, $result === 'late'
                ? 'Pembayaran masuk untuk booking yang sudah tidak aktif'
                : 'Pembayaran ganda untuk booking yang sudah lunas', $payment->fresh());
        } elseif ($notifyAdmin) {
            $this->notifyAdmin($booking, $result === 'paid' ? 'Pembayaran lunas diterima' : 'DP diterima', $payment->fresh());
        }

        return $result;
    }

    /** Admin mencatat pembayaran yang diterima di luar gateway (tunai / transfer). */
    public function recordManualPayment(Booking $booking, float $amount, string $method, ?int $adminId = null, ?string $note = null): string
    {
        $type = $booking->nextPaymentType();
        if (!$type) {
            throw new BookingException(__('Booking ini tidak memiliki tagihan yang perlu dibayar.'));
        }
        if ($amount <= 0 || $amount > $booking->balance() + 0.5) {
            throw new BookingException(__('Nominal pembayaran harus antara Rp1 dan sisa tagihan.'));
        }
        if ($type === BookingPayment::TYPE_FULL && $amount < $booking->balance() - 0.5) {
            // booking lunas yang dibayar sebagian dianggap DP
            $type = BookingPayment::TYPE_DP;
        }

        $payment = $booking->payments()->create([
            'code' => $this->generatePaymentCode($booking, $type),
            'type' => $type,
            'method' => $method,
            'amount' => $amount,
            'status' => BookingPayment::PENDING,
            'admin_id' => $adminId,
            'note' => $note ? mb_substr($note, 0, 250) : null,
        ]);

        $result = $this->recordPayment($payment, [], false);

        // Booking lunas yang dicatat sebagian ikut menjadi booking DP agar batas pelunasan berlaku
        if ($result === 'partial' && !$booking->fresh()->isDp()) {
            Booking::whereKey($booking->id)->update(['payment_plan' => Booking::PLAN_DP]);
        }

        return $result;
    }

    /** Lunasi seluruh sisa tagihan (dipakai tombol "Setujui pembayaran" & test). */
    public function markPaid(Booking $booking, ?string $paymentIntent = null, ?int $adminId = null): void
    {
        $booking->refresh();
        if (!$booking->nextPaymentType()) {
            return;
        }
        $type = $booking->isPartial() ? BookingPayment::TYPE_BALANCE : BookingPayment::TYPE_FULL;
        $method = $booking->payment_method ?: 'Cash';

        $payment = $booking->payments()->create([
            'code' => $this->generatePaymentCode($booking, $type),
            'type' => $type,
            'method' => $method,
            'amount' => $booking->balance(),
            'status' => BookingPayment::PENDING,
            'admin_id' => $adminId,
        ]);

        $this->recordPayment($payment, array_filter(['external_id' => $paymentIntent]), false);
    }

    private function generatePaymentCode(Booking $booking, string $type): string
    {
        $suffix = ['full' => 'F', 'dp' => 'DP', 'balance' => 'LN'][$type] ?? 'P';
        do {
            $code = $booking->invoice_no . '-' . $suffix . strtoupper(Str::random(4));
        } while (BookingPayment::where('code', $code)->exists());

        return $code;
    }

    private function productName(Booking $booking, BookingPayment $payment): string
    {
        $booking->loadMissing('package');
        $label = ['dp' => ' - DP', 'balance' => ' - Pelunasan'][$payment->type] ?? '';

        return ($booking->package->name ?? 'Paket wisata') . ' (' . $booking->total_person . ' orang)' . $label;
    }

    /* ------------------------------------------------------------------
     | Pembatalan & refund
     * ------------------------------------------------------------------ */

    /** Batas akhir pembatalan dengan refund: H-n sebelum tur dimulai. */
    public function cancellationDeadline(Booking $booking): Carbon
    {
        return Carbon::parse($booking->tour->tour_start_date)
            ->subDays($this->setting('cancellation_days', 7))
            ->endOfDay();
    }

    public function canCancel(Booking $booking): bool
    {
        if ($booking->isPending()) {
            return true;
        }

        return ($booking->isPaid() || $booking->isPartial()) && $booking->tour && now()->lte($this->cancellationDeadline($booking));
    }

    /**
     * Pembatalan oleh user: booking Pending langsung batal,
     * booking yang sudah dibayar (lunas/DP) menjadi pengajuan refund untuk diproses admin.
     */
    public function cancelByUser(Booking $booking, ?string $reason): void
    {
        if (!$this->canCancel($booking)) {
            throw new BookingException(__('Booking ini sudah tidak bisa dibatalkan. Batas pembatalan adalah H-:d sebelum tur dimulai.', [
                'd' => $this->setting('cancellation_days', 7),
            ]));
        }

        $booking->cancel_reason = $reason;

        if ($booking->isPending() && $booking->amountPaid() <= 0) {
            $this->release($booking, Booking::CANCELLED);
            $this->mail($booking, 'cancelled');

            return;
        }

        $booking->payment_status = Booking::REFUND_REQUESTED;
        $booking->cancelled_at = now();
        $booking->save();

        $this->mail($booking, 'refund_requested');
        $this->notifyAdmin($booking, 'Pengajuan refund baru');
    }

    /** Pembatalan oleh admin (mis. pelunasan DP tidak dibayar). Dana yang sudah masuk tidak otomatis dikembalikan. */
    public function cancelByAdmin(Booking $booking, ?string $reason): void
    {
        if (!$booking->isActive()) {
            throw new BookingException(__('Hanya booking yang masih aktif yang bisa dibatalkan.'));
        }

        $booking->cancel_reason = $reason ?: 'Dibatalkan oleh admin.';
        $this->release($booking, Booking::CANCELLED);
        $this->mail($booking, 'cancelled');
    }

    /** Admin menyetujui refund. Pembayaran Stripe dikembalikan otomatis lewat API, lainnya manual. */
    public function approveRefund(Booking $booking): string
    {
        if ($booking->payment_status !== Booking::REFUND_REQUESTED) {
            throw new BookingException(__('Booking ini tidak sedang mengajukan refund.'));
        }

        $paid = $booking->payments()->where('status', BookingPayment::PAID)->get();
        $stripeIntents = $paid->where('method', 'Stripe')->pluck('external_id')->filter()->unique()->values();
        if ($stripeIntents->isEmpty() && $booking->payment_method === 'Stripe' && $booking->stripe_payment_intent) {
            $stripeIntents = collect([$booking->stripe_payment_intent]); // booking lama
        }

        foreach ($stripeIntents as $intent) {
            $this->stripe()->refunds->create(['payment_intent' => $intent]);
        }

        $manual = $paid->isEmpty()
            ? ($stripeIntents->isEmpty() ? $booking->amountPaid() : 0)
            : (float) $paid->where('method', '!=', 'Stripe')->sum('amount');

        $message = match (true) {
            $stripeIntents->isNotEmpty() && $manual > 0 => 'Refund disetujui. Dana Stripe dikembalikan otomatis; sisanya Rp' . number_format($manual, 0, ',', '.') . ' dikembalikan manual.',
            $stripeIntents->isNotEmpty() => 'Refund disetujui dan dana sudah dikembalikan lewat Stripe.',
            $manual > 0 => 'Refund disetujui. Silakan kembalikan dana Rp' . number_format($manual, 0, ',', '.') . ' secara manual ke pelanggan.',
            default => 'Refund disetujui. Silakan kembalikan dana secara manual ke pelanggan.',
        };

        $this->release($booking, Booking::REFUNDED, false);
        $this->mail($booking, 'refunded');

        return $message;
    }

    public function rejectRefund(Booking $booking): void
    {
        if ($booking->payment_status !== Booking::REFUND_REQUESTED) {
            throw new BookingException(__('Booking ini tidak sedang mengajukan refund.'));
        }

        $booking->payment_status = $booking->amountPaid() >= $booking->total() - 0.5 ? Booking::COMPLETED : Booking::PARTIAL;
        if ($booking->payment_status === Booking::PARTIAL && $booking->tour) {
            $booking->balance_due_at ??= $this->balanceDueDate($booking->tour);
        }
        $booking->cancelled_at = null;
        $booking->save();

        $this->mail($booking, 'refund_rejected');
    }

    /* ------------------------------------------------------------------
     | Perubahan booking oleh admin
     * ------------------------------------------------------------------ */

    /** Pindahkan booking ke jadwal lain dari paket yang sama. Mengembalikan tur lama. */
    public function reschedule(Booking $booking, Tour $target): Tour
    {
        if (!$booking->isActive()) {
            throw new BookingException(__('Hanya booking yang masih aktif yang bisa dipindah jadwal.'));
        }
        if ((int) $target->package_id !== (int) $booking->package_id) {
            throw new BookingException(__('Jadwal tujuan harus dari paket yang sama.'));
        }
        if ((int) $target->id === (int) $booking->tour_id) {
            throw new BookingException(__('Booking sudah berada di jadwal ini.'));
        }

        $oldTour = $booking->tour;

        DB::transaction(function () use ($booking, $target) {
            $target = Tour::whereKey($target->id)->lockForUpdate()->firstOrFail();
            if (Carbon::parse($target->tour_start_date)->lt(today())) {
                throw new BookingException(__('Jadwal tujuan sudah lewat.'));
            }
            $remaining = $target->remainingSeats();
            if ($remaining !== null && (int) $booking->total_person > $remaining) {
                throw new BookingException(__('Kursi di jadwal tujuan tidak cukup (sisa :n).', ['n' => $remaining]));
            }

            $booking->tour_id = $target->id;
            $booking->reminder_sent_at = null;
            $booking->balance_reminder_sent_at = null;
            if ($booking->isPartial()) {
                $booking->balance_due_at = $this->balanceDueDate($target)->max(now()->addDay()->endOfDay());
            }
            $booking->save();
        });

        $booking->unsetRelation('tour');
        $this->mail($booking, 'rescheduled');
        if ($oldTour) {
            $this->notifyWaitlist($oldTour);
        }

        return $oldTour;
    }

    /**
     * Ubah nama / nomor identitas peserta. Jumlah & kategori peserta tidak berubah karena memengaruhi harga.
     *
     * @param array<int, array{name:string, id_number:?string}> $rows dikunci dengan id peserta
     */
    public function updateParticipants(Booking $booking, array $rows): int
    {
        $changed = 0;
        foreach ($booking->participants as $p) {
            if (!isset($rows[$p->id])) {
                continue;
            }
            $p->name = trim((string) $rows[$p->id]['name']);
            $p->id_number = filled($rows[$p->id]['id_number'] ?? null) ? trim($rows[$p->id]['id_number']) : null;
            if ($p->isDirty()) {
                $p->save();
                $changed++;
            }
        }

        return $changed;
    }

    /* ------------------------------------------------------------------
     | Tugas terjadwal
     * ------------------------------------------------------------------ */

    /** Ubah booking Pending yang melewati batas waktu bayar menjadi Expired. */
    public function expireOverdue(): int
    {
        BookingPayment::where('status', BookingPayment::PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => BookingPayment::EXPIRED]);

        $count = 0;
        Booking::where('payment_status', Booking::PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->get()
            ->each(function (Booking $booking) use (&$count) {
                $this->release($booking, Booking::EXPIRED);
                $this->mail($booking, 'expired');
                $count++;
            });

        return $count;
    }

    /** Kirim pengingat H-3 untuk booking lunas. */
    public function sendReminders(int $daysBefore = 3): int
    {
        $date = now()->addDays($daysBefore)->toDateString();
        $count = 0;

        Booking::where('payment_status', Booking::COMPLETED)
            ->whereNull('reminder_sent_at')
            ->whereHas('tour', fn ($q) => $q->whereDate('tour_start_date', $date))
            ->get()
            ->each(function (Booking $booking) use (&$count) {
                $this->mail($booking, 'reminder');
                $booking->reminder_sent_at = now();
                $booking->save();
                $count++;
            });

        return $count;
    }

    /** Pengingat pelunasan untuk booking DP yang batas pelunasannya tinggal n hari. */
    public function sendBalanceReminders(int $daysBefore = 3): int
    {
        $count = 0;

        Booking::where('payment_status', Booking::PARTIAL)
            ->whereNull('balance_reminder_sent_at')
            ->whereNotNull('balance_due_at')
            ->where('balance_due_at', '<=', now()->addDays($daysBefore)->endOfDay())
            ->where('balance_due_at', '>=', now())
            ->get()
            ->each(function (Booking $booking) use (&$count) {
                $this->mail($booking, 'balance_reminder');
                $booking->balance_reminder_sent_at = now();
                $booking->save();
                $count++;
            });

        return $count;
    }

    /** Beri tahu pengguna di daftar tunggu bahwa kursi tersedia lagi. */
    public function notifyWaitlist(Tour $tour): int
    {
        $remaining = $tour->remainingSeats();
        if (($remaining !== null && $remaining < 1) || !$tour->isBookingOpen()) {
            return 0;
        }

        $count = 0;
        TourWaitlist::with('user')
            ->where('tour_id', $tour->id)
            ->whereNull('notified_at')
            ->when($remaining !== null, fn ($q) => $q->where('total_person', '<=', $remaining))
            ->orderBy('id')
            ->get()
            ->each(function (TourWaitlist $entry) use ($tour, &$count) {
                if (!$entry->user) {
                    return;
                }
                $link = route('package', $tour->package->slug);
                $body = 'Halo ' . e($entry->user->name) . ',<br><br>'
                    . 'Kursi untuk tur <b>' . e($tour->package->name) . '</b> tanggal '
                    . e(Carbon::parse($tour->tour_start_date)->translatedFormat('d F Y'))
                    . ' kembali tersedia. Kursi diberikan kepada yang memesan lebih dulu.<br><br>'
                    . '<a href="' . $link . '">Pesan sekarang</a>';
                Mail::to($entry->user->email)->send(new Websitemail('Kursi tur tersedia kembali', $body));
                $entry->notified_at = now();
                $entry->save();
                $count++;
            });

        return $count;
    }

    /* ------------------------------------------------------------------
     | Internal
     * ------------------------------------------------------------------ */

    /** Lepas kursi & kuota voucher, lalu beri tahu daftar tunggu. */
    private function release(Booking $booking, string $status, bool $releaseVoucher = true): void
    {
        DB::transaction(function () use ($booking, $status, $releaseVoucher) {
            $wasPending = $booking->isPending();
            $booking->payment_status = $status;
            $booking->cancelled_at = $booking->cancelled_at ?? now();
            $booking->expires_at = null;
            $booking->save();

            $booking->payments()->where('status', BookingPayment::PENDING)->update(['status' => BookingPayment::EXPIRED]);

            if ($releaseVoucher && $wasPending && $booking->voucher_id) {
                Voucher::whereKey($booking->voucher_id)->where('used_count', '>', 0)->decrement('used_count');
            }
        });

        if ($booking->tour) {
            $this->notifyWaitlist($booking->tour);
        }
    }

    private function mail(Booking $booking, string $type): void
    {
        $booking->loadMissing('user');
        if ($booking->user?->email) {
            Mail::to($booking->user->email)->send(new BookingMail($booking, $type));
        }
    }

    /** Email ke admin yang berhak melihat pemesanan (fallback: admin pertama). */
    private function notifyAdmin(Booking $booking, string $subject, ?BookingPayment $payment = null): void
    {
        $recipients = $this->adminRecipients();
        if ($recipients === []) {
            return;
        }

        $booking->loadMissing(['user', 'package', 'tour']);
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $rows = [
            'Invoice' => $booking->invoice_no,
            'Pemesan' => trim(($booking->user->name ?? '-') . ' (' . ($booking->user->email ?? '-') . ')'),
            'Paket' => $booking->package->name ?? '-',
            'Keberangkatan' => $booking->tour ? Carbon::parse($booking->tour->tour_start_date)->translatedFormat('d F Y') : '-',
            'Peserta' => $booking->total_person . ' orang',
            'Total' => $rp($booking->total()),
            'Sudah dibayar' => $rp($booking->amountPaid()),
            'Metode' => $booking->paymentMethodLabel() . ($booking->isDp() ? ' (DP)' : ''),
            'Status' => $booking->statusLabel(),
        ];
        if ($payment) {
            $rows['Transaksi'] = $payment->code . ' - ' . $rp($payment->amount);
        }
        if ($booking->cancel_reason) {
            $rows['Alasan'] = $booking->cancel_reason;
        }

        $body = '<p><b>' . e($subject) . '</b></p><table cellpadding="4" style="font-size:14px">';
        foreach ($rows as $label => $value) {
            $body .= '<tr><td style="color:#6b7685">' . e($label) . '</td><td><b>' . e($value) . '</b></td></tr>';
        }
        $body .= '</table><p><a href="' . route('admin_booking_show', $booking->id) . '">Buka detail booking</a></p>';

        foreach ($recipients as $email) {
            Mail::to($email)->send(new Websitemail($subject . ' - ' . $booking->invoice_no, $body));
        }
    }

    /** @return string[] */
    private function adminRecipients(): array
    {
        try {
            $emails = Admin::permission('lihat.infoPemesanan')->pluck('email')->all();
        } catch (\Throwable) {
            $emails = [];
        }
        if ($emails === []) {
            $first = Admin::orderBy('id')->value('email');
            $emails = $first ? [$first] : [];
        }

        return array_values(array_unique(array_filter($emails)));
    }

    private function setting(string $key, int $default): int
    {
        $value = Setting::query()->value($key);

        return $value !== null ? (int) $value : $default;
    }

    /** @return \Stripe\StripeClient (di test diganti objek palsu lewat binding 'stripe.client') */
    private function stripe(): object
    {
        return app()->bound('stripe.client')
            ? app('stripe.client')
            : new \Stripe\StripeClient(config('stripe.stripe_sk'));
    }
}
