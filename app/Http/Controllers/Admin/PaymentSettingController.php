<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentSetting;
use App\Services\Payment\AuditLogger;
use App\Services\Payment\MidtransClient;
use App\Services\Payment\MidtransConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class PaymentSettingController extends Controller
{
    public function edit(MidtransConfig $config): View
    {
        $serverKey = $config->serverKey();

        return view('admin.payments.settings', [
            'merchantId' => $config->merchantId(),
            'clientKey' => $config->clientKey(),
            'serverKeyMasked' => $serverKey ? str($serverKey)->substr(0, 12)->append('••••••••••') : null,
            'isProduction' => $config->isProduction(),
            'isConfigured' => $config->isConfigured(),
            'webhookUrl' => route('midtrans.notification'),
        ]);
    }

    public function update(Request $request, MidtransConfig $config, AuditLogger $audit): RedirectResponse
    {
        $isProduction = $request->boolean('is_production');

        $data = $request->validate([
            'merchant_id' => ['nullable', 'string', 'max:50'],
            'client_key' => ['required', 'string', 'max:120', 'regex:/^(SB-)?Mid-client-/'],
            'server_key' => [
                Rule::requiredIf(blank($config->serverKey())),
                'nullable', 'string', 'max:120', 'regex:/^(SB-)?Mid-server-/',
            ],
        ], [
            'client_key.regex' => 'Client Key Midtrans harus diawali "Mid-client-" (produksi) atau "SB-Mid-client-" (sandbox).',
            'server_key.regex' => 'Server Key Midtrans harus diawali "Mid-server-" (produksi) atau "SB-Mid-server-" (sandbox).',
        ]);

        $serverKey = $data['server_key'] ?: $config->serverKey();

        $keysAreSandbox = str_starts_with($data['client_key'], 'SB-') && str_starts_with((string) $serverKey, 'SB-');
        $keysAreProduction = ! str_starts_with($data['client_key'], 'SB-') && ! str_starts_with((string) $serverKey, 'SB-');

        if ($isProduction && ! $keysAreProduction) {
            return back()->withInput()->withErrors(['client_key' => 'Mode Production aktif, tetapi key yang dimasukkan adalah key Sandbox.']);
        }

        if (! $isProduction && ! $keysAreSandbox) {
            return back()->withInput()->withErrors(['client_key' => 'Mode Sandbox aktif, tetapi key yang dimasukkan adalah key Production.']);
        }

        $before = [
            'merchant_id' => $config->merchantId(),
            'client_key' => $config->clientKey(),
            'is_production' => $config->isProduction(),
            'server_key_set' => filled($config->serverKey()),
        ];

        PaymentSetting::write('midtrans_merchant_id', $data['merchant_id'] ?? null);
        PaymentSetting::write('midtrans_client_key', $data['client_key']);
        PaymentSetting::write('midtrans_is_production', $isProduction ? '1' : '0');

        if (filled($data['server_key'] ?? null)) {
            PaymentSetting::write('midtrans_server_key', $data['server_key'], isSecret: true);
        }

        // Server Key tidak pernah dicatat ke audit log.
        $audit->log($request->user(), 'payment_settings.updated', null, $before, [
            'merchant_id' => $data['merchant_id'] ?? null,
            'client_key' => $data['client_key'],
            'is_production' => $isProduction,
            'server_key_set' => true,
            'server_key_changed' => filled($data['server_key'] ?? null),
        ]);

        return redirect()->route('admin.payments.settings')->with('success', 'Konfigurasi Midtrans berhasil disimpan.');
    }

    /**
     * Uji kredensial: Status API order fiktif. 404 = kredensial valid, 401 = key salah.
     */
    public function test(MidtransClient $midtrans, MidtransConfig $config): RedirectResponse
    {
        if (! $config->isConfigured()) {
            return back()->with('error', 'Isi Client Key dan Server Key terlebih dahulu.');
        }

        try {
            $response = $midtrans->status('SEFRAME-CONNECTION-TEST');
        } catch (Throwable $e) {
            return back()->with('error', 'Tidak bisa terhubung ke Midtrans: '.$e->getMessage());
        }

        return match (true) {
            in_array($response['http_status'], [200, 404], true) => back()->with('success', 'Koneksi Midtrans berhasil. Kredensial valid ('.($config->isProduction() ? 'Production' : 'Sandbox').').'),
            $response['http_status'] === 401 => back()->with('error', 'Midtrans menolak kredensial (401). Periksa Server Key dan mode Sandbox/Production.'),
            default => back()->with('error', 'Respons Midtrans tidak terduga: HTTP '.$response['http_status']),
        };
    }
}
