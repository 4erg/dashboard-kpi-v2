<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="app-shell">
    <div class="dashboard-container">
        <section class="hero-panel">
            <div class="hero-copy">
                <span class="eyebrow">Dashboard KPI</span>
                <h1>Ventas, rendimiento y filtros en tiempo real</h1>
                <p>Analiza el comportamiento comercial con KPIs, gráficos Chart.js, exportación PDF y actualización AJAX sin recargar.</p>
            </div>

            <div class="hero-actions">
                <button id="btn-actualizar" class="btn-primary">Aplicar filtros</button>
                <button id="btn-pdf" class="btn-secondary">Exportar PDF</button>
                <button id="btn-csv" class="btn-secondary btn-secondary-light">Exportar CSV</button>
            </div>
        </section>

        <section class="filters-panel">
            <div class="filters-grid">
                <div class="field">
                    <label for="fecha_inicio">Fecha inicio</label>
                    <input type="date" id="fecha_inicio" value="<?php echo htmlspecialchars($fechaInicio); ?>">
                </div>

                <div class="field">
                    <label for="fecha_fin">Fecha fin</label>
                    <input type="date" id="fecha_fin" value="<?php echo htmlspecialchars($fechaFin); ?>">
                </div>

                <div class="field">
                    <label for="categoria">Categoría</label>
                    <select id="categoria">
                        <option value="todas" <?php echo $categoriaSeleccionada === 'todas' ? 'selected' : ''; ?>>Todas las categorías</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?php echo htmlspecialchars($categoria['categoria']); ?>" <?php echo $categoriaSeleccionada === $categoria['categoria'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($categoria['categoria']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </section>

        <div id="dashboard-message" class="message-bar" aria-live="polite"></div>
        <div id="dashboard-loading" class="loading-overlay" hidden>
            <div class="loading-card">
                <div class="spinner"></div>
                <div>
                    <strong>Actualizando dashboard</strong>
                    <p>Procesando KPIs, gráficos y tabla...</p>
                </div>
            </div>
        </div>

        <section class="kpi-grid">
            <article class="kpi-card">
                <div class="kpi-icon accent-blue">S/</div>
                <div>
                    <h3>Ventas Totales</h3>
                    <div class="kpi-value" id="total-ventas">S/ <?php echo number_format($totalVentas, 2); ?></div>
                    <div class="kpi-sub" id="trend-ventas">
                        <?php echo $comparativa['porcentaje']; ?>% vs mes anterior
                    </div>
                </div>
            </article>

            <article class="kpi-card">
                <div class="kpi-icon accent-green">TP</div>
                <div>
                    <h3>Ticket Promedio</h3>
                    <div class="kpi-value" id="ticket-promedio">S/ <?php echo number_format($ticketPromedio, 2); ?></div>
                    <div class="kpi-sub">Por transacción</div>
                </div>
            </article>

            <article class="kpi-card">
                <div class="kpi-icon accent-amber">TX</div>
                <div>
                    <h3>Transacciones</h3>
                    <div class="kpi-value" id="total-transacciones"><?php echo number_format($totalTransacciones); ?></div>
                    <div class="kpi-sub">Ventas registradas</div>
                </div>
            </article>

            <article class="kpi-card">
                <div class="kpi-icon accent-red">HOY</div>
                <div>
                    <h3>Ventas Hoy</h3>
                    <div class="kpi-value" id="ventas-hoy">S/ <?php echo number_format($ventasHoy['total'] ?? 0, 2); ?></div>
                    <div class="kpi-sub" id="ventas-hoy-sub"><?php echo number_format($ventasHoy['transacciones'] ?? 0); ?> transacciones</div>
                </div>
            </article>
        </section>

        <section class="charts-grid">
            <article class="chart-card">
                <h3>Ventas por Mes</h3>
                <div class="chart-container">
                    <canvas id="chart-ventas-mensuales"></canvas>
                </div>
            </article>

            <article class="chart-card">
                <h3>Ventas por Categoría</h3>
                <div class="chart-container">
                    <canvas id="chart-categorias"></canvas>
                </div>
            </article>

            <article class="chart-card full-width">
                <h3>Top 5 Productos Más Vendidos</h3>
                <div class="chart-container tall">
                    <canvas id="chart-top-productos"></canvas>
                </div>
            </article>

            <article class="table-card full-width">
                <h3>Rendimiento por Vendedor</h3>
                <div class="table-responsive">
                    <table class="data-table" id="tabla-vendedores">
                        <thead>
                            <tr>
                                <th>Vendedor</th>
                                <th>Total</th>
                                <th>Transacciones</th>
                                <th>Ticket Promedio</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rendimientoVendedores as $v): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($v['vendedor']); ?></td>
                                    <td>S/ <?php echo number_format($v['total'], 2); ?></td>
                                    <td><?php echo number_format($v['ventas']); ?></td>
                                    <td>S/ <?php echo number_format($v['promedio'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="table-card full-width">
                <details open id="detalle-registros">
                    <summary class="detail-summary">
                        <span>Ver todos los registros filtrados</span>
                        <span class="detail-tools">
                            <span class="detail-badge" id="detalle-count"><?php echo number_format($detalle['total_records'] ?? 0); ?> registros</span>
                            <button type="button" class="btn-mini btn-mini-active" id="btn-detalle-filtrados">Filtrados</button>
                            <button type="button" class="btn-mini" id="btn-detalle-historial">Todo el historial</button>
                        </span>
                    </summary>
                    <div class="table-responsive detail-table-wrap">
                        <table class="data-table" id="tabla-detalle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Cliente</th>
                                    <th>Producto</th>
                                    <th>Categoría</th>
                                    <th>Cantidad</th>
                                    <th>Precio</th>
                                    <th>Total</th>
                                    <th>Fecha</th>
                                    <th>Vendedor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (($detalle['rows'] ?? []) as $venta): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($venta['id']); ?></td>
                                        <td><?php echo htmlspecialchars($venta['cliente']); ?></td>
                                        <td><?php echo htmlspecialchars($venta['producto']); ?></td>
                                        <td><?php echo htmlspecialchars($venta['categoria']); ?></td>
                                        <td><?php echo number_format($venta['cantidad']); ?></td>
                                        <td>S/ <?php echo number_format($venta['precio'], 2); ?></td>
                                        <td>S/ <?php echo number_format($venta['total'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($venta['fecha']); ?></td>
                                        <td><?php echo htmlspecialchars($venta['vendedor']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="detail-pager">
                        <button type="button" class="btn-mini" id="btn-detalle-prev">Anterior</button>
                        <span class="detail-page-info" id="detalle-page-info">
                            Página <?php echo (int)($detalle['current_page'] ?? 1); ?> de <?php echo (int)($detalle['total_pages'] ?? 1); ?>
                        </span>
                        <button type="button" class="btn-mini" id="btn-detalle-next">Siguiente</button>
                    </div>
                </details>
            </article>
        </section>
    </div>
</div>

<script>
    window.dashboardState = <?php echo json_encode([
        'fechaInicio' => $fechaInicio,
        'fechaFin' => $fechaFin,
        'categoria' => $categoriaSeleccionada,
        'ventasPorMes' => $ventasPorMes,
        'ventasPorCategoria' => $ventasPorCategoria,
        'topProductos' => $topProductos,
        'rendimientoVendedores' => $rendimientoVendedores,
        'detalle' => $detalle,
        'comparativa' => $comparativa,
        'ventasHoy' => $ventasHoy
    ], JSON_UNESCAPED_UNICODE); ?>;
</script>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="assets/js/dashboard.js"></script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
