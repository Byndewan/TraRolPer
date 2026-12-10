<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Review;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreatesTravelData;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use DatabaseTransactions, CreatesTravelData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        Mail::fake();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_price_is_computed_on_server_not_from_request()
    {
        $package = $this->makePackage(['price' => 150000]);
        $tour = $this->makeTour($package);
        $user = $this->makeUser();

        $this->actingAs($user, 'web')
            ->post('/payment', $this->bookingPayload($package, $tour, 2, 0, ['ticket_price' => 1, 'paid_amount' => 1]))
            ->assertSessionHas('success');

        $this->assertSame(300000, (int) Booking::where('user_id', $user->id)->firstOrFail()->paid_amount);
    }

    public function test_payment_rejects_bad_input()
    {
        $package = $this->makePackage();
        $tour = $this->makeTour($package, 5);
        $closed = $this->makeTour($package, 5, '-1 day');
        $user = $this->makeUser();
        $this->actingAs($user, 'web');

        $this->post('/payment', $this->bookingPayload($package, $tour, 0))->assertSessionHasErrors('adults');
        $this->post('/payment', $this->bookingPayload($package, $tour, 1, 0, ['payment_method' => 'Midtrans']))->assertSessionHasErrors('payment_method');
        $this->post('/payment', $this->bookingPayload($package, $tour, 1, 0, ['payment_method' => null]))->assertSessionHasErrors('payment_method');
        $this->post('/payment', $this->bookingPayload($package, $closed, 1))->assertSessionHas('error');
        $this->post('/payment', $this->bookingPayload($package, $tour, 6))->assertSessionHas('error');

        $this->assertSame(0, Booking::where('user_id', $user->id)->count());
    }

    public function test_guest_payment_redirects_to_login()
    {
        $this->post('/payment', ['package_id' => 1])->assertRedirect(route('login'));
    }

    public function test_midtrans_routes_are_gone()
    {
        $this->post('/midtrans_order', ['result' => ['order_id' => 'x', 'transaction_status' => 'settlement']])->assertNotFound();
    }

    public function test_invoice_of_other_user_is_not_visible()
    {
        $package = $this->makePackage();
        $tour = $this->makeTour($package);
        $owner = $this->makeUser();
        $this->actingAs($owner, 'web')->post('/payment', $this->bookingPayload($package, $tour, 1));
        $invoice = Booking::where('user_id', $owner->id)->value('invoice_no');

        $this->get('/user/invoice/' . $invoice)->assertOk();
        $this->actingAs($this->makeUser(), 'web')->get('/user/invoice/' . $invoice)->assertNotFound();
    }

    public function test_reset_token_is_random_hashed_and_expires()
    {
        $user = $this->makeUser();
        $this->post('/forget_password_submit', ['email' => $user->email])->assertSessionHas('success');
        $user->refresh();
        $this->assertSame(64, strlen($user->token)); // sha256 hex
        $this->assertNotNull($user->token_created_at);

        // nilai yang tersimpan (hash) sendiri tidak boleh berlaku sebagai token
        $this->get('/reset-password/' . $user->token . '/' . $user->email)->assertRedirect(route('login'));

        $raw = 'rawtoken' . uniqid();
        $user->token = hash('sha256', $raw);
        $user->token_created_at = now();
        $user->save();
        $this->get('/reset-password/' . $raw . '/' . $user->email)->assertOk();

        $user->token_created_at = now()->subMinutes(61);
        $user->save();
        $this->get('/reset-password/' . $raw . '/' . $user->email)->assertRedirect(route('login'));

        $user->token_created_at = now();
        $user->save();
        $this->post('/reset-password/' . $raw . '/' . $user->email, ['password' => 'newpassword1', 'confirm_password' => 'newpassword1'])
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('newpassword1', $user->fresh()->password));
        $this->assertNull($user->fresh()->token);
    }

    public function test_forgot_password_does_not_reveal_unknown_emails()
    {
        $known = $this->makeUser();
        $a = $this->post('/forget_password_submit', ['email' => $known->email])->assertSessionHas('success');
        $b = $this->post('/forget_password_submit', ['email' => 'nobody-' . uniqid() . '@example.test'])->assertSessionHas('success');
        $this->assertSame(session('success'), __('Jika email terdaftar, link reset password sudah kami kirim ke email tersebut.'));
    }

    public function test_admin_reset_token_is_random()
    {
        $admin = $this->makeAdmin([]);
        $this->post('/admin/forget_password_submit', ['email' => $admin->email])->assertSessionHas('success');
        $admin->refresh();
        $this->assertNotNull($admin->token_created_at);
        $this->get('/admin/reset-password/' . $admin->token . '/' . $admin->email)->assertRedirect(route('admin_login'));
    }

    public function test_review_comment_and_admin_reply_are_escaped()
    {
        $package = $this->makePackage();
        $r = new Review();
        $r->user_id = $this->makeUser()->id;
        $r->package_id = $package->id;
        $r->rating = 5;
        $r->comment = '<script>alert("xss")</script>';
        $r->admin_reply = '<img src=x onerror=alert(1)>';
        $r->status = Review::APPROVED;
        $r->save();

        $html = $this->get('/package/' . $package->slug)->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert("xss")</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $html);
    }

    public function test_json_ld_cannot_break_out_of_script_tag()
    {
        $package = $this->makePackage(['name' => 'Bali</script><script>alert(1)</script>']);

        $html = $this->get('/package/' . $package->slug)->assertOk()->getContent();
        $this->assertStringNotContainsString('</script><script>alert(1)', $html);
    }

    public function test_admin_post_routes_require_permission()
    {
        $a = $this->makeAdmin(['lihat.slider']);
        $this->actingAs($a, 'admin')->get('/admin/sliders/index')->assertOk();
        $this->post('/admin/sliders/create', [])->assertForbidden();
        $this->post('/admin/setting/update', [])->assertForbidden();
        $this->get('/admin/slider/trash/delete/1')->assertForbidden();
    }

    public function test_admin_cannot_escalate_own_role()
    {
        $a = $this->makeAdmin(['lihat.slider']);
        $roleName = $a->roles->first()->name;
        $this->actingAs($a, 'admin')->delete("/admin/user/{$a->id}/role/{$roleName}")->assertForbidden();
        $this->post('/admin/assign-role', ['admin_id' => $a->id, 'role' => 'super_admin'])->assertForbidden();
        $this->get('/admin/permissions')->assertForbidden();
        $this->assertFalse($a->fresh()->hasRole('super_admin'));
    }

    public function test_comment_and_review_require_login()
    {
        $this->post(route('review_submit'), ['package_id' => 1, 'rating' => 5, 'comment' => 'x'])->assertRedirect(route('login'));
        $this->post(route('comment.store', 1), ['comment' => 'x'])->assertRedirect(route('login'));
    }
}
