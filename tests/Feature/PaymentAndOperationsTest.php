<?php

namespace Tests\Feature;

use App\Mail\BookingMail;
use App\Mail\Websitemail;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreatesTravelData;
use Tests\TestCase;

class PaymentAndOperationsTest extends TestCase
{
    use DatabaseTransactions, CreatesTravelData;

    private const MERCHANT = 'DTEST01';
    private const API_KEY = 'secret-api-key';

    /** Status yang dikembalikan API transactionStatus palsu (bisa diubah di tengah test). */
    private string $duitkuStatus = '00';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Mail::fake();
        Setting::query()->update(['dp_percent' => 30, 'balance_due_days' => 14, 'payment_expiry_hours' => 24]);
    }

    private function configureDuitku(): void
    {
        config([
            'duitku.merchant_code' => self::MERCHANT,
            'duitku.api_key' => self::API_KEY,
            'duitku.base_url' => 'https://duitku.test',
        ]);
    }

    private function fakeDuitku(string $statusCode = '00', ?int $statusAmount = null): void
    {
        $this->duitkuStatus = $statusCode;
        Http::fake([
            'duitku.test/api/merchant/createInvoice' => fn (HttpRequest $r) => Http::response([
                'merchantCode' => self::MERCHANT,
                'reference' => 'DREF' . substr($r['merchantOrderId'], -6),
                'paymentUrl' => 'https://pay.duitku.test/' . $r['merchantOrderId'],
                'statusCode' => '00',
                'statusMessage' => 'SUCCESS',
            ]),
            'duitku.test/api/merchant/transactionStatus' => fn (HttpRequest $r) => Http::response([
                'merchantOrderId' => $r['merchantOrderId'],
                'reference' => 'DREF',
                'amount' => (string) ($statusAmount ?? BookingPayment::where('code', $r['merchantOrderId'])->value('amount')),
                'statusCode' => $this->duitkuStatus,
                'statusMessage' => $this->duitkuStatus === '00' ? 'SUCCESS' : 'PROCESS',
            ]),
        ]);
    }

    private function callbackPayload(BookingPayment $payment, ?int $amount = null, string $resultCode = '00', ?string $signature = null): array
    {
        $amount ??= (int) round((float) $payment->amount);

        return [
            'merchantCode' => self::MERCHANT,
            'amount' => (string) $amount,
            'merchantOrderId' => $payment->code,
            'productDetail' => 'Paket',
            'paymentCode' => 'SP',
            'resultCode' => $resultCode,
            'reference' => 'DREF123',
            'signature' => $signature ?? md5(self::MERCHANT . $amount . $payment->code . self::API_KEY),
        ];
    }

    public function test_paypal_is_completely_removed()
    {
        $this->get('/paypal/success')->assertNotFound();
        $this->get('/paypal/cancel')->assertNotFound();
        $this->assertFileDoesNotExist(config_path('paypal.php'));
        $this->assertFalse(class_exists('Srmklive\\PayPal\\Services\\PayPal'));
    }

    public function test_admin_is_emailed_when_a_new_booking_arrives()
    {
        $admin = $this->makeAdmin(['lihat.infoPemesanan']);
        $package = $this->makePackage();
        $tour = $this->makeTour($package);

        $this->actingAs($this->makeUser(), 'web')->post('/payment', $this->bookingPayload($package, $tour))->assertRedirect(route('user_booking'));
        $booking = Booking::where('tour_id', $tour->id)->firstOrFail();

        Mail::assertQueued(Websitemail::class, fn ($m) => $m->hasTo($admin->email)
            && str_contains($m->subject, 'Booking baru masuk')
            && str_contains($m->body, route('admin_booking_show', $booking->id)));
    }

    public function test_duitku_hidden_until_configured()
    {
        config(['duitku.merchant_code' => null, 'duitku.api_key' => null]);
        $package = $this->makePackage();
        $tour = $this->makeTour($package);

        $this->actingAs($this->makeUser(), 'web')
            ->post('/payment', $this->bookingPayload($package, $tour, 1, 0, ['payment_method' => 'Duitku']))
            ->assertSessionHasErrors('payment_method');
        $this->get(route('package', $package->slug))->assertDontSee('value="Duitku"', false);

        $this->configureDuitku();
        $this->get(route('package', $package->slug))->assertSee('value="Duitku"', false);
    }

    public function test_duitku_full_payment_via_signed_callback_is_idempotent()
    {
        $this->configureDuitku();
        $this->fakeDuitku();
        $package = $this->makePackage(['price' => 250000]);
        $tour = $this->makeTour($package);
        $user = $this->makeUser(['name' => 'Budi Santoso']);

        $response = $this->actingAs($user, 'web')->post('/payment', $this->bookingPayload($package, $tour, 2, 0, ['payment_method' => 'Duitku']));
        $booking = Booking::where('user_id', $user->id)->firstOrFail();
        $payment = $booking->payments()->firstOrFail();
        $response->assertRedirect('https://pay.duitku.test/' . $payment->code);

        // Permintaan createInvoice memakai header signature sha256(merchantCode + timestamp + apiKey)
        Http::assertSent(function (HttpRequest $r) use ($payment) {
            if (!str_ends_with($r->url(), '/createInvoice')) {
                return false;
            }
            $ts = $r->header('x-duitku-timestamp')[0];

            return $r->header('x-duitku-signature')[0] === hash('sha256', self::MERCHANT . $ts . self::API_KEY)
                && $r->header('x-duitku-merchantcode')[0] === self::MERCHANT
                && $r['paymentAmount'] === 500000
                && $r['merchantOrderId'] === $payment->code
                && $r['callbackUrl'] === route('duitku_callback')
                && $r['expiryPeriod'] > 0;
        });

        // Membuka lagi tagihan yang sama memakai URL yang sama (tidak membuat transaksi baru)
        $this->post(route('user_booking_pay', $booking->id))->assertRedirect('https://pay.duitku.test/' . $payment->code);
        $this->assertSame(1, $booking->payments()->count());

        // Signature salah / nominal tidak cocok ditolak
        $this->post(route('duitku_callback'), $this->callbackPayload($payment, signature: str_repeat('a', 32)))->assertForbidden();
        $tampered = $this->callbackPayload($payment, 1000);
        $this->post(route('duitku_callback'), $tampered)->assertStatus(400);
        $this->assertSame(Booking::PENDING, $booking->fresh()->payment_status);

        // Callback gagal tidak menandai lunas
        $this->post(route('duitku_callback'), $this->callbackPayload($payment, resultCode: '01'))->assertOk();
        $this->assertSame(Booking::PENDING, $booking->fresh()->payment_status);

        // Callback sah -> lunas, dikirim dua kali tetap tercatat sekali
        $this->post(route('duitku_callback'), $this->callbackPayload($payment))->assertOk()->assertSee('OK');
        $this->post(route('duitku_callback'), $this->callbackPayload($payment))->assertOk();

        $fresh = $booking->fresh();
        $this->assertSame(Booking::COMPLETED, $fresh->payment_status);
        $this->assertSame(500000.0, $fresh->amountPaid());
        $this->assertSame('DREF123', $payment->fresh()->reference);
        Mail::assertQueued(BookingMail::class, fn ($m) => $m->type === 'paid' && $m->booking->id === $booking->id);
        $this->assertSame(1, collect(Mail::queued(BookingMail::class))->where('type', 'paid')->count());

        // Halaman kembali setelah lunas
        $this->get(route('duitku_return', ['merchantOrderId' => $payment->code, 'resultCode' => '00']))
            ->assertRedirect(route('user_booking'))->assertSessionHas('success');
    }

    public function test_duitku_return_checks_status_api_and_rejects_other_users()
    {
        $this->configureDuitku();
        $package = $this->makePackage(['price' => 100000]);
        $tour = $this->makeTour($package);
        $user = $this->makeUser();

        $this->fakeDuitku('01');
        $this->actingAs($user, 'web')->post('/payment', $this->bookingPayload($package, $tour, 1, 0, ['payment_method' => 'Duitku']));
        $booking = Booking::where('user_id', $user->id)->firstOrFail();
        $payment = $booking->payments()->firstOrFail();

        // resultCode di URL tidak dipercaya: status masih diproses menurut API
        $this->get(route('duitku_return', ['merchantOrderId' => $payment->code, 'resultCode' => '00']))->assertSessionHas('info');
        $this->assertSame(Booking::PENDING, $booking->fresh()->payment_status);

        // pengguna lain tidak bisa memakai kode transaksi orang lain
        $this->actingAs($this->makeUser(), 'web')
            ->get(route('duitku_return', ['merchantOrderId' => $payment->code]))->assertSessionHas('error');

        $this->duitkuStatus = '00';
        $this->actingAs($user, 'web')->get(route('duitku_return', ['merchantOrderId' => $payment->code]))->assertSessionHas('success');
        $this->assertSame(Booking::COMPLETED, $booking->fresh()->payment_status);
    }

    public function test_duitku_payment_after_expiry_becomes_refund_request()
    {
        $this->configureDuitku();
        $this->fakeDuitku();
        $admin = $this->makeAdmin(['lihat.infoPemesanan']);
        $package = $this->makePackage();
        $tour = $this->makeTour($package);
        $user = $this->makeUser();
        $this->actingAs($user, 'web')->post('/payment', $this->bookingPayload($package, $tour, 1, 0, ['payment_method' => 'Duitku']));
        $booking = Booking::where('user_id', $user->id)->firstOrFail();
        $payment = $booking->payments()->firstOrFail();

        $booking->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->artisan('bookings:expire')->assertSuccessful();
        $this->assertSame(Booking::EXPIRED, $booking->fresh()->payment_status);
        $this->assertSame(BookingPayment::EXPIRED, $payment->fresh()->status);

        $this->post(route('duitku_callback'), $this->callbackPayload($payment))->assertOk();
        $this->assertSame(Booking::REFUND_REQUESTED, $booking->fresh()->payment_status);
        Mail::assertQueued(Websitemail::class, fn ($m) => $m->hasTo($admin->email) && str_contains($m->subject, 'sudah tidak aktif'));
    }

    public function test_dp_flow_with_cash_confirmation_and_balance()
    {
        $package = $this->makePackage(['price' => 333000]);
        $tour = $this->makeTour($package, 5, '+30 days', '+40 days');
        $user = $this->makeUser();

        $this->actingAs($user, 'web')->post('/payment', $this->bookingPayload($package, $tour, 1, 0, ['payment_plan' => 'dp']))
            ->assertRedirect(route('user_booking'));
        $booking = Booking::where('user_id', $user->id)->firstOrFail();
        $this->assertTrue($booking->isDp());
        $this->assertSame(100000.0, (float) $booking->dp_amount); // 30% dari 333.000 dibulatkan ke atas per Rp1.000
        $this->assertSame('Menunggu DP', $booking->statusLabel());

        $admin = $this->makeAdmin(['lihat.infoPemesanan', 'approve.infoPemesanan']);
        $this->actingAs($admin, 'admin')->get(route('admin_booking_show', $booking->id))->assertSee('Konfirmasi DP Rp100.000');
        $this->post(route('admin_tour_booking_approve', $booking->id))->assertSessionHas('success');

        $b = $booking->fresh();
        $this->assertSame(Booking::PARTIAL, $b->payment_status);
        $this->assertSame(233000.0, $b->balance());
        $this->assertSame($tour->tour_start_date, $b->balance_due_at->copy()->addDays(14)->toDateString());
        $this->assertNull($b->expires_at);
        Mail::assertQueued(BookingMail::class, fn ($m) => $m->type === 'dp_paid');
        $this->assertSame(1, $tour->fresh()->bookedSeats());

        // e-ticket baru tersedia setelah lunas
        $this->actingAs($user, 'web')->get(route('user_booking_eticket', $booking->id))->assertSessionHas('error');
        $this->get(route('user_booking'))->assertSee('DP Dibayar')->assertSee('Rp233.000');

        $this->actingAs($admin, 'admin')->post(route('admin_tour_booking_approve', $booking->id))->assertSessionHas('success');
        $this->assertSame(Booking::COMPLETED, $booking->fresh()->payment_status);
        $this->assertSame(2, $booking->payments()->where('status', 'paid')->count());
        $this->assertSame(['dp', 'balance'], $booking->payments()->pluck('type')->all());
    }

    public function test_dp_not_allowed_when_departure_is_too_close_and_overdue_balance_needs_action()
    {
        $package = $this->makePackage();
        $near = $this->makeTour($package, 5, '+5 days', '+10 days');

        $this->actingAs($this->makeUser(), 'web')
            ->post('/payment', $this->bookingPayload($package, $near, 1, 0, ['payment_plan' => 'dp']))
            ->assertSessionHas('error');

        $far = $this->makeTour($package, 5, '+20 days', '+40 days');
        $user = $this->makeUser();
        $this->actingAs($user, 'web')->post('/payment', $this->bookingPayload($package, $far, 1, 0, ['payment_plan' => 'dp']));
        $booking = Booking::where('user_id', $user->id)->firstOrFail();
        app(BookingService::class)->recordManualPayment($booking, (float) $booking->dp_amount, 'Cash');

        $this->assertFalse(Booking::needsAction()->whereKey($booking->id)->exists());
        $booking->forceFill(['balance_due_at' => now()->subDay()])->save();
        $this->assertTrue(Booking::needsAction()->whereKey($booking->id)->exists());
    }

    public function test_duitku_dp_then_balance_online()
    {
        $this->configureDuitku();
        $this->fakeDuitku();
        $package = $this->makePackage(['price' => 1000000]);
        $tour = $this->makeTour($package, 5, '+30 days', '+40 days');
        $user = $this->makeUser();

        $this->actingAs($user, 'web')->post('/payment', $this->bookingPayload($package, $tour, 1, 0, ['payment_method' => 'Duitku', 'payment_plan' => 'dp']));
        $booking = Booking::where('user_id', $user->id)->firstOrFail();
        $dp = $booking->payments()->firstOrFail();
        $this->assertSame(['dp', 300000.0], [$dp->type, (float) $dp->amount]);

        $this->post(route('duitku_callback'), $this->callbackPayload($dp))->assertOk();
        $this->assertSame(Booking::PARTIAL, $booking->fresh()->payment_status);

        $this->post(route('user_booking_pay', $booking->id))->assertRedirect();
        $balance = $booking->payments()->where('type', 'balance')->firstOrFail();
        $this->assertSame(700000.0, (float) $balance->amount);

        $this->post(route('duitku_callback'), $this->callbackPayload($balance))->assertOk();
        $this->assertSame(Booking::COMPLETED, $booking->fresh()->payment_status);
        $this->assertSame(1000000.0, $booking->fresh()->amountPaid());
    }

    public function test_admin_manual_booking_creates_customer_and_records_payment()
    {
        $package = $this->makePackage(['price' => 150000]);
        $tour = $this->makeTour($package, 3, '-1 day', '+5 days'); // pendaftaran online sudah tutup
        $email = Str::random(8) . '@example.test';
        $payload = [
            'email' => $email,
            'name' => 'Pelanggan Telepon',
            'phone' => '081234567890',
            'package_id' => $package->id,
            'tour_id' => $tour->id,
            'adults' => 2,
            'children' => 0,
            'participants' => [
                ['name' => 'Peserta A', 'type' => 'adult'],
                ['name' => 'Peserta B', 'type' => 'adult'],
            ],
            'payment_method' => 'Transfer',
            'payment_plan' => 'full',
            'initial_payment' => 'due',
            'note' => 'Transfer BCA',
        ];

        $this->actingAs($this->makeAdmin(['lihat.infoPemesanan']), 'admin')
            ->post(route('admin_booking_store'), $payload)->assertForbidden();

        $admin = $this->makeAdmin(['lihat.infoPemesanan', 'tambah.infoPemesanan']);
        $this->actingAs($admin, 'admin')->get(route('admin_booking_create'))->assertOk()->assertSee('Booking Manual');
        $response = $this->post(route('admin_booking_store'), $payload);

        $user = User::where('email', $email)->firstOrFail();
        $booking = Booking::where('user_id', $user->id)->firstOrFail();
        $response->assertRedirect(route('admin_booking_show', $booking->id));
        $this->assertSame(Booking::COMPLETED, $booking->payment_status);
        $this->assertSame($admin->id, (int) $booking->created_by_admin_id);
        $this->assertSame(300000.0, $booking->amountPaid());
        $this->assertSame('Transfer BCA', $booking->payments()->value('note'));
        $this->assertSame(1, (int) $user->status);

        // kursi tetap dicek: sisa 1 kursi tidak cukup untuk 2 orang
        $payload['email'] = Str::random(8) . '@example.test';
        $this->post(route('admin_booking_store'), $payload)->assertSessionHas('error');
    }

    public function test_reschedule_and_participant_edits()
    {
        $package = $this->makePackage();
        $tourA = $this->makeTour($package, 5, '+10 days', '+20 days');
        $tourB = $this->makeTour($package, 2, '+20 days', '+30 days');
        $full = $this->makeTour($package, 1, '+20 days', '+35 days');
        $user = $this->makeUser();
        $this->actingAs($user, 'web')->post('/payment', $this->bookingPayload($package, $tourA, 2));
        $booking = Booking::with('participants')->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($this->makeAdmin(['lihat.infoPemesanan']), 'admin')
            ->post(route('admin_booking_reschedule', $booking->id), ['tour_id' => $tourB->id])->assertForbidden();

        $admin = $this->makeAdmin(['lihat.infoPemesanan', 'ubah.infoPemesanan']);
        $this->actingAs($admin, 'admin')->post(route('admin_booking_reschedule', $booking->id), ['tour_id' => $full->id])->assertSessionHas('error');
        $this->post(route('admin_booking_reschedule', $booking->id), ['tour_id' => $tourB->id])->assertSessionHas('success');
        $this->assertSame($tourB->id, (int) $booking->fresh()->tour_id);
        Mail::assertQueued(BookingMail::class, fn ($m) => $m->type === 'rescheduled');

        $other = $this->makeTour($this->makePackage());
        $this->post(route('admin_booking_reschedule', $booking->id), ['tour_id' => $other->id])->assertSessionHas('error');

        $p = $booking->participants->first();
        $this->post(route('admin_booking_participants', $booking->id), [
            'participants' => [$p->id => ['name' => 'Nama Diperbaiki', 'id_number' => '999']],
        ])->assertSessionHas('success');
        $this->assertSame(['Nama Diperbaiki', '999'], [$p->fresh()->name, $p->fresh()->id_number]);

        // pelanggan bisa memperbaiki data pesertanya sendiri, tapi tidak milik orang lain
        $this->actingAs($user, 'web')->post(route('user_booking_participants', $booking->id), [
            'participants' => [$p->id => ['name' => 'Nama Dari Pelanggan', 'id_number' => '']],
        ])->assertSessionHas('success');
        $this->assertSame('Nama Dari Pelanggan', $p->fresh()->name);
        $this->actingAs($this->makeUser(), 'web')->post(route('user_booking_participants', $booking->id), [
            'participants' => [$p->id => ['name' => 'X']],
        ])->assertNotFound();

        // admin membatalkan: kursi dilepas
        $this->actingAs($admin, 'admin')->post(route('admin_booking_cancel', $booking->id), ['reason' => 'Permintaan pelanggan'])->assertSessionHas('success');
        $this->assertSame(Booking::CANCELLED, $booking->fresh()->payment_status);
        $this->assertSame(0, $tourB->fresh()->bookedSeats());
    }

    public function test_manifest_lists_confirmed_participants_and_exports()
    {
        $package = $this->makePackage(['name' => 'Manifest ' . Str::random(5)]);
        $tour = $this->makeTour($package);
        $paidUser = $this->makeUser();
        $pendingUser = $this->makeUser();
        $this->actingAs($paidUser, 'web')->post('/payment', $this->bookingPayload($package, $tour, 2));
        $this->actingAs($pendingUser, 'web')->post('/payment', $this->bookingPayload($package, $tour, 1, 0, ['participants' => [['name' => 'Belum Bayar', 'type' => 'adult']]]));
        app(BookingService::class)->markPaid(Booking::where('user_id', $paidUser->id)->firstOrFail());

        $this->actingAs($this->makeAdmin(['lihat.infoPemesanan']), 'admin')
            ->get(route('admin_booking_manifest', ['tour_id' => $tour->id]))->assertForbidden();

        $this->actingAs($this->makeAdmin(['lihat.infoPemesanan', 'manifest.infoPemesanan']), 'admin');
        $this->get(route('admin_booking_manifest'))->assertOk()->assertSee('Pilih paket dan tanggal keberangkatan');
        $this->get(route('admin_booking_manifest', ['tour_id' => $tour->id]))->assertOk()
            ->assertSee('Dewasa 1')->assertSee('Dewasa 2')->assertDontSee('Belum Bayar');
        $this->get(route('admin_booking_manifest', ['tour_id' => $tour->id, 'include_pending' => 1]))->assertSee('Belum Bayar');

        $this->get(route('admin_booking_manifest_pdf', ['tour_id' => $tour->id]))->assertOk()->assertHeader('content-type', 'application/pdf');

        Excel::fake();
        Excel::matchByRegex();
        $this->get(route('admin_booking_manifest_excel', ['tour_id' => $tour->id]))->assertOk();
        Excel::assertDownloaded('/^manifest-.*\.xlsx$/', fn ($export) => $export->collection()->pluck(1)->all() === ['Dewasa 1', 'Dewasa 2']);
    }

    public function test_refund_of_dp_booking_returns_to_partial_when_rejected()
    {
        $package = $this->makePackage(['price' => 200000]);
        $tour = $this->makeTour($package, 5, '+30 days', '+40 days');
        $user = $this->makeUser();
        $this->actingAs($user, 'web')->post('/payment', $this->bookingPayload($package, $tour, 1, 0, ['payment_plan' => 'dp']));
        $booking = Booking::where('user_id', $user->id)->firstOrFail();
        app(BookingService::class)->recordManualPayment($booking, (float) $booking->dp_amount, 'Cash');

        $this->post(route('user_booking_cancel', $booking->id), ['cancel_reason' => 'Batal'])->assertSessionHas('success');
        $this->assertSame(Booking::REFUND_REQUESTED, $booking->fresh()->payment_status);

        $admin = $this->makeAdmin(['refund.infoPemesanan']);
        $this->actingAs($admin, 'admin')->post(route('admin_booking_refund_reject', $booking->id))->assertSessionHas('success');
        $this->assertSame(Booking::PARTIAL, $booking->fresh()->payment_status);

        $this->actingAs($user, 'web')->post(route('user_booking_cancel', $booking->id));
        $this->actingAs($admin, 'admin')->post(route('admin_booking_refund_approve', $booking->id))
            ->assertSessionHas('success', 'Refund disetujui. Silakan kembalikan dana Rp60.000 secara manual ke pelanggan.');
        $this->assertSame(Booking::REFUNDED, $booking->fresh()->payment_status);
    }
}
