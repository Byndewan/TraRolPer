<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ManageBookingExport;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Tour;
use App\Services\BookingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Modul Pemesanan: satu tempat untuk melihat & mengelola booking dari semua tur.
 * Aksi (setujui, refund, hapus) tetap memakai route & BookingService yang sudah ada.
 */
class AdminBookingManageController extends Controller
{
    /** Tab status => status pembayaran yang termasuk di dalamnya. */
    public const TABS = [
        'all' => [],
        'action' => null, // ditangani khusus: scopeNeedsAction
        'pending' => [Booking::PENDING],
        'partial' => [Booking::PARTIAL],
        'paid' => [Booking::COMPLETED],
        'refund' => [Booking::REFUND_REQUESTED],
        'closed' => [Booking::CANCELLED, Booking::EXPIRED, Booking::FAILED, Booking::REFUNDED],
    ];

    public const SORTS = ['newest', 'oldest', 'trip_asc', 'trip_desc', 'amount_desc'];

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $base = $this->filteredQuery($filters);

        $counts = $this->tabCounts(clone $base);

        $bookings = $this->applyTab(clone $base, $filters['status']);
        $this->applySort($bookings, $filters['sort']);
        $bookings = $bookings->with(['user:id,name,email,phone,photo', 'package:id,name,slug,featured_photo', 'tour:id,tour_start_date,tour_end_date', 'voucher:id,code'])
            ->withCount('participants')
            ->paginate(20)
            ->withQueryString();

        $stats = $this->stats();
        $packages = Package::orderBy('name')->get(['id', 'name']);
        $tours = $filters['package_id']
            ? Tour::where('package_id', $filters['package_id'])->orderBy('tour_start_date')->get(['id', 'tour_start_date', 'tour_end_date'])
            : collect();
        $methods = Booking::query()->whereNotNull('payment_method')->distinct()->orderBy('payment_method')->pluck('payment_method');

        return view('admin.booking_manage.index', compact('bookings', 'filters', 'counts', 'stats', 'packages', 'tours', 'methods'));
    }

    public function show($id, BookingService $service)
    {
        $booking = Booking::withTrashed()
            ->with(['user', 'package', 'tour', 'participants', 'voucher', 'payments.admin:id,name', 'createdByAdmin:id,name'])
            ->findOrFail($id);

        $canCancelDeadline = $booking->tour ? $service->cancellationDeadline($booking) : null;

        // Jadwal lain dari paket yang sama untuk fitur pindah jadwal
        $rescheduleTours = $booking->isActive() && !$booking->trashed()
            ? Tour::where('package_id', $booking->package_id)
                ->where('id', '!=', $booking->tour_id)
                ->whereDate('tour_start_date', '>=', today())
                ->orderBy('tour_start_date')
                ->get()
            : collect();
        $adminMethods = $service->adminMethods();

        return view('admin.booking_manage.show', compact('booking', 'canCancelDeadline', 'rescheduleTours', 'adminMethods'));
    }

    public function export(Request $request)
    {
        $filters = $this->filters($request);
        $query = $this->applyTab($this->filteredQuery($filters), $filters['status']);
        $this->applySort($query, $filters['sort']);

        $rows = $query->with(['user:id,name,email,phone', 'package:id,name', 'tour:id,tour_start_date,tour_end_date', 'voucher:id,code'])->get();

        return Excel::download(new ManageBookingExport($rows), 'pemesanan-' . now()->format('Ymd-His') . '.xlsx');
    }

    // ------------------------------------------------------------------

    /** Ambil & bersihkan parameter filter dari request. */
    private function filters(Request $request): array
    {
        $date = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        $status = (string) $request->query('status', 'all');
        $sort = (string) $request->query('sort', 'newest');

        return [
            'q' => trim((string) $request->query('q', '')),
            'status' => array_key_exists($status, self::TABS) ? $status : 'all',
            'package_id' => ctype_digit((string) $request->query('package_id')) ? (int) $request->query('package_id') : null,
            'tour_id' => ctype_digit((string) $request->query('tour_id')) ? (int) $request->query('tour_id') : null,
            'method' => $request->filled('method') ? (string) $request->query('method') : null,
            'trip_from' => $date($request->query('trip_from')),
            'trip_to' => $date($request->query('trip_to')),
            'booked_from' => $date($request->query('booked_from')),
            'booked_to' => $date($request->query('booked_to')),
            'sort' => in_array($sort, self::SORTS, true) ? $sort : 'newest',
        ];
    }

    /** Query dengan semua filter kecuali tab status (dipakai juga untuk menghitung jumlah per tab). */
    private function filteredQuery(array $f): Builder
    {
        $q = Booking::query();

        if (mb_strlen($f['q']) >= 2) {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $f['q']) . '%';
            $q->where(function (Builder $w) use ($like) {
                $w->where('invoice_no', 'like', $like)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like))
                    ->orWhereHas('package', fn ($p) => $p->where('name', 'like', $like))
                    ->orWhereHas('participants', fn ($p) => $p->where('name', 'like', $like)->orWhere('id_number', 'like', $like));
            });
        }

        $q->when($f['package_id'], fn ($w, $v) => $w->where('package_id', $v))
            ->when($f['tour_id'], fn ($w, $v) => $w->where('tour_id', $v))
            ->when($f['method'], fn ($w, $v) => $w->where('payment_method', $v))
            ->when($f['booked_from'], fn ($w, $v) => $w->whereDate('created_at', '>=', $v))
            ->when($f['booked_to'], fn ($w, $v) => $w->whereDate('created_at', '<=', $v));

        if ($f['trip_from'] || $f['trip_to']) {
            // tour_start_date disimpan sebagai string Y-m-d, jadi perbandingan string aman
            $q->whereHas('tour', function ($t) use ($f) {
                $t->when($f['trip_from'], fn ($w, $v) => $w->where('tour_start_date', '>=', $v))
                    ->when($f['trip_to'], fn ($w, $v) => $w->where('tour_start_date', '<=', $v));
            });
        }

        return $q;
    }

    private function applyTab(Builder $q, string $tab): Builder
    {
        if ($tab === 'action') {
            return $q->needsAction();
        }

        return self::TABS[$tab] ? $q->whereIn('payment_status', self::TABS[$tab]) : $q;
    }

    private function applySort(Builder $q, string $sort): void
    {
        $tripDate = Tour::select('tour_start_date')->whereColumn('tours.id', 'bookings.tour_id')->limit(1);

        match ($sort) {
            'oldest' => $q->orderBy('id'),
            'trip_asc' => $q->orderBy($tripDate)->orderByDesc('id'),
            'trip_desc' => $q->orderByDesc($tripDate)->orderByDesc('id'),
            'amount_desc' => $q->orderByRaw('CAST(paid_amount AS DECIMAL(15,2)) DESC')->orderByDesc('id'),
            default => $q->orderByDesc('id'),
        };
    }

    /** Jumlah booking per tab, mengikuti filter yang aktif. */
    private function tabCounts(Builder $base): array
    {
        $byStatus = (clone $base)->select('payment_status', DB::raw('COUNT(*) as total'))
            ->groupBy('payment_status')
            ->pluck('total', 'payment_status');

        $counts = ['all' => (int) $byStatus->sum(), 'action' => (clone $base)->needsAction()->count()];
        foreach (self::TABS as $tab => $statuses) {
            if (is_array($statuses) && $statuses) {
                $counts[$tab] = (int) collect($statuses)->sum(fn ($s) => $byStatus[$s] ?? 0);
            }
        }

        return $counts;
    }

    /** Ringkasan operasional di atas daftar (tidak terpengaruh filter). */
    private function stats(): array
    {
        $monthStart = now()->startOfMonth();
        $today = now()->toDateString();
        $weekAhead = now()->addDays(7)->toDateString();

        $paidThisMonth = Booking::where('payment_status', Booking::COMPLETED)
            ->where(fn ($w) => $w->where('paid_at', '>=', $monthStart)
                ->orWhere(fn ($x) => $x->whereNull('paid_at')->where('created_at', '>=', $monthStart)));

        $departing = Booking::where('payment_status', Booking::COMPLETED)
            ->whereHas('tour', fn ($t) => $t->whereBetween('tour_start_date', [$today, $weekAhead]));

        return [
            'action' => Booking::needsAction()->count(),
            'pending' => Booking::where('payment_status', Booking::PENDING)->count(),
            'paid_month_count' => (clone $paidThisMonth)->count(),
            'paid_month_sum' => (float) (clone $paidThisMonth)->sum(DB::raw('CAST(paid_amount AS DECIMAL(15,2))')),
            'departing_bookings' => (clone $departing)->count(),
            'departing_people' => (int) (clone $departing)->sum('total_person'),
        ];
    }
}
