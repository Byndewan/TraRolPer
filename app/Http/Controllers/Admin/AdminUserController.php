<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use App\Mail\Websitemail;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Wishlist;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Http\Request;
use App\Models\Message;
use App\Models\MessageComment;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class AdminUserController extends Controller
{

    public function users()
    {
        $trashCount = User::onlyTrashed()->count();

        $users = User::get();
        return view('admin.user.user',compact('users', 'trashCount'));
    }

    public function user_create()
    {
        return view('admin.user.user_create');
    }

    public function user_create_submit(Request $request)
    {
        $request->validate([
            'name' =>'required',
            'email' =>'required|email|unique:users,email',
            'phone' =>'required',
            'country' => 'required',
            'address' => 'required',
            'state' => 'required',
            'city' => 'required',
            'zip' => 'required',
            'password' => 'required',
            'photo' =>'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $finale_name = 'user_'.time().'.'.$request->photo->extension();
        \App\Support\ImageOptimizer::optimize($request->photo->move(public_path('uploads/'), $finale_name));

        $obj = new User();
        $obj->name = $request->name;
        $obj->email = $request->email;
        $obj->phone = $request->phone;
        $obj->country = $request->country;
        $obj->address = $request->address;
        $obj->state = $request->state;
        $obj->city = $request->city;
        $obj->zip = $request->zip;
        $obj->password = bcrypt($request->password);
        $obj->status = $request->status;
        $obj->photo = $finale_name;
        $obj->save();

        // Ambil data baru
        $newData = $obj->getAttributes();

        // Format log
        $logData = [
            'attributes' => $newData,
            'old' => 'Null' ,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('created', 'App\Models\User', $obj->id, 'Admin ' .Auth::guard('admin')->user()->name. ' Menambahkan User ' .$obj->name, $logData);

        return redirect()->route('admin_users')->with('success', 'User berhasil ditambahkan');
    }

    public function user_edit($id)
    {
        $user = User::where('id', $id)->firstOrFail();
        return view('admin.user.user_edit', compact('user'));
    }

    public function user_edit_submit(Request $request, $id){

        $user = User::where('id', $id)->firstOrFail();

        $request->validate([
            'name' =>'required',
            'email' =>'required|email|unique:users,email,'.$id,
            'phone' =>'required',
            'country' => 'required',
            'address' => 'required',
            'state' => 'required',
            'city' => 'required',
            'zip' => 'required',
        ]);

        // Simpan data lama
        $users = User::findOrFail($id);

        $oldData = $users->getAttributes();

        if($request->hasFile('photo')){
            $request->validate([
                'photo' =>'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            ]);

            unlink(public_path('uploads/').$user->photo);

            $final_name = 'user_'.time().'.'.$request->photo->extension();
            \App\Support\ImageOptimizer::optimize($request->photo->move(public_path('uploads/'), $final_name));
            $user->photo = $final_name;
        }

        if($request->password!= 'null'){
            $user->password = bcrypt($request->password);
        }

        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;
        $user->country = $request->country;
        $user->address = $request->address;
        $user->state = $request->state;
        $user->city = $request->city;
        $user->zip = $request->zip;
        $user->status = $request->status;
        $user->update();

        //ambil data baru
        $newData = $user->getAttributes();

        //format log
        $logData = [
            'attributes' => $newData,
            'old' => $oldData,
        ];

        //simpan log menggunakan insert
        AdminActivity::log('updated', 'App\Models\User', $user->id, 'Admin ' .Auth::guard('admin')->user()->name. ' Mengedit User ' .$user->name, $logData);

        return redirect()->route('admin_users')->with('success', 'User berhasil di perbarui');
    }

    public function user_delete($id)
    {
        $total = Review::where('user_id', $id)->count();
        if($total > 0){
            return redirect()->back()->with('error', 'User can not be deleted because it has some Reviews');
        }

        $total1 = Message::where('user_id', $id)->count();
        if($total1 > 0){
            return redirect()->back()->with('error', 'User can not be deleted because it has some Messages');
        }

        $total2 = Wishlist::where('user_id', $id)->count();
        if($total2 > 0){
            return redirect()->back()->with('error', 'User can not be deleted because it has some Wishlists');
        }

        $total3 = Booking::where('user_id', $id)->count();
        if($total3 > 0){
            return redirect()->back()->with('error', 'User can not be deleted because it has some Message Bookings');
        }

        $user = User::where('id', $id)->firstOrFail();
        File::move(public_path('uploads/'.$user->photo), public_path('trash/'.$user->photo));
        $user->delete();

        // Ambil data lama
        $oldData = $user->getAttributes();

        // Format log
        $logData = [
            'attributes' => 'Null',
            'old' => $oldData,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('deleted', 'App\Models\User', $user->id, 'Admin ' .Auth::guard('admin')->user()->name. ' Menghapus User ' .$user->name, $logData);

        return redirect()->route('admin_users')->with('success', 'User berhasil di hapus');
    }

    public function message()
    {
        $messages = Message::with('user')->get();
        return view('admin.user.message',compact('messages'));
    }

    public function message_detail($id)
    {
        $message = Message::with('user')->findOrFail($id);
        $user = $message->user;
        $message_comments = MessageComment::where('message_id', $id)->orderBy('id')->get();
        $chat = \App\Support\ChatPresenter::many($message_comments, 'Admin');

        return view('admin.user.message_detail', compact('message_comments', 'chat', 'id', 'user'));
    }

    public function message_submit(Request $request, $id)
    {
        $request->validate([
            'comment' => ['required', 'string', 'max:2000'],
        ]);
        $message = Message::with('user')->findOrFail($id);

        $obj = new MessageComment();
        $obj->message_id = $message->id;
        $obj->sender_id = Auth::guard('admin')->id();
        $obj->type = 'Admin';
        $obj->comment = trim($request->comment);
        $obj->save();

        if ($message->user?->email && \App\Support\ChatPresenter::shouldNotify($obj)) {
            $body = 'Halo ' . e($message->user->name) . ',<br><br>Tim TripSummit membalas pesan Anda:<br><br>'
                . nl2br(e(\Illuminate\Support\Str::limit($obj->comment, 500))) . '<br><br><a href="' . route('user_message') . '">Buka obrolan</a>';
            Mail::to($message->user->email)->send(new Websitemail('Balasan dari TripSummit', $body));
        }

        if ($request->expectsJson()) {
            return response()->json(['messages' => \App\Support\ChatPresenter::many(collect([$obj]), 'Admin')]);
        }

        return redirect()->back()->with('success', 'Pesan terkirim.');
    }

    public function message_poll(Request $request, $id)
    {
        Message::findOrFail($id);
        $comments = MessageComment::where('message_id', $id)->where('id', '>', (int) $request->query('after', 0))->orderBy('id')->limit(100)->get();

        return response()->json(['messages' => \App\Support\ChatPresenter::many($comments, 'Admin')]);
    }

}
