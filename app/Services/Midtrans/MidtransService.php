<?php

namespace App\Services\Midtrans;

use App\Exceptions\MidtransApiException;
use Illuminate\Support\Facades\Http;

class MidtransService
{
    private function baseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    private function coreBaseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    public function serverKey(): string
    {
        return (string) config('services.midtrans.server_key');
    }

    /**
     * @param  array<string, mixed>  $customer
     * @param  array<string, mixed>  $options  payload tambahan (mis. finish_redirect_url)
     * @return array<string, mixed>
     */
    public function createSnapTransaction(
        string $orderId,
        int $grossAmount,
        array $customer,
        string $itemName,
        array $options = [],
    ): array {
        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => [
                ['id' => $orderId, 'price' => $grossAmount, 'quantity' => 1, 'name' => $itemName],
            ],
            'customer_details' => $customer,
        ];

        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->post($this->baseUrl().'/snap/v1/transactions', array_merge($payload, $options));

        $response->throw();

        return $response->json();
    }

    /**
     * @return array<string, mixed>
     *
     * @throws MidtransApiException
     */
    public function getStatus(string $orderId): array
    {
        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->get($this->coreBaseUrl().'/v2/'.urlencode($orderId).'/status');

        $response->throw();

        $payload = $response->json() ?? [];
        $code = (string) ($payload['status_code'] ?? '');

        // Midtrans membalas HTTP 200 dengan body {"status_code":"404"} saat transaksi
        // tak dikenal; tanpa cek ini pembayaran terkunci pending diam-diam.
        if ($code === '404') {
            throw new MidtransApiException(
                "Transaksi {$orderId} tidak ditemukan di Midtrans.",
                404,
                $payload,
            );
        }

        return $payload;
    }
}
