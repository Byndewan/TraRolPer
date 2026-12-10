<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\AboutItem;

class AdminAboutItemController extends Controller
{
    Public function index()
    {
        $about_item = AboutItem::where('id', 1)->first();
        return view('admin.about_item.index', compact('about_item'));
    }

    Public function update(Request $request)
    {

        // Simpan data lama
        $atem = AboutItem::findOrFail(1);
        $oldData = $atem->getAttributes();

        $obj = AboutItem::where('id', 1)->first();
        $obj->featured_status = $request->featured_status;
        $obj->save();

        // Ambil data baru
        $newData = $obj->getAttributes();

        // Format log
        $logData = [
            'attributes' => $newData,
            'old' => $oldData,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('updated', 'App\Models\AboutItem', 1, 'Admin ' .Auth::guard('admin')->user()->name. ' Mengedit About Item.', $logData);

        return redirect()->back()->with('success', 'About Item berhasil di perbarui');
    }
}
