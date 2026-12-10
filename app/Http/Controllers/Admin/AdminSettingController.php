<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\Setting;

class AdminSettingController extends Controller
{
    Public function index()
    {
        $setting = Setting::where('id', 1)->first();
        return view('admin.setting.index', compact('setting'));
    }

    Public function update(Request $request)
    {
        $obj = Setting::where('id', 1)->first();

        // Simpan data lama
        $settings = Setting::findOrFail(1);
        $oldData = $settings->getAttributes();

        if($request->hasFile('logo'))
        {
            $request->validate([
                'logo' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            ]);

            if($obj->logo != '')
            {
                unlink(public_path('uploads/').$obj->logo);
            }

            $final_name = 'logo_'.time().'.'.$request->logo->extension();
            \App\Support\ImageOptimizer::optimize($request->logo->move(public_path('uploads'), $final_name));
            $obj->logo = $final_name;
        }

        if($request->hasFile('favicon'))
        {
            $request->validate([
                'favicon' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            ]);

            if($obj->favicon != '')
            {
                unlink(public_path('uploads/').$obj->favicon);
            }

            $final_name1 = 'favicon_'.time().'.'.$request->favicon->extension();
            \App\Support\ImageOptimizer::optimize($request->favicon->move(public_path('uploads'), $final_name1));
            $obj->favicon = $final_name1;
        }

        if($request->hasFile('banner'))
        {
            $request->validate([
                'banner' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            ]);

            if($obj->banner != '')
            {
                unlink(public_path('uploads/').$obj->banner);
            }

            $final_name2 = 'banner_'.time().'.'.$request->banner->extension();
            \App\Support\ImageOptimizer::optimize($request->banner->move(public_path('uploads'), $final_name2));
            $obj->banner = $final_name2;
        }

        $request->validate([
            'cancellation_days' => ['required', 'integer', 'min:0', 'max:365'],
            'payment_expiry_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'dp_percent' => ['required', 'integer', 'min:0', 'max:90'],
            'balance_due_days' => ['required', 'integer', 'min:0', 'max:365'],
        ]);
        $obj->cancellation_days = (int) $request->cancellation_days;
        $obj->payment_expiry_hours = (int) $request->payment_expiry_hours;
        $obj->dp_percent = (int) $request->dp_percent;
        $obj->balance_due_days = (int) $request->balance_due_days;

        $obj->top_bar_phone = $request->top_bar_phone;
        $obj->top_bar_email = $request->top_bar_email;
        $obj->footer_address = $request->footer_address;
        $obj->footer_phone = $request->footer_phone;
        $obj->footer_email = $request->footer_email;
        $obj->facebook = $request->facebook;
        $obj->twitter = $request->twitter;
        $obj->youtube = $request->youtube;
        $obj->linkedin = $request->linkedin;
        $obj->instagram = $request->instagram;
        $obj->copyright = $request->copyright;
        $obj->save();

        // Ambil data baru
        $newData = $obj->getAttributes();

        // Format log
        $logData = [
            'attributes' => $newData,
            'old' => $oldData,
        ];

        // Simpan log menggunakan insert
        AdminActivity::log('updated', 'App\Models\Setting', 1, 'Admin ' .Auth::guard('admin')->user()->name. ' Mengedit Setting.', $logData);

        return redirect()->back()->with('success', 'Setting berhasil di perbarui');
    }
}
