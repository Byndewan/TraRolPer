<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\ContactItem;

class AdminContactItemController extends Controller
{
    Public function index()
    {
        $contact_item = ContactItem::where('id', 1)->first();
        return view('admin.contact_item.index', compact('contact_item'));
    }

    Public function update(Request $request)
    {
        $request->validate([
           'map_code' =>'required',
        ]);

        // Simpan data lama
        $cotem = ContactItem::findOrFail(1);
        $oldData = $cotem->getAttributes();

        $obj = ContactItem::where('id', 1)->first();
        $obj->map_code = $request->map_code;
        $obj->save();

        // Ambil data baru
        $newData = $obj->getAttributes();

        // Format log
        $logData = [
            'attributes' => $newData,
            'old' => $oldData,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('updated', 'App\Models\ContactItem', 1, 'Admin ' .Auth::guard('admin')->user()->name. ' Mengedit Contact Item.', $logData);

        return redirect()->back()->with('success', 'contact Item berhasil di perbarui');
    }
}
