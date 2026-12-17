<?php

namespace ApiPublica\Controllers;

use ApiPublica\Support\ApiResponse;
use ApiPublica\Support\RateLimiter;
use App\Models\Expediente;
use App\Models\Movimiento;

class ConsultaApiController
{
    private Expediente $expedienteModel;
    private Movimiento $movimientoModel;

    public function __construct()
    {
        $this->expedienteModel = new Expediente();
        $this->movimientoModel = new Movimiento();
    }

    public function buscar(): void
    {
        RateLimiter::check('consulta', 40, 60);

        $input = apiRequestInput();
        $numeroExpediente = strtoupper(trim((string)($input['numero_expediente'] ?? '')));
        $codigoSeguimiento = strtoupper(trim((string)($input['codigo_seguimiento'] ?? '')));
        $criterioLegacy = strtoupper(trim((string)($input['codigo'] ?? '')));
        $documentoIdentidad = trim((string)($input['numero_documento'] ?? $input['documento'] ?? ''));

        if ($numeroExpediente === '' && $codigoSeguimiento === '' && $criterioLegacy !== '') {
            if (str_starts_with($criterioLegacy, 'EXP') || str_contains($criterioLegacy, '-')) {
                $numeroExpediente = $criterioLegacy;
            } else {
                $codigoSeguimiento = $criterioLegacy;
            }
        }

        if ($numeroExpediente === '' && $codigoSeguimiento === '') {
            ApiResponse::validationError([
                'numero_expediente' => ['Ingresa tu Número de Expediente o tu Código de Seguimiento.'],
            ], 'Debes ingresar un número de expediente o código de seguimiento.');
        }

        $expediente = null;

        if ($numeroExpediente !== '' && $codigoSeguimiento !== '') {
            $expediente = $this->expedienteModel->findByExpedienteYCodigo($numeroExpediente, $codigoSeguimiento);
            if (!$expediente) {
                ApiResponse::notFound(
                    "El expediente '{$numeroExpediente}' y el código '{$codigoSeguimiento}' no corresponden al mismo trámite. Verifica los datos en tu cargo."
                );
            }
        } elseif ($numeroExpediente !== '') {
            $expediente = $this->expedienteModel->findByNumeroExpediente($numeroExpediente);
        } else {
            $expediente = $this->expedienteModel->findByCodigoSeguimiento($codigoSeguimiento);
        }

        if (!$expediente) {
            $buscado = $numeroExpediente !== '' ? $numeroExpediente : $codigoSeguimiento;
            ApiResponse::notFound("No se encontró ningún expediente con los datos ingresados ('{$buscado}').");
        }

        if ($documentoIdentidad !== '' && trim((string)$expediente['numero_documento']) !== $documentoIdentidad) {
            ApiResponse::error(
                'El número de documento de identidad no coincide con el titular de este expediente.',
                403,
                ['numero_documento' => ['El documento no coincide con el titular registrado.']],
                'DOCUMENT_MISMATCH'
            );
        }

        ApiResponse::ok($this->buildPublicTrackingPayload($expediente), 'Expediente encontrado.');
    }

    public function detalle(string $codigo): void
    {
        RateLimiter::check('consulta', 40, 60);

        $codigoNormalizado = strtoupper(trim($codigo));
        $documentoIdentidad = trim((string)($_GET['documento'] ?? $_GET['numero_documento'] ?? ''));

        $expediente = $this->expedienteModel->findByCodigoSeguimiento($codigoNormalizado);
        if (!$expediente) {
            ApiResponse::notFound('Expediente no encontrado.');
        }

        if ($documentoIdentidad !== '' && trim((string)$expediente['numero_documento']) !== $documentoIdentidad) {
            ApiResponse::error(
                'El número de documento de identidad no coincide con el titular de este expediente.',
                403,
                ['numero_documento' => ['El documento no coincide con el titular registrado.']],
                'DOCUMENT_MISMATCH'
            );
        }

        ApiResponse::ok($this->buildPublicTrackingPayload($expediente), 'Detalle de seguimiento del expediente.');
    }

    private function buildPublicTrackingPayload(array $expediente): array
    {
        // Solo movimientos marcados como públicos (es_publico = 1), nunca notas reservadas de funcionarios
        $movimientosRaw = $this->movimientoModel->getLineaDeTiempo((int)$expediente['id'], true);
        $movimientos = array_map(static function (array $m): array {
            return [
                'tipo_movimiento' => (string)($m['tipo_movimiento'] ?? ''),
                'estado' => [
                    'nombre' => (string)($m['estado_nvo_nombre'] ?? ''),
                    'color' => (string)($m['estado_nvo_color'] ?? '#0B4F8A'),
                ],
                'oficina_origen' => !empty($m['oficina_origen_sigla']) ? [
                    'sigla' => (string)$m['oficina_origen_sigla'],
                    'nombre' => (string)($m['oficina_origen_nombre'] ?? ''),
                ] : null,
                'oficina_destino' => [
                    'sigla' => (string)($m['oficina_destino_sigla'] ?? 'MP'),
                    'nombre' => (string)($m['oficina_destino_nombre'] ?? 'Mesa de Partes'),
                ],
                'observacion' => trim((string)($m['observacion'] ?? '')),
                'fecha' => (string)($m['created_at'] ?? ''),
                'fecha_legible' => formatDateTime($m['created_at'] ?? null),
            ];
        }, $movimientosRaw);

        $codSeg = (string)$expediente['codigo_seguimiento'];

        return [
            'expediente' => [
                'numero_expediente' => (string)$expediente['numero_expediente'],
                'codigo_seguimiento' => $codSeg,
                'tipo_documento_tramite' => expedienteTipoDocumento($expediente),
                'asunto' => expedienteAsunto($expediente),
                'folios' => (int)($expediente['folios'] ?? 1),
                'modalidad' => (int)($expediente['es_virtual'] ?? 1) === 1 ? 'Virtual' : 'Presencial',
                'fecha_ingreso' => (string)$expediente['fecha_ingreso'],
                'fecha_ingreso_legible' => formatDateTime($expediente['fecha_ingreso']),
                'ultima_actualizacion' => (string)($expediente['updated_at'] ?? $expediente['fecha_ingreso']),
                'ultima_actualizacion_legible' => formatDateTime($expediente['updated_at'] ?? $expediente['fecha_ingreso']),
                'estado' => [
                    'codigo' => (string)($expediente['estado_codigo'] ?? ''),
                    'nombre' => (string)($expediente['estado_nombre'] ?? ''),
                    'color' => (string)($expediente['estado_color'] ?? '#0B4F8A'),
                    'icono' => (string)($expediente['estado_icono'] ?? 'bi-check2-circle'),
                ],
                'oficina_actual' => [
                    'nombre' => (string)($expediente['oficina_actual_nombre'] ?? 'Mesa de Partes'),
                    'sigla' => (string)($expediente['oficina_actual_sigla'] ?? 'MP'),
                ],
                'observacion_publica' => trim((string)($expediente['observacion_publica'] ?? '')),
                'enlaces' => [
                    'cargo_html_url' => url('/tramite/cargo/' . urlencode($codSeg)),
                    'cargo_api_url' => url('/api/v1/expedientes/' . urlencode($codSeg) . '/cargo'),
                    'consulta_web_url' => url('/consulta/' . urlencode($codSeg)),
                ],
            ],
            'movimientos' => $movimientos,
        ];
    }
}
