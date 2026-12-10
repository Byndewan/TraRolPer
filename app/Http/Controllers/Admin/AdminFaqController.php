<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\Faq;
class AdminFaqController extends Controller
{
    public function index()
    {
        $trashCount = Faq::onlyTrashed()->count();

        $faqs = Faq::get();
        return view('admin.faq.index', compact('faqs','trashCount'));
    }

    public function create()
    {
        return view('admin.faq.create');
    }

    public function create_submit(Request $request)
    {
        $request->validate([
            'question' => 'required',
            'answer' =>'required',
        ]);

        $faq = new Faq();
        $faq->question = $request->question;
        $faq->answer = $request->answer;
        $faq->save();

        // Ambil data baru
        $newData = $faq->getAttributes();

        // Format log
        $logData = [
            'attributes' => $newData,
            'old' => 'Null' ,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('created', 'App\Models\Faq', $faq->id, 'Admin ' .Auth::guard('admin')->user()->name. ' Menambahkan Faq ' .$faq->name, $logData);

        return redirect()->route('admin_faq_index')->with('success', 'Faq berhasil ditambahkan');
    }

    public function edit($id)
    {
        $faq = Faq::where('id', $id)->firstOrFail();
        return view('admin.faq.edit', compact('faq'));
    }

    public function edit_submit(Request $request, $id)
    {

        $faq = Faq::where('id', $id)->firstOrFail();

        $request->validate([
            'question' => 'required',
            'answer' =>'required',
        ]);

        // Simpan data baru
        $faqs = Faq::findOrFail($id);
        $oldData = $faqs->getAttributes();

        $faq->question = $request->question;
        $faq->answer = $request->answer;
        $faq->update();

        // Ambil data baru
        $newData = $faq->getAttributes();

        // Format log
        $logData = [
            'attributes' => $newData,
            'old' => $oldData,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('updated', 'App\Models\Faq', $faq->id, 'Admin ' .Auth::guard('admin')->user()->name. ' Mengedit Faq ' .$faq->name, $logData);

        return redirect()->route('admin_faq_index')->with('success', 'Faq berhasil di perbarui');
    }

    public function delete($id)
    {
        $faq = Faq::where('id', $id)->firstOrFail();
        $faq->delete();

        // Format log
        $logData = [
            'attributes' => 'Null',
            'old' => $faq->getAttributes(),
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('deleted', 'App\Models\Faq', $faq->id, 'Admin ' .Auth::guard('admin')->user()->name. ' Menghapus Faq ' .$faq->name, $logData);

        return redirect()->route('admin_faq_index')->with('success', 'Faq berhasil di hapus');
    }
}
