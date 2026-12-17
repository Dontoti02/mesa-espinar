<?php

namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Cliente SMTP nativo en PHP (sin dependencias externas) con soporte para
 * STARTTLS (587), SSL/TLS implícito (465), AUTH LOGIN / AUTH PLAIN y correo HTML UTF-8.
 */
class SmtpMailer
{
    private string $host;
    private int $port;
    private string $encryption;
    private string $username;
    private string $password;
    private string $fromEmail;
    private string $fromName;
    private bool $active;
    private int $timeout;

    public function __construct(array $config, int $timeout = 12)
    {
        $this->host = trim((string)($config['host'] ?? ''));
        $this->port = (int)($config['puerto'] ?? $config['port'] ?? 587);
        $this->encryption = strtolower(trim((string)($config['cifrado'] ?? $config['encryption'] ?? 'tls')));
        $this->username = trim((string)($config['usuario'] ?? $config['username'] ?? ''));
        $this->password = (string)($config['password'] ?? '');
        $this->fromEmail = trim((string)($config['remitente_correo'] ?? $config['from_email'] ?? ''));
        $this->fromName = trim((string)($config['remitente_nombre'] ?? $config['from_name'] ?? 'Mesa de Partes Virtual'));
        $this->active = !empty($config['activo']);
        $this->timeout = max(5, $timeout);

        // Google muestra contraseñas de aplicación en grupos separados por espacios (xxxx xxxx xxxx xxxx)
        if ($this->password !== '' && stripos($this->host, 'gmail.com') !== false) {
            $this->password = str_replace(' ', '', trim($this->password));
        }
    }

    public static function fromDatabase(): ?self
    {
        try {
            $db = Database::getConnection();
            $row = $db->query("SELECT * FROM configuracion_smtp WHERE id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return null;
            }
            return new self($row);
        } catch (\Throwable $e) {
            error_log('SmtpMailer: no se pudo leer configuracion_smtp: ' . $e->getMessage());
            return null;
        }
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function isConfigured(): bool
    {
        return $this->host !== '' && $this->port > 0 && filter_var($this->fromEmail, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Envía un correo electrónico por SMTP real. Lanza \RuntimeException con mensaje claro si falla.
     */
    public function send(
        string $toEmail,
        string $subject,
        string $htmlBody,
        ?string $textBody = null,
        ?string $toName = null
    ): void {
        $toEmail = $this->sanitizeAddress($toEmail);
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('La dirección de correo destinatario no es válida.');
        }

        if (!$this->isConfigured()) {
            throw new \RuntimeException('La configuración SMTP está incompleta. Verifica Host, Puerto y Correo Remitente.');
        }

        if ($this->username !== '' && $this->password === '') {
            throw new \RuntimeException('Falta ingresar la contraseña SMTP. Si usas Gmail, ingresa una Contraseña de aplicación de 16 caracteres.');
        }

        if (($this->encryption === 'tls' || $this->encryption === 'ssl') && !extension_loaded('openssl')) {
            throw new \RuntimeException('La extensión OpenSSL de PHP no está habilitada en el servidor para usar cifrado TLS/SSL.');
        }

        $fromEmail = $this->sanitizeAddress($this->fromEmail);
        $fromName = $this->sanitizeHeader($this->fromName !== '' ? $this->fromName : 'Mesa de Partes Virtual');
        $subjectClean = $this->sanitizeHeader($subject);

        $scheme = ($this->encryption === 'ssl') ? 'ssl' : 'tcp';
        $remote = sprintf('%s://%s:%d', $scheme, $this->host, $this->port);

        $contextOptions = [
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
                'peer_name' => $this->host,
            ],
        ];
        $context = stream_context_create($contextOptions);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            $remote,
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!$socket) {
            throw new \RuntimeException(
                "No se pudo conectar al servidor SMTP ({$this->host}:{$this->port}): {$errstr} (código {$errno})."
            );
        }

        stream_set_timeout($socket, $this->timeout);

        try {
            // 1. Saludo inicial del servidor (220)
            $this->expectResponse($socket, [220], 'conexión inicial');

            $ehloHost = $this->resolveEhloHost();

            // 2. EHLO inicial
            $ehloResp = $this->command($socket, "EHLO {$ehloHost}", [250], 'EHLO');

            // 3. Negociación STARTTLS si cifrado = tls
            if ($this->encryption === 'tls') {
                if (stripos($ehloResp, 'STARTTLS') === false) {
                    throw new \RuntimeException("El servidor {$this->host}:{$this->port} no soporta STARTTLS. Prueba con cifrado SSL en el puerto 465.");
                }
                $this->command($socket, 'STARTTLS', [220], 'STARTTLS');

                $cryptoMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }

                $cryptoOk = @stream_socket_enable_crypto($socket, true, $cryptoMethod);
                if ($cryptoOk !== true) {
                    $lastErr = error_get_last()['message'] ?? 'fallo en negociación TLS';
                    throw new \RuntimeException("No se pudo establecer el cifrado TLS con {$this->host}: {$lastErr}");
                }

                // Re-enviar EHLO después de STARTTLS (obligatorio por RFC 3207)
                $ehloResp = $this->command($socket, "EHLO {$ehloHost}", [250], 'EHLO post-TLS');
            }

            // 4. Autenticación SMTP si hay usuario configurado
            if ($this->username !== '') {
                $this->authenticate($socket, $ehloResp);
            }

            // 5. Sobre SMTP (MAIL FROM / RCPT TO / DATA)
            $this->command($socket, "MAIL FROM:<{$fromEmail}>", [250], 'MAIL FROM');
            $this->command($socket, "RCPT TO:<{$toEmail}>", [250, 251], 'RCPT TO');
            $this->command($socket, 'DATA', [354], 'DATA');

            // 6. Construir mensaje MIME multipart/alternative UTF-8 (base64 para evitar problemas de acentos y dot-stuffing)
            $plainText = $textBody ?? trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>', '</tr>'], "\n", $htmlBody)), ENT_QUOTES, 'UTF-8'));
            $boundary = 'b1_' . bin2hex(random_bytes(12));
            $msgIdDomain = preg_replace('/[^a-zA-Z0-9\.\-]/', '', $ehloHost) ?: 'localhost';
            $messageId = sprintf('<%s.%s@%s>', date('YmdHis'), bin2hex(random_bytes(6)), $msgIdDomain);

            $toHeader = ($toName !== null && trim($toName) !== '')
                ? sprintf('%s <%s>', $this->encodeHeader($this->sanitizeHeader($toName)), $toEmail)
                : $toEmail;

            $headers = [
                'Date: ' . date('r'),
                'Message-ID: ' . $messageId,
                'From: ' . sprintf('%s <%s>', $this->encodeHeader($fromName), $fromEmail),
                'Reply-To: ' . $fromEmail,
                'To: ' . $toHeader,
                'Subject: ' . $this->encodeHeader($subjectClean),
                'MIME-Version: 1.0',
                'X-Mailer: MesaDePartes-SMTP/1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            ];

            $payload = implode("\r\n", $headers) . "\r\n\r\n";
            $payload .= "--{$boundary}\r\n";
            $payload .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $payload .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $payload .= chunk_split(base64_encode($plainText), 76, "\r\n") . "\r\n";
            $payload .= "--{$boundary}\r\n";
            $payload .= "Content-Type: text/html; charset=UTF-8\r\n";
            $payload .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $payload .= chunk_split(base64_encode($htmlBody), 76, "\r\n") . "\r\n";
            $payload .= "--{$boundary}--\r\n";

            $this->writeRaw($socket, $payload . "\r\n.\r\n");
            $this->expectResponse($socket, [250], 'envío del mensaje');

            // 7. Cierre limpio
            @$this->writeRaw($socket, "QUIT\r\n");
        } finally {
            @fclose($socket);
        }
    }

    /**
     * Envía un correo de prueba institucional usando la configuración actual.
     */
    public function enviarPrueba(string $toEmail): void
    {
        $sigla = (string)config('institucion_sigla', 'IESTP ESPINAR');
        $nombreInst = (string)config('institucion_nombre', 'IESTP ESPINAR');
        $fecha = date('d/m/Y H:i:s');

        $contenido = "
            <p style='margin: 0 0 14px;'>Este es un correo de prueba enviado correctamente desde el sistema de <strong>Mesa de Partes Virtual</strong>.</p>
            <div style='background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; margin: 16px 0;'>
                <div style='font-size: 13px; color: #475569; margin-bottom: 6px;'><strong>Servidor SMTP:</strong> " . htmlspecialchars($this->host, ENT_QUOTES, 'UTF-8') . ":{$this->port} (" . strtoupper($this->encryption) . ")</div>
                <div style='font-size: 13px; color: #475569; margin-bottom: 6px;'><strong>Remitente:</strong> " . htmlspecialchars($this->fromEmail, ENT_QUOTES, 'UTF-8') . "</div>
                <div style='font-size: 13px; color: #475569;'><strong>Fecha y hora:</strong> {$fecha}</div>
            </div>
            <p style='margin: 0; font-size: 13px; color: #475569;'>La conexión y autenticación SMTP funcionan correctamente. El sistema ya puede enviar confirmaciones y notificaciones automáticas.</p>
        ";

        $html = self::buildInstitutionalTemplate(
            'Prueba de Configuración SMTP Exitosa',
            $contenido,
            null,
            null
        );

        $this->send(
            $toEmail,
            "[{$sigla}] Prueba de conexión SMTP - {$nombreInst}",
            $html
        );
    }

    /**
     * Envía confirmación automática al solicitante cuando se registra un expediente (virtual o presencial).
     * Nunca lanza excepciones para no interrumpir el registro del trámite.
     */
    public static function notificarRegistroExpediente(array $expediente): bool
    {
        try {
            $mailer = self::fromDatabase();
            if (!$mailer || !$mailer->isActive() || !$mailer->isConfigured()) {
                return false;
            }

            $correo = trim((string)($expediente['correo'] ?? ''));
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                return false;
            }

            $sigla = (string)config('institucion_sigla', 'IESTP ESPINAR');
            $solicitante = ($expediente['tipo_persona'] ?? 'NATURAL') === 'JURIDICA'
                ? trim((string)($expediente['razon_social'] ?? 'Solicitante'))
                : trim((string)($expediente['nombres'] ?? '') . ' ' . (string)($expediente['apellidos'] ?? ''));
            $numExp = (string)($expediente['numero_expediente'] ?? '');
            $codSeg = (string)($expediente['codigo_seguimiento'] ?? '');
            $tipoDoc = expedienteTipoDocumento($expediente);
            $asunto = expedienteAsunto($expediente);
            $fecha = formatDateTime($expediente['fecha_ingreso'] ?? date('Y-m-d H:i:s'));
            $consultaUrl = url('/consulta/' . urlencode($codSeg));
            $cargoUrl = url('/tramite/cargo/' . urlencode($codSeg));

            $contenido = "
                <p style='margin: 0 0 14px;'>Estimado(a) <strong>" . htmlspecialchars($solicitante, ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                <p style='margin: 0 0 14px;'>Confirmamos que su documento ha sido registrado correctamente en nuestra <strong>Mesa de Partes Virtual</strong>.</p>
                <table role='presentation' width='100%' cellspacing='0' cellpadding='0' style='background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; margin: 16px 0;'>
                    <tr>
                        <td style='padding: 14px 16px; font-size: 13px; color: #334155; line-height: 1.7;'>
                            <div><strong>Número de Expediente:</strong> <span style='color: #0B4F8A; font-size: 15px;'>" . htmlspecialchars($numExp, ENT_QUOTES, 'UTF-8') . "</span></div>
                            <div><strong>Código de Seguimiento:</strong> <code style='background: #e2e8f0; padding: 2px 6px; border-radius: 4px; font-weight: bold;'>" . htmlspecialchars($codSeg, ENT_QUOTES, 'UTF-8') . "</code></div>
                            <div><strong>Tipo de Documento:</strong> " . htmlspecialchars($tipoDoc, ENT_QUOTES, 'UTF-8') . "</div>
                            <div><strong>Asunto:</strong> " . htmlspecialchars($asunto, ENT_QUOTES, 'UTF-8') . "</div>
                            <div><strong>Fecha y Hora de Ingreso:</strong> {$fecha}</div>
                        </td>
                    </tr>
                </table>
                <p style='margin: 0 0 10px; font-size: 13px; color: #475569;'>Conserve su número de expediente y código de seguimiento para consultar el avance de su trámite en línea o descargar su cargo oficial:</p>
                <p style='margin: 0; font-size: 13px;'><a href='" . htmlspecialchars($cargoUrl, ENT_QUOTES, 'UTF-8') . "' style='color: #0B4F8A; font-weight: 600;'>Descargar / Imprimir Cargo de Recepción</a></p>
            ";

            $html = self::buildInstitutionalTemplate(
                'Confirmación de Registro de Trámite',
                $contenido,
                'Consultar Seguimiento en Línea',
                $consultaUrl
            );

            $mailer->send(
                $correo,
                "[{$sigla}] Cargo de Recepción - Expediente {$numExp}",
                $html,
                null,
                $solicitante
            );

            return true;
        } catch (\Throwable $e) {
            error_log('SmtpMailer::notificarRegistroExpediente fallo: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Envía notificación al ciudadano ante cambios relevantes (derivación, observación/devolución, finalización).
     * Nunca lanza excepciones para no afectar el flujo administrativo.
     */
    public static function notificarEstadoExpediente(
        array $expediente,
        string $estadoTitulo,
        string $detalleMensaje,
        string $colorEstado = '#0B4F8A'
    ): bool {
        try {
            $mailer = self::fromDatabase();
            if (!$mailer || !$mailer->isActive() || !$mailer->isConfigured()) {
                return false;
            }

            $correo = trim((string)($expediente['correo'] ?? ''));
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                return false;
            }

            $sigla = (string)config('institucion_sigla', 'IESTP ESPINAR');
            $solicitante = ($expediente['tipo_persona'] ?? 'NATURAL') === 'JURIDICA'
                ? trim((string)($expediente['razon_social'] ?? 'Solicitante'))
                : trim((string)($expediente['nombres'] ?? '') . ' ' . (string)($expediente['apellidos'] ?? ''));
            $numExp = (string)($expediente['numero_expediente'] ?? '');
            $codSeg = (string)($expediente['codigo_seguimiento'] ?? '');
            $asunto = expedienteAsunto($expediente);
            $consultaUrl = url('/consulta/' . urlencode($codSeg));

            $contenido = "
                <p style='margin: 0 0 14px;'>Estimado(a) <strong>" . htmlspecialchars($solicitante, ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                <p style='margin: 0 0 14px;'>Le informamos que su expediente <strong>" . htmlspecialchars($numExp, ENT_QUOTES, 'UTF-8') . "</strong> presenta una actualización:</p>
                <div style='margin: 14px 0;'>
                    <span style='display: inline-block; background: {$colorEstado}; color: #ffffff; font-size: 12px; font-weight: 700; padding: 6px 12px; border-radius: 6px; letter-spacing: 0.3px;'>
                        " . htmlspecialchars($estadoTitulo, ENT_QUOTES, 'UTF-8') . "
                    </span>
                </div>
                <table role='presentation' width='100%' cellspacing='0' cellpadding='0' style='background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; margin: 14px 0;'>
                    <tr>
                        <td style='padding: 14px 16px; font-size: 13px; color: #334155; line-height: 1.7;'>
                            <div><strong>Expediente:</strong> " . htmlspecialchars($numExp, ENT_QUOTES, 'UTF-8') . "</div>
                            <div><strong>Asunto:</strong> " . htmlspecialchars($asunto, ENT_QUOTES, 'UTF-8') . "</div>
                            <div style='margin-top: 8px; padding-top: 8px; border-top: 1px solid #e2e8f0;'><strong>Detalle / Comunicación:</strong><br>" . nl2br(htmlspecialchars($detalleMensaje, ENT_QUOTES, 'UTF-8')) . "</div>
                        </td>
                    </tr>
                </table>
            ";

            $html = self::buildInstitutionalTemplate(
                "Actualización de Expediente: {$estadoTitulo}",
                $contenido,
                'Ver Trazabilidad Completa',
                $consultaUrl
            );

            $mailer->send(
                $correo,
                "[{$sigla}] Expediente {$numExp} - {$estadoTitulo}",
                $html,
                null,
                $solicitante
            );

            return true;
        } catch (\Throwable $e) {
            error_log('SmtpMailer::notificarEstadoExpediente fallo: ' . $e->getMessage());
            return false;
        }
    }

    private static function buildInstitutionalTemplate(
        string $titulo,
        string $cuerpoHtml,
        ?string $ctaLabel = null,
        ?string $ctaUrl = null
    ): string {
        $primary = (string)config('color_primario', '#0B4F8A');
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $primary)) {
            $primary = '#0B4F8A';
        }
        $instNombre = htmlspecialchars((string)config('institucion_nombre', 'IESTP ESPINAR'), ENT_QUOTES, 'UTF-8');
        $instSigla = htmlspecialchars((string)config('institucion_sigla', 'IESTP ESPINAR'), ENT_QUOTES, 'UTF-8');
        $instDir = htmlspecialchars((string)config('institucion_direccion', 'Espinar, Cusco, Perú'), ENT_QUOTES, 'UTF-8');
        $instCorreo = htmlspecialchars((string)config('institucion_correo', 'mesadepartes@iestpespinar.edu.pe'), ENT_QUOTES, 'UTF-8');
        $tituloEsc = htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8');

        $ctaHtml = '';
        if ($ctaLabel && $ctaUrl) {
            $ctaHtml = "
                <div style='text-align: center; margin: 24px 0 8px;'>
                    <a href='" . htmlspecialchars($ctaUrl, ENT_QUOTES, 'UTF-8') . "' style='display: inline-block; background: {$primary}; color: #ffffff; text-decoration: none; font-weight: 600; font-size: 14px; padding: 12px 24px; border-radius: 8px;'>
                        " . htmlspecialchars($ctaLabel, ENT_QUOTES, 'UTF-8') . "
                    </a>
                </div>
            ";
        }

        return "<!DOCTYPE html>
<html lang='es'>
<head><meta charset='UTF-8'></head>
<body style='margin: 0; padding: 24px 12px; background-color: #f1f5f9; font-family: Segoe UI, Arial, sans-serif; color: #1e293b;'>
    <table role='presentation' width='100%' cellspacing='0' cellpadding='0' style='max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0;'>
        <tr>
            <td style='background: {$primary}; padding: 22px 24px; color: #ffffff;'>
                <div style='font-size: 12px; text-transform: uppercase; letter-spacing: 0.8px; opacity: 0.9;'>Mesa de Partes Virtual</div>
                <div style='font-size: 18px; font-weight: 700; margin-top: 4px;'>{$instSigla}</div>
            </td>
        </tr>
        <tr>
            <td style='padding: 26px 24px; font-size: 14px; line-height: 1.6; color: #1e293b;'>
                <h2 style='margin: 0 0 16px; font-size: 17px; color: {$primary};'>{$tituloEsc}</h2>
                {$cuerpoHtml}
                {$ctaHtml}
            </td>
        </tr>
        <tr>
            <td style='background: #f8fafc; padding: 16px 24px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b; text-align: center;'>
                <div style='font-weight: 600; color: #334155;'>{$instNombre}</div>
                <div>{$instDir} • {$instCorreo}</div>
                <div style='margin-top: 4px;'>Este mensaje fue generado automáticamente por el Sistema de Mesa de Partes Virtual.</div>
            </td>
        </tr>
    </table>
</body>
</html>";
    }

    private function authenticate($socket, string $ehloResp): void
    {
        $soportaLogin = stripos($ehloResp, 'LOGIN') !== false;
        $soportaPlain = stripos($ehloResp, 'PLAIN') !== false;

        try {
            if ($soportaLogin || !$soportaPlain) {
                $this->command($socket, 'AUTH LOGIN', [334], 'AUTH LOGIN');
                $this->command($socket, base64_encode($this->username), [334], 'usuario SMTP');
                $this->command($socket, base64_encode($this->password), [235], 'contraseña SMTP');
            } else {
                $token = base64_encode("\0{$this->username}\0{$this->password}");
                $this->command($socket, "AUTH PLAIN {$token}", [235], 'AUTH PLAIN');
            }
        } catch (\RuntimeException $e) {
            if (str_contains($e->getMessage(), '535') && stripos($this->host, 'gmail.com') !== false) {
                throw new \RuntimeException(
                    "Gmail rechazó el acceso (error 535: usuario o contraseña incorrectos). " .
                    "Para usar smtp.gmail.com debes activar la Verificación en 2 pasos en tu cuenta de Google y generar una " .
                    "'Contraseña de aplicación' de 16 caracteres (no funciona con la contraseña normal del correo)."
                );
            }
            throw $e;
        }
    }

    private function command($socket, string $cmd, array $expectedCodes, string $stage): string
    {
        $this->writeRaw($socket, $cmd . "\r\n");
        return $this->expectResponse($socket, $expectedCodes, $stage);
    }

    private function writeRaw($socket, string $data): void
    {
        $total = strlen($data);
        $written = 0;
        while ($written < $total) {
            $bytes = @fwrite($socket, substr($data, $written));
            if ($bytes === false || $bytes === 0) {
                throw new \RuntimeException('Se interrumpió la escritura hacia el servidor SMTP.');
            }
            $written += $bytes;
        }
    }

    private function expectResponse($socket, array $expectedCodes, string $stage): string
    {
        $response = '';
        while (($line = @fgets($socket, 2048)) !== false) {
            $response .= $line;
            // En SMTP, las líneas intermedias tienen guion en la posición 3 (ej. "250-SIZE"), la última tiene espacio ("250 OK")
            if (strlen($line) < 4 || $line[3] === ' ' || $line[3] === "\r" || $line[3] === "\n") {
                break;
            }
        }

        if ($response === '') {
            $meta = stream_get_meta_data($socket);
            if (!empty($meta['timed_out'])) {
                throw new \RuntimeException("Tiempo de espera agotado esperando respuesta del servidor SMTP en la etapa '{$stage}'.");
            }
            throw new \RuntimeException("El servidor SMTP cerró la conexión inesperadamente en la etapa '{$stage}'.");
        }

        $code = (int)substr(trim($response), 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            $detalle = trim(preg_replace('/\s+/', ' ', $response));
            throw new \RuntimeException("Error SMTP ({$code}) en {$stage}: {$detalle}");
        }

        return $response;
    }

    private function resolveEhloHost(): string
    {
        $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? gethostname() ?: 'localhost';
        $host = explode(':', $host)[0];
        $host = preg_replace('/[^a-zA-Z0-9\.\-]/', '', $host);
        return $host !== '' ? $host : 'localhost';
    }

    private function sanitizeAddress(string $email): string
    {
        return trim(str_replace(["\r", "\n", '<', '>'], '', $email));
    }

    private function sanitizeHeader(string $value): string
    {
        return trim(str_replace(["\r", "\n"], ' ', $value));
    }

    private function encodeHeader(string $text): string
    {
        if (preg_match('/[^\x20-\x7E]/', $text)) {
            return '=?UTF-8?B?' . base64_encode($text) . '?=';
        }
        return $text;
    }
}
