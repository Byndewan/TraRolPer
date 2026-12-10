<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect()
    {
        if (!config('services.google.client_id')) {
            return redirect()->route('login')->with('error', __('Login dengan Google belum dikonfigurasi.'));
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            Log::warning('Login Google gagal', ['error' => $e->getMessage()]);

            return redirect()->route('login')->with('error', __('Login dengan Google gagal. Silakan coba lagi.'));
        }

        if (!$googleUser->getEmail()) {
            return redirect()->route('login')->with('error', __('Akun Google Anda tidak memiliki email.'));
        }

        $user = User::where('google_id', $googleUser->getId())->first()
            ?? User::where('email', $googleUser->getEmail())->first();

        if ($user && (string) $user->status === '2') {
            return redirect()->route('login')->with('error', __('Akun Anda sedang ditangguhkan. Hubungi admin.'));
        }

        if (!$user) {
            $user = new User();
            $user->name = $googleUser->getName() ?: Str::before($googleUser->getEmail(), '@');
            $user->email = $googleUser->getEmail();
            $user->password = bcrypt(Str::random(40)); // akun Google tidak memakai password lokal
        }

        // Email dari Google sudah terverifikasi, jadi akun langsung aktif
        $user->google_id = $googleUser->getId();
        $user->status = 1;
        $user->token = null;
        $user->save();

        Auth::guard('web')->login($user, true);
        request()->session()->regenerate();
        activity()->causedBy($user)->event('login')->log('User ' . $user->name . ' Melakukan login dengan Google');

        return redirect()->intended(route('user_dashboard'))->with('success', __('Berhasil masuk.'));
    }
}
