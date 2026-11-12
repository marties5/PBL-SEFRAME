<?php

namespace App\Services\Payment;

use App\Models\PaymentSetting;

/**
 * Sumber konfigurasi Midtrans: tabel payment_settings (terenkripsi) lalu fallback ke .env.
 */
class MidtransConfig
{
    public function serverKey(): ?string
    {
        return PaymentSetting::read('midtrans_server_key', config('payments.midtrans.server_key'));
    }

    public function clientKey(): ?string
    {
        return PaymentSetting::read('midtrans_client_key', config('payments.midtrans.client_key'));
    }

    public function merchantId(): ?string
    {
        return PaymentSetting::read('midtrans_merchant_id', config('payments.midtrans.merchant_id'));
    }

    public function isProduction(): bool
    {
        $stored = PaymentSetting::read('midtrans_is_production');

        return $stored !== null ? $stored === '1' : (bool) config('payments.midtrans.is_production');
    }

    public function isConfigured(): bool
    {
        return filled($this->serverKey()) && filled($this->clientKey());
    }

    public function snapBaseUrl(): string
    {
        return $this->isProduction() ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
    }

    public function apiBaseUrl(): string
    {
        return $this->isProduction() ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }

    public function snapJsUrl(): string
    {
        return $this->snapBaseUrl().'/snap/snap.js';
    }
}
