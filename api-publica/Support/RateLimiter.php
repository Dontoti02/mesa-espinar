<?php

namespace ApiPublica\Support;

/**
 * Limitador de peticiones por IP basado en archivos temporales en storage/cache/api_ratelimit.
 * No crea ni modifica tablas de base de datos.
 */
class RateLimiter
{
    public static function check(string $bucket, int $maxRequests, int $windowSeconds = 60): void
    {
        $ip = self::clientIp();
        $dir = dirname(__DIR__, 2) . '/storage/cache/api_ratelimit';

        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (!is_dir($dir) || !is_writable($dir)) {
            // Si el directorio no es escribible, no bloquear peticiones legítimas
            return;
        }

        $key = hash('sha256', $bucket . '|' . $ip);
        $file = $dir . '/' . $key . '.json';
        $now = time();

        $fp = @fopen($file, 'c+');
        if (!$fp) {
            return;
        }

        try {
            if (!flock($fp, LOCK_EX)) {
                return;
            }

            $raw = stream_get_contents($fp);
            $timestamps = json_decode($raw ?: '[]', true);
            if (!is_array($timestamps)) {
                $timestamps = [];
            }

            $cutoff = $now - $windowSeconds;
            $timestamps = array_values(array_filter($timestamps, static fn($ts) => (int)$ts > $cutoff));

            if (count($timestamps) >= $maxRequests) {
                $oldest = (int)min($timestamps);
                $retryAfter = max(1, ($oldest + $windowSeconds) - $now);
                flock($fp, LOCK_UN);
                fclose($fp);
                ApiResponse::tooManyRequests($retryAfter);
            }

            $timestamps[] = $now;
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($timestamps));
            fflush($fp);
            flock($fp, LOCK_UN);
        } finally {
            if (is_resource($fp)) {
                @fclose($fp);
            }
        }
    }

    public static function clientIp(): string
    {
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            return trim((string)$_SERVER['HTTP_CF_CONNECTING_IP']);
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']);
            return trim($parts[0]);
        }
        return trim((string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
    }
}
