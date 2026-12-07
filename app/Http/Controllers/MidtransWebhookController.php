<?php

namespace App\Http\Controllers;

use App\Exceptions\MidtransApiException;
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

        $payment = Payment::query()->where('midtrans_order_id', $orderId)->first();

        if (! $payment) {
            return response()->json(['error' => 'unknown order'], 404);
        }

        try {
            $status = $midtrans->getStatus($orderId);
        } catch (MidtransApiException) {
            return response()->json(['status' => 'ok']);
        }

        $transactionStatus = (string) ($status['transaction_status'] ?? '');

        $payments->handleStatus($payment, $transactionStatus, json_encode($status));

        return response()->json(['status' => 'ok']);
    }
}
