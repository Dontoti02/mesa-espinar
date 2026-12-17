<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class TipoTramite extends Model
{
    protected string $table = 'tipos_tramite';
    protected array $fillable = [
        'codigo', 'nombre', 'descripcion', 'oficina_sugerida_id',
        'plazo_referencial_dias', 'requisitos', 'instrucciones',
        'permite_virtual', 'requiere_pago', 'monto', 'activo'
    ];

    public function allConOficina(string $where = '1=1', array $params = []): array
    {
        $sql = "SELECT tt.*, o.nombre AS oficina_nombre, o.sigla AS oficina_sigla
                FROM `{$this->table}` tt
                LEFT JOIN oficinas o ON tt.oficina_sugerida_id = o.id
                WHERE {$where}
                ORDER BY tt.nombre ASC";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function allActivosVirtuales(): array
    {
        $sql = "SELECT tt.*, o.nombre AS oficina_nombre, o.sigla AS oficina_sigla,
                       CASE tt.codigo
                           WHEN 'FUT' THEN 1
                           WHEN 'SOLICITUD' THEN 2
                           WHEN 'OFICIO' THEN 3
                           WHEN 'CARTA' THEN 4
                           WHEN 'INFORME' THEN 5
                           WHEN 'MEMORANDUM' THEN 6
                           ELSE 99
                       END AS orden_destacado
                FROM `{$this->table}` tt
                LEFT JOIN oficinas o ON tt.oficina_sugerida_id = o.id
                WHERE tt.activo = 1 AND tt.permite_virtual = 1
                ORDER BY orden_destacado ASC, tt.nombre ASC";
        $stmt = $this->db()->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene los trámites virtuales activos más frecuentes (hasta $limit).
     * Respeta siempre el estado activo y permite_virtual configurados en Superadmin.
     */
    public function masDemandadosVirtuales(int $limit = 6): array
    {
        $limit = max(1, $limit);
        $sql = "SELECT tt.*, o.nombre AS oficina_nombre, o.sigla AS oficina_sigla,
                       COUNT(e.id) AS total_expedientes,
                       CASE tt.codigo
                           WHEN 'FUT' THEN 1
                           WHEN 'SOLICITUD' THEN 2
                           WHEN 'OFICIO' THEN 3
                           WHEN 'CARTA' THEN 4
                           WHEN 'INFORME' THEN 5
                           WHEN 'MEMORANDUM' THEN 6
                           ELSE 99
                       END AS orden_destacado
                FROM `{$this->table}` tt
                LEFT JOIN oficinas o ON tt.oficina_sugerida_id = o.id
                LEFT JOIN expedientes e ON e.tipo_tramite_id = tt.id AND e.activo = 1
                WHERE tt.activo = 1 AND tt.permite_virtual = 1
                GROUP BY tt.id
                ORDER BY orden_destacado ASC, total_expedientes DESC, tt.id DESC
                LIMIT {$limit}";

        $stmt = $this->db()->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
