<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\Review;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreatesTravelData;
use Tests\TestCase;

class FeaturesTest extends TestCase
{
    use DatabaseTransactions, CreatesTravelData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        Mail::fake();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function completedBooking(User $user, Package $package): Booking
    {
        $tour = $this->makeTour($package);
        $b = new Booking();
        $b->tour_id = $tour->id;
        $b->package_id = $package->id;
        $b->user_id = $user->id;
        $b->total_person = 1;
        $b->adult_count = 1;
        $b->paid_amount = $package->price;
        $b->payment_method = 'Cash';
        $b->payment_status = Booking::COMPLETED;
        $b->invoice_no = 'TEST-' . Str::random(10);
        $b->save();

        return $b;
    }

    // ---- Pencarian & urutan paket ----

    public function test_global_search_finds_packages_and_escapes_wildcards()
    {
        $tag = 'Zq' . Str::random(6);
        $package = $this->makePackage(['name' => 'Paket ' . $tag]);

        $this->get(route('search', ['q' => $tag]))->assertOk()->assertSee($package->name);
        $this->get(route('search', ['q' => '%%']))->assertOk()->assertDontSee($package->name);
        $this->get(route('search', ['q' => 'a']))->assertOk()->assertSee(__('Ketik minimal 2 huruf untuk mulai mencari.'));
    }

    public function test_packages_can_be_sorted_by_price()
    {
        $tag = 'Srt' . Str::random(6);
        $this->makePackage(['name' => $tag . ' Murah', 'price' => 50000]);
        $this->makePackage(['name' => $tag . ' Mahal', 'price' => 900000]);

        $asc = $this->get(route('packages', ['name' => $tag, 'sort' => 'price_asc']))->assertOk()->getContent();
        $this->assertLessThan(strpos($asc, $tag . ' Mahal'), strpos($asc, $tag . ' Murah'));

        $desc = $this->get(route('packages', ['name' => $tag, 'sort' => 'price_desc']))->assertOk()->getContent();
        $this->assertLessThan(strpos($desc, $tag . ' Murah'), strpos($desc, $tag . ' Mahal'));
    }

    // ---- Moderasi ulasan ----

    public function test_review_requires_paid_booking_and_waits_for_moderation()
    {
        $package = $this->makePackage();
        $user = $this->makeUser();
        $payload = ['package_id' => $package->id, 'rating' => 4, 'comment' => 'Seru sekali'];

        $this->actingAs($user, 'web')->post(route('review_submit'), $payload)->assertSessionHas('error');

        $this->completedBooking($user, $package);
        $this->post(route('review_submit'), $payload)->assertSessionHas('success');
        $this->post(route('review_submit'), $payload)->assertSessionHas('error'); // hanya satu ulasan

        $review = Review::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(Review::PENDING, $review->status);
        $this->assertSame(0, (int) $package->fresh()->total_rating);
        $this->get(route('package', $package->slug))->assertDontSee('Seru sekali');

        $admin = $this->makeAdmin(['approve.ulasan', 'balas.ulasan', 'hapus.ulasan']);
        $this->actingAs($admin, 'admin')->post(route('admin_review_approve', $review->id))->assertSessionHas('success');
        $this->assertSame(1, (int) $package->fresh()->total_rating);
        $this->assertSame(4, (int) $package->fresh()->total_score);

        $this->post(route('admin_review_reply', $review->id), ['admin_reply' => 'Terima kasih!'])->assertSessionHas('success');
        $this->get(route('package', $package->slug))->assertSee('Seru sekali')->assertSee('Terima kasih!');

        $this->get(route('admin_review_delete', $review->id))->assertSessionHas('success');
        $this->assertSame(0, (int) $package->fresh()->total_rating);
    }

    public function test_review_moderation_needs_permission()
    {
        $review = new Review();
        $review->user_id = $this->makeUser()->id;
        $review->package_id = $this->makePackage()->id;
        $review->rating = 5;
        $review->comment = 'x';
        $review->status = Review::PENDING;
        $review->save();

        $admin = $this->makeAdmin(['lihat.ulasan']);
        $this->actingAs($admin, 'admin')->post(route('admin_review_approve', $review->id))->assertForbidden();
        $this->post(route('admin_review_reply', $review->id), ['admin_reply' => 'x'])->assertForbidden();
        $this->assertSame(Review::PENDING, $review->fresh()->status);
    }

    // ---- Voucher admin ----

    public function test_voucher_crud_respects_permissions()
    {
        $code = 'hemat' . Str::random(5);
        $data = ['code' => $code, 'type' => 'percent', 'value' => 10, 'is_active' => 1];

        $viewer = $this->makeAdmin(['lihat.voucher']);
        $this->actingAs($viewer, 'admin')->get(route('admin_voucher_index'))->assertOk();
        $this->post(route('admin_voucher_create_submit'), $data)->assertForbidden();

        $editor = $this->makeAdmin(['lihat.voucher', 'tambah.voucher']);
        $this->actingAs($editor, 'admin')->post(route('admin_voucher_create_submit'), $data)->assertSessionHasNoErrors();
        $this->assertTrue(Voucher::where('code', strtoupper($code))->exists());

        $this->post(route('admin_voucher_create_submit'), array_merge($data, ['value' => 150]))->assertSessionHasErrors(['code', 'value']);
    }

    // ---- Login Google ----

    private function fakeGoogleUser(string $id, string $email, string $name = 'Google Tester'): void
    {
        $socialUser = (new SocialiteUser())->map(['id' => $id, 'email' => $email, 'name' => $name]);
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($socialUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_google_login_creates_and_links_accounts()
    {
        $email = 'g' . Str::random(8) . '@example.test';
        $this->fakeGoogleUser('gid-' . Str::random(8), $email);

        $this->get(route('google_callback'))->assertRedirect(route('user_dashboard'));
        $user = User::where('email', $email)->firstOrFail();
        $this->assertSame(1, (int) $user->status);
        $this->assertNotNull($user->google_id);
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_google_login_links_existing_email_but_blocks_suspended()
    {
        $existing = $this->makeUser();
        $this->fakeGoogleUser('gid-' . Str::random(8), $existing->email);
        $this->get(route('google_callback'))->assertRedirect(route('user_dashboard'));
        $this->assertNotNull($existing->fresh()->google_id);
        $this->assertSame(1, User::where('email', $existing->email)->count());

        auth('web')->logout();
        $existing->status = 2;
        $existing->save();
        $this->get(route('google_callback'))->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertGuest('web');
    }

    public function test_google_redirect_without_config_goes_back_to_login()
    {
        config(['services.google.client_id' => null]);
        $this->get(route('google_redirect'))->assertRedirect(route('login'))->assertSessionHas('error');
    }

    // ---- SEO ----

    public function test_sitemap_lists_public_content()
    {
        Cache::forget('seo.sitemap');
        $package = $this->makePackage();

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('package', $package->slug), false)
            ->assertSee(route('packages'), false);
        Cache::forget('seo.sitemap');
    }

    public function test_robots_txt_points_to_sitemap_and_blocks_non_production()
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: ' . route('sitemap'), false)->assertSee('Disallow: /', false);
    }

    public function test_package_page_has_meta_tags_and_structured_data()
    {
        $package = $this->makePackage(['name' => 'Wisata Uji SEO', 'price' => 250000]);
        $this->makeTour($package);

        $html = $this->get(route('package', $package->slug))->assertOk()->getContent();
        $this->assertStringContainsString('<title>Wisata Uji SEO | TripSummit</title>', $html);
        $this->assertStringContainsString('<link rel="canonical" href="' . route('package', $package->slug) . '">', $html);
        $this->assertStringContainsString('property="og:title" content="Wisata Uji SEO | TripSummit"', $html);

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $schema = json_decode($m[1] ?? '', true);
        $this->assertSame('TouristTrip', $schema['@type'] ?? null);
        $this->assertSame('IDR', $schema['offers']['priceCurrency']);
        $this->assertEquals(250000, $schema['offers']['price']);
        $this->assertSame('https://schema.org/InStock', $schema['offers']['availability']);
    }

    public function test_private_pages_are_noindex()
    {
        $this->actingAs($this->makeUser(), 'web')->get(route('user_booking'))->assertOk()->assertSee('content="noindex, nofollow"', false);
    }

    // ---- Multi bahasa ----

    public function test_language_switch_persists_in_session()
    {
        $this->get(route('home'))->assertOk()->assertSee('<html lang="id">', false)->assertSee(__('Kontak Kami'));

        $this->get(route('home', ['lang' => 'en']))->assertOk()->assertSee('<html lang="en">', false)->assertSee('Contact Us');
        $this->get(route('packages'))->assertOk()->assertSee('<html lang="en">', false)->assertSee('Price: low to high');

        $this->get(route('home', ['lang' => 'xx']))->assertSee('<html lang="en">', false); // nilai asing diabaikan
        $this->get(route('home', ['lang' => 'id']))->assertSee('<html lang="id">', false)->assertSee('Kontak Kami');
    }

    public function test_flash_messages_follow_the_locale()
    {
        $this->get(route('home', ['lang' => 'en']));
        $this->post('/forget_password_submit', ['email' => 'nobody-' . uniqid() . '@example.test'])
            ->assertSessionHas('success', "If that email is registered, we've sent a password reset link to it.");
    }
}
