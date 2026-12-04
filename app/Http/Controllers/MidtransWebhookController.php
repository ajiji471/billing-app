<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Billing\PaymentService;
use App\Services\Midtrans\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request, MidtransService $midtrans, PaymentService $payments): JsonResponse
    {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signature = (string) $request->input('signature_key', '');

        if (! $midtrans->verifySignature($orderId, $statusCode, $grossAmount, $signature)) {
            return response()->json(['error' => 'invalid signature'], 403);
        }

        $payment = Payment::query()->where('midtrans_order_id', $orderId)->first();

        if (! $payment) {
            return response()->json(['error' => 'unknown order'], 404);
        }

        if ((int) round((float) $grossAmount) !== $payment->amount + $payment->fee) {
            return response()->json(['error' => 'gross amount mismatch'], 400);
        }

        $payments->handleStatus($payment, (string) $request->input('transaction_status', ''), $request->getContent());

        return response()->json(['status' => 'ok']);
    }
}
