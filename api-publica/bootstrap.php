<?php

declare(strict_types=1);

use ApiPublica\Support\ApiResponse;

$projectRoot = dirname(__DIR__);

// 1. Autoloader para App\* (modelos y core existentes) y ApiPublica\* (carpeta separada de API)
spl_autoload_register(function (string $class) use ($projectRoot): void {
    $prefixes = [
        'ApiPublica\\' => $projectRoot . '/api-publica/',
        'App\\' => $projectRoot . '/app/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue;
        }
        $relative = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
        if (file_exists($file)) {
            require $file;
            return;
        }
    }
});

// 2. Cargar variables de entorno (.env)
$envFile = $projectRoot . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (is_array($lines)) {
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \t\n\r\0\x0B\"'");
            $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
}

// 3. Zona horaria y manejo de errores estrictamente en JSON
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'America/Lima');
ini_set('display_errors', '0');
error_reporting(E_ALL);

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    if (in_array($severity, [E_WARNING, E_NOTICE, E_DEPRECATED, E_USER_WARNING, E_USER_NOTICE, E_USER_DEPRECATED], true)) {
        error_log("[API Warning] {$message} in {$file}:{$line}");
        return true;
    }
    throw new \ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (\Throwable $e) use ($projectRoot): void {
    $logDir = $projectRoot . '/storage/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0775, true);
    }
    $entry = sprintf(
        "[%s] API Exception: %s in %s:%d\n%s\n\n",
        date('Y-m-d H:i:s'),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    );
    @file_put_contents($logDir . '/api_error.log', $entry, FILE_APPEND);

    $debug = filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN);
    ApiResponse::error(
        $debug ? $e->getMessage() : 'Ocurrió un error interno en el servidor al procesar tu solicitud.',
        500,
        [],
        'INTERNAL_SERVER_ERROR'
    );
});

// 4. Normalizar SCRIPT_NAME para que url() y uploadUrl() generen URLs desde la raíz del portal web
// (evita que enlaces de cargo, consulta o notificaciones lleven prefijo /api/)
$_SERVER['_API_ORIGINAL_SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$scriptNormalized = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$scriptNormalized = preg_replace('#/(public/api|api-publica|api|public)/index\.php$#', '/index.php', $scriptNormalized);
$_SERVER['SCRIPT_NAME'] = $scriptNormalized ?: '/index.php';

// 5. Cargar helpers institucionales existentes (config, url, uploadUrl, expedienteTipoDocumento, etc.)
require_once $projectRoot . '/app/Helpers/helpers.php';

// 6. Helper para leer cuerpo JSON o form-data indistintamente
if (!function_exists('apiRequestInput')) {
    function apiRequestInput(): array
    {
        $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode((string)$raw, true);
            return is_array($decoded) ? $decoded : [];
        }
        return $_POST;
    }
}

// 7. Helper de auditoría sin iniciar sesión PHP (stateless para apps móviles)
if (!function_exists('apiLogAudit')) {
    function apiLogAudit(string $accion, string $modulo, ?string $registroId = null, ?string $detalles = null): void
    {
        try {
            $db = \App\Core\Database::getConnection();
            $ip = \ApiPublica\Support\RateLimiter::clientIp();
            $userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'FlutterApp'), 0, 255);

            $stmt = $db->prepare("
                INSERT INTO auditoria (usuario_id, accion, modulo, registro_id, detalles, ip, user_agent)
                VALUES (NULL, :accion, :modulo, :registro_id, :detalles, :ip, :user_agent)
            ");
            $stmt->execute([
                ':accion' => $accion,
                ':modulo' => $modulo,
                ':registro_id' => $registroId,
                ':detalles' => $detalles,
                ':ip' => $ip,
                ':user_agent' => $userAgent,
            ]);
        } catch (\Throwable $e) {
            error_log('[API Audit] ' . $e->getMessage());
        }
    }
}
