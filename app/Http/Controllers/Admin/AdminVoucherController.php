<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Support\AdminActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AdminVoucherController extends Controller
{
    public function index()
    {
        $vouchers = Voucher::withCount('bookings')->orderByDesc('id')->get();

        return view('admin.voucher.index', compact('vouchers'));
    }

    public function create()
    {
        return view('admin.voucher.form', ['voucher' => new Voucher(['type' => 'percent', 'is_active' => true])]);
    }

    public function create_submit(Request $request)
    {
        $voucher = Voucher::create($this->validated($request));
        $this->log('created', $voucher, 'Menambahkan voucher ');

        return redirect()->route('admin_voucher_index')->with('success', 'Voucher berhasil ditambahkan');
    }

    public function edit($id)
    {
        $voucher = Voucher::findOrFail($id);

        return view('admin.voucher.form', compact('voucher'));
    }

    public function edit_submit(Request $request, $id)
    {
        $voucher = Voucher::findOrFail($id);
        $voucher->update($this->validated($request, $voucher));
        $this->log('updated', $voucher, 'Mengedit voucher ');

        return redirect()->route('admin_voucher_index')->with('success', 'Voucher berhasil diperbarui');
    }

    public function delete($id)
    {
        $voucher = Voucher::findOrFail($id);
        if ($voucher->bookings()->exists()) {
            // voucher yang sudah dipakai tetap disimpan untuk riwayat booking
            $voucher->update(['is_active' => false]);
            $this->log('updated', $voucher, 'Menonaktifkan voucher ');

            return redirect()->back()->with('success', 'Voucher sudah pernah dipakai, jadi dinonaktifkan (bukan dihapus).');
        }

        $voucher->delete();
        $this->log('deleted', $voucher, 'Menghapus voucher ');

        return redirect()->back()->with('success', 'Voucher berhasil dihapus');
    }

    private function validated(Request $request, ?Voucher $voucher = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->code))]);

        $data = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:50', Rule::unique('vouchers', 'code')->ignore($voucher?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:1', $request->type === 'percent' ? 'max:100' : 'max:1000000000'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'min_purchase' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
        ], [
            'code.alpha_dash' => 'Kode voucher hanya boleh huruf, angka, - dan _.',
            'value.max' => 'Diskon persen maksimal 100.',
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function log(string $event, Voucher $voucher, string $action): void
    {
        AdminActivity::log($event, Voucher::class, $voucher->id,
            'Admin ' . Auth::guard('admin')->user()->name . ' ' . $action . $voucher->code,
            ['attributes' => $voucher->getAttributes()]);
    }
}
