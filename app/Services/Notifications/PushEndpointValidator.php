<?php

namespace App\Services\Notifications;

class PushEndpointValidator
{
    private const MAX_ENDPOINT_LENGTH = 2048;
    private const P256DH_RAW_LENGTH = 65;
    private const AUTH_RAW_LENGTH = 16;

    /**
     * Validasi URL endpoint Web Push untuk mencegah SSRF.
     * Mengembalikan pesan galat Bahasa Indonesia bila ditolak, atau null bila valid.
     *
     * @param  array<int, string>  $allowedSuffixes
     */
    public static function validateEndpoint(string $endpoint, array $allowedSuffixes): ?string
    {
        $trimmed = trim($endpoint);

        if ($trimmed === '' || strlen($trimmed) > self::MAX_ENDPOINT_LENGTH) {
            return 'Alamat layanan push tidak valid.';
        }

        if (preg_match('/[\x00-\x1F\x7F\s]/', $trimmed) === 1) {
            return 'Alamat layanan push mengandung karakter tidak valid.';
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return 'Alamat layanan push tidak dapat diurai.';
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if ($scheme !== 'https') {
            return 'Alamat layanan push wajib memakai HTTPS.';
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return 'Alamat layanan push tidak boleh memuat kredensial.';
        }

        if (isset($parts['port']) && (int) $parts['port'] !== 443) {
            return 'Port layanan push tidak diizinkan.';
        }

        $rawHost = (string) ($parts['host'] ?? '');
        $host = rtrim(strtolower(trim($rawHost, '[]')), '.');

        if ($host === '') {
            return 'Host layanan push tidak ditemukan.';
        }

        if (self::isForbiddenIpOrLocalHost($host)) {
            return 'Host layanan push lokal atau privat tidak diizinkan.';
        }

        if (! self::matchesAllowedHostSuffix($host, $allowedSuffixes)) {
            return 'Layanan push ini belum termasuk dalam daftar penyedia yang dikenal.';
        }

        return null;
    }

    /**
     * Validasi kunci enkripsi p256dh (65 byte uncompressed EC P-256) dan auth (16 byte)
     * dalam format base64url yang valid.
     *
     * @return array<string, string>
     */
    public static function validateKeys(string $p256dh, string $auth): array
    {
        $errors = [];

        $decodedP256dh = self::decodeBase64Url($p256dh);
        if (
            $decodedP256dh === null
            || strlen($decodedP256dh) !== self::P256DH_RAW_LENGTH
            || $decodedP256dh[0] !== "\x04"
        ) {
            $errors['keys.p256dh'] = 'Kunci enkripsi p256dh tidak valid.';
        }

        $decodedAuth = self::decodeBase64Url($auth);
        if ($decodedAuth === null || strlen($decodedAuth) !== self::AUTH_RAW_LENGTH) {
            $errors['keys.auth'] = 'Kunci autentikasi push tidak valid.';
        }

        return $errors;
    }

    /**
     * Dekode string base64url ketat (tanpa karakter di luar alfabet base64url).
     */
    public static function decodeBase64Url(string $value): ?string
    {
        $trimmed = trim($value);
        if ($trimmed === '' || preg_match('/^[A-Za-z0-9\-_]+={0,2}$/', $trimmed) !== 1) {
            return null;
        }

        $normalized = strtr($trimmed, '-_', '+/');
        $remainder = strlen($normalized) % 4;
        if ($remainder === 1) {
            return null;
        }
        if ($remainder > 0) {
            $normalized .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode($normalized, true);

        return $decoded === false ? null : $decoded;
    }

    /**
     * Buat label perangkat ramah manusia dari User-Agent tanpa menyimpan data sensitif.
     */
    public static function labelFromUserAgent(?string $userAgent): string
    {
        $ua = trim((string) $userAgent);
        if ($ua === '') {
            return 'Perangkat Web';
        }

        $os = 'Perangkat';
        if (preg_match('/\biPhone\b/i', $ua) === 1) {
            $os = 'iPhone';
        } elseif (preg_match('/\biPad\b/i', $ua) === 1) {
            $os = 'iPad';
        } elseif (preg_match('/\bAndroid\b/i', $ua) === 1) {
            $os = 'Android';
        } elseif (preg_match('/\bWindows NT\b/i', $ua) === 1) {
            $os = 'Windows';
        } elseif (preg_match('/\b(Macintosh|Mac OS X)\b/i', $ua) === 1) {
            $os = 'Mac';
        } elseif (preg_match('/\bCrOS\b/i', $ua) === 1) {
            $os = 'Chromebook';
        } elseif (preg_match('/\bLinux\b/i', $ua) === 1) {
            $os = 'Linux';
        }

        $browser = 'Browser';
        if (preg_match('/\b(Edg|EdgA|EdgiOS)\//i', $ua) === 1) {
            $browser = 'Edge';
        } elseif (preg_match('/\b(OPR|OPiOS)\//i', $ua) === 1) {
            $browser = 'Opera';
        } elseif (preg_match('/\bSamsungBrowser\//i', $ua) === 1) {
            $browser = 'Samsung Internet';
        } elseif (preg_match('/\b(Firefox|FxiOS)\//i', $ua) === 1) {
            $browser = 'Firefox';
        } elseif (preg_match('/\b(Chrome|Chromium|CriOS)\//i', $ua) === 1) {
            $browser = 'Chrome';
        } elseif (preg_match('/\bSafari\//i', $ua) === 1) {
            $browser = 'Safari';
        }

        if ($browser === 'Browser' && $os === 'Perangkat') {
            return 'Perangkat Web';
        }

        return "{$browser} di {$os}";
    }

    private static function isForbiddenIpOrLocalHost(string $host): bool
    {
        if (! str_contains($host, '.')) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return true;
        }

        if (ip2long($host) !== false || preg_match('/^(0x[0-9a-f]+|\d+)(\.(0x[0-9a-f]+|\d+)){0,3}$/i', $host) === 1) {
            return true;
        }

        $localSuffixes = [
            'localhost',
            '.localhost',
            '.local',
            '.internal',
            '.lan',
            '.home',
            '.arpa',
            '.test',
            '.invalid',
            '.example',
        ];

        foreach ($localSuffixes as $suffix) {
            if ($host === ltrim($suffix, '.') || str_ends_with($host, $suffix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $allowedSuffixes
     */
    private static function matchesAllowedHostSuffix(string $host, array $allowedSuffixes): bool
    {
        foreach ($allowedSuffixes as $rawSuffix) {
            $suffix = trim(strtolower((string) $rawSuffix), " \t\n\r\0\x0B.");
            if ($suffix === '') {
                continue;
            }

            if ($host === $suffix || str_ends_with($host, '.' . $suffix)) {
                return true;
            }
        }

        return false;
    }
}
