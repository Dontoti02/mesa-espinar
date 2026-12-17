<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\CSRF;
use App\Core\Database;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Documento;
use App\Models\Estado;
use App\Models\Expediente;
use App\Models\Movimiento;
use App\Models\TipoTramite;
use App\Services\SmtpMailer;

class TramiteController extends Controller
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

    public function index(): void
    {
        // Generar captcha matemático anti-spam
        $n1 = rand(2, 9);
        $n2 = rand(1, 8);
        Session::set('_captcha_result', $n1 + $n2);

        $tramites = $this->tipoTramiteModel->allActivosVirtuales();

        $this->render('public.tramite', [
            'pageTitle' => 'Presentación de Trámite Virtual',
            'tramites' => $tramites,
            'captchaQuestion' => "¿Cuánto es {$n1} + {$n2}?"
        ], 'public');
    }

    public function store(): void
    {
        $this->validateCSRF();

        // 1. Validar Captcha
        $captchaIngresado = (int)($_POST['captcha'] ?? 0);
        $captchaEsperado = (int)Session::get('_captcha_result', -1);
        if ($captchaIngresado !== $captchaEsperado) {
            Session::set('_old_inputs', $_POST);
            Session::setFlash('error', 'El código de seguridad anti-spam (captcha) es incorrecto. Por favor intenta de nuevo.');
            $this->redirect('/tramite');
        }

        // 2. Validar Declaración Jurada
        if (!isset($_POST['declaracion_veracidad'])) {
            Session::set('_old_inputs', $_POST);
            Session::setFlash('error', 'Debes aceptar la declaración jurada de veracidad de la información.');
            $this->redirect('/tramite');
        }

        // 3. Validaciones de formulario
        $validator = Validator::make($_POST, [
            'tipo_persona' => 'required|in:NATURAL,JURIDICA',
            'numero_documento' => 'required|max:20',
            'nombres' => 'required|max:100',
            'correo' => 'required|email|max:120',
            'telefono' => 'digits|min:6|max:15',
            'tipo_tramite_id' => 'required|integer',
            'asunto' => 'required|max:255',
            'folios' => 'required|integer|min:1',
            'archivo_principal' => 'file_required|file_mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,jfif,png,webp|file_max:25'
        ]);

        if ($validator->fails()) {
            Session::set('_old_inputs', $_POST);
            Session::set('_validation_errors', $validator->errors());
            Session::setFlash('error', 'Corrige los errores señalados en el formulario.');
            $this->redirect('/tramite');
        }

        // Verificar que el tipo de trámite seleccionado exista y esté activo para vía virtual
        $tipoTramiteId = (int)$_POST['tipo_tramite_id'];
        $tipoTramiteValido = $this->tipoTramiteModel->first(
            'id = :id AND activo = 1 AND permite_virtual = 1',
            [':id' => $tipoTramiteId]
        );
        if (!$tipoTramiteValido) {
            Session::set('_old_inputs', $_POST);
            Session::setFlash('error', 'El tipo de documento/trámite seleccionado no está activo o disponible para Mesa de Partes Virtual.');
            $this->redirect('/tramite');
        }

        $this->expedienteModel->beginTransaction();

        try {
            $numeroExpediente = $this->expedienteModel->generarNumeroExpediente();
            $codigoSeguimiento = $this->expedienteModel->generarCodigoSeguimiento();

            // Estado Inicial: RECIBIDO (ID 1)
            $estadoRecibido = $this->estadoModel->findByCodigo('RECIBIDO');
            $estadoRecibidoId = $estadoRecibido ? (int)$estadoRecibido['id'] : 1;

            // Oficina inicial: Mesa de Partes (ID 2)
            $oficinaMesaPartesId = 2;

            $expedienteId = (int)$this->expedienteModel->insert([
                'numero_expediente' => $numeroExpediente,
                'codigo_seguimiento' => $codigoSeguimiento,
                'tipo_persona' => $_POST['tipo_persona'],
                'tipo_documento' => trim($_POST['tipo_documento'] ?? 'DNI'),
                'numero_documento' => trim($_POST['numero_documento']),
                'nombres' => trim($_POST['nombres']),
                'apellidos' => trim($_POST['apellidos'] ?? ''),
                'razon_social' => trim($_POST['razon_social'] ?? ''),
                'correo' => trim($_POST['correo']),
                'telefono' => trim($_POST['telefono'] ?? ''),
                'direccion' => trim($_POST['direccion'] ?? ''),
                'tipo_tramite_id' => $tipoTramiteId,
                'asunto' => trim($_POST['asunto']),
                'descripcion' => trim($_POST['descripcion'] ?? ''),
                'folios' => (int)$_POST['folios'],
                'estado_id' => $estadoRecibidoId,
                'prioridad_id' => 1, // NORMAL por defecto para público
                'oficina_actual_id' => $oficinaMesaPartesId,
                'oficina_responsable_id' => null,
                'usuario_responsable_id' => null,
                'fecha_ingreso' => date('Y-m-d H:i:s'),
                'es_virtual' => 1,
                'activo' => 1
            ]);

            // Guardar archivo principal (es_publico = 1 para que el ciudadano pueda acceder a su propio cargo)
            if (!empty($_FILES['archivo_principal']['tmp_name'])) {
                $this->documentoModel->guardarArchivo(
                    $_FILES['archivo_principal'],
                    $expedienteId,
                    null,
                    true,
                    true,
                    null
                );
            }

            // Guardar anexos
            if (!empty($_FILES['anexos']['name'][0])) {
                $totalAnexos = count($_FILES['anexos']['name']);
                for ($i = 0; $i < $totalAnexos; $i++) {
                    $anexoError = $_FILES['anexos']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
                    if ($anexoError === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    if ($anexoError !== UPLOAD_ERR_OK) {
                        $nombreAnexo = basename($_FILES['anexos']['name'][$i] ?? 'anexo');
                        throw new \RuntimeException("No se pudo cargar el archivo anexo '{$nombreAnexo}' (código {$anexoError}).");
                    }
                    $singleFile = [
                        'name' => $_FILES['anexos']['name'][$i],
                        'type' => $_FILES['anexos']['type'][$i],
                        'tmp_name' => $_FILES['anexos']['tmp_name'][$i],
                        'error' => $anexoError,
                        'size' => $_FILES['anexos']['size'][$i]
                    ];
                    $this->documentoModel->guardarArchivo(
                        $singleFile,
                        $expedienteId,
                        null,
                        false,
                        false,
                        null
                    );
                }
            }

            // Registrar movimiento REGISTRO
            $this->movimientoModel->registrarMovimiento(
                $expedienteId,
                'REGISTRO',
                null,
                $oficinaMesaPartesId,
                null,
                null,
                $estadoRecibidoId,
                'Trámite ingresado virtualmente por el ciudadano a través del portal institucional.',
                true
            );

            // Notificación interna para Mesa de Partes
            $db = Database::getConnection();
            $stmtNotif = $db->prepare("
                INSERT INTO notificaciones (oficina_id, titulo, mensaje, enlace)
                VALUES (:oficina_id, :titulo, :mensaje, :enlace)
            ");
            $stmtNotif->execute([
                ':oficina_id' => $oficinaMesaPartesId,
                ':titulo' => "Nuevo Trámite Virtual: {$numeroExpediente}",
                ':mensaje' => "El solicitante {$_POST['nombres']} ha presentado una solicitud virtual.",
                ':enlace' => url("/expedientes/{$expedienteId}")
            ]);

            logAudit('TRAMITE_VIRTUAL_REGISTRADO', 'Portal Público', (string)$expedienteId, "Expediente {$numeroExpediente} ingresado por la web.");

            $this->expedienteModel->commit();
            Session::remove('_old_inputs');

            // Enviar confirmación por correo si SMTP está activo (no interrumpe el trámite si falla)
            $expedienteCreado = $this->expedienteModel->findDetallado($expedienteId);
            if ($expedienteCreado) {
                SmtpMailer::notificarRegistroExpediente($expedienteCreado);
            }

            $this->redirect('/tramite/exito/' . urlencode($codigoSeguimiento));

        } catch (\Throwable $e) {
            $this->expedienteModel->rollBack();
            Session::setFlash('error', "Ocurrió un problema al procesar tu trámite: " . $e->getMessage());
            $this->redirect('/tramite');
        }
    }

    public function exito(string $codigo): void
    {
        $expediente = $this->expedienteModel->findByCodigoSeguimiento($codigo);

        if (!$expediente) {
            Session::setFlash('error', 'Expediente no encontrado.');
            $this->redirect('/tramite');
        }

        $this->render('public.exito', [
            'pageTitle' => 'Trámite Registrado Exitosamente',
            'expediente' => $expediente
        ], 'public');
    }

    public function descargarCargo(string $codigo): void
    {
        $expediente = $this->expedienteModel->findByCodigoSeguimiento($codigo);

        if (!$expediente) {
            die("Expediente no encontrado.");
        }

        $expedienteDetallado = $this->expedienteModel->findDetallado((int)$expediente['id']);

        $this->render('expedientes.cargo', [
            'pageTitle' => 'Cargo de Recepción - ' . $expediente['numero_expediente'],
            'expediente' => $expedienteDetallado
        ], 'none');
    }

    public function buscarSolicitante(): void
    {
        $token = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!CSRF::validate($token)) {
            $this->json(['found' => false, 'error' => 'Sesión expirada. Recarga la página e intenta nuevamente.'], 403);
        }

        // Límite básico de consultas por sesión para prevenir abuso (máx. 30 por minuto)
        $ahora = time();
        $hits = Session::get('_dni_lookup_hits', []);
        if (!is_array($hits)) {
            $hits = [];
        }
        $hits = array_values(array_filter($hits, static fn($ts) => ($ahora - (int)$ts) < 60));
        if (count($hits) >= 30) {
            $this->json(['found' => false, 'error' => 'Demasiadas búsquedas seguidas. Espera unos segundos.'], 429);
        }
        $hits[] = $ahora;
        Session::set('_dni_lookup_hits', $hits);

        $input = $_POST;
        if (empty($input)) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode((string)$raw, true);
            if (is_array($decoded)) {
                $input = $decoded;
            }
        }

        $tipoDocumento = strtoupper(trim((string)($input['tipo_documento'] ?? 'DNI')));
        $numeroDocumento = trim((string)($input['numero_documento'] ?? ''));

        if (!in_array($tipoDocumento, ['DNI', 'RUC', 'CE', 'PASAPORTE'], true)) {
            $this->json(['found' => false]);
        }

        $formatoValido = match ($tipoDocumento) {
            'DNI' => preg_match('/^\d{8}$/', $numeroDocumento) === 1,
            'RUC' => preg_match('/^\d{11}$/', $numeroDocumento) === 1,
            default => preg_match('/^[A-Za-z0-9\-]{6,20}$/', $numeroDocumento) === 1,
        };

        if (!$formatoValido) {
            $this->json(['found' => false]);
        }

        $solicitante = $this->expedienteModel->findUltimosDatosSolicitante($numeroDocumento, $tipoDocumento);
        if (!$solicitante) {
            $this->json(['found' => false]);
        }

        $this->json([
            'found' => true,
            'solicitante' => $solicitante
        ]);
    }
}
