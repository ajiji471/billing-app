<?php

namespace Tests\Unit;

use App\Exceptions\MidtransApiException;
use App\Services\Midtrans\MidtransService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => 'SB-Mid-test-key']);
        config(['services.midtrans.is_production' => false]);
    }

    public function test_server_key_berasal_dari_config(): void
    {
        $this->assertSame('SB-Mid-test-key', (new MidtransService)->serverKey());
    }

    public function test_get_status_memanggil_api_core_sandbox_dengan_auth_server_key(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'transaction_status' => 'settlement',
                'status_code' => '200',
                'gross_amount' => '155500.00',
            ], 200),
        ]);

        $status = (new MidtransService)->getStatus('MT-INV-2026-12-001-1');

        $this->assertSame('settlement', $status['transaction_status']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.sandbox.midtrans.com/v2/MT-INV-2026-12-001-1/status'
                && $request->method() === 'GET'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-test-key:'));
        });
    }

    public function test_create_snap_memanggil_snap_sandbox_dengan_payload_lengkap(): void
    {
        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response([
                'token' => 'token-abc123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/token-abc123',
            ], 201),
        ]);

        $service = new MidtransService;
        $result = $service->createSnapTransaction(
            'MT-INV-2026-12-001-1',
            155500,
            ['first_name' => 'Andi', 'phone' => '6281234567890'],
            'Langganan WiFi Desember 2026',
            ['finish_redirect_url' => 'https://billing.local:8000/bayar/1'],
        );

        $this->assertSame('token-abc123', $result['token']);
        $this->assertSame('https://app.sandbox.midtrans.com/snap/v2/vtweb/token-abc123', $result['redirect_url']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->method() === 'POST'
                && $request['transaction_details'] === [
                    'order_id' => 'MT-INV-2026-12-001-1',
                    'gross_amount' => 155500,
                ]
                && $request['item_details'][0]['name'] === 'Langganan WiFi Desember 2026'
                && $request['customer_details']['phone'] === '6281234567890'
                && $request['finish_redirect_url'] === 'https://billing.local:8000/bayar/1'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-test-key:'));
        });
    }

    public function test_mode_produksi_beralih_ke_host_live(): void
    {
        config(['services.midtrans.is_production' => true]);

        Http::fake([
            'api.midtrans.com/*' => Http::response(['transaction_status' => 'capture'], 200),
            'app.midtrans.com/*' => Http::response([
                'token' => 'live-token',
                'redirect_url' => 'https://app.midtrans.com/snap/v2/vtweb/live-token',
            ], 201),
        ]);

        $service = new MidtransService;

        $this->assertSame('capture', $service->getStatus('MT-INV-2026-12-001-1')['transaction_status']);
        $this->assertSame('live-token', $service->createSnapTransaction('MT-INV-2026-12-001-1', 1000, ['first_name' => 'Andi'], 'Paket')['token']);
    }

    public function test_get_status_melempar_saat_server_mengembalikan_error(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response('server error', 500),
        ]);

        $this->expectException(RequestException::class);

        (new MidtransService)->getStatus('MT-INV-2026-12-001-1');
    }

    public function test_get_status_melempar_saat_transaksi_tidak_ada_di_midtrans(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'status_code' => '404',
                'status_message' => "Transaction doesn't exist.",
            ], 200),
        ]);

        $this->expectException(MidtransApiException::class);
        $this->expectExceptionMessage('tidak ditemukan');

        (new MidtransService)->getStatus('MT-INV-2026-12-001-999');
    }

    public function test_get_status_tidak_melempar_saat_transaksi_expired_407(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'status_code' => '407',
                'status_message' => 'Transaction has been expired.',
                'transaction_status' => 'expire',
            ], 200),
        ]);

        $status = (new MidtransService)->getStatus('MT-INV-2026-12-001-1');

        $this->assertSame('expire', $status['transaction_status']);
        $this->assertSame('407', $status['status_code']);
    }
}
