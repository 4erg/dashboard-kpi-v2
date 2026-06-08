<?php
require_once __DIR__ . '/../models/KPIModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class ReporteController {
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

    public function pdf() {
        $fechaInicio = $_GET['fecha_inicio'] ?? null;
        $fechaFin = $_GET['fecha_fin'] ?? null;
        $categoria = $this->normalizeCategoria($_GET['categoria'] ?? 'todas');

        if (empty($fechaInicio) || empty($fechaFin)) {
            [$fechaInicio, $fechaFin] = $this->getDefaultRange();
        }

        $data = $this->cargarDatos($fechaInicio, $fechaFin, $categoria);
        $html = $this->generarHTMLReporte($data);

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $dompdf->stream('reporte_dashboard_' . date('Ymd_His') . '.pdf', ['Attachment' => true]);
    }

    private function cargarDatos($fechaInicio, $fechaFin, $categoria) {
        return [
            'fechaInicio' => $fechaInicio,
            'fechaFin' => $fechaFin,
            'categoria' => $categoria,
            'generadoEn' => date('d/m/Y H:i:s'),
            'totalVentas' => $this->kpiModel->getTotalVentas($fechaInicio, $fechaFin, $categoria),
            'ticketPromedio' => $this->kpiModel->getTicketPromedio($fechaInicio, $fechaFin, $categoria),
            'totalTransacciones' => $this->kpiModel->getTotalTransacciones($fechaInicio, $fechaFin, $categoria),
            'ventasHoy' => $this->kpiModel->getVentasHoy($categoria),
            'ventasPorCategoria' => $this->kpiModel->getVentasPorCategoria($fechaInicio, $fechaFin, $categoria),
            'ventasPorMes' => $this->kpiModel->getVentasPorMes($fechaInicio, $fechaFin, $categoria),
            'topProductos' => $this->kpiModel->getTopProductos(5, $fechaInicio, $fechaFin, $categoria),
            'rendimientoVendedores' => $this->kpiModel->getRendimientoVendedores($fechaInicio, $fechaFin, $categoria),
        ];
    }

    private function generarHTMLReporte($data) {
        $logo = $this->generarLogoDataUri();
        $categoriaTexto = $data['categoria'] === 'todas' ? 'Todas las categorias' : htmlspecialchars($data['categoria']);

        return '
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <style>
                * { box-sizing: border-box; }
                body {
                    font-family: DejaVu Sans, Arial, sans-serif;
                    margin: 0;
                    padding: 24px;
                    color: #1f2937;
                    background: #ffffff;
                }
                .header {
                    display: table;
                    width: 100%;
                    margin-bottom: 18px;
                    border-bottom: 2px solid #2563eb;
                    padding-bottom: 14px;
                }
                .brand, .meta { display: table-cell; vertical-align: middle; }
                .brand img { width: 72px; height: 72px; display: block; }
                .brand-title { font-size: 26px; font-weight: 700; color: #0f172a; margin: 0 0 4px 0; }
                .brand-subtitle { font-size: 12px; color: #64748b; margin: 0; }
                .meta { text-align: right; font-size: 12px; color: #475569; }
                .filters {
                    background: #eff6ff;
                    border: 1px solid #bfdbfe;
                    padding: 12px 14px;
                    border-radius: 10px;
                    margin: 14px 0 18px 0;
                    font-size: 12px;
                }
                .kpi-grid {
                    width: 100%;
                    border-collapse: separate;
                    border-spacing: 10px;
                    margin-bottom: 10px;
                }
                .kpi-grid td {
                    width: 25%;
                    background: #f8fafc;
                    border: 1px solid #e2e8f0;
                    border-radius: 12px;
                    padding: 14px;
                    vertical-align: top;
                }
                .kpi-title { font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 6px; }
                .kpi-value { font-size: 22px; font-weight: 700; color: #0f172a; }
                .kpi-note { font-size: 11px; color: #64748b; margin-top: 6px; }
                h2 {
                    font-size: 16px;
                    margin: 18px 0 10px;
                    color: #0f172a;
                }
                .two-col {
                    width: 100%;
                    border-collapse: collapse;
                }
                .two-col td {
                    width: 50%;
                    vertical-align: top;
                    padding-right: 8px;
                }
                table.data {
                    width: 100%;
                    border-collapse: collapse;
                    margin-bottom: 10px;
                    font-size: 11px;
                }
                table.data th, table.data td {
                    border: 1px solid #dbe3ee;
                    padding: 8px;
                    text-align: left;
                }
                table.data th {
                    background: #1d4ed8;
                    color: white;
                }
                table.data tr:nth-child(even) td { background: #f8fafc; }
                .footer {
                    margin-top: 18px;
                    padding-top: 10px;
                    border-top: 1px solid #e2e8f0;
                    font-size: 10px;
                    color: #64748b;
                    text-align: center;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="brand">
                    <img src="' . $logo . '" alt="Logo ficticio">
                    <div class="brand-title">NovaSales Analytics</div>
                    <p class="brand-subtitle">Reporte profesional de ventas y rendimiento comercial</p>
                </div>
                <div class="meta">
                    <div><strong>Fecha inicio:</strong> ' . date('d/m/Y', strtotime($data['fechaInicio'])) . '</div>
                    <div><strong>Fecha fin:</strong> ' . date('d/m/Y', strtotime($data['fechaFin'])) . '</div>
                    <div><strong>Categoría:</strong> ' . $categoriaTexto . '</div>
                    <div><strong>Generado:</strong> ' . htmlspecialchars($data['generadoEn']) . '</div>
                </div>
            </div>

            <div class="filters">
                <strong>Resumen de filtros aplicados:</strong>
                Desde ' . date('d/m/Y', strtotime($data['fechaInicio'])) . ' hasta ' . date('d/m/Y', strtotime($data['fechaFin'])) . ',
                categoría ' . $categoriaTexto . '.
            </div>

            <table class="kpi-grid">
                <tr>
                    <td>
                        <div class="kpi-title">Ventas Totales</div>
                        <div class="kpi-value">S/ ' . number_format($data['totalVentas'], 2) . '</div>
                        <div class="kpi-note">Periodo filtrado</div>
                    </td>
                    <td>
                        <div class="kpi-title">Ticket Promedio</div>
                        <div class="kpi-value">S/ ' . number_format($data['ticketPromedio'], 2) . '</div>
                        <div class="kpi-note">Valor medio por transacción</div>
                    </td>
                    <td>
                        <div class="kpi-title">Transacciones</div>
                        <div class="kpi-value">' . number_format($data['totalTransacciones']) . '</div>
                        <div class="kpi-note">Ventas registradas</div>
                    </td>
                    <td>
                        <div class="kpi-title">Ventas Hoy</div>
                        <div class="kpi-value">S/ ' . number_format($data['ventasHoy']['total'] ?? 0, 2) . '</div>
                        <div class="kpi-note">' . number_format($data['ventasHoy']['transacciones'] ?? 0) . ' transacciones</div>
                    </td>
                </tr>
            </table>

            <table class="two-col">
                <tr>
                    <td>
                        <h2>Ventas por Categoría</h2>
                        <table class="data">
                            <thead>
                                <tr><th>Categoría</th><th>Total</th></tr>
                            </thead>
                            <tbody>' . $this->renderRows($data['ventasPorCategoria'], ['categoria', 'total'], true) . '</tbody>
                        </table>
                    </td>
                    <td>
                        <h2>Ventas por Mes</h2>
                        <table class="data">
                            <thead>
                                <tr><th>Mes</th><th>Total</th><th>Transacciones</th></tr>
                            </thead>
                            <tbody>' . $this->renderRows($data['ventasPorMes'], ['label', 'total', 'transacciones'], true, false, true) . '</tbody>
                        </table>
                    </td>
                </tr>
            </table>

            <h2>Top 5 Productos</h2>
            <table class="data">
                <thead>
                    <tr><th>Producto</th><th>Cantidad</th><th>Total</th></tr>
                </thead>
                <tbody>' . $this->renderRows($data['topProductos'], ['producto', 'cantidad', 'total'], true, true, true) . '</tbody>
            </table>

            <h2>Rendimiento por Vendedor</h2>
            <table class="data">
                <thead>
                    <tr><th>Vendedor</th><th>Total</th><th>Transacciones</th><th>Ticket Promedio</th></tr>
                </thead>
                <tbody>' . $this->renderRows($data['rendimientoVendedores'], ['vendedor', 'total', 'ventas', 'promedio'], true, true, true, true) . '</tbody>
            </table>

            <div class="footer">
                Reporte generado por NovaSales Analytics el ' . htmlspecialchars($data['generadoEn']) . '
            </div>
        </body>
        </html>';
    }

    private function renderRows($rows, $fields, $formatMoney = false, $formatCount = false, $includeDoubleMoney = false, $formatAverage = false) {
        if (empty($rows)) {
            return '<tr><td colspan="' . count($fields) . '">Sin datos para los filtros seleccionados</td></tr>';
        }

        $html = '';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($fields as $field) {
                $value = $row[$field] ?? '';
                if ($formatMoney && in_array($field, ['total'], true)) {
                    $value = 'S/ ' . number_format((float)$value, 2);
                } elseif ($formatCount && $field === 'cantidad') {
                    $value = number_format((int)$value);
                } elseif ($formatCount && $field === 'ventas') {
                    $value = number_format((int)$value);
                } elseif ($formatAverage && $field === 'promedio') {
                    $value = 'S/ ' . number_format((float)$value, 2);
                } elseif ($includeDoubleMoney && $field === 'total') {
                    $value = 'S/ ' . number_format((float)$value, 2);
                } elseif ($field === 'transacciones') {
                    $value = number_format((int)$value);
                } else {
                    $value = htmlspecialchars((string)$value);
                }
                $html .= '<td>' . $value . '</td>';
            }
            $html .= '</tr>';
        }

        return $html;
    }

    private function generarLogoDataUri() {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96" viewBox="0 0 96 96">
            <defs>
                <linearGradient id="g" x1="0" x2="1" y1="0" y2="1">
                    <stop offset="0%" stop-color="#2563eb"/>
                    <stop offset="100%" stop-color="#22c55e"/>
                </linearGradient>
            </defs>
            <rect x="6" y="6" width="84" height="84" rx="20" fill="url(#g)"/>
            <path d="M28 58L40 34l12 18 8-10 8 16" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="30" cy="66" r="4" fill="#fff"/>
        </svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
