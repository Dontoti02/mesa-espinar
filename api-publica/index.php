<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use ApiPublica\Controllers\ConfigApiController;
use ApiPublica\Controllers\ConsultaApiController;
use ApiPublica\Controllers\ExpedienteApiController;
use ApiPublica\Controllers\SolicitanteApiController;
use ApiPublica\Controllers\TramiteApiController;
use ApiPublica\Support\ApiResponse;

// Cabeceras CORS en todas las respuestas
ApiResponse::sendCorsHeaders();

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

// Responder preflight CORS (necesario para Flutter Web y clientes HTTP modernos)
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Normalizar ruta relativa a /api/v1
$rawUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$path = parse_url($rawUri, PHP_URL_PATH);
$path = is_string($path) ? $path : '/';

// Remover prefijos de carpeta /api/v1, /public/api/v1, /api-publica/v1, etc.
$path = preg_replace('#^/(?:public/)?(?:api-publica|api)(?:/v1)?(?=/|$)#i', '', $path);
$path = '/' . trim((string)$path, '/');

// Definición exclusiva de rutas PÚBLICAS (cero rutas de administración / intranet)
$routes = [
    ['GET',  '#^/$#',                                         [ConfigApiController::class, 'health']],
    ['GET',  '#^/health$#',                                   [ConfigApiController::class, 'health']],
    ['GET',  '#^/config$#',                                   [ConfigApiController::class, 'config']],

    ['GET',  '#^/tramites$#',                                 [TramiteApiController::class, 'index']],
    ['GET',  '#^/tramites/(?P<id>\d+)$#',                     [TramiteApiController::class, 'show']],

    ['POST', '#^/solicitante/buscar$#',                       [SolicitanteApiController::class, 'buscar']],

    ['POST', '#^/expedientes$#',                              [ExpedienteApiController::class, 'store']],
    ['GET',  '#^/expedientes/(?P<codigo>[A-Za-z0-9\-_]+)/cargo$#', [ExpedienteApiController::class, 'cargo']],

    ['POST', '#^/consulta$#',                                 [ConsultaApiController::class, 'buscar']],
    ['GET',  '#^/consulta/(?P<codigo>[A-Za-z0-9\-_]+)$#',     [ConsultaApiController::class, 'detalle']],
];

$allowedMethodsForPath = [];

foreach ($routes as [$routeMethod, $pattern, $handler]) {
    if (preg_match($pattern, $path, $matches)) {
        if ($routeMethod !== $method && !($routeMethod === 'GET' && $method === 'HEAD')) {
            $allowedMethodsForPath[] = $routeMethod;
            continue;
        }

        $params = [];
        foreach ($matches as $key => $val) {
            if (!is_int($key)) {
                $params[] = urldecode($val);
            }
        }

        [$controllerClass, $action] = $handler;
        $controller = new $controllerClass();
        call_user_func_array([$controller, $action], $params);
        exit;
    }
}

if (!empty($allowedMethodsForPath)) {
    ApiResponse::methodNotAllowed(array_values(array_unique($allowedMethodsForPath)));
}

ApiResponse::notFound('Endpoint público no encontrado. Verifica la ruta solicitada.');
