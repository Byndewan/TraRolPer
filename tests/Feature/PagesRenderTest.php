<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Message;
use App\Models\MessageComment;
use App\Models\Review;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesTravelData;
use Tests\TestCase;

/** Smoke test: setiap halaman publik & panel user ter-render tanpa error. */
class PagesRenderTest extends TestCase
{
    use DatabaseTransactions, CreatesTravelData;

    public function test_public_pages_render()
    {
        $package = $this->makePackage();
        $this->makeTour($package);

        $urls = [
            route('home'), route('about'), route('contact'), route('faq'), route('team_members'),
            route('blog'), route('destinations'), route('packages'), route('package', $package->slug),
            route('search'), route('search', ['q' => 'zzzz-tidak-ada']), route('terms'), route('privacy'),
            route('login'), route('registration'), route('forget_password'),
        ];
        if ($post = \App\Models\Post::first()) {
            $urls[] = route('post', $post->slug);
        }
        if ($cat = \App\Models\BlogCategory::first()) {
            $urls[] = route('category', $cat->slug);
        }
        if ($member = \App\Models\TeamMember::first()) {
            $urls[] = route('team_member', $member->slug);
        }
        if ($package->destination) {
            $urls[] = route('destination', $package->destination->slug);
        }

        foreach ($urls as $url) {
            $res = $this->get($url);
            $this->assertLessThan(500, $res->status(), "Gagal render: $url");
            if ($res->status() === 200) {
                $this->assertStringNotContainsString('📷', $res->getContent(), $url);
            }
        }
    }

    public function test_user_panel_pages_render()
    {
        $user = $this->makeUser(['photo' => null]);
        $package = $this->makePackage();
        $tour = $this->makeTour($package);

        $b = new Booking();
        $b->tour_id = $tour->id;
        $b->package_id = $package->id;
        $b->user_id = $user->id;
        $b->total_person = 2;
        $b->adult_count = 1;
        $b->child_count = 1;
        $b->subtotal = $package->price * 2;
        $b->paid_amount = $package->price * 2;
        $b->payment_method = 'Cash';
        $b->payment_status = Booking::COMPLETED;
        $b->invoice_no = 'TEST-' . Str::random(10);
        $b->save();

        $w = new Wishlist();
        $w->user_id = $user->id;
        $w->package_id = $package->id;
        $w->save();

        $r = new Review();
        $r->user_id = $user->id;
        $r->package_id = $package->id;
        $r->rating = 4;
        $r->comment = 'Mantap';
        $r->status = Review::PENDING;
        $r->save();

        $m = new Message();
        $m->user_id = $user->id;
        $m->save();
        $c = new MessageComment();
        $c->message_id = $m->id;
        $c->sender_id = $user->id;
        $c->type = 'User';
        $c->comment = 'Halo admin';
        $c->save();

        $this->actingAs($user);

        $this->get(route('user_dashboard'))->assertOk()->assertSee($package->name)->assertSee(__('Perjalanan berikutnya'));
        $this->get(route('user_booking'))->assertOk()->assertSee($b->invoice_no);
        $this->get(route('user_invoice', $b->invoice_no))->assertOk()->assertSee(__('Anak'));
        $this->get(route('user_wishlist'))->assertOk()->assertSee($package->name);
        $this->get(route('user_review'))->assertOk()->assertSee('Mantap');
        $this->get(route('user_message'))->assertOk()->assertSee('Halo admin');
        $this->get(route('user_profile'))->assertOk()->assertSee('fa-camera', false)->assertDontSee('📷');
    }

    public function test_admin_pages_render_with_new_theme()
    {
        $this->get(route('admin_login'))->assertOk()->assertSee('admin-theme.css', false)->assertSee('Masuk ke panel admin');
        $this->get(route('admin_forget_password'))->assertOk();

        $perms = \Spatie\Permission\Models\Permission::where('guard_name', 'admin')
            ->whereIn('name', ['lihat.dashboard', 'lihat.destinasi', 'lihat.ulasan', 'lihat.pengguna', 'lihat.pengikut', 'lihat.kirimEmail', 'lihat.pengaturan', 'lihat.paket'])
            ->pluck('name')->all();
        $admin = $this->makeAdmin($perms);
        $this->actingAs($admin, 'admin');

        $dash = $this->get(route('admin_dashboard'))->assertOk();
        $dash->assertSee('menu-header', false)->assertSee('Semua Pengikut')->assertDontSee('Kelola Admin');

        foreach (['admin_destination_index', 'admin_package_index', 'admin_review_index', 'admin_setting_index'] as $r) {
            $res = $this->get(route($r));
            $this->assertLessThan(500, $res->status(), $r);
            $this->assertStringNotContainsString('📷', $res->getContent(), $r);
        }
    }
}
