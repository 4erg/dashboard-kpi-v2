<?php
require_once __DIR__ . '/../config/Database.php';

class KPIModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    private function buildFilters($fechaInicio = null, $fechaFin = null, $categoria = null) {
        $where = " WHERE 1=1";
        $params = [];

        if (!empty($fechaInicio) && !empty($fechaFin)) {
            $where .= " AND fecha BETWEEN :inicio AND :fin";
            $params[':inicio'] = $fechaInicio;
            $params[':fin'] = $fechaFin;
        }

        if (!empty($categoria) && $categoria !== 'todas') {
            $where .= " AND categoria = :categoria";
            $params[':categoria'] = $categoria;
        }

        return [$where, $params];
    }

    private function bindParams(PDOStatement $stmt, array $params) {
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
    }

    private function getPrecioColumn() {
        static $column = null;

        if ($column !== null) {
            return $column;
        }

        $stmt = $this->db->prepare(
            "SELECT COLUMN_NAME
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'ventas'
               AND COLUMN_NAME IN ('precio', 'precio_unitario')
             ORDER BY FIELD(COLUMN_NAME, 'precio', 'precio_unitario')
             LIMIT 1"
        );
        $stmt->execute();

        $column = $stmt->fetchColumn() ?: 'precio';
        return $column;
    }

    public function getCategoriasDisponibles() {
        $stmt = $this->db->query("SELECT DISTINCT categoria FROM ventas ORDER BY categoria ASC");
        return $stmt->fetchAll();
    }

    public function getTotalVentas($fechaInicio = null, $fechaFin = null, $categoria = null) {
        [$where, $params] = $this->buildFilters($fechaInicio, $fechaFin, $categoria);
        $sql = "SELECT COALESCE(SUM(total), 0) AS total FROM ventas" . $where;

        $stmt = $this->db->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return (float)($stmt->fetch()['total'] ?? 0);
    }

    public function getTicketPromedio($fechaInicio = null, $fechaFin = null, $categoria = null) {
        [$where, $params] = $this->buildFilters($fechaInicio, $fechaFin, $categoria);
        $sql = "SELECT COALESCE(AVG(total), 0) AS promedio FROM ventas" . $where;

        $stmt = $this->db->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return round((float)($stmt->fetch()['promedio'] ?? 0), 2);
    }

    public function getTotalTransacciones($fechaInicio = null, $fechaFin = null, $categoria = null) {
        [$where, $params] = $this->buildFilters($fechaInicio, $fechaFin, $categoria);
        $sql = "SELECT COUNT(*) AS total FROM ventas" . $where;

        $stmt = $this->db->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return (int)($stmt->fetch()['total'] ?? 0);
    }

    public function getVentasHoy($categoria = null) {
        $sql = "SELECT COALESCE(SUM(total), 0) AS total, COUNT(*) AS transacciones
                FROM ventas
                WHERE fecha = CURDATE()";
        $params = [];

        if (!empty($categoria) && $categoria !== 'todas') {
            $sql .= " AND categoria = :categoria";
            $params[':categoria'] = $categoria;
        }

        $stmt = $this->db->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return $stmt->fetch();
    }

    public function getVentasPorCategoria($fechaInicio = null, $fechaFin = null, $categoria = null) {
        [$where, $params] = $this->buildFilters($fechaInicio, $fechaFin, $categoria);
        $sql = "SELECT categoria, SUM(total) AS total
                FROM ventas" . $where . "
                GROUP BY categoria
                ORDER BY total DESC";

        $stmt = $this->db->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getVentasPorMes($fechaInicio = null, $fechaFin = null, $categoria = null) {
        if (empty($fechaInicio) || empty($fechaFin)) {
            $fechaFin = date('Y-m-d');
            $fechaInicio = date('Y-m-d', strtotime('-6 months'));
        }

        [$where, $params] = $this->buildFilters($fechaInicio, $fechaFin, $categoria);
        $sql = "SELECT DATE_FORMAT(fecha, '%Y-%m') AS periodo, SUM(total) AS total, COUNT(*) AS transacciones
                FROM ventas" . $where . "
                GROUP BY DATE_FORMAT(fecha, '%Y-%m')
                ORDER BY periodo";

        $stmt = $this->db->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();

        $totales = [];
        $inicio = new DateTime(substr($fechaInicio, 0, 7) . '-01');
        $fin = new DateTime(substr($fechaFin, 0, 7) . '-01');
        $fin->modify('first day of next month');

        while ($inicio < $fin) {
            $key = $inicio->format('Y-m');
            $totales[$key] = [
                'periodo' => $key,
                'label' => $this->formatearMes($inicio),
                'total' => 0,
                'transacciones' => 0
            ];
            $inicio->modify('first day of next month');
        }

        foreach ($stmt->fetchAll() as $row) {
            if (isset($totales[$row['periodo']])) {
                $totales[$row['periodo']]['total'] = (float)$row['total'];
                $totales[$row['periodo']]['transacciones'] = (int)$row['transacciones'];
            }
        }

        return array_values($totales);
    }

    public function getTopProductos($limit = 5, $fechaInicio = null, $fechaFin = null, $categoria = null) {
        [$where, $params] = $this->buildFilters($fechaInicio, $fechaFin, $categoria);
        $sql = "SELECT producto, SUM(cantidad) AS cantidad, SUM(total) AS total
                FROM ventas" . $where . "
                GROUP BY producto
                ORDER BY cantidad DESC, total DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getRendimientoVendedores($fechaInicio = null, $fechaFin = null, $categoria = null) {
        [$where, $params] = $this->buildFilters($fechaInicio, $fechaFin, $categoria);
        $sql = "SELECT vendedor, SUM(total) AS total, COUNT(*) AS ventas, AVG(total) AS promedio
                FROM ventas" . $where . "
                GROUP BY vendedor
                ORDER BY total DESC";

        $stmt = $this->db->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getVentasParaExportar($fechaInicio = null, $fechaFin = null, $categoria = null) {
        [$where, $params] = $this->buildFilters($fechaInicio, $fechaFin, $categoria);
        $precioColumn = $this->getPrecioColumn();
        $sql = "SELECT id, cliente, producto, categoria, cantidad, precio, total, fecha, vendedor
                FROM ventas" . $where . "
                ORDER BY fecha DESC, id DESC";

        if ($precioColumn !== 'precio') {
            $sql = "SELECT id, cliente, producto, categoria, cantidad, {$precioColumn} AS precio, total, fecha, vendedor
                    FROM ventas" . $where . "
                    ORDER BY fecha DESC, id DESC";
        }

        $stmt = $this->db->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getVentasDetalle($fechaInicio = null, $fechaFin = null, $categoria = null) {
        return $this->getVentasParaExportar($fechaInicio, $fechaFin, $categoria);
    }

    public function getVentasHistorial($limit = null) {
        $precioColumn = $this->getPrecioColumn();
        $sql = "SELECT id, cliente, producto, categoria, cantidad, {$precioColumn} AS precio, total, fecha, vendedor
                FROM ventas
                ORDER BY fecha DESC, id DESC";

        if ($limit !== null) {
            $sql .= " LIMIT :limit";
        }

        $stmt = $this->db->prepare($sql);
        if ($limit !== null) {
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getVentasPaginadas($fechaInicio = null, $fechaFin = null, $categoria = null, $page = 1, $perPage = 15, $modo = 'filtrados') {
        $page = max(1, (int)$page);
        $perPage = max(1, (int)$perPage);
        $offset = ($page - 1) * $perPage;
        $precioColumn = $this->getPrecioColumn();

        if ($modo === 'historial') {
            $where = '';
            $params = [];
        } else {
            [$where, $params] = $this->buildFilters($fechaInicio, $fechaFin, $categoria);
        }

        $countSql = "SELECT COUNT(*) AS total FROM ventas" . $where;
        $countStmt = $this->db->prepare($countSql);
        $this->bindParams($countStmt, $params);
        $countStmt->execute();
        $totalRecords = (int)($countStmt->fetch()['total'] ?? 0);

        $sql = "SELECT id, cliente, producto, categoria, cantidad, {$precioColumn} AS precio, total, fecha, vendedor
                FROM ventas" . $where . "
                ORDER BY fecha DESC, id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows' => $stmt->fetchAll(),
            'total_records' => $totalRecords,
            'per_page' => $perPage,
            'current_page' => $page,
            'total_pages' => (int)max(1, ceil($totalRecords / $perPage))
        ];
    }

    public function getComparativaMensual($categoria = null) {
        $mesActual = date("m");
        $anioActual = date("Y");
        $mesAnterior = date("m", strtotime("-1 month"));
        $anioAnterior = date("Y", strtotime("-1 month"));

        $sql = "SELECT 
                COALESCE(SUM(CASE WHEN MONTH(fecha) = :mesActual AND YEAR(fecha) = :anioActual THEN total ELSE 0 END), 0) AS total_actual,
                COALESCE(SUM(CASE WHEN MONTH(fecha) = :mesAnterior AND YEAR(fecha) = :anioAnterior THEN total ELSE 0 END), 0) AS total_anterior
                FROM ventas";

        $params = [
            ':mesActual' => $mesActual,
            ':anioActual' => $anioActual,
            ':mesAnterior' => $mesAnterior,
            ':anioAnterior' => $anioAnterior
        ];

        if (!empty($categoria) && $categoria !== 'todas') {
            $sql .= " WHERE categoria = :categoria";
            $params[':categoria'] = $categoria;
        }

        $stmt = $this->db->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();

        $result = $stmt->fetch();
        $actual = (float)($result['total_actual'] ?? 0);
        $anterior = (float)($result['total_anterior'] ?? 0);

        $porcentaje = 0;
        if ($anterior > 0) {
            $porcentaje = round((($actual - $anterior) / $anterior) * 100, 1);
        } elseif ($actual > 0) {
            $porcentaje = 100;
        }

        return [
            'total_actual' => $actual,
            'total_anterior' => $anterior,
            'porcentaje' => $porcentaje,
            'tendencia' => $porcentaje >= 0 ? 'up' : 'down'
        ];
    }

    private function formatearMes(DateTime $fecha) {
        $meses = [
            '01' => 'Ene',
            '02' => 'Feb',
            '03' => 'Mar',
            '04' => 'Abr',
            '05' => 'May',
            '06' => 'Jun',
            '07' => 'Jul',
            '08' => 'Ago',
            '09' => 'Sep',
            '10' => 'Oct',
            '11' => 'Nov',
            '12' => 'Dic'
        ];

        return $meses[$fecha->format('m')] . ' ' . $fecha->format('Y');
    }
}
