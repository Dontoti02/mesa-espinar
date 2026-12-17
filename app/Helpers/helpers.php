<?php

use App\Core\Auth;
use App\Core\CSRF;
use App\Core\Database;
use App\Core\Session;

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        static $dbConfigs = null;

        // Intentar leer de base de datos primero (para configuraciones dinámicas)
        if ($dbConfigs === null) {
            try {
                $db = Database::getConnection();
                $stmt = $db->query("SELECT clave, valor FROM configuraciones");
                $dbConfigs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
            } catch (\Throwable $e) {
                $dbConfigs = [];
            }
        }

        if (array_key_exists($key, $dbConfigs)) {
            return $dbConfigs[$key];
        }

        // Buscar en variables de entorno o archivo de configuración
        if (isset($_ENV[$key])) {
            return $_ENV[$key];
        }

        return $default;
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $base = rtrim($_ENV['APP_URL'] ?? 'http://localhost/mesa-espinar', '/');

        // Soporte dinámico para túneles (Dev Tunnels, Ngrok) y acceso en red
        $forwardedHost = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? null;
        $currentHost = $forwardedHost ?? ($_SERVER['HTTP_HOST'] ?? null);

        if (!empty($currentHost)) {
            $isHttps = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
                || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
            $proto = $isHttps ? 'https' : 'http';

            $appUrlPath = parse_url($base, PHP_URL_PATH);
            if ($appUrlPath === null || $appUrlPath === false || $appUrlPath === '/') {
                $appUrlPath = '';
            }

            $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
            $scriptDir = dirname($scriptName);
            if ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '') {
                $scriptDir = '';
            }

            if ($scriptDir !== '' && str_ends_with($scriptDir, '/public')) {
                $scriptDir = substr($scriptDir, 0, -strlen('/public'));
            }

            $basePath = $scriptDir !== '' ? $scriptDir : $appUrlPath;
            $base = rtrim("{$proto}://{$currentHost}{$basePath}", '/');
        }

        $cleanPath = ltrim($path, '/');
        return $cleanPath ? "{$base}/{$cleanPath}" : $base;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('uploadUrl')) {
    function uploadUrl(?string $path): string
    {
        if (empty($path)) {
            return asset('img/no-image.png');
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        return url(ltrim($path, '/'));
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return CSRF::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return CSRF::field();
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        $oldInputs = Session::get('_old_inputs', []);
        return $oldInputs[$key] ?? $default;
    }
}

if (!function_exists('flash')) {
    function flash(string $type): ?string
    {
        return Session::getFlash($type);
    }
}

if (!function_exists('hasFlash')) {
    function hasFlash(string $type): bool
    {
        return Session::hasFlash($type);
    }
}

if (!function_exists('auth')) {
    function auth(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('hasPermission')) {
    function hasPermission(string $permission): bool
    {
        return Auth::can($permission);
    }
}

if (!function_exists('hasRole')) {
    function hasRole(string|array $roles): bool
    {
        return Auth::hasRole($roles);
    }
}

if (!function_exists('veTodosLosExpedientes')) {
    function veTodosLosExpedientes(): bool
    {
        if (Auth::hasRole(['superadministrador', 'administrador', 'consulta-auditor'])) {
            return true;
        }

        $user = Auth::user();
        $oficinaId = (int)($user['oficina_id'] ?? 0);

        return $oficinaId === 1 || $oficinaId === 2;
    }
}

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('formatDate')) {
    function formatDate(?string $date, string $format = 'd/m/Y'): string
    {
        if (!$date) return '-';
        $timestamp = strtotime($date);
        return $timestamp ? date($format, $timestamp) : $date;
    }
}

if (!function_exists('formatDateTime')) {
    function formatDateTime(?string $datetime, string $format = 'd/m/Y H:i'): string
    {
        if (!$datetime) return '-';
        $timestamp = strtotime($datetime);
        return $timestamp ? date($format, $timestamp) : $datetime;
    }
}

if (!function_exists('formatTime')) {
    function formatTime(?string $datetime, string $format = 'H:i'): string
    {
        if (!$datetime) return '-';
        $timestamp = strtotime($datetime);
        return $timestamp ? date($format, $timestamp) : $datetime;
    }
}

if (!function_exists('logAudit')) {
    function logAudit(string $accion, string $modulo, ?string $registroId = null, ?string $detalles = null): void
    {
        try {
            $db = Database::getConnection();
            $userId = Auth::id();
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Desconocido', 0, 255);

            $stmt = $db->prepare("
                INSERT INTO auditoria (usuario_id, accion, modulo, registro_id, detalles, ip, user_agent)
                VALUES (:usuario_id, :accion, :modulo, :registro_id, :detalles, :ip, :user_agent)
            ");
            $stmt->execute([
                ':usuario_id' => $userId,
                ':accion' => $accion,
                ':modulo' => $modulo,
                ':registro_id' => $registroId,
                ':detalles' => $detalles,
                ':ip' => $ip,
                ':user_agent' => $userAgent
            ]);
        } catch (\Throwable $e) {
            // No interrumpir operación principal si falla la auditoría
            error_log("Fallo al registrar auditoría: " . $e->getMessage());
        }
    }
}

if (!function_exists('dynamicCssVariables')) {
    function dynamicCssVariables(): string
    {
        $sanitizeColor = function ($val) {
            $val = trim($val);
            if (preg_match('/^#[0-9A-Fa-f]{3,8}$/', $val)) {
                return $val;
            }
            return '#000000';
        };

        $primary = $sanitizeColor(config('color_primario', '#0B4F8A'));
        $secondary = $sanitizeColor(config('color_secundario', '#F59E0B'));
        $accent = $sanitizeColor(config('color_acento', '#DC2626'));
        $sidebar = $sanitizeColor(config('color_sidebar', '#102A43'));
        $header = $sanitizeColor(config('color_encabezado', '#FFFFFF'));
        $text = $sanitizeColor(config('color_texto', '#1E293B'));
        $bg = $sanitizeColor(config('color_fondo', '#F8FAFC'));

        return "
        <style id='dynamic-institutional-styles'>
            :root {
                --primary: {$primary};
                --primary-hover: " . adjustColorBrightness($primary, -15) . ";
                --primary-subtle: " . hexToRgba($primary, 0.1) . ";
                --secondary: {$secondary};
                --secondary-hover: " . adjustColorBrightness($secondary, -15) . ";
                --accent: {$accent};
                --sidebar-bg: {$sidebar};
                --header-bg: {$header};
                --text-main: {$text};
                --bg-main: {$bg};
            }
        </style>
        ";
    }
}

if (!function_exists('adjustColorBrightness')) {
    function adjustColorBrightness(string $hex, int $steps): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (strlen($hex) !== 6) {
            return '#0B4F8A';
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        $r = max(0, min(255, $r + $steps));
        $g = max(0, min(255, $g + $steps));
        $b = max(0, min(255, $b + $steps));

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }
}

if (!function_exists('hexToRgba')) {
    function hexToRgba(string $hex, float $alpha = 1.0): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (strlen($hex) !== 6) {
            return "rgba(11, 79, 138, {$alpha})";
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        return "rgba({$r}, {$g}, {$b}, {$alpha})";
    }
}

if (!function_exists('tiposDocumentoPublicos')) {
    function tiposDocumentoPublicos(bool $soloDestacados = false): array
    {
        static $catalogo = null;
        if ($catalogo === null) {
            $path = dirname(__DIR__, 2) . '/config/tipos_documento_publico.php';
            $catalogo = file_exists($path) ? (require $path) : [];
        }

        if (!$soloDestacados) {
            return $catalogo;
        }

        return array_values(array_filter($catalogo, static fn($item) => !empty($item['destacado'])));
    }
}

if (!function_exists('buscarTipoDocumentoPublico')) {
    function buscarTipoDocumentoPublico(?string $codigo): ?array
    {
        if ($codigo === null || trim($codigo) === '') {
            return null;
        }
        $buscado = mb_strtoupper(trim($codigo), 'UTF-8');
        foreach (tiposDocumentoPublicos(false) as $doc) {
            if (
                mb_strtoupper($doc['codigo'], 'UTF-8') === $buscado
                || mb_strtoupper($doc['tag'], 'UTF-8') === $buscado
                || mb_strtoupper($doc['nombre_corto'], 'UTF-8') === $buscado
            ) {
                return $doc;
            }
        }
        return null;
    }
}

if (!function_exists('formatearAsuntoConTipoDocumento')) {
    function formatearAsuntoConTipoDocumento(string $codigoDoc, string $asunto): string
    {
        $asunto = trim($asunto);
        $doc = buscarTipoDocumentoPublico($codigoDoc);
        if (!$doc) {
            return mb_substr($asunto, 0, 255, 'UTF-8');
        }

        $tag = $doc['tag'];
        $prefijo = "[{$tag}] ";

        // Evitar prefijo duplicado si ya viene etiquetado
        if (preg_match('/^\[([^\]]+)\]\s*/u', $asunto, $m) && buscarTipoDocumentoPublico($m[1]) !== null) {
            $asunto = trim(mb_substr($asunto, mb_strlen($m[0], 'UTF-8'), null, 'UTF-8'));
        }

        return mb_substr($prefijo . $asunto, 0, 255, 'UTF-8');
    }
}

if (!function_exists('extraerTipoDocumentoDeExpediente')) {
    function extraerTipoDocumentoDeExpediente(array $expediente): array
    {
        $asuntoOriginal = (string)($expediente['asunto'] ?? '');
        $tipoFallback = (string)($expediente['tipo_tramite_nombre'] ?? '-');

        if (preg_match('/^\[([^\]]+)\]\s*(.*)$/su', $asuntoOriginal, $m)) {
            $doc = buscarTipoDocumentoPublico($m[1]);
            if ($doc !== null) {
                $asuntoLimpio = trim($m[2]);
                return [
                    'tipo' => $doc['nombre'],
                    'tipo_corto' => $doc['nombre_corto'],
                    'asunto' => $asuntoLimpio !== '' ? $asuntoLimpio : $asuntoOriginal,
                ];
            }
        }

        return [
            'tipo' => $tipoFallback,
            'tipo_corto' => $tipoFallback,
            'asunto' => $asuntoOriginal,
        ];
    }
}

if (!function_exists('expedienteTipoDocumento')) {
    function expedienteTipoDocumento(array $expediente, bool $corto = false): string
    {
        $info = extraerTipoDocumentoDeExpediente($expediente);
        return $corto ? $info['tipo_corto'] : $info['tipo'];
    }
}

if (!function_exists('expedienteAsunto')) {
    function expedienteAsunto(array $expediente): string
    {
        return extraerTipoDocumentoDeExpediente($expediente)['asunto'];
    }
}

if (!function_exists('androidAppInfo')) {
    function androidAppInfo(): ?array
    {
        static $cached = false;
        if ($cached !== false) {
            return $cached;
        }

        $root = dirname(__DIR__, 2);
        $apkPath = realpath($root . '/assets/mesa-espinar.apk');
        $assetsDir = realpath($root . '/assets');

        if (
            !$apkPath
            || !$assetsDir
            || !str_starts_with($apkPath, $assetsDir . DIRECTORY_SEPARATOR)
            || !is_file($apkPath)
            || !is_readable($apkPath)
        ) {
            $cached = null;
            return null;
        }

        $size = (int)filesize($apkPath);
        $mtime = (int)filemtime($apkPath);
        $sha256 = '';

        $cacheDir = $root . '/storage/cache';
        $cacheFile = $cacheDir . '/apk_meta.json';
        if (is_file($cacheFile) && is_readable($cacheFile)) {
            $meta = json_decode((string)@file_get_contents($cacheFile), true);
            if (
                is_array($meta)
                && (int)($meta['size'] ?? -1) === $size
                && (int)($meta['mtime'] ?? -1) === $mtime
                && !empty($meta['sha256'])
            ) {
                $sha256 = (string)$meta['sha256'];
            }
        }

        if ($sha256 === '') {
            $sha256 = (string)hash_file('sha256', $apkPath);
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0775, true);
            }
            if (is_dir($cacheDir) && is_writable($cacheDir)) {
                @file_put_contents($cacheFile, json_encode([
                    'size' => $size,
                    'mtime' => $mtime,
                    'sha256' => $sha256,
                ]));
            }
        }

        $sizeMb = round($size / (1024 * 1024), 1);

        $cached = [
            'path' => $apkPath,
            'download_name' => 'MesaDePartes-IESTP-Espinar.apk',
            'size_bytes' => $size,
            'size_human' => number_format($sizeMb, 1) . ' MB',
            'updated_at' => date('d/m/Y', $mtime),
            'mtime' => $mtime,
            'sha256' => $sha256,
            'download_url' => url('/descargar-app'),
        ];

        return $cached;
    }
}
