<?php

namespace ApiPublica\Controllers;

use ApiPublica\Support\ApiResponse;
use ApiPublica\Support\RateLimiter;
use App\Core\Database;
use App\Core\Validator;
use App\Models\Documento;
use App\Models\Estado;
use App\Models\Expediente;
use App\Models\Movimiento;
use App\Models\TipoTramite;
use App\Services\SmtpMailer;

class ExpedienteApiController
{
    private Expediente $expedienteModel;
    private Documento $documentoModel;
    private Movimiento $movimientoModel;
    private TipoTramite $tipoTramiteModel;
    private Estado $estadoModel;

    public function __construct()
    {
        $this->expedienteModel = new Expediente();
        $this->documentoModel = new Documento();
        $this->movimientoModel = new Movimiento();
        $this->tipoTramiteModel = new TipoTramite();
        $this->estadoModel = new Estado();
    }

    public function store(): void
    {
        RateLimiter::check('expedientes_store', 15, 60);

        $input = $_POST;

        // Normalizar persona jurídica para compatibilidad directa con Flutter
        $tipoPersona = strtoupper(trim((string)($input['tipo_persona'] ?? 'NATURAL')));
        $tipoDocumento = strtoupper(trim((string)($input['tipo_documento'] ?? ($tipoPersona === 'JURIDICA' ? 'RUC' : 'DNI'))));
        $numeroDocumento = trim((string)($input['numero_documento'] ?? ''));
        $nombres = trim((string)($input['nombres'] ?? ''));
        $apellidos = trim((string)($input['apellidos'] ?? ''));
        $razonSocial = trim((string)($input['razon_social'] ?? ''));
        $correo = trim((string)($input['correo'] ?? ''));
        $telefono = preg_replace('/\D/', '', (string)($input['telefono'] ?? ''));
        $direccion = trim((string)($input['direccion'] ?? ''));
        $asunto = trim((string)($input['asunto'] ?? ''));
        $descripcion = trim((string)($input['descripcion'] ?? ''));
        $folios = (string)($input['folios'] ?? '1');
        $tipoTramiteRaw = (string)($input['tipo_tramite_id'] ?? '');

        if ($tipoPersona === 'JURIDICA' && $nombres === '') {
            $nombres = 'Representante';
        }

        // Verificar declaraciones obligatorias
        $declVeracidad = $this->parseBool($input['declaracion_veracidad'] ?? null);
        $tratDatos = array_key_exists('tratamiento_datos', $input)
            ? $this->parseBool($input['tratamiento_datos'])
            : true;

        $normalizedData = [
            'tipo_persona' => $tipoPersona,
            'tipo_documento' => $tipoDocumento,
            'numero_documento' => $numeroDocumento,
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'razon_social' => $razonSocial,
            'correo' => $correo,
            'telefono' => $telefono,
            'direccion' => $direccion,
            'tipo_tramite_id' => $tipoTramiteRaw,
            'asunto' => $asunto,
            'folios' => $folios,
        ];

        $rules = [
            'tipo_persona' => 'required|in:NATURAL,JURIDICA',
            'tipo_documento' => 'required|in:DNI,CE,RUC,PASAPORTE',
            'numero_documento' => 'required|max:20',
            'nombres' => 'required|max:100',
            'correo' => 'required|email|max:120',
            'telefono' => 'digits|min:6|max:15',
            'tipo_tramite_id' => 'required|integer',
            'asunto' => 'required|max:255',
            'folios' => 'required|integer|min:1',
            'archivo_principal' => 'file_required|file_mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,jfif,png,webp|file_max:25',
        ];

        if ($tipoPersona === 'NATURAL') {
            $rules['apellidos'] = 'required|max:100';
        } else {
            $rules['razon_social'] = 'required|max:150';
        }

        $validator = Validator::make($normalizedData, $rules);
        $errors = $validator->errors();

        // Validar formato específico de DNI / RUC
        if ($numeroDocumento !== '' && empty($errors['numero_documento'])) {
            if ($tipoDocumento === 'DNI' && preg_match('/^\d{8}$/', $numeroDocumento) !== 1) {
                $errors['numero_documento'][] = 'El DNI debe contener exactamente 8 dígitos numéricos.';
            } elseif ($tipoDocumento === 'RUC' && preg_match('/^\d{11}$/', $numeroDocumento) !== 1) {
                $errors['numero_documento'][] = 'El RUC debe contener exactamente 11 dígitos numéricos.';
            }
        }

        if (!$declVeracidad) {
            $errors['declaracion_veracidad'][] = 'Debes aceptar la declaración jurada de veracidad de la información.';
        }

        if (!$tratDatos) {
            $errors['tratamiento_datos'][] = 'Debes autorizar el tratamiento de datos y notificación electrónica.';
        }

        // Verificar que el tipo de trámite exista y esté activo para vía virtual
        $tipoTramiteId = (int)$tipoTramiteRaw;
        $tipoTramiteValido = null;
        if ($tipoTramiteId > 0 && empty($errors['tipo_tramite_id'])) {
            $tipoTramiteValido = $this->tipoTramiteModel->first(
                'id = :id AND activo = 1 AND permite_virtual = 1',
                [':id' => $tipoTramiteId]
            );
            if (!$tipoTramiteValido) {
                $errors['tipo_tramite_id'][] = 'El tipo de documento/trámite seleccionado no existe o no está habilitado para Mesa de Partes Virtual.';
            }
        }

        if (!empty($errors)) {
            ApiResponse::validationError($errors);
        }

        $anexosFiles = $this->extractAnexosFiles();

        $this->expedienteModel->beginTransaction();

        try {
            $numeroExpediente = $this->expedienteModel->generarNumeroExpediente();
            $codigoSeguimiento = $this->expedienteModel->generarCodigoSeguimiento();

            $estadoRecibido = $this->estadoModel->findByCodigo('RECIBIDO');
            $estadoRecibidoId = $estadoRecibido ? (int)$estadoRecibido['id'] : 1;
            $oficinaMesaPartesId = 2;
            $fechaIngreso = date('Y-m-d H:i:s');

            $expedienteId = (int)$this->expedienteModel->insert([
                'numero_expediente' => $numeroExpediente,
                'codigo_seguimiento' => $codigoSeguimiento,
                'tipo_persona' => $tipoPersona,
                'tipo_documento' => $tipoDocumento,
                'numero_documento' => $numeroDocumento,
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'razon_social' => $razonSocial,
                'correo' => $correo,
                'telefono' => $telefono,
                'direccion' => $direccion,
                'tipo_tramite_id' => $tipoTramiteId,
                'asunto' => $asunto,
                'descripcion' => $descripcion,
                'folios' => (int)$folios,
                'estado_id' => $estadoRecibidoId,
                'prioridad_id' => 1,
                'oficina_actual_id' => $oficinaMesaPartesId,
                'oficina_responsable_id' => null,
                'usuario_responsable_id' => null,
                'fecha_ingreso' => $fechaIngreso,
                'es_virtual' => 1,
                'activo' => 1,
            ]);

            $documentosGuardados = [];

            // 1. Documento principal
            $docPrincipal = $this->documentoModel->guardarArchivo(
                $_FILES['archivo_principal'],
                $expedienteId,
                null,
                true,
                true,
                null
            );
            if ($docPrincipal) {
                $documentosGuardados[] = $this->formatDocumentoPublico($docPrincipal);
            }

            // 2. Anexos opcionales
            foreach ($anexosFiles as $anexoFile) {
                $docAnexo = $this->documentoModel->guardarArchivo(
                    $anexoFile,
                    $expedienteId,
                    null,
                    false,
                    false,
                    null
                );
                if ($docAnexo) {
                    $documentosGuardados[] = $this->formatDocumentoPublico($docAnexo);
                }
            }

            // 3. Movimiento inicial REGISTRO
            $this->movimientoModel->registrarMovimiento(
                $expedienteId,
                'REGISTRO',
                null,
                $oficinaMesaPartesId,
                null,
                null,
                $estadoRecibidoId,
                'Trámite ingresado virtualmente por el ciudadano a través de la aplicación móvil institucional.',
                true
            );

            // 4. Notificación interna para Mesa de Partes
            $solicitanteNombre = $tipoPersona === 'JURIDICA'
                ? $razonSocial
                : trim($nombres . ' ' . $apellidos);

            $db = Database::getConnection();
            $stmtNotif = $db->prepare("
                INSERT INTO notificaciones (oficina_id, titulo, mensaje, enlace)
                VALUES (:oficina_id, :titulo, :mensaje, :enlace)
            ");
            $stmtNotif->execute([
                ':oficina_id' => $oficinaMesaPartesId,
                ':titulo' => "Nuevo Trámite Virtual (App): {$numeroExpediente}",
                ':mensaje' => "El solicitante {$solicitanteNombre} ha presentado un trámite desde la app móvil.",
                ':enlace' => url("/expedientes/{$expedienteId}"),
            ]);

            apiLogAudit(
                'TRAMITE_VIRTUAL_APP_REGISTRADO',
                'API Pública',
                (string)$expedienteId,
                "Expediente {$numeroExpediente} ingresado vía API pública móvil."
            );

            $this->expedienteModel->commit();

            // 5. Envío de correo de confirmación fuera de la transacción (no bloquea ni revierte el registro)
            $expedienteDetallado = $this->expedienteModel->findDetallado($expedienteId);
            $correoNotificado = false;
            if ($expedienteDetallado) {
                $correoNotificado = SmtpMailer::notificarRegistroExpediente($expedienteDetallado);
            }

            ApiResponse::created([
                'numero_expediente' => $numeroExpediente,
                'codigo_seguimiento' => $codigoSeguimiento,
                'fecha_ingreso' => $fechaIngreso,
                'fecha_ingreso_legible' => formatDateTime($fechaIngreso),
                'modalidad' => 'Virtual (App Móvil)',
                'tipo_tramite' => [
                    'id' => (int)$tipoTramiteValido['id'],
                    'codigo' => (string)$tipoTramiteValido['codigo'],
                    'nombre' => (string)$tipoTramiteValido['nombre'],
                ],
                'asunto' => $asunto,
                'folios' => (int)$folios,
                'estado' => [
                    'codigo' => (string)($expedienteDetallado['estado_codigo'] ?? 'RECIBIDO'),
                    'nombre' => (string)($expedienteDetallado['estado_nombre'] ?? 'Recibido'),
                    'color' => (string)($expedienteDetallado['estado_color'] ?? '#0284c7'),
                ],
                'oficina_actual' => [
                    'nombre' => (string)($expedienteDetallado['oficina_actual_nombre'] ?? 'Mesa de Partes'),
                    'sigla' => (string)($expedienteDetallado['oficina_actual_sigla'] ?? 'MP'),
                ],
                'documentos_adjuntos' => $documentosGuardados,
                'correo_notificado' => $correoNotificado,
                'enlaces' => [
                    'cargo_html_url' => url('/tramite/cargo/' . urlencode($codigoSeguimiento)),
                    'cargo_api_url' => url('/api/v1/expedientes/' . urlencode($codigoSeguimiento) . '/cargo'),
                    'consulta_web_url' => url('/consulta/' . urlencode($codigoSeguimiento)),
                    'consulta_api_url' => url('/api/v1/consulta/' . urlencode($codigoSeguimiento)),
                    'qr_contenido' => url('/consulta?codigo=' . urlencode($codigoSeguimiento)),
                ],
            ], '¡Trámite registrado exitosamente!');

        } catch (\RuntimeException $e) {
            $this->expedienteModel->rollBack();
            ApiResponse::error($e->getMessage(), 422, [], 'UPLOAD_OR_BUSINESS_ERROR');
        } catch (\Throwable $e) {
            $this->expedienteModel->rollBack();
            throw $e;
        }
    }

    public function cargo(string $codigo): void
    {
        RateLimiter::check('expedientes_cargo', 40, 60);

        $codigoNormalizado = strtoupper(trim($codigo));
        $expediente = $this->expedienteModel->findByCodigoSeguimiento($codigoNormalizado);

        if (!$expediente) {
            ApiResponse::notFound('No se encontró ningún expediente con el código proporcionado.');
        }

        $detallado = $this->expedienteModel->findDetallado((int)$expediente['id']) ?: $expediente;
        $codSeg = (string)$detallado['codigo_seguimiento'];
        $logoPath = (string)config('logo_principal', '');

        $solicitanteNombre = ($detallado['tipo_persona'] ?? 'NATURAL') === 'JURIDICA'
            ? trim((string)($detallado['razon_social'] ?? ''))
            : trim((string)($detallado['nombres'] ?? '') . ' ' . (string)($detallado['apellidos'] ?? ''));

        ApiResponse::ok([
            'institucion' => [
                'nombre' => (string)config('institucion_nombre', 'IESTP ESPINAR'),
                'sigla' => (string)config('institucion_sigla', 'IESTP ESPINAR'),
                'ruc' => (string)config('institucion_ruc', ''),
                'direccion' => (string)config('institucion_direccion', ''),
                'logo_url' => $logoPath !== '' ? uploadUrl($logoPath) : null,
            ],
            'expediente' => [
                'numero_expediente' => (string)$detallado['numero_expediente'],
                'codigo_seguimiento' => $codSeg,
                'fecha_ingreso' => (string)$detallado['fecha_ingreso'],
                'fecha_ingreso_legible' => formatDateTime($detallado['fecha_ingreso']),
                'modalidad' => (int)($detallado['es_virtual'] ?? 1) === 1 ? 'Mesa Virtual (Online)' : 'Ventanilla Presencial',
                'tipo_documento_tramite' => expedienteTipoDocumento($detallado),
                'asunto' => expedienteAsunto($detallado),
                'descripcion' => trim((string)($detallado['descripcion'] ?? '')),
                'folios' => (int)($detallado['folios'] ?? 1),
            ],
            'solicitante' => [
                'tipo_persona' => (string)$detallado['tipo_persona'],
                'tipo_documento' => (string)$detallado['tipo_documento'],
                'numero_documento' => (string)$detallado['numero_documento'],
                'nombre_completo' => $solicitanteNombre,
            ],
            'enlaces' => [
                'qr_contenido' => url('/consulta?codigo=' . urlencode($codSeg)),
                'cargo_html_url' => url('/tramite/cargo/' . urlencode($codSeg)),
                'consulta_web_url' => url('/consulta/' . urlencode($codSeg)),
            ],
        ], 'Datos del cargo de recepción obtenidos correctamente.');
    }

    private function parseBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        return in_array(strtolower(trim((string)$value)), ['1', 'true', 'si', 'sí', 'yes', 'on'], true);
    }

    /**
     * Normaliza archivos anexos enviados desde Flutter (anexos[], anexos, anexos_0, anexo_1, etc.).
     */
    private function extractAnexosFiles(): array
    {
        $files = [];

        if (isset($_FILES['anexos'])) {
            $anexos = $_FILES['anexos'];
            if (is_array($anexos['name'])) {
                $total = count($anexos['name']);
                for ($i = 0; $i < $total; $i++) {
                    $err = (int)($anexos['error'][$i] ?? UPLOAD_ERR_NO_FILE);
                    if ($err === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    if ($err !== UPLOAD_ERR_OK) {
                        $nombre = basename((string)($anexos['name'][$i] ?? 'anexo'));
                        throw new \RuntimeException("No se pudo cargar el archivo anexo '{$nombre}' (código {$err}).");
                    }
                    $files[] = [
                        'name' => $anexos['name'][$i],
                        'type' => $anexos['type'][$i],
                        'tmp_name' => $anexos['tmp_name'][$i],
                        'error' => $err,
                        'size' => $anexos['size'][$i],
                    ];
                }
            } else {
                $err = (int)($anexos['error'] ?? UPLOAD_ERR_NO_FILE);
                if ($err !== UPLOAD_ERR_NO_FILE) {
                    if ($err !== UPLOAD_ERR_OK) {
                        $nombre = basename((string)($anexos['name'] ?? 'anexo'));
                        throw new \RuntimeException("No se pudo cargar el archivo anexo '{$nombre}' (código {$err}).");
                    }
                    $files[] = $anexos;
                }
            }
        }

        // Soporte adicional por si Flutter envía campos indexados tipo anexo_0 / anexos_1
        foreach ($_FILES as $fieldName => $fileEntry) {
            if ($fieldName === 'archivo_principal' || $fieldName === 'anexos') {
                continue;
            }
            if (!preg_match('/^anexos?[_-]?\d+$/i', (string)$fieldName) || is_array($fileEntry['name'])) {
                continue;
            }
            $err = (int)($fileEntry['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($err === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($err !== UPLOAD_ERR_OK) {
                $nombre = basename((string)($fileEntry['name'] ?? 'anexo'));
                throw new \RuntimeException("No se pudo cargar el archivo anexo '{$nombre}' (código {$err}).");
            }
            $files[] = $fileEntry;
        }

        return $files;
    }

    private function formatDocumentoPublico(array $doc): array
    {
        return [
            'nombre_original' => (string)$doc['nombre_original'],
            'extension' => strtolower((string)$doc['extension']),
            'tamano_bytes' => (int)$doc['tamano_bytes'],
            'es_principal' => !empty($doc['es_principal']),
        ];
    }
}
