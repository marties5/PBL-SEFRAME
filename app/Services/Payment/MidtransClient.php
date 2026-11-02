<?php

namespace App\Services\Payment;

use App\Models\Topup;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransClient
{
    public function __construct(private MidtransConfig $config) {}

    private function http(string $baseUrl): PendingRequest
    {
        $serverKey = $this->config->serverKey();

        if (blank($serverKey)) {
            throw new RuntimeException('Midtrans Server Key belum dikonfigurasi.');
        }

        return Http::baseUrl($baseUrl)
            ->withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    /**
     * Buat transaksi Snap. gross_amount diambil dari data topup di database (bukan dari klien).
     *
     * @return array{token: string, redirect_url?: string}
     */
    public function createSnapTransaction(Topup $topup, User $user): array
    {
        $response = $this->http($this->config->snapBaseUrl())->post('/snap/v1/transactions', [
            'transaction_details' => [
                'order_id' => $topup->order_id,
                'gross_amount' => $topup->amount,
            ],
            'item_details' => [[
                'id' => 'TOKEN-TOPUP',
                'price' => $topup->amount,
                'quantity' => 1,
                'name' => "Top Up {$topup->total_tokens} Token SEFRAME",
            ]],
            'customer_details' => [
                'first_name' => mb_substr($user->name, 0, 50),
                'email' => $user->email,
            ],
            'expiry' => [
                'unit' => 'minutes',
                'duration' => (int) config('payments.snap_expiry_minutes', 60),
            ],
        ]);

        if ($response->failed() || blank($response->json('token'))) {
            throw new RuntimeException('Midtrans Snap gagal: '.($response->json('error_messages.0') ?? $response->status()));
        }

        return $response->json();
    }

    /**
     * Status API: sumber kebenaran status pembayaran.
     *
     * @return array<string, mixed>
     */
    public function status(string $orderId): array
    {
        $response = $this->http($this->config->apiBaseUrl())->get('/v2/'.rawurlencode($orderId).'/status');

        return [
            'http_status' => $response->status(),
            'body' => $response->json() ?? [],
        ];
    }

    /**
     * Verifikasi signature notifikasi: SHA512(order_id + status_code + gross_amount + ServerKey), constant-time.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifySignature(array $payload): bool
    {
        $serverKey = $this->config->serverKey();

        if (blank($serverKey) || ! isset($payload['order_id'], $payload['status_code'], $payload['gross_amount'], $payload['signature_key'])) {
            return false;
        }

        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey);

        return hash_equals($expected, (string) $payload['signature_key']);
    }
}
