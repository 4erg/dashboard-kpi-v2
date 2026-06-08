<?php
require_once __DIR__ . '/../models/KPIModel.php';

class DashboardController {
    private $kpiModel;

    public function __construct() {
        $this->kpiModel = new KPIModel();
    }

    private function getDefaultRange() {
        $fechaFin = date('Y-m-d');
        $fechaInicio = date('Y-m-d', strtotime('-6 months'));

        return [$fechaInicio, $fechaFin];
    }

    private function normalizeCategoria($categoria) {
        return $categoria && $categoria !== '' ? $categoria : 'todas';
    }

    private function normalizeDetalleMode($mode) {
        return $mode === 'historial' ? 'historial' : 'filtrados';
    }

    public function index() {
        [$fechaInicio, $fechaFin] = $this->getDefaultRange();
        $categoria = 'todas';
        $detallePage = 1;
        $detalleMode = 'filtrados';

        $data = $this->cargarDashboard($fechaInicio, $fechaFin, $categoria, $detallePage, $detalleMode);
        $categorias = $this->kpiModel->getCategoriasDisponibles();

        extract($data);
        include __DIR__ . '/../views/dashboard/index.php';
    }

    public function apiGetKPIs() {
        header('Content-Type: application/json; charset=utf-8');

        $fechaInicio = $_GET['fecha_inicio'] ?? null;
        $fechaFin = $_GET['fecha_fin'] ?? null;
        $categoria = $this->normalizeCategoria($_GET['categoria'] ?? 'todas');
        $detallePage = max(1, (int)($_GET['detalle_page'] ?? 1));
        $detalleMode = $this->normalizeDetalleMode($_GET['detalle_mode'] ?? 'filtrados');

        if (empty($fechaInicio) || empty($fechaFin)) {
            [$fechaInicio, $fechaFin] = $this->getDefaultRange();
        }

        try {
            $data = $this->cargarDashboard($fechaInicio, $fechaFin, $categoria, $detallePage, $detalleMode);
            echo json_encode([
                'success' => true,
                'message' => 'Filtros aplicados correctamente.',
                'data' => $data
            ], JSON_UNESCAPED_UNICODE);
            exit;
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'No fue posible actualizar el dashboard.',
                'error' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    public function csv() {
        $fechaInicio = $_GET['fecha_inicio'] ?? null;
        $fechaFin = $_GET['fecha_fin'] ?? null;
        $categoria = $this->normalizeCategoria($_GET['categoria'] ?? 'todas');

        if (empty($fechaInicio) || empty($fechaFin)) {
            [$fechaInicio, $fechaFin] = $this->getDefaultRange();
        }

        $ventas = $this->kpiModel->getVentasParaExportar($fechaInicio, $fechaFin, $categoria);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="ventas_' . date('Ymd_His') . '.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'Cliente', 'Producto', 'Categoria', 'Cantidad', 'Precio', 'Total', 'Fecha', 'Vendedor']);

        foreach ($ventas as $venta) {
            fputcsv($output, [
                $venta['id'],
                $venta['cliente'],
                $venta['producto'],
                $venta['categoria'],
                $venta['cantidad'],
                $venta['precio'],
                $venta['total'],
                $venta['fecha'],
                $venta['vendedor']
            ]);
        }

        fclose($output);
        exit;
    }

    private function cargarDashboard($fechaInicio, $fechaFin, $categoria, $detallePage = 1, $detalleMode = 'filtrados') {
        $ventasPorMes = $this->kpiModel->getVentasPorMes($fechaInicio, $fechaFin, $categoria);
        $ventasPorCategoria = $this->kpiModel->getVentasPorCategoria($fechaInicio, $fechaFin, $categoria);
        $topProductos = $this->kpiModel->getTopProductos(5, $fechaInicio, $fechaFin, $categoria);
        $rendimientoVendedores = $this->kpiModel->getRendimientoVendedores($fechaInicio, $fechaFin, $categoria);
        $comparativa = $this->kpiModel->getComparativaMensual($categoria);
        $ventasHoy = $this->kpiModel->getVentasHoy($categoria);

        return [
            'fechaInicio' => $fechaInicio,
            'fechaFin' => $fechaFin,
            'categoriaSeleccionada' => $categoria,
            'totalVentas' => $this->kpiModel->getTotalVentas($fechaInicio, $fechaFin, $categoria),
            'ticketPromedio' => $this->kpiModel->getTicketPromedio($fechaInicio, $fechaFin, $categoria),
            'totalTransacciones' => $this->kpiModel->getTotalTransacciones($fechaInicio, $fechaFin, $categoria),
            'ventasHoy' => $ventasHoy,
            'comparativa' => $comparativa,
            'ventasPorCategoria' => $ventasPorCategoria,
            'ventasPorMes' => $ventasPorMes,
            'topProductos' => $topProductos,
            'rendimientoVendedores' => $rendimientoVendedores,
            'detalle' => $this->kpiModel->getVentasPaginadas($fechaInicio, $fechaFin, $categoria, $detallePage, 15, $detalleMode),
            'detalleMode' => $detalleMode
        ];
    }
}
