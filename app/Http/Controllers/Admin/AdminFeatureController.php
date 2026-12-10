<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\Feature;

class AdminFeatureController extends Controller
{
    public function index()
    {
        $trashCount = Feature::onlyTrashed()->count();

        $features = Feature::get();
        return view('admin.feature.index', compact('features','trashCount'));
    }

    public function create()
    {
        return view('admin.feature.create');
    }

    public function create_submit(Request $request)
    {
        $request->validate([
            'icon' => 'required',
            'heading' =>'required',
            'description' =>'required',
        ]);

        $feature = new Feature();
        $feature->icon = $request->icon;
        $feature->heading = $request->heading;
        $feature->description = $request->description;
        $feature->save();

        // Ambil data baru
        $newData = $feature->getAttributes();

        // Format log
        $logData = [
            'attributes' => $newData,
            'old' => 'Null' ,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('created', 'App\Models\Feature', $feature->id, 'Admin ' .Auth::guard('admin')->user()->name. ' Menambahkan Feature ' .$feature->heading, $logData);

        return redirect()->route('admin_feature_index')->with('success', 'Feature berhasil ditambahkan');
    }

    public function edit($id)
    {
        $feature = Feature::where('id', $id)->firstOrFail();
        return view('admin.feature.edit', compact('feature'));
    }

    public function edit_submit(Request $request, $id)
    {

        $feature = Feature::where('id', $id)->firstOrFail();

        $request->validate([
            'icon' => 'required',
            'heading' =>'required',
            'description' =>'required',
        ]);

        $features = Feature::findOrFail($id);

        // Simpan data lama
        $oldData = $features->getAttributes();

        $feature->icon = $request->icon;
        $feature->heading = $request->heading;
        $feature->description = $request->description;
        $feature->update();

        // Ambil data baru
        $newData = $feature->getAttributes();

        // Format log
        $logData = [
            'attributes' => $newData,
            'old' => $oldData,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('updated', 'App\Models\Feature', $id, 'Admin ' .Auth::guard('admin')->user()->name. ' Mengedit Feature ' .$feature->heading, $logData);

        return redirect()->route('admin_feature_index')->with('success', 'Feature berhasil di perbarui');
    }

    public function delete($id)
    {

        $features = Feature::findOrFail($id);

        // Simpan data lama
        $oldData = $features->getAttributes();

        $feature = Feature::where('id', $id)->firstOrFail();
        $feature->delete();

        // Format log
        $logData = [
            'attributes' => 'Null',
            'old' => $oldData,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('deleted', 'App\Models\Feature', $id, 'Admin ' .Auth::guard('admin')->user()->name. ' Menghapus Feature ' .$feature->heading, $logData);

        return redirect()->route('admin_feature_index')->with('success', 'Feature berhasil di hapus');
    }
}
