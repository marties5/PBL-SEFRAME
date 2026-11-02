<?php

namespace App\Services\Session;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class IpLocationService
{
    /**
     * Dapatkan detail lokasi dari sebuah IP address.
     *
     * @return array{
     *     city: ?string,
     *     country_code: ?string,
     *     country: ?string,
     *     short: string,
     *     full: string
     * }
     */
    public function resolve(?string $ip): array
    {
        $fallback = [
            'city' => null,
            'country_code' => null,
            'country' => null,
            'short' => '-',
            'full' => '-',
        ];

        if (empty($ip)) {
            return $fallback;
        }

        // Cek IP lokal / internal
        if ($this->isLocalOrReservedIp($ip)) {
            return [
                'city' => 'Localhost',
                'country_code' => 'LOCAL',
                'country' => 'Local Network',
                'short' => 'Lokal',
                'full' => 'Jaringan Lokal / Internal',
            ];
        }

        // Cache hasil geolocation selama 7 hari berdasarkan IP
        return Cache::remember("ip_geo_{$ip}", 60 * 60 * 24 * 7, function () use ($ip, $fallback) {
            try {
                // Menggunakan ip-api.com (free, tanpa API key untuk query terbatas) dengan timeout singkat
                $response = Http::timeout(2)
                    ->get("http://ip-api.com/json/{$ip}?fields=status,city,country,countryCode");

                if ($response->successful()) {
                    $data = $response->json();
                    if (($data['status'] ?? '') === 'success') {
                        $city = $data['city'] ?? null;
                        $country = $data['country'] ?? null;
                        $countryCode = $data['countryCode'] ?? null;

                        $short = $city && $countryCode ? "{$city}, {$countryCode}" : ($city ?? $country ?? '-');
                        $full = $city && $country ? "{$city}, {$country}" : ($city ?? $country ?? '-');

                        return [
                            'city' => $city,
                            'country_code' => $countryCode,
                            'country' => $country,
                            'short' => $short,
                            'full' => $full,
                        ];
                    }
                }
            } catch (Throwable) {
                // Abaikan exception dan gunakan fallback agar tidak memutus query utama
            }

            return $fallback;
        });
    }

    /**
     * Dapatkan string lokasi singkat (misal: "Malang, ID").
     */
    public function getShortLocation(?string $ip): string
    {
        return $this->resolve($ip)['short'];
    }

    /**
     * Dapatkan string lokasi lengkap (misal: "Malang, Indonesia").
     */
    public function getFullLocation(?string $ip): string
    {
        return $this->resolve($ip)['full'];
    }

    /**
     * Periksa apakah IP merupakan alamat lokal / privat.
     */
    protected function isLocalOrReservedIp(string $ip): bool
    {
        if (in_array($ip, ['127.0.0.1', '::1', 'localhost'], true)) {
            return true;
        }

        return ! filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
    }
}
