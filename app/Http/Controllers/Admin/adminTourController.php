<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Exceptions\BookingException;
use App\Models\TourWaitlist;
use App\Services\BookingService;
use App\Support\AdminActivity;
use App\Models\Booking;
use App\Models\Package;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\Tour;

class adminTourController extends Controller
{
    public function index()
    {
        $trashCount = Tour::onlyTrashed()->count();

        $tours = Tour::with('package')->get();
        return view('admin.tour.index', compact('tours', 'trashCount'));
    }

    public function create()
    {
        $packages = Package::orderBy('name','asc')->get();
        return view('admin.tour.create',compact('packages'));
    }

    public function create_submit(Request $request)
    {
        $request->validate([
            'tour_start_date' =>'required',
            'tour_end_date' =>'required',
            'booking_end_date' =>'required',
            'total_seat' =>'required'
        ]);

        $tour = new Tour();
        $tour->package_id = $request->package_id;
        $tour->tour_start_date = $request->tour_start_date;
        $tour->tour_end_date = $request->tour_end_date;
        $tour->booking_end_date = $request->booking_end_date;
        $tour->total_seat = $request->total_seat;
        $tour->save();

        // Ambil data baru
        $newData = $tour->getAttributes();

        // Format log
        $logData = [
            'attributes' => $newData,
            'old' => 'Null' ,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('created', 'App\Models\Tour', $tour->id, 'Admin ' .Auth::guard('admin')->user()->name. ' Menambahkan Tour untuk Package ' .$tour->package->name, $logData);

        return redirect()->route('admin_tour_index')->with('success', 'Tour berhasil ditambahkan');
    }

    public function edit($id)
    {
        $packages = Package::orderBy('name','asc')->get();
        $tour = Tour::where('id', $id)->firstOrFail();
        return view('admin.tour.edit', compact('tour','packages'));
    }

    public function edit_submit(Request $request, $id)
    {

        $tours = Tour::findOrFail($id);

        // Simpan data lama
        $oldData = $tours->getAttributes();

        $tour = Tour::where('id', $id)->firstOrFail();

        $request->validate([
            'tour_start_date' =>'required',
            'tour_end_date' =>'required',
            'booking_end_date' =>'required',
            'total_seat' =>'required'
        ]);

        $tour->package_id = $request->package_id;
        $tour->tour_start_date = $request->tour_start_date;
        $tour->tour_end_date = $request->tour_end_date;
        $tour->booking_end_date = $request->booking_end_date;
        $tour->total_seat = $request->total_seat;
        $tour->update();

        // Ambil data baru
        $newData = $tour->getAttributes();

        // Format log
        $logData = [
            'attributes' => $newData,
            'old' => $oldData ,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('updated', 'App\Models\Tour', $id, 'Admin ' .Auth::guard('admin')->user()->name. ' Mengedit Tour di Package ' .$tour->package->name, $logData);

        return redirect()->route('admin_tour_index')->with('success', 'Tour berhasil di perbarui');
    }

    public function delete($id)
    {

        $total = Booking::where('tour_id', $id)->count();
        if($total > 0){
            return redirect()->route('admin_tour_index')->with('error', 'This Tour has Bookings. So it can not be deleted.');
        }

        $tour = Tour::where('id', $id)->firstOrFail();
        $tour->delete();

        // Simpan data lama
        $oldData = $tour->getAttributes();

        // Format log
        $logData = [
            'attributes' => 'Null',
            'old' => $oldData ,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('deleted', 'App\Models\Tour', $id, 'Admin ' .Auth::guard('admin')->user()->name. ' Menghapus Tour di Package ' .$tour->package->name, $logData);

        return redirect()->route('admin_tour_index')->with('success', 'Tour berhasil di hapus');
    }

    public function tour_booking($tour_id, $package_id)
    {
        $trashCount = Booking::onlyTrashed()->count();

        $all_data = Booking::with(['user', 'participants'])
            ->where('tour_id', $tour_id)
            ->where('package_id', $package_id)
            ->orderByDesc('id')
            ->get();
        $waitlists = TourWaitlist::with('user')->where('tour_id', $tour_id)->orderBy('id')->get();

        return view('admin.tour.booking', compact('all_data', 'trashCount', 'waitlists'));
    }

    public function tour_booking_delete($id)
    {

        // Simpan data lama
        $tours = Booking::findOrFail($id);

        $oldData = $tours->getAttributes();

        $booking = Booking::where('id', $id)->firstOrFail();
        $booking->delete();

        // Format log
        $logData = [
            'attributes' => 'Null',
            'old' => $oldData,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('deleted', 'App\Models\Booking', $id, 'Admin ' .Auth::guard('admin')->user()->name. ' Menghapus Booking dengan invoice ' .$booking->invoice_no, $logData);

        if (request('from') === 'manage') {
            return redirect()->route('admin_booking_index')->with('success', 'Booking ' . $booking->invoice_no . ' dipindahkan ke sampah.');
        }

        return redirect()->back()->with('success', 'Booking berhasil di hapus');
    }

    public function tour_invoice($invoice_no)
    {
        $booking = Booking::with(['user','tour','package'])->where('invoice_no',$invoice_no)->first();
        return view('admin.tour.invoice', data: compact('booking'));
    }

    public function tour_booking_approve($id, BookingService $bookings)
    {
        $booking = Booking::findOrFail($id);
        if (!$booking->nextPaymentType()) {
            return redirect()->back()->with('error', 'Booking ini tidak memiliki tagihan yang menunggu konfirmasi.');
        }

        $oldData = $booking->getAttributes();
        $amount = $booking->amountDueNow();
        // pembayaran yang dikonfirmasi manual diterima di luar gateway
        $method = in_array($booking->payment_method, ['Cash', 'Transfer'], true) ? $booking->payment_method : 'Transfer';

        try {
            $result = $bookings->recordManualPayment($booking, $amount, $method, Auth::guard('admin')->id(), 'Dikonfirmasi admin');
        } catch (BookingException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        AdminActivity::log('updated', Booking::class, $id, 'Admin ' . Auth::guard('admin')->user()->name . ' Mengonfirmasi pembayaran Rp' . number_format($amount, 0, ',', '.') . ' untuk invoice ' . $booking->invoice_no, [
            'attributes' => $booking->fresh()->getAttributes(),
            'old' => $oldData,
        ]);

        return redirect()->back()->with('success', $result === 'partial'
            ? 'DP dicatat. Booking menunggu pelunasan.'
            : 'Pembayaran dikonfirmasi, booking lunas. E-ticket dikirim ke email pelanggan.');
    }

    public function booking_refund_approve($id, BookingService $bookings)
    {
        $booking = Booking::findOrFail($id);

        try {
            $message = $bookings->approveRefund($booking);
        } catch (BookingException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Refund Stripe gagal: ' . $e->getMessage());
        }

        AdminActivity::log('updated', Booking::class, $id, 'Admin ' . Auth::guard('admin')->user()->name . ' Menyetujui refund invoice ' . $booking->invoice_no, null);

        return redirect()->back()->with('success', $message);
    }

    public function booking_refund_reject($id, BookingService $bookings)
    {
        $booking = Booking::findOrFail($id);

        try {
            $bookings->rejectRefund($booking);
        } catch (BookingException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        AdminActivity::log('updated', Booking::class, $id, 'Admin ' . Auth::guard('admin')->user()->name . ' Menolak refund invoice ' . $booking->invoice_no, null);

        return redirect()->back()->with('success', 'Pengajuan refund ditolak; booking kembali aktif.');
    }
}
