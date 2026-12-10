<?php

namespace App\Http\Controllers\Front;

use App\Models\Sponsor;
use App\Notifications\PaymentNotification;
use Illuminate\Mail\Mailable;
use Notification;
use Illuminate\Support\Facades\Log;
use App\Models\AboutItem;
use App\Models\Booking;
use App\Models\ContactItem;
use App\Models\HomeItem;
use App\Models\Review;
use Illuminate\Support\Str;
use App\Models\Subscriber;
use App\Models\TermPrivacyItem;
use App\Models\Wishlist;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\Controller;
use App\Exceptions\BookingException;
use App\Models\TourWaitlist;
use App\Services\BookingService;
use App\Models\DestinationPhoto;
use App\Models\DestinationVideo;
use App\Models\PackageItinerary;
use App\Models\PackageAmenity;
use Illuminate\Http\Request;
use App\Models\BlogCategory;
use App\Models\PackageVideo;
use App\Models\PackagePhoto;
use App\Models\CounterItem;
use App\Models\Destination;
use App\Models\WelcomeItem;
use App\Models\Testimonial;
use App\Models\PackageFaq;
use App\Models\TeamMember;
use App\Mail\Websitemail;
use App\Models\Package;
use App\Models\Feature;
use App\Models\Slider;
use App\Models\Admin;
use App\Models\Comment;
use App\Models\Tour;
use App\Models\User;
use App\Models\Post;
use App\Models\Faq;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Helpers\FilterHelper;
use App\Models\Accommodation;
use App\Models\Room;
use Carbon\Carbon;

class FrontController extends Controller
{
    // Navbar Section
    public function home()
    {
        $sponsors = Sponsor::get();
        $faqs = Faq::get();
        $sliders = Slider::get();
        $features = Feature::get();
        $testimonials = Testimonial::get();
        $destinations = Destination::orderBy('view_count', 'desc')->get()->take(8);
        $posts = Post::with('blog_category')->orderBy('id', 'desc')->get()->take(3);
        $welcome_items = WelcomeItem::where('id', 1)->first();
        $packages = Package::with('destination', 'package_itinerary', 'tours')->orderBy('id', 'desc')->take(6)->get();
        $home_item = HomeItem::where('id', 1)->first();
        $search_destinations = Destination::orderBy('name')->get(['id', 'name']);

        return view('front.home', compact('sliders', 'welcome_items', 'features', 'testimonials', 'faqs', 'posts', 'destinations', 'packages', 'home_item', 'sponsors', 'search_destinations'));
    }

    public function about()
    {
        $features = Feature::get();
        $counter_items = CounterItem::where('id', 1)->first();
        $welcome_items = WelcomeItem::where('id', 1)->first();
        $about_item = AboutItem::where('id', 1)->first();
        return view('front.about', compact('welcome_items', 'features', 'counter_items', 'about_item'));
    }

    public function destinations()
    {
        $destinations = Destination::orderBy('id', 'asc')->paginate(20);
        return view('front.destinations', compact('destinations'));
    }

    public function destination($slug)
    {
        $destination = Destination::where('slug', $slug)->firstOrFail();
        $this->countView($destination);

        $destination_photos = DestinationPhoto::where('destination_id', $destination->id)->get();
        $destination_videos = DestinationVideo::where('destination_id', $destination->id)->get();

        $packages = Package::with('destination', 'package_amenities', 'package_itinerary', 'tours', 'reviews')
            ->orderBy('id', 'desc')
            ->where('destination_id', $destination->id)
            ->get()
            ->take(3);

        return view('front.destination', compact('destination', 'destination_photos', 'destination_videos', 'packages'));
    }

    public function packages(Request $request)
    {
        // dd($request->all());
        $form_name = $request->name;
        $form_min_price = $request->min_price;
        $form_max_price = $request->max_price;
        $form_destination_id = $request->destination_id;
        $form_review = $request->review;
        // dd($form_review);

        $destinations = Destination::orderBy('name', 'asc')->get();

        $packages = Package::with('destination', 'package_itinerary', 'tours')->orderBy('id', 'desc');

        if ($request->name != '') {
            $packages = $packages->where('name', 'like', '%' . $request->name . '%');
        }

        if ($request->min_price != '') {
            $packages = $packages->where('price', '>=', $request->min_price);
        }

        if ($request->max_price != '') {
            $packages = $packages->where('price', '<=', $request->max_price);
        }

        if ($request->destination_id != '') {
            $packages = $packages->where('destination_id', $request->destination_id);
        }

        if ($request->review != 'all' && $request->review != null && is_numeric($request->review)) {
            // rating minimal (mis. 4 = bintang 4 ke atas)
            $packages = $packages->where('total_rating', '>', 0)
                ->whereRaw('total_score / total_rating >= ?', [(float) $request->review]);
        }

        $form_sort = in_array($request->sort, ['latest', 'price_asc', 'price_desc', 'rating', 'popular']) ? $request->sort : 'latest';
        $packages->reorder();
        match ($form_sort) {
            'price_asc' => $packages->orderBy('price'),
            'price_desc' => $packages->orderByDesc('price'),
            'rating' => $packages->orderByRaw('CASE WHEN total_rating > 0 THEN total_score / total_rating ELSE 0 END DESC'),
            'popular' => $packages->withCount(['bookings as paid_bookings_count' => fn ($q) => $q->where('payment_status', Booking::COMPLETED)])
                ->orderByDesc('paid_bookings_count'),
            default => $packages->orderByDesc('id'),
        };

        $packages = $packages->paginate(9)->withQueryString();

        return view('front.packages', compact('destinations', 'packages', 'form_name', 'form_min_price', 'form_max_price', 'form_destination_id', 'form_review', 'form_sort'));
    }

    public function package($slug)
    {
        $package = Package::with('destination')->where('slug', $slug)->firstOrFail();
        $this->countView($package);


        $package_amenities_includes = PackageAmenity::with( 'photo')
            ->where('package_id', $package->id)
            ->where('type', 'include')
            ->get();

        $package_amenities_excludes = PackageAmenity::with( 'photo')
            ->where('package_id', $package->id)
            ->where('type', 'exclude')
            ->get();


        $package_amenities = $package_amenities_includes->merge($package_amenities_excludes);


        $package_itineraries = PackageItinerary::where('package_id', $package->id)->get();
        $package_photos = PackagePhoto::where('package_id', $package->id)->get();
        $package_videos = PackageVideo::where('package_id', $package->id)->get();
        $package_faqs = PackageFaq::where('package_id', $package->id)->get();
        $tours = Tour::where('package_id', $package->id)->orderBy('tour_start_date')->get();
        $reviews = Review::with('user')
            ->where('package_id', $package->id)
            ->approved()
            ->latest()
            ->get();

        // status review & daftar tunggu milik user yang sedang login
        $user = Auth::guard('web')->user();
        $can_review = false;
        $my_review = null;
        $my_waitlist_tour_ids = [];
        if ($user) {
            $my_review = Review::where('package_id', $package->id)->where('user_id', $user->id)->first();
            $can_review = !$my_review && Booking::where('package_id', $package->id)
                ->where('user_id', $user->id)
                ->where('payment_status', Booking::COMPLETED)
                ->exists();
            $my_waitlist_tour_ids = TourWaitlist::where('user_id', $user->id)
                ->whereIn('tour_id', $tours->pluck('id'))
                ->pluck('tour_id')
                ->all();
        }

        return view('front.package', compact(
            'package', 'package_amenities_includes', 'package_amenities_excludes',
            'package_itineraries', 'package_photos', 'package_videos', 'package_faqs',
            'tours', 'reviews', 'package_amenities', 'can_review', 'my_review', 'my_waitlist_tour_ids'
        ));
    }

    /** Tambah view_count sekali per sesi, supaya refresh tidak menggelembungkan angka. */
    private function countView($model): void
    {
        $key = 'viewed_' . $model->getTable() . '_' . $model->id;
        if (!session()->has($key)) {
            session()->put($key, true);
            $model->newQuery()->whereKey($model->id)->increment('view_count');
        }
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->q);
        $packages = $destinations = $posts = collect();

        if (mb_strlen($q) >= 2) {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
            $packages = Package::with('destination')
                ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('description', 'like', $like))
                ->latest('id')->limit(12)->get();
            $destinations = Destination::where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('country', 'like', $like)
                    ->orWhere('description', 'like', $like))
                ->limit(12)->get();
            $posts = Post::with('blog_category')
                ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('short_description', 'like', $like))
                ->latest('id')->limit(12)->get();
        }

        return view('front.search', compact('q', 'packages', 'destinations', 'posts'));
    }

    public function team_members()
    {
        $team_members = TeamMember::paginate(20);
        return view('front.team_members', compact('team_members'));
    }

    public function team_member($slug)
    {
        $team_member = TeamMember::where('slug', $slug)->firstOrFail();
        return view('front.team_member', compact('team_member'));
    }

    public function faq()
    {
        $faqs = Faq::get();
        return view('front.faq', compact('faqs'));
    }

    public function blog()
    {
        $posts = Post::with('blog_category')->orderBy('id', 'desc')->paginate(9);
        $categories = BlogCategory::orderBy('name', 'asc')->get();
        return view('front.blog', compact('posts', 'categories'));
    }






    public function CommentStore(Request $request, $id)
    {
        return $this->storeComment($request, $id, null);
    }

    public function ReplyStore(Request $request, $id)
    {
        $request->validate([
            'parent_id' => ['required', 'integer'],
        ]);

        // Balasan harus menempel pada komentar di post yang sama
        $parent = Comment::where('id', $request->parent_id)->where('post_id', $id)->firstOrFail();

        return $this->storeComment($request, $id, $parent->id);
    }

    private function storeComment(Request $request, $postId, $parentId)
    {
        $request->validate([
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        $post = Post::findOrFail($postId);
        $hasBadWords = FilterHelper::containsBadWords($request->comment);

        Comment::create([
            'post_id' => $post->id,
            'name' => Auth::guard('web')->user()->name,
            'comment' => $request->comment,
            'parent_id' => $parentId,
            'status' => $hasBadWords ? 'pending' : 'approved',
        ]);

        if ($hasBadWords) {
            return back()->with('error', __('Komentar mengandung kata yang tidak diperbolehkan dan menunggu moderasi admin.'));
        }

        return redirect()->back()->with('success', $parentId ? __('Balasan berhasil dikirim.') : __('Komentar berhasil dikirim.'));
    }

    public function contact()
    {
        $contact_item = ContactItem::where('id', 1)->first();
        return view('front.contact', compact('contact_item'));
    }

    public function contact_submit(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'comment' => ['required', 'string', 'max:5000'],
        ]);

        $admin = Admin::orderBy('id')->firstOrFail();

        $subject = 'Contact Form Message';
        $message = '<b>Name:</b><br>' . e($request->name) . '<br><br>';
        $message .= '<b>Email:</b><br>' . e($request->email) . '<br><br>';
        $message .= '<b>Comment:</b><br>' . nl2br(e($request->comment)) . '<br>';

        Mail::to($admin->email)->send(new Websitemail($subject, $message));

        return redirect()->back()->with('success', __('Pesan Anda berhasil dikirim. Kami akan segera menghubungi Anda.'));
    }

    // End Navbar Section



    // Footer section

    public function terms()
    {
        $term_privacy_item = TermPrivacyItem::where('id', 1)->first();
        return view('front.terms', compact('term_privacy_item'));
    }

    public function privacy()
    {
        $term_privacy_item = TermPrivacyItem::where('id', 1)->first();
        return view('front.privacy', compact('term_privacy_item'));
    }

    // End Footer Section

    public function wishlist($package_id)
    {
        if (!Auth::guard('web')->check()) {
            return redirect()->route('login')->with('error', __('Silakan login terlebih dahulu untuk menambahkan paket ke wishlist.'));
        }

        $user_id = Auth::guard('web')->user()->id;
        $package_id = Package::findOrFail($package_id)->id;

        $check = Wishlist::where('user_id', $user_id)->where('package_id', $package_id)->count();
        if ($check > 0) {
            return redirect()->back()->with('error', __('Paket ini sudah ada di wishlist Anda.'));
        }

        $wishlist = new Wishlist();
        $wishlist->user_id = $user_id;
        $wishlist->package_id = $package_id;
        $wishlist->save();

        return redirect()->back()->with('success', __('Paket berhasil ditambahkan ke wishlist.'));
    }

    public function enquery_form_submit(Request $request, $id)
    {
        $package = Package::findOrFail($id);
        $admin = Admin::orderBy('id')->firstOrFail();

        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $subject = 'Enquiry About: ' . $package->name;
        $message = '<b>Name:</b><br>' . e($request->name) . '<br><br>';
        $message .= '<b>Email:</b><br>' . e($request->email) . '<br><br>';
        $message .= '<b>Phone:</b><br>' . e($request->phone) . '<br><br>';
        $message .= '<b>Message:</b><br>' . nl2br(e($request->message)) . '<br>';

        Mail::to($admin->email)->send(new Websitemail($subject, $message));

        return redirect()->back()->with('success', __('Pertanyaan Anda berhasil dikirim. Kami akan segera menghubungi Anda.'));
    }

    public function payment(Request $request, BookingService $bookings)
    {
        $request->validate([
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'tour_id' => ['required', 'integer'],
            'adults' => ['required', 'integer', 'min:1', 'max:100'],
            'children' => ['nullable', 'integer', 'min:0', 'max:100'],
            'participants' => ['required', 'array'],
            'participants.*.name' => ['required', 'string', 'max:100'],
            'participants.*.id_number' => ['nullable', 'string', 'max:50'],
            'participants.*.type' => ['required', 'in:adult,child'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'payment_method' => ['required', 'in:' . implode(',', $bookings->customerMethods())],
            'payment_plan' => ['nullable', 'in:full,dp'],
        ], [
            'tour_id.required' => 'Silakan pilih tur terlebih dahulu.',
            'payment_method.required' => 'Silakan pilih metode pembayaran.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
            'participants.*.name.required' => 'Nama setiap peserta wajib diisi.',
        ]);

        $adults = (int) $request->adults;
        $children = (int) $request->children;
        $participants = array_values($request->participants);
        $types = array_count_values(array_column($participants, 'type'));
        if (($types['adult'] ?? 0) !== $adults || ($types['child'] ?? 0) !== $children) {
            return back()->withInput()->with('error', __('Data peserta tidak sesuai dengan jumlah dewasa/anak.'));
        }

        $package = Package::findOrFail($request->package_id);
        $tour = Tour::findOrFail($request->tour_id);
        $user = Auth::guard('web')->user();

        try {
            $booking = $bookings->create($user, $package, $tour, [
                'adults' => $adults,
                'children' => $children,
                'participants' => $participants,
                'voucher_code' => $request->voucher_code,
                'payment_method' => $request->payment_method,
                'payment_plan' => $request->input('payment_plan', 'full'),
            ]);
        } catch (BookingException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($booking->isOnline()) {
            try {
                return redirect()->away($bookings->startOnlinePayment($booking));
            } catch (\Throwable $e) {
                Log::error('Membuka pembayaran online gagal', ['booking' => $booking->id, 'method' => $booking->payment_method, 'error' => $e->getMessage()]);

                return redirect()->route('user_booking')->with('error', __('Booking tersimpan, tetapi halaman pembayaran gagal dibuka. Silakan coba bayar lagi dari halaman ini.'));
            }
        }

        return redirect()->route('user_booking')->with('success', __('Booking berhasil dibuat. Silakan lakukan pembayaran tunai; booking akan dikonfirmasi setelah admin menerima pembayaran.'));
    }

    public function voucher_check(Request $request, BookingService $bookings)
    {
        $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'package_id' => ['required', 'integer'],
            'adults' => ['required', 'integer', 'min:0', 'max:100'],
            'children' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $package = Package::findOrFail($request->package_id);
        $quote = $bookings->quote($package, (int) $request->adults, (int) $request->children, $request->code);

        return response()->json([
            'valid' => $quote['voucher'] !== null,
            'message' => $quote['voucher_error'] ?? __('Voucher berhasil dipakai.'),
            'subtotal' => $quote['subtotal'],
            'discount' => $quote['discount'],
            'total' => $quote['total'],
        ]);
    }

    public function waitlist_join(Request $request, $tour_id, BookingService $bookings)
    {
        $request->validate([
            'total_person' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $tour = Tour::with('package')->findOrFail($tour_id);
        $remaining = $tour->remainingSeats();

        if (!$tour->isBookingOpen()) {
            return back()->with('error', __('Pemesanan untuk tur ini sudah ditutup.'));
        }
        if ($remaining === null || $remaining >= (int) $request->total_person) {
            return back()->with('error', __('Kursi masih tersedia, silakan langsung memesan.'));
        }

        TourWaitlist::updateOrCreate(
            ['tour_id' => $tour->id, 'user_id' => Auth::guard('web')->id()],
            ['total_person' => (int) $request->total_person, 'notified_at' => null]
        );

        return back()->with('success', __('Anda masuk daftar tunggu. Kami akan mengirim email jika kursi tersedia.'));
    }

    public function stripe_success(Request $request, BookingService $bookings)
    {
        if (!$request->session_id) {
            return redirect()->route('stripe_cancel');
        }

        try {
            $bookings->confirmStripePayment($request->session_id, Auth::guard('web')->user());
        } catch (BookingException $e) {
            return redirect()->route('user_booking')->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Konfirmasi Stripe gagal', ['session' => $request->session_id, 'error' => $e->getMessage()]);

            return redirect()->route('user_booking')->with('error', __('Pembayaran tidak dapat diverifikasi. Hubungi admin jika saldo Anda sudah terpotong.'));
        }

        return redirect()->route('user_booking')->with('success', __('Pembayaran berhasil! E-ticket sudah dikirim ke email Anda.'));
    }

    public function stripe_cancel()
    {
        return redirect()->route('user_booking')->with('error', __('Pembayaran dibatalkan. Anda masih bisa membayar booking ini sebelum batas waktunya habis.'));
    }


    public function subscriber_submit(Request $request)
    {
        $request->validate([
            'email' => 'required|email|unique:subscribers,email',
        ]);

        $token = Str::random(64);

        $obj = new Subscriber();
        $obj->email = $request->email;
        $obj->token = $token;
        $obj->status = 'Pending';
        $obj->save();

        $verification_link = route('subscriber_verify', ['email' => $request->email, 'token' => $token]);

        $subject = 'Subscriber Verification';
        $message = 'Please click the following link to verify your email address:<br><a href="' . $verification_link . '">Verify Email</a>';

        Mail::to($request->email)->send(new Websitemail($subject, $message));

        return redirect()->back()->with('success', __('Terima kasih telah berlangganan. Silakan cek email Anda untuk verifikasi.'));
    }

    public function subscriber_verify($email, $token)
    {
        $subscriber = Subscriber::where('email', $email)->where('token', $token)->first();
        if (!$subscriber) {
            return redirect()->route('home');
        }
        $subscriber->token = '';
        $subscriber->status = 'Active';
        $subscriber->update();

        return redirect()->back()->with('success', __('Langganan Anda berhasil diaktifkan.'));
    }

    public function post($slug)
    {
        $categories = BlogCategory::orderBy('name', 'asc')->get();
        $post = Post::with('blog_category')->where('slug', $slug)->firstOrFail();
        $latest_posts = Post::with('blog_category')->where('id', '!=', $post->id)->orderBy('id', 'desc')->take(4)->get();
        return view('front.post', compact('post', 'categories', 'latest_posts'));
    }

    public function category($slug)
    {
        $category = BlogCategory::where('slug', $slug)->firstOrFail();
        $posts = Post::with('blog_category')
            ->where('blog_category_id', $category->id)
            ->orderBy('id', 'desc')
            ->paginate(9);
        $categories = BlogCategory::orderBy('name', 'asc')->get();
        return view('front.category', compact('posts', 'category', 'categories'));
    }

    public function review_submit(Request $request)
    {
        $request->validate([
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'max:2000'],
        ], [
            'rating.required' => 'Silakan pilih jumlah bintang.',
        ]);

        $user_id = Auth::guard('web')->user()->id;

        $hasPaidBooking = Booking::where('package_id', $request->package_id)
            ->where('user_id', $user_id)
            ->where('payment_status', Booking::COMPLETED)
            ->exists();
        if (!$hasPaidBooking) {
            return back()->with('error', __('Ulasan hanya bisa diberikan setelah Anda menyelesaikan pembayaran paket ini.'));
        }

        if (Review::withTrashed()->where('package_id', $request->package_id)->where('user_id', $user_id)->exists()) {
            return back()->with('error', __('Anda sudah memberikan ulasan untuk paket ini.'));
        }

        // Ulasan baru menunggu persetujuan admin; rating paket dihitung saat disetujui
        $obj = new Review();
        $obj->user_id = $user_id;
        $obj->package_id = $request->package_id;
        $obj->rating = (int) $request->rating;
        $obj->comment = $request->comment;
        $obj->status = Review::PENDING;
        $obj->save();

        return redirect()->back()->with('success', __('Terima kasih! Ulasan Anda akan tampil setelah disetujui admin.'));
    }

    public function registration()
    {
        return view('front.registration');
    }

    public function registration_submit(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8',
            'retype_password' => 'required|same:password|min:8',
        ]);

        $token = Str::random(64);

        $user = new User();
        $user->name = $request->name;
        $user->email = $request->email;
        $user->password = bcrypt($request->password);
        $user->token = hash('sha256', $token);
        $user->save();

        $verification_link = route('registration_verify', ['email' => $request->email, 'token' => $token]);

        $subject = 'User Account Verification';
        $message = 'Please click the following link to verify your email address:<br><a href="' . $verification_link . '">Verify Email</a>';

        Mail::to($request->email)->send(new Websitemail($subject, $message));

        return redirect()->back()->with('success', __('Pendaftaran berhasil. Silakan cek email Anda untuk verifikasi.'));
    }

    public function registration_verify($email, $token)
    {
        $user = User::where('token', hash('sha256', $token))->where('email', $email)->first();
        if (!$user) {
            return redirect()->route('login');
        }
        $user->token = null;
        $user->token_created_at = null;
        $user->status = 1;
        $user->update();

        return redirect()->route('login')->with('success', __('Email Anda sudah terverifikasi. Silakan login.'));
    }

    public function login(Request $request)
    {
        // Simpan URL sebelumnya ke dalam session
        $request->session()->put('url_sebelumnya', url()->previous());
        return view('front.login');
    }

    public function login_submit(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:8',
        ]);

        $check = $request->all();
        $data = [
            'email' => $check['email'],
            'password' => $check['password'],
            'status' => 1,
        ];

        if (Auth::guard('web')->attempt($data)) {
            activity()->causedBy(Auth::guard('web')->user())->event('login')->log('User ' . Auth::guard('web')->user()->name . ' Melakukan login');

            // Ambil URL sebelumnya dari session
            $previousUrl = $request->session()->get('url_sebelumnya', 'user_dashboard');

            // Cek apakah URL sebelumnya adalah URL login
            if (url()->previous() === route('login')) {
                // Jika URL sebelumnya adalah login, arahkan ke dashboard atau URL default
                return redirect()->intended('user/dashboard')->with('success', __('Berhasil masuk.'));
            }

            // Jika tidak, arahkan ke URL sebelumnya
            return redirect()->intended($previousUrl)->with('success', __('Berhasil masuk.'));

        } else {
            return redirect()->back()->with('error', __('Email atau password salah. Silakan coba lagi.'));
        }
    }

    public function logout()
    {
        activity()->causedBy(Auth::guard('web')->user())->event('logout')->log('User ' . Auth::guard('web')->user()->name . ' Melakukan logout');
        Auth::guard('web')->logout();
        return redirect()->route('home')->with('success', __('Berhasil keluar.'));
    }

    public function forget_password()
    {
        return view('front.forget-passsword');
    }

    public function forget_password_submit(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $admin = User::where('email', $request->email)->first();
        if (!$admin) {
            return redirect()->back()->with('success', __('Jika email terdaftar, link reset password sudah kami kirim ke email tersebut.'));
        }

        $token = Str::random(64);
        $admin->token = hash('sha256', $token);
        $admin->token_created_at = now();
        $admin->update();

        $reset_link = route('reset_password', ['token' => $token, 'email' => $request->email]);
        $subject = 'Password Reset';
        $message = 'To reset password, please click on the link below:<br>';
        $message .= "<a href='" . $reset_link . "'>Click Here</a>";

        Mail::to($request->email)->send(new Websitemail($subject, $message));

        return redirect()->back()->with('success', __('Jika email terdaftar, link reset password sudah kami kirim ke email tersebut.'));
    }

    public function reset_password($token, $email)
    {
        if (!$this->findUserByResetToken($token, $email)) {
            return redirect()->route('login')->with('error', __('Link reset password tidak valid atau sudah kedaluwarsa.'));
        }

        return view('front.reset-password', compact('token', 'email'));
    }

    public function reset_password_submit(Request $request, $token, $email)
    {
        $request->validate([
            'password' => ['required', 'min:8'],
            'confirm_password' => ['required', 'same:password'],
        ]);

        // Cari user berdasarkan token (dari URL) dan email, sekaligus cek masa berlaku
        $user = $this->findUserByResetToken($token, $email);

        if (!$user) {
            return redirect()->route('login')->with('error', __('Link reset password tidak valid atau sudah kedaluwarsa.'));
        }

        // Cek apakah password baru sama dengan password lama
        if (Hash::check($request->password, $user->password)) {
            return redirect()->back()->with('error', __('Password baru tidak boleh sama dengan password lama.'));
        }

        // Update password baru
        $user->password = Hash::make($request->password);
        $user->token = null; // Kosongkan token setelah reset password
        $user->token_created_at = null;
        $user->save();

        return redirect()->route('login')->with('success', __('Password berhasil direset. Silakan login.'));
    }

    private function findUserByResetToken($token, $email)
    {
        return User::where('token', hash('sha256', $token))
            ->where('email', $email)
            ->whereNotNull('token_created_at')
            ->where('token_created_at', '>=', now()->subMinutes(60))
            ->first();
    }
}
