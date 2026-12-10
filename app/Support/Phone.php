<?php

namespace App\Support;

class Phone
{
    /**
     * Normalisasi nomor HP Indonesia ke format internasional tanpa "+" (mis. 6289512345678),
     * sesuai yang dibutuhkan link wa.me. Mengembalikan null bila nomor tidak valid.
     */
    public static function toWhatsapp(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return strlen($digits) >= 9 && strlen($digits) <= 15 ? $digits : null;
    }

    /** Link wa.me lengkap dengan pesan, atau null bila nomor tidak valid. */
    public static function whatsappLink(?string $phone, string $message = ''): ?string
    {
        $number = self::toWhatsapp($phone);

        return $number ? 'https://wa.me/' . $number . ($message !== '' ? '?text=' . rawurlencode($message) : '') : null;
    }
}
