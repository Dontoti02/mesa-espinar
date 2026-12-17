<?php

namespace ApiPublica\Support;

class ApiResponse
{
    public static function sendCorsHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Accept, Authorization, X-Requested-With, X-Client-Platform, X-App-Version');
        header('Access-Control-Max-Age: 86400');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }

    public static function json(array $payload, int $status = 200, array $extraHeaders = []): never
    {
        self::sendCorsHeaders();
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        foreach ($extraHeaders as $key => $value) {
            header("{$key}: {$value}");
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function ok(mixed $data = null, string $message = 'OK', array $meta = [], int $status = 200): never
    {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];
        if (!empty($meta)) {
            $payload['meta'] = $meta;
        }
        self::json($payload, $status);
    }

    public static function created(mixed $data, string $message = 'Registro creado correctamente.'): never
    {
        self::ok($data, $message, [], 201);
    }

    public static function error(string $message, int $status = 400, array $errors = [], ?string $code = null): never
    {
        $payload = [
            'success' => false,
            'message' => $message,
        ];
        if ($code !== null) {
            $payload['code'] = $code;
        }
        if (!empty($errors)) {
            $payload['errors'] = $errors;
        }
        self::json($payload, $status);
    }

    public static function validationError(array $errors, string $message = 'Corrige los errores señalados en el formulario.'): never
    {
        self::error($message, 422, $errors, 'VALIDATION_ERROR');
    }

    public static function notFound(string $message = 'Recurso no encontrado.'): never
    {
        self::error($message, 404, [], 'NOT_FOUND');
    }

    public static function methodNotAllowed(array $allowed = ['GET', 'POST']): never
    {
        self::json([
            'success' => false,
            'code' => 'METHOD_NOT_ALLOWED',
            'message' => 'Método HTTP no permitido para este endpoint.',
        ], 405, ['Allow' => implode(', ', $allowed)]);
    }

    public static function tooManyRequests(int $retryAfterSeconds = 60): never
    {
        self::json([
            'success' => false,
            'code' => 'RATE_LIMIT_EXCEEDED',
            'message' => 'Has realizado demasiadas solicitudes seguidas. Intenta nuevamente en unos segundos.',
            'retry_after' => $retryAfterSeconds,
        ], 429, ['Retry-After' => (string)$retryAfterSeconds]);
    }
}
