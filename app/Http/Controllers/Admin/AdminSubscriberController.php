<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use App\Mail\Websitemail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\Subscriber;

class AdminSubscriberController extends Controller
{
    public function subscribers()
    {
        $trashCount = Subscriber::onlyTrashed()->count();

        $subscribers = Subscriber::where('status','Active')->get();
        return view('admin.subscribers.index', compact('subscribers', 'trashCount'));
    }

    public function send_email()
    {
        return view('admin.subscribers.send_email');
    }

    public function send_email_submit(Request $request)
    {
        $request->validate([
           'subject' =>'required',
           'message' =>'required',
        ]);

        $subject = $request->subject;
        $message = $request->message;

        $all_subs = Subscriber::where('status','Active')->get();
        foreach ($all_subs as $item) {
            Mail::to($item->email)->send(new Websitemail($subject, $message));

            // Format log
            $logData = [
                'attributes' => 'Null',
                'old' => 'Null',
            ];

            // Simpan log menggunakan insert
            AdminActivity::log('send email', 'App\Models\Subscriber', $item->id, 'Admin ' .Auth::guard('admin')->user()->name. ' Mengirim email ke semua subscriber ', $logData);

        }

        return redirect()->back()->with('success', 'Email is sent successfully.');
    }

    public function subscriber_delete($id)
    {

        // Ambil data lama
        $oldData = Subscriber::where('id',$id)->firstOrFail();

        $subscriber = Subscriber::where('id',$id)->firstOrFail();
        $subscriber->delete();

        // Format log
        $logData = [
            'attributes' => 'Null',
            'old' => $oldData->getAttributes(),
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('delete subscriber', 'App\Models\Subscriber', $id, 'Admin ' .Auth::guard('admin')->user()->name. ' Menghapus subscriber ' .$subscriber->email, $logData);

        return redirect()->back()->with('success', 'Subscriber berhasil di hapus.');
    }
}
