<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Response;
use App\Core\Session;
use App\Models\Documento;
use App\Models\Expediente;
use App\Models\Movimiento;
use App\Models\TipoTramite;

class ConsultaController extends Controller
{
    private Expediente $expedienteModel;
    private Movimiento $movimientoModel;
    private Documento $documentoModel;
    private TipoTramite $tipoTramiteModel;

    public function __construct()
    {
        $this->expedienteModel = new Expediente();
        $this->movimientoModel = new Movimiento();
        $this->documentoModel = new Documento();
        $this->tipoTramiteModel = new TipoTramite();
    }

    public function home(): void
    {
        $tramitesFrecuentes = $this->tipoTramiteModel->masDemandadosVirtuales(6);

        $this->render('public.home', [
            'pageTitle' => 'Mesa de Partes Virtual - Inicio',
            'tramites' => $tramitesFrecuentes
        ], 'public');
    }

    public function tramites(): void
    {
        $tramites = $this->tipoTramiteModel->allActivosVirtuales();

        $this->render('public.tramites', [
            'pageTitle' => 'Todos los Tipos de Trámite',
            'tramites' => $tramites
        ], 'public');
    }

    public function index(): void
    {
        $codigoPrellenado = trim($_GET['codigo'] ?? '');
        $expedientePrellenado = trim($_GET['expediente'] ?? '');

        // Si pasaron en 'codigo' algo con formato de expediente (ej. EXP-...)
        if (!empty($codigoPrellenado) && (str_starts_with(strtoupper($codigoPrellenado), 'EXP') || str_contains($codigoPrellenado, '-'))) {
            if (empty($expedientePrellenado)) {
                $expedientePrellenado = $codigoPrellenado;
                $codigoPrellenado = '';
            }
        }

        $this->render('public.consulta', [
            'pageTitle' => 'Consulta de Trámite y Seguimiento',
            'codigoPrellenado' => $codigoPrellenado,
            'expedientePrellenado' => $expedientePrellenado
        ], 'public');
    }

    public function buscar(): void
    {
        $numeroExpediente = strtoupper(trim($_POST['numero_expediente'] ?? ''));
        $codigoSeguimiento = strtoupper(trim($_POST['codigo_seguimiento'] ?? ''));
        $criterioLegacy = strtoupper(trim($_POST['codigo'] ?? ''));
        $documentoIdentidad = trim($_POST['documento'] ?? '');

        // Soporte de compatibilidad por si se envía 'codigo'
        if (empty($numeroExpediente) && empty($codigoSeguimiento) && !empty($criterioLegacy)) {
            if (str_starts_with($criterioLegacy, 'EXP') || str_contains($criterioLegacy, '-')) {
                $numeroExpediente = $criterioLegacy;
            } else {
                $codigoSeguimiento = $criterioLegacy;
            }
        }

        if (empty($numeroExpediente) && empty($codigoSeguimiento)) {
            Session::setFlash('error', 'Por favor ingresa tu Número de Expediente o tu Código de Seguimiento.');
            $this->redirect('/consulta');
        }

        $expediente = null;

        // Si proporcionó ambos, verificar que coincidan exactamente con el mismo expediente
        if (!empty($numeroExpediente) && !empty($codigoSeguimiento)) {
            $expediente = $this->expedienteModel->findByExpedienteYCodigo($numeroExpediente, $codigoSeguimiento);
            if (!$expediente) {
                Session::setFlash('error', "El expediente '{$numeroExpediente}' y el código '{$codigoSeguimiento}' no corresponden al mismo trámite. Verifica los datos en tu cargo.");
                $this->redirect('/consulta');
            }
        } elseif (!empty($numeroExpediente)) {
            $expediente = $this->expedienteModel->findByNumeroExpediente($numeroExpediente);
        } else {
            $expediente = $this->expedienteModel->findByCodigoSeguimiento($codigoSeguimiento);
        }

        if (!$expediente) {
            $buscado = !empty($numeroExpediente) ? $numeroExpediente : $codigoSeguimiento;
            Session::setFlash('error', "No se encontró ningún expediente con los datos ingresados ('{$buscado}'). Verifica los datos e intenta nuevamente.");
            $this->redirect('/consulta');
        }

        // Si se proporcionó documento de identidad, verificar coincidencia
        if (!empty($documentoIdentidad) && trim($expediente['numero_documento']) !== $documentoIdentidad) {
            Session::setFlash('error', 'El número de documento de identidad no coincide con el titular de este expediente.');
            $this->redirect('/consulta');
        }

        $this->redirect('/consulta/' . urlencode($expediente['codigo_seguimiento']));
    }

    public function detalle(string $codigo): void
    {
        $codigoNormalizado = strtoupper(trim($codigo));
        $expediente = $this->expedienteModel->findByCodigoSeguimiento($codigoNormalizado);

        if (!$expediente) {
            Session::setFlash('error', 'Expediente no encontrado.');
            $this->redirect('/consulta');
        }

        // Trazabilidad pública (solo movimientos públicos, sin notas reservadas de funcionarios)
        $lineaTiempoPublica = $this->movimientoModel->getLineaDeTiempo((int)$expediente['id'], true);

        $this->render('public.detalle', [
            'pageTitle' => 'Estado del Expediente: ' . $expediente['numero_expediente'],
            'expediente' => $expediente,
            'movimientos' => $lineaTiempoPublica
        ], 'public');
    }

    /**
     * Descarga segura de la aplicación móvil oficial (solo Android .apk) con streaming en bloques
     * y soporte HTTP Range para reanudación en redes móviles.
     */
    public function descargarApp(): void
    {
        $apk = androidAppInfo();
        if (!$apk) {
            http_response_code(404);
            Session::setFlash('error', 'La aplicación Android no está disponible para descarga en este momento.');
            $this->redirect('/');
        }

        $filePath = $apk['path'];
        $fileSize = (int)$apk['size_bytes'];

        // Validar cabecera mágica ZIP/APK (PK\x03\x04) para garantizar integridad básica
        $fhCheck = @fopen($filePath, 'rb');
        $magic = $fhCheck ? fread($fhCheck, 4) : '';
        if ($fhCheck) {
            fclose($fhCheck);
        }
        if ($magic !== "PK\x03\x04") {
            http_response_code(500);
            die('Archivo APK inválido o dañado.');
        }

        // Liberar sesión PHP para no bloquear otras pestañas durante descargas grandes
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        @set_time_limit(0);
        @ini_set('zlib.output_compression', 'Off');
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $start = 0;
        $end = $fileSize - 1;
        $isRange = false;

        if (!empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/i', (string)$_SERVER['HTTP_RANGE'], $m)) {
            $rangeStart = $m[1] !== '' ? (int)$m[1] : null;
            $rangeEnd = $m[2] !== '' ? (int)$m[2] : null;

            if ($rangeStart === null && $rangeEnd !== null) {
                // Sufijo: últimos N bytes
                $start = max(0, $fileSize - $rangeEnd);
                $end = $fileSize - 1;
            } else {
                $start = $rangeStart ?? 0;
                $end = ($rangeEnd !== null && $rangeEnd < $fileSize) ? $rangeEnd : ($fileSize - 1);
            }

            if ($start > $end || $start >= $fileSize) {
                http_response_code(416);
                header("Content-Range: bytes */{$fileSize}");
                exit;
            }
            $isRange = true;
        }

        $length = ($end - $start) + 1;

        if ($isRange) {
            http_response_code(206);
            header("Content-Range: bytes {$start}-{$end}/{$fileSize}");
        } else {
            http_response_code(200);
        }

        header('Content-Description: File Transfer');
        header('Content-Type: application/vnd.android.package-archive');
        header('Content-Disposition: attachment; filename="' . $apk['download_name'] . '"');
        header('X-Content-Type-Options: nosniff');
        header('Accept-Ranges: bytes');
        header('Content-Length: ' . $length);
        header('ETag: "' . substr($apk['sha256'], 0, 32) . '"');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', (int)$apk['mtime']) . ' GMT');
        header('Cache-Control: public, max-age=3600');

        if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'HEAD') {
            exit;
        }

        $fp = @fopen($filePath, 'rb');
        if (!$fp) {
            http_response_code(500);
            exit;
        }

        if ($start > 0) {
            fseek($fp, $start);
        }

        $chunkSize = 65536; // 64 KB por bloque
        $remaining = $length;

        while ($remaining > 0 && !feof($fp) && !connection_aborted()) {
            $readLen = (int)min($chunkSize, $remaining);
            $buffer = fread($fp, $readLen);
            if ($buffer === false || $buffer === '') {
                break;
            }
            echo $buffer;
            flush();
            $remaining -= strlen($buffer);
        }

        fclose($fp);
        exit;
    }
}
