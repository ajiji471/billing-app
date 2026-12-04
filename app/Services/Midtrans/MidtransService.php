<?php

namespace App\Services\Midtrans;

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
     */
    public function getStatus(string $orderId): array
    {
        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->get($this->coreBaseUrl().'/v2/'.urlencode($orderId).'/status');

        $response->throw();

        return $response->json();
    }

    public function verifySignature(string $orderId, string $statusCode, string $grossAmount, string $signature): bool
    {
        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$this->serverKey());

        return hash_equals($expected, $signature);
    }
}
