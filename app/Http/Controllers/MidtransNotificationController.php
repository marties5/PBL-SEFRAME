<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessPaymentNotification;
use App\Models\PaymentNotification;
use App\Services\Payment\MidtransClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, MidtransClient $midtrans): JsonResponse
    {
        $payload = $request->json()->all() ?: $request->all();

        if (! $midtrans->verifySignature($payload)) {
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $hash = hash('sha256', json_encode($payload));

        // Simpan raw payload; hash unik = dedup notifikasi identik.
        $notification = PaymentNotification::firstOrCreate(
            ['payload_hash' => $hash],
            ['order_id' => (string) $payload['order_id'], 'payload' => $payload]
        );

        if ($notification->processed_at === null) {
            ProcessPaymentNotification::dispatchAfterResponse($notification->id);
        }

        return response()->json(['message' => 'OK']);
    }
}
