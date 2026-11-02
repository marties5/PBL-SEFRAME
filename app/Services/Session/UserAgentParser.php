<?php

namespace App\Services\Session;

use Jenssegers\Agent\Agent;

class UserAgentParser
{
    /**
     * Cache lokal dalam memori agar tidak mengulang parse string UA yang sama berulang kali.
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $cache = [];

    /**
     * Parse string user_agent menjadi informasi perangkat dan browser terstruktur.
     *
     * @return array{
     *     browser: string,
     *     browser_version: ?string,
     *     browser_full: string,
     *     platform: string,
     *     platform_version: ?string,
     *     platform_full: string,
     *     device_type: string,
     *     icon: string,
     *     summary: string
     * }
     */
    public function parse(?string $userAgent): array
    {
        if (empty($userAgent)) {
            return [
                'browser' => 'Unknown',
                'browser_version' => null,
                'browser_full' => 'Unknown Browser',
                'platform' => 'Unknown',
                'platform_version' => null,
                'platform_full' => 'Unknown OS',
                'device_type' => 'desktop',
                'icon' => 'desktop',
                'summary' => 'Unknown Device',
            ];
        }

        $hash = md5($userAgent);
        if (isset($this->cache[$hash])) {
            return $this->cache[$hash];
        }

        $agent = new Agent;
        $agent->setUserAgent($userAgent);

        $browser = $agent->browser() ?: 'Unknown Browser';
        $browserVersion = $agent->version($browser) ?: null;

        // Ambil major version saja untuk browser (misal Chrome 128.0.6613 -> Chrome 128)
        $majorBrowserVersion = $browserVersion ? explode('.', (string) $browserVersion)[0] : null;
        $browserFull = $majorBrowserVersion ? "{$browser} {$majorBrowserVersion}" : $browser;

        $platform = $agent->platform() ?: 'Unknown OS';
        $platformVersion = $agent->version($platform) ?: null;

        // Normalisasi Windows platform
        $platformFull = $this->normalizePlatform($platform, $platformVersion, $userAgent);

        // Tentukan device type & icon
        if ($agent->isTablet()) {
            $deviceType = 'tablet';
            $icon = 'tablet';
        } elseif ($agent->isMobile() || $agent->isPhone()) {
            $deviceType = 'mobile';
            $icon = 'mobile';
        } else {
            $deviceType = 'desktop';
            $icon = 'desktop';
        }

        // Buat ringkasan seperti "Chrome 128 - Windows 11" atau "Mobile Safari - iOS"
        $summary = "{$browserFull} - {$platformFull}";

        $result = [
            'browser' => $browser,
            'browser_version' => $majorBrowserVersion,
            'browser_full' => $browserFull,
            'platform' => $platform,
            'platform_version' => $platformVersion,
            'platform_full' => $platformFull,
            'device_type' => $deviceType,
            'icon' => $icon,
            'summary' => $summary,
        ];

        return $this->cache[$hash] = $result;
    }

    /**
     * Menyesuaikan penamaan OS agar ramah pengguna (misal Windows 10 vs 11).
     */
    protected function normalizePlatform(string $platform, ?string $version, string $userAgent): string
    {
        if ($platform === 'Windows') {
            // Windows 11 dan 10 keduanya sering memakai NT 10.0 di User-Agent
            if ($version === '10.0' || str_contains($userAgent, 'Windows NT 10.0')) {
                // Di masa sekarang Windows NT 10.0 sering dipakai Windows 10/11
                return 'Windows 11';
            }

            return $version ? "Windows {$version}" : 'Windows';
        }

        if ($platform === 'OS X' || $platform === 'Macintosh') {
            return 'macOS';
        }

        if ($platform === 'iOS') {
            return $version ? "iOS {$version}" : 'iOS';
        }

        if ($platform === 'Android') {
            return $version ? "Android {$version}" : 'Android';
        }

        return $version ? "{$platform} {$version}" : $platform;
    }
}
