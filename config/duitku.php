<?php

/*
| Duitku POP (halaman pembayaran Duitku: VA, QRIS, e-wallet, retail).
| Endpoint & rumus signature mengikuti library resmi github.com/duitkupg/duitku-php.
| Callback URL yang didaftarkan di dashboard Duitku: {APP_URL}/payment/duitku/callback
*/

$sandbox = filter_var(env('DUITKU_SANDBOX', true), FILTER_VALIDATE_BOOL);

return [
    'merchant_code' => env('DUITKU_MERCHANT_CODE'),
    'api_key' => env('DUITKU_API_KEY'),
    'sandbox' => $sandbox,

    // Bisa ditimpa lewat .env bila Duitku mengubah host
    'base_url' => rtrim(env('DUITKU_BASE_URL', $sandbox ? 'https://api-sandbox.duitku.com' : 'https://api-prod.duitku.com'), '/'),

    // Batas waktu tautan pembayaran (menit) untuk tagihan tanpa batas waktu booking, mis. pelunasan DP
    'default_expiry_minutes' => (int) env('DUITKU_EXPIRY_MINUTES', 1440),

    'timeout' => 20,
];
