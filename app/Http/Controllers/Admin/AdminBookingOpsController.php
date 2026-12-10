<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BookingException;
use App\Exports\ManifestExport;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Tour;
use App\Models\User;
use App\Services\BookingService;
use App\Support\AdminActivity;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Operasional booking oleh admin: booking manual, catat pembayaran, pindah jadwal,
 * ubah data peserta, batalkan, dan manifest per keberangkatan.
 */
class AdminBookingOpsController extends Controller
{
    /* ------------------------------------------------------------------
     | Booking manual (pelanggan pesan lewat telepon / WhatsApp / datang langsung)
     * ------------------------------------------------------------------ */

    public function create(BookingService $service)
    {
        $packages = Package::orderBy('name')->get(['id', 'name', 'price', 'child_price', 'min_person', 'max_person']);
        $tours = Tour::whereDate('tour_start_date', '>=', today())
            ->orderBy('tour_start_date')
            ->get()
            ->map(fn (Tour $t) => [
                'id' => $t->id,
                'package_id' => $t->package_id,
                'label' => \Carbon\Carbon::parse($t->tour_start_date)->translatedFormat('d M Y') . ' – ' . \Carbon\Carbon::parse($t->tour_end_date)->translatedFormat('d M Y'),
                'remaining' => $t->remainingSeats(),
                'dp' => $service->dpAvailable($t),
            ])->values();

        return view('admin.booking_manage.create', [
            'packages' => $packages,
            'tours' => $tours,
            'methods' => $service->adminMethods(),
            'dpPercent' => $service->dpPercent(),
        ]);
    }

    public function store(Request $request, BookingService $service)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'tour_id' => ['required', 'integer', 'exists:tours,id'],
            'adults' => ['required', 'integer', 'min:1', 'max:100'],
            'children' => ['nullable', 'integer', 'min:0', 'max:100'],
            'participants' => ['required', 'array'],
            'participants.*.name' => ['required', 'string', 'max:100'],
            'participants.*.id_number' => ['nullable', 'string', 'max:50'],
            'participants.*.type' => ['required', 'in:adult,child'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'payment_method' => ['required', 'in:' . implode(',', $service->adminMethods())],
            'payment_plan' => ['required', 'in:full,dp'],
            'initial_payment' => ['required', 'in:none,due'],
            'note' => ['nullable', 'string', 'max:250'],
        ], [
            'participants.*.name.required' => 'Nama setiap peserta wajib diisi.',
        ]);

        $adults = (int) $data['adults'];
        $children = (int) ($data['children'] ?? 0);
        $participants = array_values($data['participants']);
        $types = array_count_values(array_column($participants, 'type'));
        if (($types['adult'] ?? 0) !== $adults || ($types['child'] ?? 0) !== $children) {
            return back()->withInput()->with('error', 'Data peserta tidak sesuai dengan jumlah dewasa/anak.');
        }

        $user = User::where('email', $data['email'])->first();
        if (!$user && blank($data['name'] ?? null)) {
            return back()->withInput()->withErrors(['name' => 'Email belum terdaftar. Isi nama untuk membuat akun pelanggan baru.']);
        }

        $package = Package::findOrFail($data['package_id']);
        $tour = Tour::findOrFail($data['tour_id']);
        $adminId = Auth::guard('admin')->id();

        try {
            $booking = DB::transaction(function () use ($user, $data, $service, $package, $tour, $adults, $children, $participants, $adminId) {
                if (!$user) {
                    // Akun dibuat aktif dengan kata sandi acak; pelanggan bisa memakai "Lupa kata sandi" untuk masuk
                    $user = User::create([
                        'name' => $data['name'],
                        'email' => $data['email'],
                        'phone' => $data['phone'] ?? null,
                        'password' => Hash::make(Str::random(32)),
                        'status' => 1,
                    ]);
                } elseif (filled($data['phone'] ?? null) && blank($user->phone)) {
                    $user->update(['phone' => $data['phone']]);
                }

                $booking = $service->create($user, $package, $tour, [
                    'adults' => $adults,
                    'children' => $children,
                    'participants' => $participants,
                    'voucher_code' => $data['voucher_code'] ?? null,
                    'payment_method' => $data['payment_method'],
                    'payment_plan' => $data['payment_plan'],
                    'admin_id' => $adminId,
                ]);

                if ($data['initial_payment'] === 'due') {
                    $service->recordManualPayment($booking, $booking->amountDueNow(), $data['payment_method'], $adminId, $data['note'] ?? 'Dibayar saat booking manual');
                }

                return $booking;
            });
        } catch (BookingException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        AdminActivity::log('created', Booking::class, $booking->id, 'Admin ' . Auth::guard('admin')->user()->name . ' Membuat booking manual ' . $booking->invoice_no, null);

        return redirect()->route('admin_booking_show', $booking->id)->with('success', 'Booking manual ' . $booking->invoice_no . ' berhasil dibuat.');
    }

    /* ------------------------------------------------------------------
     | Perubahan booking
     * ------------------------------------------------------------------ */

    public function recordPayment(Request $request, $id, BookingService $service)
    {
        $booking = Booking::findOrFail($id);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['required', 'in:' . implode(',', $service->adminMethods())],
            'note' => ['nullable', 'string', 'max:250'],
        ]);

        try {
            $result = $service->recordManualPayment($booking, (float) $data['amount'], $data['method'], Auth::guard('admin')->id(), $data['note'] ?? null);
        } catch (BookingException $e) {
            return back()->with('error', $e->getMessage());
        }

        AdminActivity::log('updated', Booking::class, $booking->id, 'Admin ' . Auth::guard('admin')->user()->name . ' Mencatat pembayaran Rp' . number_format((float) $data['amount'], 0, ',', '.') . ' untuk invoice ' . $booking->invoice_no, null);

        return back()->with('success', $result === 'paid' ? 'Pembayaran dicatat. Booking lunas dan e-ticket dikirim ke pelanggan.' : 'Pembayaran dicatat. Booking menunggu pelunasan.');
    }

    public function reschedule(Request $request, $id, BookingService $service)
    {
        $booking = Booking::with('tour')->findOrFail($id);
        $data = $request->validate(['tour_id' => ['required', 'integer', 'exists:tours,id']]);
        $target = Tour::findOrFail($data['tour_id']);

        try {
            $old = $service->reschedule($booking, $target);
        } catch (BookingException $e) {
            return back()->with('error', $e->getMessage());
        }

        AdminActivity::log('updated', Booking::class, $booking->id, 'Admin ' . Auth::guard('admin')->user()->name . ' Memindahkan jadwal invoice ' . $booking->invoice_no
            . ' dari ' . ($old?->tour_start_date ?? '-') . ' ke ' . $target->tour_start_date, null);

        return back()->with('success', 'Jadwal dipindahkan. Pelanggan sudah diberi tahu lewat email.');
    }

    public function participants(Request $request, $id, BookingService $service)
    {
        $booking = Booking::with('participants')->findOrFail($id);
        $request->validate([
            'participants' => ['required', 'array'],
            'participants.*.name' => ['required', 'string', 'max:100'],
            'participants.*.id_number' => ['nullable', 'string', 'max:50'],
        ], [
            'participants.*.name.required' => 'Nama setiap peserta wajib diisi.',
        ]);

        $changed = $service->updateParticipants($booking, $request->participants);
        if ($changed) {
            AdminActivity::log('updated', Booking::class, $booking->id, 'Admin ' . Auth::guard('admin')->user()->name . ' Mengubah data peserta invoice ' . $booking->invoice_no, null);
        }

        return back()->with('success', $changed ? 'Data peserta diperbarui.' : 'Tidak ada perubahan data peserta.');
    }

    public function cancel(Request $request, $id, BookingService $service)
    {
        $booking = Booking::findOrFail($id);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        try {
            $service->cancelByAdmin($booking, $data['reason'] ?? null);
        } catch (BookingException $e) {
            return back()->with('error', $e->getMessage());
        }

        AdminActivity::log('updated', Booking::class, $booking->id, 'Admin ' . Auth::guard('admin')->user()->name . ' Membatalkan invoice ' . $booking->invoice_no, null);

        return back()->with('success', 'Booking dibatalkan dan kursi dilepas.' . ($booking->amountPaid() > 0 ? ' Dana yang sudah masuk tidak dikembalikan otomatis.' : ''));
    }

    /* ------------------------------------------------------------------
     | Manifest per keberangkatan
     * ------------------------------------------------------------------ */

    public function manifest(Request $request)
    {
        [$packages, $tours, $tour, $bookings, $includePending] = $this->manifestData($request);

        return view('admin.booking_manage.manifest', compact('packages', 'tours', 'tour', 'bookings', 'includePending'));
    }

    public function manifestPdf(Request $request)
    {
        [, , $tour, $bookings, $includePending] = $this->manifestData($request);
        abort_unless($tour, 404);

        return Pdf::loadView('admin.booking_manage.manifest_pdf', compact('tour', 'bookings', 'includePending'))
            ->setPaper('a4', 'landscape')
            ->download($this->manifestFilename($tour) . '.pdf');
    }

    public function manifestExcel(Request $request)
    {
        [, , $tour, $bookings] = $this->manifestData($request);
        abort_unless($tour, 404);

        return Excel::download(new ManifestExport($tour, $bookings), $this->manifestFilename($tour) . '.xlsx');
    }

    private function manifestData(Request $request): array
    {
        $packages = Package::orderBy('name')->get(['id', 'name']);
        $packageId = (int) $request->query('package_id');
        $tourId = (int) $request->query('tour_id');
        $includePending = $request->boolean('include_pending');

        $tour = $tourId ? Tour::with('package')->find($tourId) : null;
        if ($tour && !$packageId) {
            $packageId = $tour->package_id;
        }
        $tours = $packageId ? Tour::where('package_id', $packageId)->orderByDesc('tour_start_date')->get() : collect();

        $statuses = [Booking::PARTIAL, Booking::COMPLETED];
        if ($includePending) {
            $statuses[] = Booking::PENDING;
        }

        $bookings = $tour
            ? Booking::with(['user:id,name,email,phone', 'participants'])
                ->where('tour_id', $tour->id)
                ->whereIn('payment_status', $statuses)
                ->orderBy('id')
                ->get()
            : collect();

        return [$packages, $tours, $tour, $bookings, $includePending];
    }

    private function manifestFilename(Tour $tour): string
    {
        return 'manifest-' . Str::slug($tour->package->name ?? 'tur') . '-' . $tour->tour_start_date;
    }
}
