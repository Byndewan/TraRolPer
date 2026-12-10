<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Http\Request;
use App\Models\Testimonial;

class AdminTestimonialController extends Controller
{
    public function index()
    {
        $trashCount = Testimonial::onlyTrashed()->count();

        $testimonials = Testimonial::get();
        return view('admin.testimonial.index', compact('testimonials','trashCount'));
    }

    public function create()
    {
        return view('admin.testimonial.create');
    }

    public function create_submit(Request $request)
    {
        $request->validate([
            'name' =>'required',
            'designation' =>'required',
            'comment' =>'required',
            'photo' =>'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $final_name = 'testimonial_'.time().'.'.$request->photo->extension();
        \App\Support\ImageOptimizer::optimize($request->photo->move(public_path('uploads/'), $final_name));

        $obj = new Testimonial();
        $obj->photo = $final_name;
        $obj->name = $request->name;
        $obj->designation = $request->designation;
        $obj->comment = $request->comment;
        $obj->save();

        // Ambil data baru
        $newData = $obj->getAttributes();

        // Format log
        $logData = [
            'attributes' => $newData,
            'old' => 'Null' ,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('created', 'App\Models\Testimonial', $obj->id, 'Admin ' .Auth::guard('admin')->user()->name. ' Menambahkan Testimonial ' .$obj->name, $logData);

        return redirect()->route('admin_testimonial_index')->with('success', 'Testimonial berhasil ditambahkan');
    }

    public function edit($id)
    {
        $testimonial = Testimonial::where('id', $id)->firstOrFail();
        return view('admin.testimonial.edit', compact('testimonial'));
    }

    public function edit_submit(Request $request, $id)
    {

        $testimonial = Testimonial::where('id', $id)->firstOrFail();

        $request->validate([
            'name' =>'required',
            'designation' =>'required',
            'comment' =>'required',
        ]);

         // Simpan data lama
         $tess = Testimonial::findOrFail($id);
         $oldData = $tess->getAttributes();

        if($request->hasFile('photo')){
            $request->validate([
                'photo' =>'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            ]);

            unlink(public_path('uploads/').$testimonial->photo);

            $final_name = 'testimonial_'.time().'.'.$request->photo->extension();
            \App\Support\ImageOptimizer::optimize($request->photo->move(public_path('uploads/'), $final_name));
            $testimonial->photo = $final_name;
        }

        $testimonial->name = $request->name;
        $testimonial->designation = $request->designation;
        $testimonial->comment = $request->comment;
        $testimonial->update();

        // Simpan data baru
        $newData = $testimonial->getAttributes();

        // Format Log
        $logData = [
            'attributes' => $newData,
            'old' => $oldData,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('updated', 'App\Models\TeamMember', $testimonial->id, 'Admin ' .Auth::guard('admin')->user()->name. ' Mengedit Testimonial ' .$testimonial->name, $logData);

        return redirect()->route('admin_testimonial_index')->with('success', 'Testimonial berhasil di perbarui');
    }

    public function delete($id)
    {
        $testimonial = Testimonial::where('id', $id)->firstOrFail();
        File::move(public_path('uploads/'.$testimonial->photo), public_path('trash/'.$testimonial->photo));
        $testimonial->delete();

        // Ambil data lama
        $oldData = $testimonial->getAttributes();

        // Format Log
        $logData = [
            'attributes' => 'Null',
            'old' => $oldData,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('deleted', 'App\Models\Testimonial', $testimonial->id, 'Admin ' .Auth::guard('admin')->user()->name. ' Menghapus Testimonial ' .$testimonial->name, $logData);

        return redirect()->route('admin_testimonial_index')->with('success', 'Testimonial berhasil di hapus');
    }
}
