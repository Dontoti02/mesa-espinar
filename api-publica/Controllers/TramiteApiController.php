<?php

namespace ApiPublica\Controllers;

use ApiPublica\Support\ApiResponse;
use ApiPublica\Support\RateLimiter;
use App\Models\TipoTramite;

class TramiteApiController
{
    private TipoTramite $tipoTramiteModel;

    public function __construct()
    {
        $this->tipoTramiteModel = new TipoTramite();
    }

    public function index(): void
    {
        RateLimiter::check('tramites', 120, 60);

        $soloFrecuentes = isset($_GET['frecuentes']) && in_array(strtolower((string)$_GET['frecuentes']), ['1', 'true', 'si', 'yes'], true);
        $limit = isset($_GET['limit']) ? max(1, min(50, (int)$_GET['limit'])) : 6;
        $busqueda = trim((string)($_GET['q'] ?? ''));

        $rows = $soloFrecuentes
            ? $this->tipoTramiteModel->masDemandadosVirtuales($limit)
            : $this->tipoTramiteModel->allActivosVirtuales();

        if ($busqueda !== '') {
            $needle = mb_strtolower($busqueda, 'UTF-8');
            $rows = array_values(array_filter($rows, static function (array $row) use ($needle): bool {
                $haystack = mb_strtolower(
                    ($row['codigo'] ?? '') . ' ' . ($row['nombre'] ?? '') . ' ' . ($row['descripcion'] ?? ''),
                    'UTF-8'
                );
                return str_contains($haystack, $needle);
            }));
        }

        $items = array_map([$this, 'formatTramite'], $rows);

        ApiResponse::ok($items, 'Catálogo de trámites virtuales activos.', [
            'total' => count($items),
            'solo_frecuentes' => $soloFrecuentes,
        ]);
    }

    public function show(string $id): void
    {
        RateLimiter::check('tramites', 120, 60);

        $tramiteId = (int)$id;
        if ($tramiteId <= 0) {
            ApiResponse::notFound('Tipo de trámite no encontrado.');
        }

        $rows = $this->tipoTramiteModel->allConOficina(
            'tt.id = :id AND tt.activo = 1 AND tt.permite_virtual = 1',
            [':id' => $tramiteId]
        );

        if (empty($rows)) {
            ApiResponse::notFound('El tipo de trámite solicitado no existe o no está habilitado para Mesa de Partes Virtual.');
        }

        ApiResponse::ok($this->formatTramite($rows[0]), 'Detalle del tipo de trámite.');
    }

    private function formatTramite(array $row): array
    {
        $requierePago = !empty($row['requiere_pago']);
        $monto = $requierePago ? round((float)($row['monto'] ?? 0), 2) : 0.0;

        return [
            'id' => (int)$row['id'],
            'codigo' => (string)$row['codigo'],
            'nombre' => (string)$row['nombre'],
            'descripcion' => trim((string)($row['descripcion'] ?? '')),
            'requisitos' => trim((string)($row['requisitos'] ?? '')),
            'instrucciones' => trim((string)($row['instrucciones'] ?? '')),
            'requiere_pago' => $requierePago,
            'monto' => $monto,
            'costo_texto' => $requierePago ? 'S/ ' . number_format($monto, 2) : 'Gratuito',
            'oficina_sugerida' => !empty($row['oficina_nombre']) ? [
                'nombre' => (string)$row['oficina_nombre'],
                'sigla' => (string)($row['oficina_sigla'] ?? ''),
            ] : null,
        ];
    }
}
