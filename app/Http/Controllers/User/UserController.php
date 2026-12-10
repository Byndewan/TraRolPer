<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Exceptions\BookingException;
use App\Models\Setting;
use App\Models\TourWaitlist;
use App\Services\BookingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use App\Mail\Websitemail;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\Message;
use App\Models\MessageComment;
use App\Models\Review;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class UserController extends Controller
{
    public function dashboard()
    {
        $userId = Auth::guard('web')->id();
        $total_completed_orders = Booking::where('user_id', $userId)->where('payment_status', Booking::COMPLETED)->count();
        $total_pending_orders = Booking::where('user_id', $userId)->where('payment_status', Booking::PENDING)->count();
        $total_wishlist = Wishlist::where('user_id', $userId)->count();
        $total_reviews = Review::where('user_id', $userId)->count();

        // Perjalanan lunas terdekat yang belum berangkat
        $next_trip = Booking::with('package', 'tour')
            ->where('user_id', $userId)
            ->where('payment_status', Booking::COMPLETED)
            ->whereHas('tour', fn ($q) => $q->whereDate('tour_start_date', '>=', now()->toDateString()))
            ->get()
            ->sortBy(fn ($b) => $b->tour->tour_start_date)
            ->first();

        $recent_bookings = Booking::with('package', 'tour')
            ->where('user_id', $userId)
            ->latest('id')
            ->take(5)
            ->get();

        return view('user.dashboard', compact(
            'total_completed_orders', 'total_pending_orders', 'total_wishlist', 'total_reviews', 'next_trip', 'recent_bookings'
        ));
    }

    public function wishlist()
    {
        $wishlists = Wishlist::with('package')->where('user_id', Auth::guard('web')->user()->id)->orderBy('id', 'desc')->paginate(10);
        return view('user.wishlist',compact('wishlists'));
    }

    public function wishlist_delete($id)
    {
        $wishlist = Wishlist::where('id', $id)->where('user_id', Auth::guard('web')->user()->id)->first();
        if ($wishlist) {
            $wishlist->delete();
            return redirect()->back()->with('success', __('Wishlist berhasil dihapus.'));
        } else {
            return redirect()->back()->with('error', __('Terjadi kesalahan. Silakan coba lagi.'));
        }
    }

    public function message()
    {
        $message_check = Message::where('user_id', Auth::guard('web')->id())->first();
        $message_comments = collect();
        $senders = ['User' => collect(), 'Admin' => collect()];

        if ($message_check) {
            // Urutan kronologis: pesan terbaru di bawah, seperti aplikasi chat
            $message_comments = MessageComment::where('message_id', $message_check->id)->orderBy('id')->get();
            $senders['User'] = User::whereIn('id', $message_comments->where('type', 'User')->pluck('sender_id')->unique())->get(['id', 'name', 'photo'])->keyBy('id');
            $senders['Admin'] = Admin::whereIn('id', $message_comments->where('type', 'Admin')->pluck('sender_id')->unique())->get(['id', 'name', 'photo'])->keyBy('id');
        }

        return view('user.message', compact('message_check', 'message_comments', 'senders'));
    }

    public function message_start()
    {
        $message_check = Message::where('user_id', Auth::guard('web')->user()->id)->count();
        if ($message_check > 0) {
            return redirect()->back()->with('error', __('Anda sudah memulai percakapan.'));
        }

        $obj =  new Message();
        $obj->user_id = Auth::guard('web')->user()->id;
        $obj->save();

        return redirect()->back();
    }

    public function message_submit(Request $request)
    {
        $request->validate([
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        $message = Message::where('user_id', Auth::guard('web')->id())->first();
        if (!$message) {
            return $request->expectsJson()
                ? response()->json(['message' => __('Mulai obrolan terlebih dahulu.')], 422)
                : redirect()->route('user_message');
        }

        $obj = new MessageComment();
        $obj->message_id = $message->id;
        $obj->sender_id = Auth::guard('web')->id();
        $obj->type = 'User';
        $obj->comment = trim($request->comment);
        $obj->save();

        if (\App\Support\ChatPresenter::shouldNotify($obj)) {
            $link = route('admin_message_detail', $message->id);
            $body = 'Pesan baru dari <b>' . e(Auth::guard('web')->user()->name) . '</b>:<br><br>'
                . nl2br(e(\Illuminate\Support\Str::limit($obj->comment, 500))) . '<br><br><a href="' . $link . '">Balas pesan</a>';
            try {
                $emails = Admin::permission('lihat.message.pengguna')->pluck('email')->all();
            } catch (\Throwable) {
                $emails = [];
            }
            $emails = $emails ?: array_filter([Admin::orderBy('id')->value('email')]);
            foreach (array_unique($emails) as $email) {
                Mail::to($email)->send(new Websitemail('Pesan baru dari pelanggan', $body));
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['messages' => \App\Support\ChatPresenter::many(collect([$obj]), 'User')]);
        }

        return redirect()->back()->with('success', __('Pesan terkirim.'));
    }

    /** Polling obrolan: pesan baru setelah id tertentu. */
    public function message_poll(Request $request)
    {
        $message = Message::where('user_id', Auth::guard('web')->id())->first();
        $comments = $message
            ? MessageComment::where('message_id', $message->id)->where('id', '>', (int) $request->query('after', 0))->orderBy('id')->limit(100)->get()
            : collect();

        return response()->json(['messages' => \App\Support\ChatPresenter::many($comments, 'User')]);
    }

    public function profile()
    {
        return view('user.profile');
    }

    public function profile_submit(Request $request)
    {

        $user = User::where('id', Auth::guard('web')->user()->id)->first();

        $request->validate([
            'name' =>'required',
            'email' =>'required|email|unique:users,email,'.$user->id,
            'phone' =>'required',
            'country' =>'required',
            'address' =>'required',
            'city' =>'required',
            'state' =>'required',
            'zip' =>'required',
            ]);

            if ($request->photo) {
                $request->validate([
                    'photo' => ['mimes:jpeg,png,jpg,gif','max:2048'],
                ]);

                if ($user->photo) {
                    @unlink(public_path('uploads/').$user->photo);
                }

                $final_name = 'user_photo_' . time() . '.' . $request->photo->extension();
                \App\Support\ImageOptimizer::optimize($request->photo->move(public_path('uploads/'), $final_name));
                $user->photo = $final_name;
            }

            $request->validate([
                'password' => 'nullable|min:8',
                'retype_password' => 'nullable|required_with:password|same:password|min:8',
            ]);
    
            if ($request->password) {
                $user->password = Hash::make($request->password);
            }

            // if ($request->password) {
            //     $request->validate([
            //         'password' => ['required'],
            //         'retype_password' => ['required','same:password'],
            //     ]);

            //     $user->password = bcrypt($request->password);
            // }

            $user->name = $request->name;
            $user->email = $request->email;
            $user->phone = $request->phone;
            $user->country = $request->country;
            $user->address = $request->address;
            $user->city = $request->city;
            $user->state = $request->state;
            $user->zip = $request->zip;
            $user->save();

            return redirect()->back()->with('success', __('Profil berhasil diperbarui.'));
    }

    public function booking(BookingService $bookings)
    {
        $user_id = Auth::guard('web')->user()->id;
        $all_data = Booking::with(['tour', 'package', 'participants', 'payments'])->where('user_id', $user_id)->orderBy('id', 'desc')->paginate(10);
        $waitlists = TourWaitlist::with('tour.package')->where('user_id', $user_id)->latest()->get();
        $setting = Setting::first();

        return view('user.booking', compact('all_data', 'waitlists', 'bookings', 'setting'));
    }

    public function booking_cancel(Request $request, $id, BookingService $bookings)
    {
        $request->validate([
            'cancel_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $booking = $this->ownBooking($id);

        try {
            $bookings->cancelByUser($booking, $request->cancel_reason);
        } catch (BookingException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $booking->payment_status === Booking::REFUND_REQUESTED
            ? __('Pengajuan pembatalan & refund terkirim. Admin akan memprosesnya.')
            : __('Booking berhasil dibatalkan.'));
    }

    public function booking_pay($id, BookingService $bookings)
    {
        $booking = $this->ownBooking($id);

        try {
            return redirect()->away($bookings->startOnlinePayment($booking));
        } catch (BookingException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Membuka pembayaran online gagal', ['booking' => $booking->id, 'method' => $booking->payment_method, 'error' => $e->getMessage()]);

            return back()->with('error', __('Gagal membuka halaman pembayaran. Silakan coba lagi beberapa saat lagi.'));
        }
    }

    /** Pelanggan memperbaiki nama / nomor identitas peserta sebelum tur dimulai. */
    public function booking_participants(Request $request, $id, BookingService $bookings)
    {
        $booking = $this->ownBooking($id);
        if (!$booking->isActive() || !$booking->tour || $booking->tour->tour_start_date <= date('Y-m-d')) {
            return back()->with('error', __('Data peserta sudah tidak bisa diubah.'));
        }

        $request->validate([
            'participants' => ['required', 'array'],
            'participants.*.name' => ['required', 'string', 'max:100'],
            'participants.*.id_number' => ['nullable', 'string', 'max:50'],
        ], [
            'participants.*.name.required' => __('Nama setiap peserta wajib diisi.'),
        ]);

        $changed = $bookings->updateParticipants($booking->load('participants'), $request->participants);

        return back()->with('success', $changed ? __('Data peserta diperbarui.') : __('Tidak ada perubahan data peserta.'));
    }

    public function booking_eticket($id)
    {
        $booking = $this->ownBooking($id);
        if (!$booking->isPaid()) {
            return back()->with('error', __('E-ticket tersedia setelah pembayaran lunas.'));
        }

        $booking->load(['user', 'package', 'tour', 'participants']);

        return Pdf::loadView('pdf.eticket', compact('booking'))->download('e-ticket-' . $booking->invoice_no . '.pdf');
    }

    public function waitlist_leave($id)
    {
        TourWaitlist::where('id', $id)->where('user_id', Auth::guard('web')->user()->id)->delete();

        return back()->with('success', __('Anda keluar dari daftar tunggu.'));
    }

    private function ownBooking($id): Booking
    {
        return Booking::where('id', $id)->where('user_id', Auth::guard('web')->user()->id)->firstOrFail();
    }

    public function invoice($invoice_no)
    {
        $admin_data = Admin::where('id', 1)->first();
        // Hanya boleh melihat invoice milik sendiri
        $booking = Booking::with(['tour','package','participants','voucher'])
            ->where('invoice_no', $invoice_no)
            ->where('user_id', Auth::guard('web')->user()->id)
            ->firstOrFail();
        return view('user.invoice',compact('invoice_no','booking','admin_data'));
    }

    public function review(){
        $reviews = Review::with('package')->where('user_id', Auth::guard('web')->user()->id)->orderBy('id', 'desc')->paginate(10);
        return view('user.review',compact('reviews'));
    }
}
