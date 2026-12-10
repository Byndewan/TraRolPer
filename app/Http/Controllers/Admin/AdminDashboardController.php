<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\Package;
use App\Models\Post;
use App\Models\Slider;
use App\Models\Subscriber;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\Tour;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Exports\BookingExport;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class AdminDashboardController extends Controller
{
    public function dashboard(Request $request)
    {
        $total_subscribers = Subscriber::where('status','Active')->count();
        $total_users = User::where('status',1)->count();
        $total_testimonials = Testimonial::count();
        $total_destinations = Destination::count();
        $total_team_members = TeamMember::count();
        $total_packages = Package::count();
        $total_sliders = Slider::count();
        $total_posts = Post::count();
        $total_tours = Tour::count();

        $year = request()->get('year', date('Y'));

        $monthlyIncome = Booking::select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('SUM(paid_amount) as total_income')
            )
            ->whereYear('created_at', $year)
            ->where('payment_status', 'Completed')
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->pluck('total_income', 'month');

        // --- Analitik booking untuk tahun terpilih ---
        $yearBookings = Booking::whereYear('created_at', $year);
        $statusCounts = (clone $yearBookings)->select('payment_status', DB::raw('count(*) as c'))
            ->groupBy('payment_status')->pluck('c', 'payment_status');
        $totalBookings = $statusCounts->sum();
        $paidCount = (int) ($statusCounts[Booking::COMPLETED] ?? 0);
        $cancelCount = (int) (($statusCounts[Booking::CANCELLED] ?? 0) + ($statusCounts[Booking::EXPIRED] ?? 0)
            + ($statusCounts[Booking::REFUNDED] ?? 0) + ($statusCounts[Booking::REFUND_REQUESTED] ?? 0));
        $decided = $totalBookings - (int) ($statusCounts[Booking::PENDING] ?? 0); // booking yang sudah ada hasil akhirnya

        $kpi = [
            'pay_rate' => $decided > 0 ? round($paidCount / $decided * 100, 1) : null,
            'cancel_rate' => $totalBookings > 0 ? round($cancelCount / $totalBookings * 100, 1) : null,
            'month_income' => (int) Booking::where('payment_status', Booking::COMPLETED)
                ->whereYear('created_at', now()->year)->whereMonth('created_at', now()->month)->sum('paid_amount'),
            'pending' => Booking::where('payment_status', Booking::PENDING)->count(),
            'refund_requests' => Booking::where('payment_status', Booking::REFUND_REQUESTED)->count(),
            'total_bookings' => $totalBookings,
            'paid' => $paidCount,
            'cancelled' => $cancelCount,
        ];

        // Paket terlaris berdasarkan pendapatan (booking lunas) di tahun terpilih
        $topPackages = Package::withTrashed()
            ->select('packages.id', 'packages.name', 'packages.slug', 'packages.view_count')
            ->join('bookings', 'bookings.package_id', '=', 'packages.id')
            ->where('bookings.payment_status', Booking::COMPLETED)
            ->whereNull('bookings.deleted_at')
            ->whereYear('bookings.created_at', $year)
            ->groupBy('packages.id', 'packages.name', 'packages.slug', 'packages.view_count')
            ->selectRaw('COUNT(bookings.id) as paid_bookings, SUM(bookings.total_person) as travellers, SUM(bookings.paid_amount) as revenue')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        // Okupansi tur yang akan datang
        $upcomingTours = Tour::with('package')
            ->whereDate('tour_start_date', '>=', now()->toDateString())
            ->orderBy('tour_start_date')
            ->limit(10)
            ->get()
            ->map(function ($tour) {
                $booked = $tour->bookedSeats();
                $tour->booked = $booked;
                $tour->occupancy = $tour->isUnlimited() || $tour->total_seat <= 0 ? null : min(100, round($booked / $tour->total_seat * 100));

                return $tour;
            });

        return view('admin.dashboard.dashboard', compact('total_sliders', 'total_testimonials', 'total_team_members', 'total_posts', 'total_destinations', 'total_packages', 'total_users', 'total_subscribers', 'total_tours', 'monthlyIncome', 'year', 'kpi', 'topPackages', 'upcomingTours'));
    }

}
