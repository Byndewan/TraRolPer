<?php

namespace Tests\Concerns;

use App\Models\Admin;
use App\Models\Destination;
use App\Models\Package;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Helper pembuat data uji. Test memakai DatabaseTransactions, jadi semua data dibatalkan setelah test.
 */
trait CreatesTravelData
{
    protected function makeUser(array $attrs = []): User
    {
        $u = new User();
        $u->name = $attrs['name'] ?? 'Tester ' . Str::random(5);
        $u->email = $attrs['email'] ?? Str::random(10) . '@example.test';
        $u->password = bcrypt('password123');
        $u->status = 1;
        $u->save();

        return $u;
    }

    protected function makePackage(array $attrs = []): Package
    {
        $d = new Destination();
        $d->name = 'Dest ' . Str::random(5);
        $d->slug = Str::slug($d->name) . '-' . Str::random(4);
        $d->save();

        $p = new Package();
        $p->destination_id = $d->id;
        $p->name = $attrs['name'] ?? 'Paket ' . Str::random(5);
        $p->slug = Str::slug($p->name) . '-' . Str::random(4);
        $p->description = 'Deskripsi';
        $p->price = $attrs['price'] ?? 100000;
        $p->child_price = $attrs['child_price'] ?? null;
        $p->min_person = $attrs['min_person'] ?? 1;
        $p->max_person = $attrs['max_person'] ?? null;
        $p->total_rating = 0;
        $p->total_score = 0;
        $p->save();

        return $p;
    }

    protected function makeTour(Package $package, int $seats = 5, string $bookingEnd = '+10 days', string $start = '+20 days'): Tour
    {
        $t = new Tour();
        $t->package_id = $package->id;
        $t->tour_start_date = date('Y-m-d', strtotime($start));
        $t->tour_end_date = date('Y-m-d', strtotime($start . ' +2 days'));
        $t->booking_end_date = date('Y-m-d', strtotime($bookingEnd));
        $t->total_seat = $seats;
        $t->save();

        return $t;
    }

    protected function makeAdmin(array $permissions): Admin
    {
        $role = Role::create(['name' => 'test_role_' . Str::random(8), 'guard_name' => 'admin']);
        $role->givePermissionTo($permissions);

        $a = new Admin();
        $a->name = 'Admin Test';
        $a->email = Str::random(10) . '@example.test';
        $a->password = bcrypt('password123');
        $a->save();
        $a->assignRole($role);

        return $a;
    }

    /** Data form booking standar: n dewasa + m anak dengan data peserta lengkap. */
    protected function bookingPayload(Package $package, Tour $tour, int $adults = 1, int $children = 0, array $extra = []): array
    {
        $participants = [];
        for ($i = 0; $i < $adults; $i++) {
            $participants[] = ['name' => 'Dewasa ' . ($i + 1), 'id_number' => '3201' . $i, 'type' => 'adult'];
        }
        for ($i = 0; $i < $children; $i++) {
            $participants[] = ['name' => 'Anak ' . ($i + 1), 'type' => 'child'];
        }

        return array_merge([
            'package_id' => $package->id,
            'tour_id' => $tour->id,
            'adults' => $adults,
            'children' => $children,
            'participants' => $participants,
            'payment_method' => 'Cash',
        ], $extra);
    }
}
