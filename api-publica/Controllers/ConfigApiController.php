<?php

namespace ApiPublica\Controllers;

use ApiPublica\Support\ApiResponse;
use ApiPublica\Support\RateLimiter;

class ConfigApiController
{
    public function health(): void
    {
        RateLimiter::check('health', 120, 60);

        ApiResponse::ok([
            'status' => 'ok',
            'service' => 'Mesa de Partes Virtual - API Pública',
            'version' => '1.0.0',
            'scope' => 'public_only',
            'timezone' => date_default_timezone_get(),
            'timestamp' => date(DATE_ATOM),
            'endpoints' => [
                'health' => 'GET /api/v1/health',
                'config' => 'GET /api/v1/config',
                'tramites' => 'GET /api/v1/tramites',
                'tramite_detalle' => 'GET /api/v1/tramites/{id}',
                'buscar_solicitante' => 'POST /api/v1/solicitante/buscar',
                'registrar_expediente' => 'POST /api/v1/expedientes',
                'cargo_expediente' => 'GET /api/v1/expedientes/{codigo}/cargo',
                'consultar_expediente' => 'POST /api/v1/consulta',
                'detalle_consulta' => 'GET /api/v1/consulta/{codigo}',
            ],
        ], 'API pública operativa.');
    }

    public function config(): void
    {
        RateLimiter::check('config', 120, 60);

        $logoPath = (string)config('logo_principal', '');
        $faviconPath = (string)config('favicon', '');
        $fachadaRel = 'uploads/config/iestp-espinar.jpg';
        $fachadaAbs = dirname(__DIR__, 2) . '/public/' . $fachadaRel;

        $permitidasRaw = explode(',', (string)($_ENV['ALLOWED_EXTENSIONS'] ?? 'pdf,doc,docx,xls,xlsx,jpg,jpeg,jfif,png,webp'));
        $permitidas = array_map(static fn($e) => strtolower(trim($e)), $permitidasRaw);
        if (array_intersect($permitidas, ['jpg', 'jpeg', 'png'])) {
            $permitidas = array_values(array_unique(array_merge($permitidas, ['jpg', 'jpeg', 'jfif', 'png', 'webp'])));
        }

        ApiResponse::ok([
            'institucion' => [
                'nombre' => (string)config('institucion_nombre', 'INSTITUTO DE EDUCACIÓN SUPERIOR TECNOLÓGICO PÚBLICO ESPINAR'),
                'sigla' => (string)config('institucion_sigla', 'IESTP ESPINAR'),
                'ruc' => (string)config('institucion_ruc', ''),
                'direccion' => (string)config('institucion_direccion', ''),
                'telefono' => (string)config('institucion_telefono', ''),
                'correo' => (string)config('institucion_correo', ''),
                'web' => (string)config('institucion_web', ''),
                'horario' => (string)config('institucion_horario', 'Lunes a Viernes de 08:00 a.m. a 04:30 p.m.'),
                'logo_url' => $logoPath !== '' ? uploadUrl($logoPath) : null,
                'favicon_url' => $faviconPath !== '' ? uploadUrl($faviconPath) : null,
                'fachada_url' => file_exists($fachadaAbs) ? uploadUrl($fachadaRel) : null,
            ],
            'tema' => [
                'color_primario' => (string)config('color_primario', '#0B4F8A'),
                'color_secundario' => (string)config('color_secundario', '#F59E0B'),
                'color_acento' => (string)config('color_acento', '#DC2626'),
                'color_texto' => (string)config('color_texto', '#1E293B'),
                'color_fondo' => (string)config('color_fondo', '#F8FAFC'),
                'color_encabezado' => (string)config('color_encabezado', '#FFFFFF'),
            ],
            'uploads' => [
                'max_file_size_mb' => (int)($_ENV['MAX_FILE_SIZE_MB'] ?? 25),
                'allowed_extensions' => $permitidas,
                'accept_mime_types' => [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.ms-excel',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'image/jpeg',
                    'image/png',
                    'image/webp',
                ],
            ],
            'catalogos' => [
                'tipos_persona' => [
                    ['codigo' => 'NATURAL', 'nombre' => 'Persona Natural (Ciudadano / Estudiante / Egresado)'],
                    ['codigo' => 'JURIDICA', 'nombre' => 'Persona Jurídica (Empresa / Entidad)'],
                ],
                'tipos_documento_identidad' => [
                    ['codigo' => 'DNI', 'nombre' => 'DNI', 'max_length' => 8, 'exact_length' => 8, 'solo_numeros' => true],
                    ['codigo' => 'CE', 'nombre' => 'Carné de Extranjería', 'max_length' => 12, 'exact_length' => null, 'solo_numeros' => false],
                    ['codigo' => 'RUC', 'nombre' => 'RUC', 'max_length' => 11, 'exact_length' => 11, 'solo_numeros' => true],
                    ['codigo' => 'PASAPORTE', 'nombre' => 'Pasaporte', 'max_length' => 20, 'exact_length' => null, 'solo_numeros' => false],
                ],
            ],
            'avisos' => [
                'horario_habil' => 'Los documentos ingresados después del horario oficial se consideran recepcionados al siguiente día hábil.',
                'cargo_qr' => 'Emisión inmediata de cargo oficial de recepción en formato PDF con código QR.',
                'declaracion_veracidad' => 'Declaro bajo juramento que toda la información consignada y los documentos adjuntos son verdaderos y fidedignos, sujetándome a las sanciones legales pertinentes.',
                'tratamiento_datos' => 'Autorizo la notificación electrónica mediante el correo consignado y el tratamiento de mis datos personales para la atención exclusiva de este trámite.',
            ],
        ], 'Configuración pública obtenida correctamente.');
    }
}
