<?php

declare(strict_types=1);

namespace App\Platform\Security;

final class UrlSafetyValidator
{
    /**
     * Blocked internal / metadata hostnames.
     *
     * @var array<int, string>
     */
    private const BLOCKED_HOSTS = [
        'localhost',
        'localhost.localdomain',
        'ip6-localhost',
        'ip6-loopback',
        'metadata.google.internal',
        'metadata.goog',
        '169.254.169.254',
    ];

    /**
     * NFR-SEC-007: Validate that an outbound URL is safe from SSRF.
     * Enforces HTTPS-only, rejects credentials/invalid hosts, resolves DNS,
     * and blocks loopback, private, link-local, CGNAT, multicast, and reserved IPs.
     */
    public static function isSafeExternalUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return false;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if ($scheme !== 'https') {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $rawHost = trim((string) ($parts['host'] ?? ''));
        if ($rawHost === '') {
            return false;
        }

        // Strip IPv6 brackets if present
        $host = trim($rawHost, '[]');
        $lowerHost = strtolower(rtrim($host, '.'));

        if ($lowerHost === '' || in_array($lowerHost, self::BLOCKED_HOSTS, true)) {
            return false;
        }

        if (str_ends_with($lowerHost, '.local')
            || str_ends_with($lowerHost, '.internal')
            || str_ends_with($lowerHost, '.localhost')
        ) {
            return false;
        }

        // If host is already an IP literal, validate directly without DNS lookup
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return self::isPublicIp($host);
        }

        // Resolve DNS records (A and AAAA) and ensure ALL resolved IPs are public
        $resolvedIps = self::resolveHostIps($host);
        if ($resolvedIps === []) {
            return false;
        }

        foreach ($resolvedIps as $ip) {
            if (! self::isPublicIp($ip)) {
                return false;
            }
        }

        return true;
    }

    /**
     * NFR-SEC-008: Validate that a redirect target URL stays strictly within the application.
     */
    public static function isInternalSafeUrl(string $url, ?string $appHost = null): bool
    {
        $url = trim($url);
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return false;
        }

        // Reject protocol-relative URLs (//evil.com) or backslash-prefixed tricks (/\evil.com)
        if (str_starts_with($url, '//') || str_starts_with($url, '/\\') || str_starts_with($url, '\\')) {
            return false;
        }

        // Relative path starting with a single '/'
        if (str_starts_with($url, '/')) {
            $parsed = parse_url($url);

            return is_array($parsed) && ! isset($parsed['scheme']) && ! isset($parsed['host']);
        }

        // Absolute URL must use http or https and match the current app host
        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $targetHost = strtolower((string) ($parts['host'] ?? ''));
        if ($targetHost === '') {
            return false;
        }

        $expectedHosts = array_filter(array_unique([
            strtolower((string) ($appHost ?? '')),
            strtolower((string) (request()?->getHost() ?? '')),
            strtolower((string) (parse_url((string) config('app.url'), PHP_URL_HOST) ?? '')),
        ]));

        return in_array($targetHost, $expectedHosts, true);
    }

    /**
     * Resolve all A and AAAA IP addresses for a hostname.
     *
     * @return array<int, string>
     */
    private static function resolveHostIps(string $host): array
    {
        $ips = [];

        if (function_exists('dns_get_record')) {
            $records = @dns_get_record($host, DNS_A | DNS_AAAA);
            if (is_array($records)) {
                foreach ($records as $record) {
                    if (! empty($record['ip']) && is_string($record['ip'])) {
                        $ips[] = $record['ip'];
                    }
                    if (! empty($record['ipv6']) && is_string($record['ipv6'])) {
                        $ips[] = $record['ipv6'];
                    }
                }
            }
        }

        if ($ips === [] && function_exists('gethostbynamel')) {
            $v4 = @gethostbynamel($host);
            if (is_array($v4)) {
                foreach ($v4 as $ip) {
                    if (is_string($ip) && $ip !== '') {
                        $ips[] = $ip;
                    }
                }
            }
        }

        return array_values(array_unique($ips));
    }

    /**
     * Check whether an IPv4 or IPv6 address is strictly public and routable.
     */
    public static function isPublicIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        $packed = @inet_pton($ip);
        if ($packed === false) {
            return false;
        }

        if (strlen($packed) === 4) {
            $blockedV4Cidrs = [
                ['0.0.0.0', 8],       // "This" network
                ['10.0.0.0', 8],      // RFC1918
                ['100.64.0.0', 10],   // Carrier-grade NAT (RFC6598)
                ['127.0.0.0', 8],     // Loopback
                ['169.254.0.0', 16],  // Link-local / Cloud metadata
                ['172.16.0.0', 12],   // RFC1918
                ['192.0.0.0', 24],    // IETF Protocol Assignments
                ['192.0.2.0', 24],    // TEST-NET-1
                ['192.168.0.0', 16],  // RFC1918
                ['198.18.0.0', 15],   // Benchmarking
                ['198.51.100.0', 24], // TEST-NET-2
                ['203.0.113.0', 24],  // TEST-NET-3
                ['224.0.0.0', 4],     // Multicast
                ['240.0.0.0', 4],     // Reserved / Broadcast
            ];

            foreach ($blockedV4Cidrs as [$subnet, $mask]) {
                if (self::ipInCidr($packed, $subnet, $mask)) {
                    return false;
                }
            }

            return true;
        }

        if (strlen($packed) === 16) {
            // Check IPv4-mapped IPv6 addresses (::ffff:a.b.c.d)
            $v4MappedPrefix = str_repeat("\x00", 10)."\xff\xff";
            if (str_starts_with($packed, $v4MappedPrefix)) {
                $mappedV4 = @inet_ntop(substr($packed, 12, 4));
                if ($mappedV4 === false) {
                    return false;
                }

                return self::isPublicIp($mappedV4);
            }

            $blockedV6Cidrs = [
                ['::', 128],          // Unspecified
                ['::1', 128],         // Loopback
                ['fc00::', 7],        // Unique local (ULA)
                ['fe80::', 10],       // Link-local
                ['fec0::', 10],       // Deprecated site-local
                ['ff00::', 8],        // Multicast
                ['2001:db8::', 32],   // Documentation
            ];

            foreach ($blockedV6Cidrs as [$subnet, $mask]) {
                if (self::ipInCidr($packed, $subnet, $mask)) {
                    return false;
                }
            }

            return true;
        }

        return false;
    }

    private static function ipInCidr(string $packedIp, string $subnet, int $maskBits): bool
    {
        $packedSubnet = @inet_pton($subnet);
        if ($packedSubnet === false || strlen($packedSubnet) !== strlen($packedIp)) {
            return false;
        }

        $byteLen = strlen($packedIp);
        $fullBytes = intdiv($maskBits, 8);
        $remainingBits = $maskBits % 8;

        if ($fullBytes > 0 && substr($packedIp, 0, $fullBytes) !== substr($packedSubnet, 0, $fullBytes)) {
            return false;
        }

        if ($remainingBits > 0 && $fullBytes < $byteLen) {
            $maskByte = (~((1 << (8 - $remainingBits)) - 1)) & 0xFF;
            if ((ord($packedIp[$fullBytes]) & $maskByte) !== (ord($packedSubnet[$fullBytes]) & $maskByte)) {
                return false;
            }
        }

        return true;
    }
}
