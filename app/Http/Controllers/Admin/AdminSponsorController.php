<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use App\Models\Sponsor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Http\Request;

class AdminSponsorController extends Controller
{
    public function index()
    {
        $trashCount = Sponsor::onlyTrashed()->count();

        $sponsor_photos = Sponsor::get();
        return view('admin.sponsor.index', compact('sponsor_photos','trashCount'));
    }

    public function sponsor_submit(Request $request)
    {
        $request->validate([
            'photo' =>'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $final_name = 'sponsor_'.time().'.'.$request->photo->extension();
        \App\Support\ImageOptimizer::optimize($request->photo->move(public_path('uploads/'), $final_name));

        $obj = new Sponsor();
        $obj->photo = $final_name;
        $obj->save();

        // Ambil data baru
        $newData = $obj->getAttributes();

        // Format log
        $logData = [
            'attributes' => $newData,
            'old' => 'Null' ,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('created', 'App\Models\Sponsor', $obj->id, 'Admin ' .Auth::guard('admin')->user()->name. ' Menambahkan Sponsor ' .$obj->name, $logData);

        return redirect()->back()->with('success', 'Photo is Inserted successfully');
    }

    public function sponsor_delete($id)
    {
        $sponsor = Sponsor::where('id', $id)->firstOrFail();
        File::move(public_path('uploads/'.$sponsor->photo), public_path('trash/').$sponsor->photo);
        $sponsor->delete();

        // Format log
        $logData = [
            'attributes' => 'Null',
            'old' => $sponsor->getAttributes(),
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('deleted', 'App\Models\Sponsor', $id, 'Admin ' .Auth::guard('admin')->user()->name. ' Menghapus Sponsor ' .$sponsor->name, $logData);
        return redirect()->back()->with('success', 'Photo berhasil di hapus');
    }
}
