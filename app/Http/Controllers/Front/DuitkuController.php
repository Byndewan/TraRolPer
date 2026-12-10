<?php

namespace App\Http\Controllers\Front;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Models\BookingPayment;
use App\Services\BookingService;
use App\Services\Payments\DuitkuClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class DuitkuController extends Controller
{
    /**
     * Callback server-to-server dari Duitku (POST form). Tidak memakai sesi/CSRF;
     * keasliannya dijamin signature md5(merchantCode + amount + merchantOrderId + apiKey).
     */
    public function callback(Request $request, DuitkuClient $duitku, BookingService $bookings)
    {
        $data = $request->only(['merchantCode', 'amount', 'merchantOrderId', 'productDetail', 'additionalParam',
            'paymentCode', 'resultCode', 'merchantUserId', 'reference', 'signature']);

        if (!$duitku->isValidCallback($data)) {
            Log::warning('Duitku callback ditolak: signature tidak valid', [
                'merchantOrderId' => $data['merchantOrderId'] ?? null,
                'ip' => $request->ip(),
            ]);

            return response('Invalid signature', 403);
        }

        try {
            $result = $bookings->handleDuitkuCallback($data);
        } catch (BookingException $e) {
            return response($e->getMessage(), 400);
        }

        Log::info('Duitku callback diproses', ['merchantOrderId' => $data['merchantOrderId'], 'result' => $result]);

        return response('OK', 200);
    }

    /** Pelanggan kembali dari halaman pembayaran Duitku. */
    public function return(Request $request, BookingService $bookings)
    {
        $code = (string) $request->query('merchantOrderId', '');
        $payment = BookingPayment::with('booking')
            ->where('code', $code)
            ->where('method', 'Duitku')
            ->first();

        if (!$payment || (int) $payment->booking?->user_id !== (int) Auth::guard('web')->id()) {
            return redirect()->route('user_booking')->with('error', __('Transaksi pembayaran tidak ditemukan.'));
        }

        try {
            $result = $bookings->verifyDuitkuPayment($payment);
        } catch (\Throwable $e) {
            Log::error('Cek status Duitku gagal', ['code' => $code, 'error' => $e->getMessage()]);

            return redirect()->route('user_booking')->with('error', __('Status pembayaran belum bisa dicek. Jika saldo Anda sudah terpotong, status akan diperbarui otomatis dalam beberapa menit.'));
        }

        return match ($result) {
            'paid', 'already' => redirect()->route('user_booking')->with('success', $payment->booking->fresh()->isPartial()
                ? __('DP berhasil dibayar. Kursi Anda sudah aman; jangan lupa lunasi sebelum batas waktunya.')
                : __('Pembayaran berhasil! E-ticket sudah dikirim ke email Anda.')),
            'partial' => redirect()->route('user_booking')->with('success', __('DP berhasil dibayar. Kursi Anda sudah aman; jangan lupa lunasi sebelum batas waktunya.')),
            'pending' => redirect()->route('user_booking')->with('info', __('Pembayaran Anda sedang diproses. Status booking akan diperbarui otomatis setelah pembayaran dikonfirmasi.')),
            'late' => redirect()->route('user_booking')->with('error', __('Pembayaran diterima, tetapi booking sudah kedaluwarsa. Dana akan dikembalikan oleh admin.')),
            'duplicate' => redirect()->route('user_booking')->with('info', __('Booking ini sudah lunas. Admin akan menghubungi Anda terkait pembayaran ganda.')),
            default => redirect()->route('user_booking')->with('error', __('Pembayaran belum selesai atau dibatalkan. Anda masih bisa membayar sebelum batas waktunya habis.')),
        };
    }
}
