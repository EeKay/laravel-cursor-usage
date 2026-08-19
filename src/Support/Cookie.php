<?php

namespace EeKay\CursorUsage\Support;

use Carbon\Carbon;

final class Cookie
{
    public static function normalize(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }

        $raw = trim($raw, "\"'");
        if (preg_match('/^WorkosCursorSessionToken\s*=\s*(.+)$/is', $raw, $matches)) {
            $raw = trim($matches[1], "\"' ");
        }

        return $raw !== '' ? $raw : null;
    }

    /**
     * @return array{set: bool, expires_at: ?string, expired: bool}
     */
    public static function status(?string $raw): array
    {
        $cookie = self::normalize($raw);
        if (! $cookie) {
            return [
                'set' => false,
                'expires_at' => null,
                'expired' => false,
            ];
        }

        $expires = self::jwtExpiresAt($cookie);

        return [
            'set' => true,
            'expires_at' => $expires?->toIso8601String(),
            'expired' => $expires?->isPast() ?? false,
        ];
    }

    public static function jwtExpiresAt(string $cookie): ?Carbon
    {
        $decoded = urldecode($cookie);
        $jwt = $decoded;
        if (str_contains($decoded, '::')) {
            $jwt = substr($decoded, strrpos($decoded, '::') + 2);
        }

        $parts = explode('.', $jwt);
        if (count($parts) < 2) {
            return null;
        }

        $payload = json_decode(self::base64UrlDecode($parts[1]), true);
        if (! is_array($payload) || empty($payload['exp'])) {
            return null;
        }

        try {
            return Carbon::createFromTimestamp((int) $payload['exp']);
        } catch (\Throwable) {
            return null;
        }
    }

    private static function base64UrlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;
        if ($remainder) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode(strtr($value, '-_', '+/'), true);
    }
}
