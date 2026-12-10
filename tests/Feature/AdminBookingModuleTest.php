<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\Package;
use App\Models\Tour;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreatesTravelData;
use Tests\TestCase;

class AdminBookingModuleTest extends TestCase
{
    use DatabaseTransactions, CreatesTravelData;

    private const VIEW = ['lihat.infoPemesanan'];

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function booking(User $user, Package $package, Tour $tour, string $status, string $method = 'Cash', array $extra = []): Booking
    {
        $b = new Booking();
        $b->tour_id = $tour->id;
        $b->package_id = $package->id;
        $b->user_id = $user->id;
        $b->total_person = 2;
        $b->adult_count = 2;
        $b->paid_amount = $package->price * 2;
        $b->payment_method = $method;
        $b->payment_status = $status;
        $b->invoice_no = 'TST-' . strtoupper(Str::random(10));
        foreach ($extra as $k => $v) {
            $b->{$k} = $v;
        }
        $b->save();

        return $b;
    }

    /** Dua paket, dua tur, empat booking dengan status berbeda. Nama paket memakai $tag agar mudah difilter. */
    private function scenario(string $tag): array
    {
        $alice = $this->makeUser(['name' => "Alice {$tag}"]);
        $bob = $this->makeUser(['name' => "Bob {$tag}"]);
        $p1 = $this->makePackage(['name' => "Bali {$tag}"]);
        $p2 = $this->makePackage(['name' => "Lombok {$tag}"]);
        $t1 = $this->makeTour($p1);
        $t2 = $this->makeTour($p2);

        $cash = $this->booking($alice, $p1, $t1, Booking::PENDING, 'Cash');
        $stripe = $this->booking($bob, $p1, $t1, Booking::PENDING, 'Stripe');
        $paid = $this->booking($alice, $p2, $t2, Booking::COMPLETED, 'Stripe');
        $refund = $this->booking($bob, $p2, $t2, Booking::REFUND_REQUESTED, 'Cash', ['cancel_reason' => 'Sakit']);

        BookingParticipant::create(['booking_id' => $paid->id, 'name' => "Charlie {$tag}", 'id_number' => '3201', 'type' => 'adult']);

        return compact('alice', 'bob', 'p1', 'p2', 't1', 't2', 'cash', 'stripe', 'paid', 'refund');
    }

    public function test_module_requires_permission()
    {
        $this->actingAs($this->makeAdmin(['lihat.dashboard']), 'admin');
        $this->get(route('admin_booking_index'))->assertForbidden();

        $this->actingAs($this->makeAdmin(self::VIEW), 'admin');
        $this->get(route('admin_booking_index'))->assertOk()->assertSee('Pemesanan');
    }

    public function test_lists_bookings_from_all_tours_with_tabs_and_search()
    {
        $tag = 'Zx' . Str::random(6);
        $s = $this->scenario($tag);
        $this->actingAs($this->makeAdmin(self::VIEW), 'admin');

        // Semua tur tampil dalam satu daftar
        $this->get(route('admin_booking_index', ['q' => $tag]))->assertOk()
            ->assertSee($s['cash']->invoice_no)->assertSee($s['paid']->invoice_no)->assertSee($s['refund']->invoice_no);

        // Tab status
        $this->get(route('admin_booking_index', ['q' => $tag, 'status' => 'pending']))
            ->assertSee($s['cash']->invoice_no)->assertSee($s['stripe']->invoice_no)->assertDontSee($s['paid']->invoice_no);

        // Perlu tindakan = tunai menunggu konfirmasi + pengajuan refund (bukan Stripe pending)
        $this->get(route('admin_booking_index', ['q' => $tag, 'status' => 'action']))
            ->assertSee($s['cash']->invoice_no)->assertSee($s['refund']->invoice_no)
            ->assertDontSee($s['stripe']->invoice_no)->assertDontSee($s['paid']->invoice_no);

        // Cari nama pemesan, nama peserta, dan no. faktur
        $this->get(route('admin_booking_index', ['q' => "Alice {$tag}"]))
            ->assertSee($s['cash']->invoice_no)->assertDontSee($s['refund']->invoice_no);
        $this->get(route('admin_booking_index', ['q' => "Charlie {$tag}"]))
            ->assertSee($s['paid']->invoice_no)->assertDontSee($s['cash']->invoice_no);
        $this->get(route('admin_booking_index', ['q' => $s['refund']->invoice_no]))
            ->assertSee($s['refund']->invoice_no)->assertDontSee($s['paid']->invoice_no);

        // Filter paket & keberangkatan
        $this->get(route('admin_booking_index', ['package_id' => $s['p2']->id, 'tour_id' => $s['t2']->id]))
            ->assertSee($s['paid']->invoice_no)->assertDontSee($s['cash']->invoice_no);

        // Parameter aneh diabaikan, bukan error
        $this->get(route('admin_booking_index', ['status' => 'x', 'sort' => 'drop', 'trip_from' => 'bukan-tanggal', 'package_id' => 'abc']))->assertOk();
        foreach (['oldest', 'trip_asc', 'trip_desc', 'amount_desc'] as $sort) {
            $this->get(route('admin_booking_index', ['sort' => $sort]))->assertOk();
        }
    }

    public function test_detail_page_shows_customer_participants_and_whatsapp_link()
    {
        $tag = 'Dt' . Str::random(6);
        $s = $this->scenario($tag);
        $s['alice']->phone = '0895-1234-5678';
        $s['alice']->save();

        $this->actingAs($this->makeAdmin(['lihat.infoPemesanan', 'whatsapp.infoPemesanan', 'approve.infoPemesanan']), 'admin');

        $this->get(route('admin_booking_show', $s['paid']->id))->assertOk()
            ->assertSee("Charlie {$tag}")->assertSee("Alice {$tag}")
            ->assertSee('https://wa.me/6289512345678', false)
            ->assertDontSee('Setujui pembayaran');

        $this->get(route('admin_booking_show', $s['cash']->id))->assertOk()->assertSee('Setujui pembayaran');
        $this->get(route('admin_booking_show', 999999999))->assertNotFound();
    }

    public function test_sidebar_badge_counts_bookings_needing_action()
    {
        $this->scenario('Sb' . Str::random(6));
        $this->actingAs($this->makeAdmin(self::VIEW), 'admin');

        $expected = Booking::needsAction()->count();
        $this->assertGreaterThanOrEqual(2, $expected);
        $this->get(route('admin_booking_index'))->assertSee('title="Perlu tindakan: konfirmasi tunai &amp; refund">' . ($expected > 99 ? '99+' : $expected) . '<', false);
    }

    public function test_delete_from_module_returns_to_list_and_detail_shows_trash_state()
    {
        $s = $this->scenario('Del' . Str::random(6));
        $this->actingAs($this->makeAdmin(['lihat.infoPemesanan', 'hapus.infoPemesanan']), 'admin');

        $this->get(route('admin_tour_booking_delete', ['id' => $s['cash']->id, 'from' => 'manage']))
            ->assertRedirect(route('admin_booking_index'));
        $this->assertSoftDeleted($s['cash']);
        $this->get(route('admin_booking_show', $s['cash']->id))->assertOk()->assertSee('Booking ini ada di sampah');
    }

    public function test_export_follows_active_filters_and_needs_permission()
    {
        $tag = 'Ex' . Str::random(6);
        $s = $this->scenario($tag);

        $this->actingAs($this->makeAdmin(self::VIEW), 'admin');
        $this->get(route('admin_booking_export'))->assertForbidden();

        Excel::fake();
        Excel::matchByRegex();
        $this->actingAs($this->makeAdmin(['lihat.infoPemesanan', 'simpanexcel.laporan']), 'admin');
        $this->get(route('admin_booking_export', ['q' => $tag, 'status' => 'pending']))->assertOk();

        Excel::assertDownloaded('/^pemesanan-\d{8}-\d{6}\.xlsx$/', function ($export) use ($s) {
            $invoices = $export->collection()->pluck(0)->all();
            sort($invoices);
            $expected = [$s['cash']->invoice_no, $s['stripe']->invoice_no];
            sort($expected);

            return $invoices === $expected;
        });
    }

    public function test_phone_normalisation_for_whatsapp()
    {
        $this->assertSame('6289512345678', Phone::toWhatsapp('089512345678'));
        $this->assertSame('6289512345678', Phone::toWhatsapp('+62 895-1234-5678'));
        $this->assertSame('6289512345678', Phone::toWhatsapp('89512345678'));
        $this->assertNull(Phone::toWhatsapp(''));
        $this->assertNull(Phone::toWhatsapp('123'));
    }
}
