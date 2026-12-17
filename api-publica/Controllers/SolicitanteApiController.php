<?php

namespace ApiPublica\Controllers;

use ApiPublica\Support\ApiResponse;
use ApiPublica\Support\RateLimiter;
use App\Models\Expediente;

class SolicitanteApiController
{
    private Expediente $expedienteModel;

    public function __construct()
    {
        $this->expedienteModel = new Expediente();
    }

    public function buscar(): void
    {
        RateLimiter::check('solicitante_buscar', 30, 60);

        $input = apiRequestInput();
        $tipoDocumento = strtoupper(trim((string)($input['tipo_documento'] ?? 'DNI')));
        $numeroDocumento = trim((string)($input['numero_documento'] ?? ''));

        if (!in_array($tipoDocumento, ['DNI', 'RUC', 'CE', 'PASAPORTE'], true)) {
            ApiResponse::validationError([
                'tipo_documento' => ['Tipo de documento no válido. Valores permitidos: DNI, CE, RUC, PASAPORTE.'],
            ]);
        }

        $formatoValido = match ($tipoDocumento) {
            'DNI' => preg_match('/^\d{8}$/', $numeroDocumento) === 1,
            'RUC' => preg_match('/^\d{11}$/', $numeroDocumento) === 1,
            default => preg_match('/^[A-Za-z0-9\-]{6,20}$/', $numeroDocumento) === 1,
        };

        if (!$formatoValido) {
            $msg = match ($tipoDocumento) {
                'DNI' => 'El DNI debe tener exactamente 8 dígitos numéricos.',
                'RUC' => 'El RUC debe tener exactamente 11 dígitos numéricos.',
                default => 'El número de documento debe tener entre 6 y 20 caracteres alfanuméricos.',
            };
            ApiResponse::validationError(['numero_documento' => [$msg]]);
        }

        $solicitante = $this->expedienteModel->findUltimosDatosSolicitante($numeroDocumento, $tipoDocumento);

        if (!$solicitante) {
            ApiResponse::ok([
                'found' => false,
                'solicitante' => null,
            ], 'No se encontraron registros previos con este documento.');
        }

        ApiResponse::ok([
            'found' => true,
            'solicitante' => $solicitante,
        ], 'Datos del solicitante encontrados.');
    }
}
