<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Support\AdminActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminReviewController extends Controller
{
    public function index(Request $request)
    {
        $trashCount = Review::onlyTrashed()->count();
        $pendingCount = Review::where('status', Review::PENDING)->count();

        $reviews = Review::with(['user', 'package'])
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->orderByRaw("status = ? desc", [Review::PENDING]) // yang menunggu moderasi tampil paling atas
            ->latest()
            ->get();

        return view('admin.review.index', compact('reviews', 'trashCount', 'pendingCount'));
    }

    public function approve($id)
    {
        $review = Review::findOrFail($id);
        if ($review->status === Review::APPROVED) {
            return back()->with('error', 'Ulasan ini sudah disetujui.');
        }

        $review->status = Review::APPROVED;
        $review->save();
        $review->applyToPackage(+1);

        AdminActivity::log('updated', Review::class, $review->id, 'Admin ' . Auth::guard('admin')->user()->name . ' Menyetujui ulasan #' . $review->id, null);

        return back()->with('success', 'Ulasan disetujui dan tampil di halaman paket.');
    }

    public function reply(Request $request, $id)
    {
        $request->validate([
            'admin_reply' => ['nullable', 'string', 'max:2000'],
        ]);

        $review = Review::findOrFail($id);
        $review->admin_reply = $request->filled('admin_reply') ? $request->admin_reply : null;
        $review->replied_at = $review->admin_reply ? now() : null;
        $review->save();

        AdminActivity::log('updated', Review::class, $review->id, 'Admin ' . Auth::guard('admin')->user()->name . ' Membalas ulasan #' . $review->id, null);

        return back()->with('success', $review->admin_reply ? 'Balasan tersimpan.' : 'Balasan dihapus.');
    }

    public function delete($id)
    {
        $review = Review::findOrFail($id);
        $oldData = $review->getAttributes();

        $review->delete();
        $review->applyToPackage(-1);

        AdminActivity::log('deleted', Review::class, $id, 'Admin ' . Auth::guard('admin')->user()->name . ' Menghapus Review ' . $review->comment, [
            'attributes' => 'Null',
            'old' => $oldData,
        ]);

        return redirect()->back()->with('success', 'Review berhasil di hapus');
    }
}
