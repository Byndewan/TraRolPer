<?php

namespace Tests\Feature;

use App\Mail\BookingMail;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\TourWaitlist;
use App\Models\Voucher;
use App\Services\BookingService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesTravelData;
use Tests\Concerns\FakesStripe;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use DatabaseTransactions, CreatesTravelData, FakesStripe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        Mail::fake();
    }

    public function test_cash_booking_uses_server_prices_child_price_and_participants()
    {
        $package = $this->makePackage(['price' => 100000, 'child_price' => 60000]);
        $tour = $this->makeTour($package);
        $user = $this->makeUser();

        $this->actingAs($user, 'web')
            ->post('/payment', $this->bookingPayload($package, $tour, 2, 1, ['ticket_price' => 1]))
            ->assertRedirect(route('user_booking'));

        $b = Booking::where('user_id', $user->id)->with('participants')->firstOrFail();
        $this->assertSame(260000, (int) $b->paid_amount);
        $this->assertSame(Booking::PENDING, $b->payment_status);
        $this->assertSame([2, 1, 3], [$b->adult_count, $b->child_count, $b->total_person]);
        $this->assertCount(3, $b->participants);
        $this->assertMatchesRegularExpression('/^TRV-\d{8}-[A-Z0-9]{6}$/', $b->invoice_no);
        $this->assertNotNull($b->expires_at);
        Mail::assertQueued(BookingMail::class, fn ($m) => $m->type === 'created');
    }

    public function test_participant_count_must_match()
    {
        $package = $this->makePackage();
        $tour = $this->makeTour($package);
        $payload = $this->bookingPayload($package, $tour, 2);
        array_pop($payload['participants']);

        $this->actingAs($this->makeUser(), 'web')->post('/payment', $payload)->assertSessionHas('error');
        $this->assertSame(0, Booking::where('tour_id', $tour->id)->count());
    }

    public function test_seats_are_enforced_and_cancelled_bookings_free_seats()
    {
        $package = $this->makePackage();
        $tour = $this->makeTour($package, 2);
        $a = $this->makeUser();
        $b = $this->makeUser();

        $this->actingAs($a, 'web')->post('/payment', $this->bookingPayload($package, $tour, 2));
        $this->actingAs($b, 'web')->post('/payment', $this->bookingPayload($package, $tour, 1))->assertSessionHas('error');

        $booking = Booking::where('user_id', $a->id)->firstOrFail();
        $this->actingAs($a, 'web')->post(route('user_booking_cancel', $booking->id))->assertSessionHas('success');
        $this->assertSame(Booking::CANCELLED, $booking->fresh()->payment_status);

        $this->actingAs($b, 'web')->post('/payment', $this->bookingPayload($package, $tour, 1))->assertRedirect(route('user_booking'));
        $this->assertSame(1, Booking::where('user_id', $b->id)->count());
    }

    public function test_voucher_discount_quota_and_release_on_cancel()
    {
        $package = $this->makePackage(['price' => 200000]);
        $tour = $this->makeTour($package);
        Voucher::create(['code' => 'HEMAT10', 'type' => 'percent', 'value' => 10, 'max_discount' => 30000, 'usage_limit' => 1, 'is_active' => true]);
        $user = $this->makeUser();

        $this->getJson(route('voucher_check', ['code' => 'hemat10', 'package_id' => $package->id, 'adults' => 2]))
            ->assertJson(['valid' => true, 'discount' => 30000, 'total' => 370000]);

        $this->actingAs($user, 'web')->post('/payment', $this->bookingPayload($package, $tour, 2, 0, ['voucher_code' => 'hemat10']));
        $booking = Booking::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(370000, (int) $booking->paid_amount);
        $this->assertSame(1, Voucher::where('code', 'HEMAT10')->value('used_count'));

        // kuota habis
        $this->actingAs($this->makeUser(), 'web')
            ->post('/payment', $this->bookingPayload($package, $tour, 1, 0, ['voucher_code' => 'HEMAT10']))
            ->assertSessionHas('error', 'Kuota kode voucher sudah habis.');

        // batal -> kuota kembali
        $this->actingAs($user, 'web')->post(route('user_booking_cancel', $booking->id));
        $this->assertSame(0, Voucher::where('code', 'HEMAT10')->value('used_count'));
    }

    public function test_stripe_flow_marks_paid_once_and_sends_eticket()
    {
        $stripe = $this->fakeStripe();
        $package = $this->makePackage(['price' => 150000]);
        $tour = $this->makeTour($package);
        $user = $this->makeUser();

        $this->actingAs($user, 'web')
            ->post('/payment', $this->bookingPayload($package, $tour, 2, 0, ['payment_method' => 'Stripe']))
            ->assertRedirect('https://checkout.stripe.test/cs_test_0');

        $booking = Booking::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('cs_test_0', $booking->order_id);
        $this->assertSame(300000 * 100, $stripe->sessions['cs_test_0']->amount_total);

        // belum dibayar -> ditolak
        $this->get(route('stripe_success', ['session_id' => 'cs_test_0']))->assertSessionHas('error');
        $this->assertSame(Booking::PENDING, $booking->fresh()->payment_status);

        // user lain tidak bisa memakai sesi ini
        $stripe->markPaid('cs_test_0');
        $this->actingAs($this->makeUser(), 'web')->get(route('stripe_success', ['session_id' => 'cs_test_0']))->assertSessionHas('error');

        $this->actingAs($user, 'web')->get(route('stripe_success', ['session_id' => 'cs_test_0']))->assertSessionHas('success');
        $this->get(route('stripe_success', ['session_id' => 'cs_test_0']))->assertSessionHas('success');

        $fresh = $booking->fresh();
        $this->assertSame(Booking::COMPLETED, $fresh->payment_status);
        $this->assertSame('pi_cs_test_0', $fresh->stripe_payment_intent);
        $this->assertSame(1, Booking::where('user_id', $user->id)->count());
        Mail::assertQueued(BookingMail::class, fn ($m) => $m->type === 'paid');
        $this->assertCount(1, (new BookingMail($fresh, 'paid'))->attachments());

        $this->get(route('user_booking_eticket', $booking->id))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_refund_request_and_admin_approval_refunds_via_stripe()
    {
        $stripe = $this->fakeStripe();
        $package = $this->makePackage();
        $tour = $this->makeTour($package, 5, '+20 days', '+30 days');
        $user = $this->makeUser();
        $this->actingAs($user, 'web')->post('/payment', $this->bookingPayload($package, $tour, 1, 0, ['payment_method' => 'Stripe']));
        $booking = Booking::where('user_id', $user->id)->firstOrFail();
        $stripe->markPaid($booking->order_id);
        $this->get(route('stripe_success', ['session_id' => $booking->order_id]));

        $this->post(route('user_booking_cancel', $booking->id), ['cancel_reason' => 'Sakit'])->assertSessionHas('success');
        $this->assertSame(Booking::REFUND_REQUESTED, $booking->fresh()->payment_status);

        $limited = $this->makeAdmin(['lihat.tur']);
        $this->actingAs($limited, 'admin')->post(route('admin_booking_refund_approve', $booking->id))->assertForbidden();

        $admin = $this->makeAdmin(['refund.infoPemesanan']);
        $this->actingAs($admin, 'admin')->post(route('admin_booking_refund_approve', $booking->id))->assertSessionHas('success');
        $this->assertSame(Booking::REFUNDED, $booking->fresh()->payment_status);
        $this->assertSame([$booking->fresh()->stripe_payment_intent], $stripe->refunded);
    }

    public function test_paid_booking_cannot_be_cancelled_after_deadline()
    {
        Setting::query()->update(['cancellation_days' => 7]);
        $package = $this->makePackage();
        $tour = $this->makeTour($package, 5, '+2 days', '+5 days');
        $user = $this->makeUser();
        $this->actingAs($user, 'web')->post('/payment', $this->bookingPayload($package, $tour));
        $booking = Booking::where('user_id', $user->id)->firstOrFail();
        app(BookingService::class)->markPaid($booking);

        $this->post(route('user_booking_cancel', $booking->id))->assertSessionHas('error');
        $this->assertSame(Booking::COMPLETED, $booking->fresh()->payment_status);
    }

    public function test_admin_approves_cash_booking_via_post_only()
    {
        $package = $this->makePackage();
        $tour = $this->makeTour($package);
        $user = $this->makeUser();
        $this->actingAs($user, 'web')->post('/payment', $this->bookingPayload($package, $tour));
        $booking = Booking::where('user_id', $user->id)->firstOrFail();

        $admin = $this->makeAdmin(['approve.infoPemesanan']);
        $this->actingAs($admin, 'admin')->get('/admin/Tours/booking-approve/' . $booking->id)->assertStatus(405);
        $this->post(route('admin_tour_booking_approve', $booking->id))->assertSessionHas('success');
        $this->assertSame(Booking::COMPLETED, $booking->fresh()->payment_status);
        Mail::assertQueued(BookingMail::class, fn ($m) => $m->type === 'paid');
    }

    public function test_expire_command_expires_overdue_and_notifies_waitlist()
    {
        $package = $this->makePackage();
        $tour = $this->makeTour($package, 1);
        $owner = $this->makeUser();
        $waiting = $this->makeUser();
        $this->actingAs($owner, 'web')->post('/payment', $this->bookingPayload($package, $tour));
        $booking = Booking::where('user_id', $owner->id)->firstOrFail();

        $this->actingAs($waiting, 'web')->post(route('waitlist_join', $tour->id), ['total_person' => 1])->assertSessionHas('success');

        $booking->expires_at = now()->subMinute();
        $booking->save();
        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame(Booking::EXPIRED, $booking->fresh()->payment_status);
        $this->assertNotNull(TourWaitlist::where('user_id', $waiting->id)->value('notified_at'));
    }

    public function test_reminder_sent_once_three_days_before()
    {
        $package = $this->makePackage();
        $tour = $this->makeTour($package, 5, '+1 day', '+3 days');
        $user = $this->makeUser();
        $this->actingAs($user, 'web')->post('/payment', $this->bookingPayload($package, $tour));
        $booking = Booking::where('user_id', $user->id)->firstOrFail();
        app(BookingService::class)->markPaid($booking);

        $this->artisan('bookings:remind')->assertSuccessful();
        $this->artisan('bookings:remind')->assertSuccessful();

        Mail::assertQueued(BookingMail::class, fn ($m) => $m->type === 'reminder' && $m->booking->id === $booking->id);
        $this->assertSame(1, collect(Mail::queued(BookingMail::class))->where('type', 'reminder')->where('booking.id', $booking->id)->count());
    }

    public function test_package_page_renders_calendar_and_form()
    {
        $package = $this->makePackage(['child_price' => 50000]);
        $this->makeTour($package);

        $this->actingAs($this->makeUser(), 'web')
            ->get(route('package', $package->slug))
            ->assertOk()
            ->assertSee('Kalender Keberangkatan')
            ->assertSee('name="children"', false)
            ->assertSee('id="bookingForm"', false);
    }

    public function test_user_booking_page_renders()
    {
        $package = $this->makePackage();
        $tour = $this->makeTour($package);
        $user = $this->makeUser();
        $this->actingAs($user, 'web')->post('/payment', $this->bookingPayload($package, $tour));

        $this->get(route('user_booking'))->assertOk()->assertSee('Menunggu Pembayaran');
    }
}
