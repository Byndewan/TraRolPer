<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien Duitku POP.
 *
 * - createInvoice: POST {base}/api/merchant/createInvoice, header x-duitku-signature = sha256(merchantCode + timestamp(ms) + apiKey)
 * - transactionStatus: POST {base}/api/merchant/transactionStatus, signature = md5(merchantCode + merchantOrderId + apiKey)
 * - callback: signature = md5(merchantCode + amount + merchantOrderId + apiKey)
 */
class DuitkuClient
{
    public function isConfigured(): bool
    {
        return filled(config('duitku.merchant_code')) && filled(config('duitku.api_key'));
    }

    /**
     * @return array{reference:string, paymentUrl:string} plus field lain dari respons Duitku
     */
    public function createInvoice(array $payload): array
    {
        $this->ensureConfigured();

        $merchantCode = (string) config('duitku.merchant_code');
        $timestamp = (string) round(microtime(true) * 1000);

        $response = Http::timeout(config('duitku.timeout', 20))
            ->acceptJson()
            ->withHeaders([
                'x-duitku-signature' => hash('sha256', $merchantCode . $timestamp . config('duitku.api_key')),
                'x-duitku-timestamp' => $timestamp,
                'x-duitku-merchantcode' => $merchantCode,
            ])
            ->post(config('duitku.base_url') . '/api/merchant/createInvoice', $payload);

        $data = $response->json() ?? [];
        if ($response->failed() || empty($data['paymentUrl']) || empty($data['reference'])) {
            throw new RuntimeException('Duitku createInvoice gagal (HTTP ' . $response->status() . '): ' . mb_substr($response->body(), 0, 500));
        }

        return $data;
    }

    /**
     * Cek status transaksi. statusCode: "00" berhasil, "01" menunggu, lainnya gagal/kedaluwarsa.
     */
    public function transactionStatus(string $merchantOrderId): array
    {
        $this->ensureConfigured();

        $merchantCode = (string) config('duitku.merchant_code');

        $response = Http::timeout(config('duitku.timeout', 20))
            ->acceptJson()
            ->post(config('duitku.base_url') . '/api/merchant/transactionStatus', [
                'merchantCode' => $merchantCode,
                'merchantOrderId' => $merchantOrderId,
                'signature' => md5($merchantCode . $merchantOrderId . config('duitku.api_key')),
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Duitku transactionStatus gagal (HTTP ' . $response->status() . '): ' . mb_substr($response->body(), 0, 500));
        }

        return $response->json() ?? [];
    }

    /** Verifikasi callback: kode merchant cocok dan signature md5(merchantCode + amount + merchantOrderId + apiKey) valid. */
    public function isValidCallback(array $data): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }

        $merchantCode = (string) ($data['merchantCode'] ?? '');
        $signature = (string) ($data['signature'] ?? '');
        if ($signature === '' || !hash_equals((string) config('duitku.merchant_code'), $merchantCode)) {
            return false;
        }

        $expected = md5($merchantCode . ($data['amount'] ?? '') . ($data['merchantOrderId'] ?? '') . config('duitku.api_key'));

        return hash_equals($expected, strtolower($signature));
    }

    private function ensureConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Duitku belum dikonfigurasi (DUITKU_MERCHANT_CODE / DUITKU_API_KEY).');
        }
    }
}
